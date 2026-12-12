const fs = require('fs');
const path = require('path');
const postcss = require('postcss');

/**
 * Cuts the stylesheet of the backend of WordPress (backend-wordpress.css) to the classes the
 * screens of the plugin print, and stops the build for a class which has no rule.
 *
 * The sheet is compiled from the whole of Bootstrap and from the stylesheets of the backend
 * (platform/wordpress/backend.scss). The plugin carries the templates of the backend, prints the
 * frame of a screen and runs the scripts of the bundle - and no more. The plugin of the build
 * collects the classes of those four sources:
 *
 * - the templates of the backend which the build manifests of the plugins carry (the paid one adds the S3 screens), but for a
 *   template which prints a whole document of its own (the sample page of the design editor),
 *   which the sheet does not reach;
 * - the PHP of the plugin which prints the backend (src/Admin);
 * - the fields of the form engine, which the templates print;
 * - the scripts of the chunks of the bundle and of the S3 account screens (className, classList.add), and the scripts and the
 *   Vue components of the chunks the bundle loads on demand (the apps of the tools): the
 *   classes of their templates (class, :class) and of their scripts.
 *
 * Then it removes each selector which names a class outside the set, each rule and each at-rule
 * left empty, and each @keyframes no rule uses. A template which is added to the manifest brings
 * the classes of its markup, and the sheet grows by the rules of those classes - and nothing
 * else.
 *
 * The build fails for two things (a compilation error which names the file and the class):
 *
 * - a class of a template, of src/Admin, of a script or of a Vue component which no rule styles
 *   and which neither list of platform/wordpress/backend-sheet.json names: the page would show
 *   an unstyled element, and the one who added the class would not see it. The classes of the
 *   form engine are kept but not checked: its fields also print the classes of the site forms.
 * - a rule which is not below the wrapper of a screen: the stylesheet of the plugin must not
 *   reach another page of the dashboard.
 *
 * A name which ends with a star is a prefix, in the lists and in what the plugin finds: the
 * template `icon-chevron-<?php echo $direction ?>` prints a class whose end the build does not
 * know. A prefix keeps every class which starts with it, and needs one rule at least.
 *
 * The step needs source/ next to the media folder. The development build of the Joomla bundles
 * (EGDEV, run in the test site) has none: there the step warns and leaves the sheet as compiled.
 *
 * See source/documentation_internal/architecture/wordpress-backend-view.md, "The stylesheet".
 */
class BackendSheetPlugin {
    /**
     * @param {{
     *     asset: string, chunk: string|string[], scope?: string,
     *     manifest: string|string[], sourceRoot: string, php: string[], forms: string[], lists: string
     * }} options
     *        asset: the stylesheet the plugin cuts; chunk: the chunks whose own scripts it reads;
     *        scope: the class of the wrapper every rule starts with;
     *        manifest: the build manifests of the plugins whose templates the sheet styles (the
     *        free plugin and the paid one, which adds templates), sourceRoot: the folder its paths start at;
     *        php: folders of PHP whose classes the build checks; forms: folders of PHP whose
     *        classes it only keeps; lists: the file with the classes no rule styles
     */
    constructor(options) {
        this.asset = options.asset;
        this.chunks = [].concat(options.chunk);
        this.scope = options.scope || 'eventgallery-admin';
        this.manifests = [].concat(options.manifest);
        this.sourceRoot = options.sourceRoot;
        this.php = options.php;
        this.forms = options.forms;
        this.lists = options.lists;
    }

    apply(compiler) {
        const { sources, Compilation, WebpackError } = compiler.webpack;
        compiler.hooks.thisCompilation.tap('BackendSheetPlugin', (compilation) => {
            compilation.hooks.processAssets.tap(
                // before the minimizer of the stylesheets (PROCESS_ASSETS_STAGE_OPTIMIZE_SIZE)
                { name: 'BackendSheetPlugin', stage: Compilation.PROCESS_ASSETS_STAGE_OPTIMIZE },
                () => {
                    const asset = compilation.getAsset(this.asset);
                    if (!asset) {
                        return;
                    }

                    // run:dev builds the Joomla bundles in the test site, where source/ does not exist:
                    // the sheet stays as compiled. The package build has the whole of source/ and stays strict.
                    if (process.env.EGDEV && !this.manifests.every((manifest) => fs.existsSync(manifest))) {
                        compilation.warnings.push(new WebpackError(
                            'BackendSheetPlugin: ' + this.asset + ' is not cut: a build manifest of ' + this.manifests.join(', ') + ' does not exist (development build)'
                        ));
                        return;
                    }

                    const files = this.files(compilation);
                    for (const file of [...this.manifests, this.lists, ...files.checked.map((entry) => entry.file), ...files.kept]) {
                        compilation.fileDependencies.add(file);
                    }

                    const result = BackendSheetPlugin.process(String(asset.source.source()), {
                        used: BackendSheetPlugin.collect(files.checked, files.kept),
                        lists: JSON.parse(fs.readFileSync(this.lists, 'utf8')),
                        scope: this.scope,
                    });
                    for (const message of result.errors) {
                        compilation.errors.push(new WebpackError('BackendSheetPlugin: ' + message));
                    }
                    compilation.updateAsset(this.asset, new sources.RawSource(result.css));
                }
            );
        });
    }

    /**
     * The files the classes come from.
     *
     * @return {{checked: {file: string, kind: string}[], kept: {file: string, kind: string}[]}}
     *         checked: the files whose classes need a rule; kept: the files whose classes the
     *         cut keeps (the second list holds the first one too, as the cut keeps what it checks)
     */
    files(compilation) {
        const checked = [];
        for (const manifestFile of this.manifests) {
            const manifest = JSON.parse(fs.readFileSync(manifestFile, 'utf8'));
            for (const [folder, entries] of Object.entries(manifest.entries || {})) {
                if (/(^|\/)admin\/tmpl$/.test(folder)) {
                    for (const entry of entries) {
                        const file = path.join(this.sourceRoot, folder, entry);
                        // a template which prints a whole document of its own (the sample page of the
                        // design editor) is no screen in the frame of the dashboard: the sheet does
                        // not reach it, the stylesheets it links style it
                        if (BackendSheetPlugin.isDocument(fs.readFileSync(file, 'utf8'))) {
                            continue;
                        }
                        checked.push({ file, kind: 'php' });
                    }
                }
            }
        }
        for (const folder of this.php) {
            for (const file of BackendSheetPlugin.phpFiles(folder)) {
                checked.push({ file, kind: 'php' });
            }
        }
        for (const file of this.scripts(compilation)) {
            checked.push({ file, kind: /\.vue$/.test(file) ? 'vue' : 'script' });
        }

        const kept = [];
        for (const folder of this.forms) {
            for (const file of BackendSheetPlugin.phpFiles(folder)) {
                kept.push({ file, kind: 'php' });
            }
        }

        return { checked, kept };
    }

    /**
     * The own scripts and Vue components of the chunk and of the chunks it loads on demand: no
     * package, no stylesheet.
     */
    scripts(compilation) {
        const files = new Set();
        const chunks = [];
        for (const name of this.chunks) {
            const chunk = compilation.namedChunks.get(name);
            if (chunk) {
                chunks.push(chunk, ...(typeof chunk.getAllAsyncChunks === 'function' ? chunk.getAllAsyncChunks() : []));
            }
        }
        for (const one of chunks) {
            for (const module of compilation.chunkGraph.getChunkModulesIterable(one)) {
                for (const inner of module.modules || [module]) {
                    const file = typeof inner.nameForCondition === 'function' ? inner.nameForCondition() : null;
                    if (file && /\.(js|vue)$/.test(file) && !/[\\/]node_modules[\\/]/.test(file)) {
                        files.add(file);
                    }
                }
            }
        }
        return [...files].sort();
    }

    /**
     * Whether a template prints a whole document of its own: its markup starts with a doctype.
     *
     * @param {string} source the PHP of the template
     * @return {boolean}
     */
    static isDocument(source) {
        return /\?>\s*<!doctype html>/i.test(source);
    }

    /** @return {string[]} the PHP files below a folder, sorted */
    static phpFiles(folder) {
        const found = [];
        for (const entry of fs.readdirSync(folder, { withFileTypes: true })) {
            const file = path.join(folder, entry.name);
            if (entry.isDirectory()) {
                found.push(...BackendSheetPlugin.phpFiles(file));
            } else if (entry.name.endsWith('.php')) {
                found.push(file);
            }
        }
        return found.sort();
    }

    /**
     * What the files say about classes.
     *
     * @param {{file: string, kind: string}[]} checked files whose classes need a rule
     * @param {{file: string, kind: string}[]} kept    files whose classes the cut keeps
     * @return {{required: Map<string, string>, kept: Set<string>}}
     *         required: class (or prefix with a star) => the first file which prints it
     */
    static collect(checked, kept) {
        const required = new Map();
        const keep = new Set();
        for (const entry of [...checked, ...kept]) {
            const source = fs.readFileSync(entry.file, 'utf8');
            const reader = { script: BackendSheetPlugin.classesOfScript, vue: BackendSheetPlugin.classesOfVue }[entry.kind] || BackendSheetPlugin.classesOfPhp;
            const found = reader(source);
            for (const name of found.mentioned) {
                keep.add(name);
            }
            if (checked.includes(entry)) {
                for (const name of found.used) {
                    if (!required.has(name)) {
                        required.set(name, entry.file);
                    }
                }
            }
        }
        return { required, kept: keep };
    }

    // ---- what a file says about classes -------------------------------------------------------------

    /**
     * The classes a PHP file prints.
     *
     * - used: the classes of `class="..."` attributes, also inside a string of PHP, and of
     *   `'class' => '...'`. What stands in front of a PHP echo in one class is a prefix:
     *   `class="icon-chevron-<?php echo $d ?>"` is `icon-chevron-*`.
     * - mentioned: used, and every word of every string of the PHP code. A class is often built
     *   in a variable (`$class = 'card eg-form-card'`) and printed later; the cut keeps what
     *   a file names, and the check asks only for what it prints in a class attribute.
     *
     * @param {string} source
     * @return {{used: Set<string>, mentioned: Set<string>}}
     */
    static classesOfPhp(source) {
        const used = new Set();
        const mentioned = new Set();
        // what a comment of the code says is no markup: strip them inside the PHP, not in the HTML around it
        source = source.replace(/<\?(?:php|=)([\s\S]*?)(\?>|$)/g, (block, code, end) => '<?php ' + BackendSheetPlugin.withoutComments(code) + end);

        const attribute = /\bclass=\\?"((?:<\?(?:php|=)[\s\S]*?\?>|[^"'\\<])*)/g;
        for (const match of source.matchAll(attribute)) {
            BackendSheetPlugin.classesOfValue(match[1].replace(/<\?(?:php|=)[\s\S]*?\?>/g, '\u0001'), used);
        }

        for (const block of source.matchAll(/<\?(?:php|=)([\s\S]*?)(?:\?>|$)/g)) {
            const code = block[1];
            for (const literal of BackendSheetPlugin.literals(code)) {
                BackendSheetPlugin.wordsOf(literal, mentioned);
            }
            for (const pair of code.matchAll(/['"]class['"]\s*=>\s*(?=trim\(\s*['"]|['"])/g)) {
                const value = BackendSheetPlugin.expressionAt(code, pair.index + pair[0].length).replace(/^trim\(([\s\S]*)\)$/, '$1');
                BackendSheetPlugin.classesOfValue(BackendSheetPlugin.topLevelValue(value), used);
            }
        }

        for (const name of used) {
            mentioned.add(name);
        }
        return { used, mentioned };
    }

    /**
     * The expression which starts at an index: up to the comma, the semicolon or the bracket
     * which ends the one it stands in.
     *
     * @param {string} code
     * @param {number} start
     * @return {string}
     */
    static expressionAt(code, start) {
        let depth = 0;
        for (let i = start; i < code.length; i++) {
            const character = code[i];
            if (character === '\'' || character === '"' || character === '`') {
                i = BackendSheetPlugin.literalEnd(code, i);
            } else if (character === '(' || character === '[' || character === '{') {
                depth++;
            } else if (character === ')' || character === ']' || character === '}') {
                if (depth === 0) {
                    return code.slice(start, i).trim();
                }
                depth--;
            } else if ((character === ',' || character === ';') && depth === 0) {
                return code.slice(start, i).trim();
            }
        }
        return code.slice(start).trim();
    }

    /**
     * The classes a script sets:`className = '...'` and `classList.add/toggle('...')`. A class
     * which is put together with `+` and ends with a hyphen is a prefix.
     *
     * @param {string} source
     * @return {{used: Set<string>, mentioned: Set<string>}}
     */
    static classesOfScript(source) {
        const used = new Set();
        const mentioned = new Set();
        const code = BackendSheetPlugin.withoutComments(source, false);

        for (const literal of BackendSheetPlugin.literals(code, false)) {
            BackendSheetPlugin.wordsOf(literal, mentioned);
        }
        for (const match of code.matchAll(/\.className\s*=\s*([^;\n]+)/g)) {
            BackendSheetPlugin.classesOfValue(BackendSheetPlugin.topLevelValue(match[1]), used);
        }
        for (const match of code.matchAll(/\.classList\.(?:add|toggle)\(([^)]*)\)/g)) {
            for (const argument of match[1].split(',')) {
                BackendSheetPlugin.classesOfValue(BackendSheetPlugin.topLevelValue(argument), used);
            }
        }

        for (const name of used) {
            mentioned.add(name);
        }
        return { used, mentioned };
    }

    /**
     * The classes a Vue component sets: in its template the `class` attributes and the strings
     * and the names of an object of a `:class` binding; in its scripts what classesOfScript()
     * finds. Every string of a script is mentioned, so a class which a script chooses from a map
     * (`{ done: 'bg-success' }`) is kept.
     *
     * @param {string} source
     * @return {{used: Set<string>, mentioned: Set<string>}}
     */
    static classesOfVue(source) {
        const used = new Set();
        const mentioned = new Set();
        const template = ((source.match(/<template>([\s\S]*)<\/template>/) || [])[1] || '').replace(/<!--[\s\S]*?-->/g, '');

        for (const match of template.matchAll(/\sclass="([^"]*)"/g)) {
            BackendSheetPlugin.classesOfValue(match[1], used);
        }
        for (const match of template.matchAll(/\s(?::|v-bind:)class="([^"]*)"/g)) {
            for (const literal of BackendSheetPlugin.literals(match[1], false)) {
                BackendSheetPlugin.classesOfValue(literal, used);
            }
            for (const key of match[1].matchAll(/[{,]\s*([A-Za-z_][\w-]*)\s*:/g)) {
                used.add(key[1]);
            }
        }
        for (const block of source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g)) {
            const found = BackendSheetPlugin.classesOfScript(block[1]);
            found.used.forEach((name) => used.add(name));
            found.mentioned.forEach((name) => mentioned.add(name));
        }

        for (const name of used) {
            mentioned.add(name);
        }
        return { used, mentioned };
    }

    /**
     * The value of a class in a script: the strings of a sum at its top level, and a marker
     * where a part is no string. `'notice notice-' + (kinds[type] || 'info') + ' inline'`
     * is `notice notice-` + marker + ` inline`.
     */
    static topLevelValue(expression) {
        const marker = '\u0001';
        let value = '';
        let depth = 0;
        const text = expression.trim();
        for (let i = 0; i < text.length; i++) {
            const character = text[i];
            if (character === '\'' || character === '"' || character === '`') {
                const end = BackendSheetPlugin.literalEnd(text, i);
                if (depth === 0) {
                    value += text.slice(i + 1, end);
                }
                i = end;
            } else if (character === '(' || character === '[' || character === '{') {
                value += depth === 0 ? marker : '';
                depth++;
            } else if (character === ')' || character === ']' || character === '}') {
                depth--;
            } else if (depth === 0 && /[\w$.]/.test(character)) {
                // a name or a call: a part of unknown value, joined to the string next to it
                value += marker;
            } else if (depth === 0 && !/[\s+]/.test(character)) {
                // an operator of a condition: the strings on both sides are two values
                value += ' ';
            }
        }
        return value.replace(/\u0001+/g, marker);
    }


    /**
     * The classes of one value: the words of the value, the word before a marker (an echo, a
     * part of unknown value) as a prefix, a word which ends with a hyphen as a prefix.
     */
    static classesOfValue(value, into) {
        for (const word of value.split(/\s+/)) {
            const marker = word.indexOf('\u0001');
            const head = marker === -1 ? word : word.slice(0, marker);
            if (!/^-?[A-Za-z_][\w-]*$/.test(head)) {
                continue;
            }
            into.add(marker !== -1 || head.endsWith('-') ? head + '*' : head);
        }
    }

    /** Adds the words of a string which may be a class (a word ending with a hyphen is a prefix). */
    static wordsOf(text, into) {
        for (const word of text.match(/[A-Za-z_][\w-]*/g) || []) {
            into.add(word.endsWith('-') ? word + '*' : word);
        }
    }

    /**
     * The strings of a piece of code, without their quotes. The code of a PHP file or of a script
     * is read the way a person reads it: comments are no code, a quote in a comment opens nothing.
     *
     * @param {string} code
     * @param {boolean} php the code is PHP, where a hash starts a comment
     * @return {string[]}
     */
    static literals(code, php = true) {
        const text = BackendSheetPlugin.withoutComments(code, php);
        const found = [];
        for (let i = 0; i < text.length; i++) {
            if (text[i] === '\'' || text[i] === '"' || text[i] === '`') {
                const end = BackendSheetPlugin.literalEnd(text, i);
                found.push(text.slice(i + 1, end).replace(/\\(['"`\\])/g, '$1'));
                i = end;
            }
        }
        return found;
    }

    /** The index of the quote which closes the string which opens at `start`. */
    static literalEnd(text, start) {
        for (let i = start + 1; i < text.length; i++) {
            if (text[i] === '\\') {
                i++;
            } else if (text[i] === text[start] || text[i] === '\n' && text[start] !== '`') {
                return i;
            }
        }
        return text.length;
    }

    /** The code with its comments blanked: `//`, in PHP `#` (not an attribute `#[`), and the block comments. */
    static withoutComments(code, php = true) {
        let result = '';
        for (let i = 0; i < code.length; i++) {
            const character = code[i];
            if (character === '\'' || character === '"' || character === '`') {
                const end = BackendSheetPlugin.literalEnd(code, i);
                result += code.slice(i, end + 1);
                i = end;
            } else if (code.startsWith('/*', i)) {
                const end = code.indexOf('*/', i + 2);
                i = end === -1 ? code.length : end + 1;
                result += ' ';
            } else if (code.startsWith('//', i) || (php && character === '#' && code[i + 1] !== '[')) {
                while (i < code.length && code[i] !== '\n') {
                    i++;
                }
                result += '\n';
            } else {
                result += character;
            }
        }
        return result;
    }

    // ---- the cut --------------------------------------------------------------------------------------

    /**
     * Whether a set of classes and prefixes (a name with a star) names a class.
     *
     * @param {Set<string>} set
     * @param {string} name
     */
    static has(set, name) {
        if (set.has(name)) {
            return true;
        }
        for (const entry of set) {
            if (entry.endsWith('*') && name.startsWith(entry.slice(0, -1))) {
                return true;
            }
        }
        return false;
    }

    /**
     * The selectors of a list, split at the commas of its top level.
     *
     * @param {string} list
     * @return {string[]}
     */
    static splitSelectors(list) {
        const parts = [];
        let depth = 0;
        let quote = '';
        let start = 0;
        for (let i = 0; i < list.length; i++) {
            const character = list[i];
            if (quote) {
                if (character === '\\') {
                    i++;
                } else if (character === quote) {
                    quote = '';
                }
            } else if (character === '"' || character === '\'') {
                quote = character;
            } else if (character === '\\') {
                i++;
            } else if (character === '(' || character === '[') {
                depth++;
            } else if (character === ')' || character === ']') {
                depth--;
            } else if (character === ',' && depth === 0) {
                parts.push(list.slice(start, i).trim());
                start = i + 1;
            }
        }
        parts.push(list.slice(start).trim());
        return parts.filter((part) => part !== '');
    }

    /**
     * The classes a selector names - not those in a :not(), which exclude and need no element
     * of that class, and not those in an attribute selector.
     *
     * @param {string} selector
     * @return {string[]}
     */
    static classesOf(selector) {
        const classes = [];
        const closes = [];
        let quote = '';
        let inAttribute = false;
        for (let i = 0; i < selector.length; i++) {
            const character = selector[i];
            if (quote) {
                if (character === '\\') {
                    i++;
                } else if (character === quote) {
                    quote = '';
                }
            } else if (inAttribute) {
                if (character === '"' || character === '\'') {
                    quote = character;
                } else if (character === ']') {
                    inAttribute = false;
                }
            } else if (character === '[') {
                inAttribute = true;
            } else if (character === '(') {
                closes.push(/:not$/.test(selector.slice(0, i)));
            } else if (character === ')') {
                closes.pop();
            } else if (character === '.' && !closes.includes(true)) {
                let name = '';
                while (i + 1 < selector.length && /[\w\u00a0-\uffff-]|\\/.test(selector[i + 1])) {
                    i++;
                    if (selector[i] === '\\') {
                        i++;
                    }
                    name += selector[i];
                }
                if (name !== '') {
                    classes.push(name);
                }
            }
        }
        return classes;
    }

    /**
     * The compounds of a selector and the combinators between them: `a > b c` is the compounds
     * a, b, c and the combinators `>` and ` `.
     *
     * @param {string} selector
     * @return {{compounds: string[], combinators: string[]}}
     */
    static compoundsOf(selector) {
        const compounds = [];
        const combinators = [];
        let current = '';
        let depth = 0;
        let quote = '';
        const text = selector.trim();
        for (let i = 0; i < text.length; i++) {
            const character = text[i];
            if (quote) {
                current += character;
                if (character === '\\') {
                    current += text[++i] || '';
                } else if (character === quote) {
                    quote = '';
                }
            } else if (character === '"' || character === '\'') {
                quote = character;
                current += character;
            } else if (character === '\\') {
                current += character + (text[++i] || '');
            } else if (character === '(' || character === '[') {
                depth++;
                current += character;
            } else if (character === ')' || character === ']') {
                depth--;
                current += character;
            } else if (depth === 0 && /[\s>+~]/.test(character)) {
                let combinator = ' ';
                while (i < text.length && /[\s>+~]/.test(text[i])) {
                    combinator = /\s/.test(text[i]) ? combinator : text[i];
                    i++;
                }
                i--;
                if (current !== '') {
                    compounds.push(current);
                    combinators.push(combinator);
                    current = '';
                }
            } else {
                current += character;
            }
        }
        if (current !== '') {
            compounds.push(current);
        }
        return { compounds, combinators: combinators.slice(0, Math.max(compounds.length - 1, 0)) };
    }

    /**
     * Bootstrap writes a few selectors with the parent in the middle (`:not(.btn-check) + &:active`,
     * `fieldset:disabled &`). Nested in the wrapper they read `:not(.btn-check) + .wrapper .btn`,
     * and the wrapper is no longer the first compound: the rule would hold for the wrapper after
     * a sibling and not for a button after a check box, as Bootstrap means it. The wrapper goes
     * back to the front: `.wrapper :not(.btn-check) + .btn:active`.
     *
     * The variables of a few components sit on `:root, [data-bs-theme=light]`. Nested they read
     * `.wrapper :root` and match nothing; they belong to the wrapper, which is the root of the
     * screens and has no dark mode.
     *
     * @param {string} selector
     * @param {string} scope the class of the wrapper
     * @return {string}
     */
    static hoist(selector, scope) {
        const { compounds, combinators } = BackendSheetPlugin.compoundsOf(selector);
        const wrapper = '.' + scope;
        if (compounds.length === 2 && compounds[0] === wrapper && /^(?::root|\[data-bs-theme=light\]|:is\(:root,\s*\[data-bs-theme=light\]\))$/.test(compounds[1])) {
            return wrapper;
        }
        const at = compounds.indexOf(wrapper);
        if (at < 1 || at === compounds.length - 1) {
            return selector;
        }
        const rest = compounds.filter((compound, index) => index !== at);
        const joints = combinators.filter((combinator, index) => index !== at);
        let result = wrapper;
        rest.forEach((compound, index) => {
            result += (index === 0 ? ' ' : joints[index - 1] === ' ' ? ' ' : ' ' + joints[index - 1] + ' ') + compound;
        });
        return result;
    }

    /**
     * Whether a selector is for the wrapper and what is below it: the wrapper is the first
     * compound, then a space, a combinator or the end.
     */
    static isScoped(selector, scope) {
        const compounds = BackendSheetPlugin.compoundsOf(selector).compounds;
        return compounds.length > 0 && new RegExp('^\\.' + scope.replace(/[-\\^$*+?.()|[\]{}]/g, '\\$&') + '(?![\\w-])').test(compounds[0]);
    }

    /**
     * Cuts a stylesheet to the classes named, and says what of the rest is wrong.
     *
     * @param {string} css
     * @param {Set<string>} keep the classes and prefixes the rules may name
     * @param {string} scope the class of the wrapper
     * @return {{css: string, styled: Set<string>, unscoped: string[]}}
     *         styled: the classes the remaining selectors name; unscoped: the selectors which do not start below the wrapper
     */
    static cut(css, keep, scope) {
        const root = postcss.parse(css);
        const allowed = new Set([...keep, scope]);
        const inKeyframes = (rule) => rule.parent && rule.parent.type === 'atrule' && /keyframes$/i.test(rule.parent.name);

        root.walkRules((rule) => {
            if (inKeyframes(rule)) {
                return;
            }
            const selectors = BackendSheetPlugin.splitSelectors(rule.selector);
            const rest = selectors
                .filter((selector) => BackendSheetPlugin.classesOf(selector).every((name) => BackendSheetPlugin.has(allowed, name)))
                .map((selector) => BackendSheetPlugin.hoist(selector, scope));
            const list = [...new Set(rest)].join(',\n');
            if (rest.length === 0) {
                rule.remove();
            } else if (list !== rule.selector) {
                rule.selector = list;
            }
        });

        // an animation which no rule uses
        const values = [];
        root.walkDecls((declaration) => values.push(declaration.value));
        const text = values.join('\n');
        root.walkAtRules(/keyframes$/i, (atRule) => {
            if (!new RegExp('(^|[^\\w-])' + atRule.params.replace(/[-\\^$*+?.()|[\]{}]/g, '\\$&') + '($|[^\\w-])').test(text)) {
                atRule.remove();
            }
        });

        // what the cut left empty, from the inside out
        let changed = true;
        while (changed) {
            changed = false;
            root.walkAtRules((atRule) => {
                if (atRule.nodes && atRule.nodes.length === 0 && !/^(font-face|page)$/i.test(atRule.name)) {
                    atRule.remove();
                    changed = true;
                }
            });
        }

        const styled = new Set();
        const unscoped = [];
        root.walkRules((rule) => {
            if (inKeyframes(rule)) {
                return;
            }
            for (const selector of BackendSheetPlugin.splitSelectors(rule.selector)) {
                for (const name of BackendSheetPlugin.classesOf(selector)) {
                    styled.add(name);
                }
                if (!BackendSheetPlugin.isScoped(selector, scope)) {
                    unscoped.push(selector);
                }
            }
        });

        return { css: root.toString(), styled, unscoped };
    }

    /**
     * Whether a class which a file prints has a rule or a place on a list.
     *
     * @param {string} name a class, or a prefix with a star
     * @param {Set<string>} styled the classes of the sheet
     * @param {Set<string>} listed the names of the lists
     */
    static isCovered(name, styled, listed) {
        if (!name.endsWith('*')) {
            return styled.has(name) || BackendSheetPlugin.has(listed, name);
        }
        const prefix = name.slice(0, -1);
        const starts = (entry) => entry.replace(/\*$/, '').startsWith(prefix) || (entry.endsWith('*') && prefix.startsWith(entry.slice(0, -1)));
        return [...styled].some((entry) => entry.startsWith(prefix)) || [...listed].some(starts);
    }

    /**
     * Cuts the stylesheet and checks it.
     *
     * @param {string} css
     * @param {{used: {required: Map<string, string>, kept: Set<string>}, lists: Object<string, Object<string, string>>, scope: string}} options
     * @return {{css: string, errors: string[]}}
     */
    static process(css, options) {
        const { required, kept } = options.used;
        const cut = BackendSheetPlugin.cut(css, new Set([...kept, ...required.keys()]), options.scope);
        const listed = new Set();
        for (const [name, entries] of Object.entries(options.lists)) {
            if (!name.startsWith('_')) {
                Object.keys(entries).forEach((entry) => listed.add(entry));
            }
        }

        const errors = [];
        for (const [name, file] of required) {
            if (!BackendSheetPlugin.isCovered(name, cut.styled, listed)) {
                const label = name.endsWith('*') ? 'the classes which start with "' + name.slice(0, -1) + '"' : 'the class "' + name + '"';
                errors.push(file + ' prints ' + label + ', and no rule of the stylesheet of the backend of WordPress styles it. '
                    + 'Style it in platform/wordpress, or add it with its reason to platform/wordpress/backend-sheet.json.');
            }
        }
        for (const selector of cut.unscoped) {
            errors.push('The rule "' + selector + '" is not below .eventgallery-admin: it would reach the other pages of the dashboard. '
                + 'Nest it in the wrapper (platform/wordpress/backend.scss).');
        }

        return { css: cut.css, errors };
    }
}

module.exports = BackendSheetPlugin;
