const fs = require('fs');
const path = require('path');

/**
 * Writes dist/THIRD-PARTY-NOTICES.txt: the copyright notice and the licence text of every
 * package whose code the bundles hold, and the notices which are written by hand (the icon
 * sets the sprite draws from, frontend/icons/NOTICE.txt).
 *
 * The bundles are minified without comments, so nothing in them says whose code they hold,
 * and the MIT, the ISC and the BSD licences ask for exactly that in every copy. The plugin
 * asks the compilation which modules went into its chunks instead of keeping a list: a
 * package which is added later, or one which comes along with another, is in the file
 * without anybody thinking of it.
 *
 * The build fails when a package in a bundle ships no licence text, or says a licence which
 * is not in the list below - so a licence nobody looked at cannot reach a release.
 * See source/documentation_internal/decisions/release-process.md.
 */
class NoticesPlugin {
    /**
     * @param {{filename?: string, notices?: string[], allowed?: string[], compiled?: string[]}} options
     *        notices: files with notices written by hand, added below the packages;
     *        compiled: the folders of packages whose Sass a stylesheet compiles - their code is
     *        in the CSS, but no module of webpack is theirs (Bootstrap in the stylesheet of the
     *        backend of WordPress)
     */
    constructor(options = {}) {
        this.filename = options.filename || 'THIRD-PARTY-NOTICES.txt';
        this.notices = options.notices || [];
        this.allowed = options.allowed || NoticesPlugin.ALLOWED;
        this.compiled = options.compiled || [];
    }

    apply(compiler) {
        const { sources, Compilation, WebpackError } = compiler.webpack;
        compiler.hooks.thisCompilation.tap('NoticesPlugin', (compilation) => {
            compilation.hooks.processAssets.tap(
                { name: 'NoticesPlugin', stage: Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL },
                () => {
                    const compiled = this.compiled.map((folder) => path.join(folder, 'package.json'));
                    const folders = NoticesPlugin.packagesOf([...NoticesPlugin.filesOf(compilation), ...compiled]);
                    for (const file of [...folders].map((folder) => path.join(folder, 'package.json')).concat(this.notices)) {
                        compilation.fileDependencies.add(file);
                    }

                    const result = NoticesPlugin.write(folders, this.notices, this.allowed);
                    for (const message of result.errors) {
                        compilation.errors.push(new WebpackError('NoticesPlugin: ' + message));
                    }
                    compilation.emitAsset(this.filename, new sources.RawSource(result.text));
                }
            );
        });
    }

    /**
     * The files whose code the chunks of a compilation hold. A module webpack made of several
     * (scope hoisting) names the ones it holds; a stylesheet names the file behind its loaders.
     *
     * @param {{chunks: Iterable<object>, chunkGraph: {getChunkModulesIterable: function(object): Iterable<object>}}} compilation
     * @return {string[]}
     */
    static filesOf(compilation) {
        const files = new Set();
        for (const chunk of compilation.chunks) {
            for (const module of compilation.chunkGraph.getChunkModulesIterable(chunk)) {
                for (const inner of module.modules || [module]) {
                    const file = typeof inner.nameForCondition === 'function' ? inner.nameForCondition() : null;
                    if (file) {
                        files.add(file);
                    }
                }
            }
        }
        return [...files];
    }

    /**
     * The folders of the packages some files belong to: what follows the last node_modules of
     * a path, with its scope. A file of our own belongs to none.
     *
     * @param {string[]} files
     * @return {string[]} sorted by the name of the package
     */
    static packagesOf(files) {
        const folders = new Set();
        for (const file of files) {
            const match = file.replace(/\\/g, '/').match(/^(.*\/node_modules\/(?:@[^/]+\/)?[^/]+)\//);
            if (match) {
                folders.add(match[1]);
            }
        }
        const name = (folder) => folder.replace(/^.*\/node_modules\//, '');
        return [...folders].sort((a, b) => (name(a) < name(b) ? -1 : name(a) > name(b) ? 1 : 0));
    }

    /**
     * What a package says about itself: name, version, licence, and the text of its licence
     * file - null when it ships none.
     *
     * @param {string} folder
     * @return {{name: string, version: string, license: string, text: ?string}}
     */
    static describe(folder) {
        const manifest = JSON.parse(fs.readFileSync(path.join(folder, 'package.json'), 'utf8'));
        const file = fs.readdirSync(folder).sort().find((name) => /^(licen[cs]e|copying)(\.|-|$)/i.test(name));

        return {
            name: manifest.name,
            version: manifest.version,
            license: typeof manifest.license === 'string' ? manifest.license : '',
            text: file ? fs.readFileSync(path.join(folder, file), 'utf8').replace(/\r\n/g, '\n').trim() : null,
        };
    }

    /**
     * The text of the file, and what stands against writing it.
     *
     * @param {string[]} folders the folders of the packages
     * @param {string[]} notices files with notices written by hand
     * @param {string[]} allowed the licences a package may say
     * @return {{text: string, errors: string[]}}
     */
    static write(folders, notices, allowed) {
        const parts = [NoticesPlugin.HEAD];
        const errors = [];

        for (const folder of folders) {
            const entry = NoticesPlugin.describe(folder);
            if (!allowed.includes(entry.license)) {
                errors.push(entry.name + ' is in a bundle and says its licence is "' + entry.license + '", which is none of '
                    + allowed.join(', ') + '. Check that it goes together with the GPL before it joins that list (webpack.notices.js).');
                continue;
            }
            if (entry.text === null) {
                errors.push(entry.name + ' is in a bundle and ships no licence text. Its licence asks for the text in every copy: '
                    + 'add it to a notice written by hand and name the package there.');
                continue;
            }
            const title = entry.name + ' ' + entry.version + ' (' + entry.license + ')';
            parts.push(title + '\n' + '-'.repeat(title.length) + '\n\n' + entry.text + '\n');
        }

        for (const file of notices) {
            parts.push(fs.readFileSync(file, 'utf8').replace(/\r\n/g, '\n').trim() + '\n');
        }

        return { text: parts.join('\n'), errors };
    }
}

/** Licences which go together with the GPL, version 2 or later, of Event Gallery. */
NoticesPlugin.ALLOWED = ['MIT', 'ISC', 'BSD-2-Clause', 'BSD-3-Clause', '0BSD'];

NoticesPlugin.HEAD = 'Event Gallery - notices of third parties\n'
    + '========================================\n\n'
    + 'The scripts and stylesheets of Event Gallery hold code of the packages below, and its\n'
    + 'icons draw from the icon sets named at the end. Each is used under its licence, which\n'
    + 'follows its name. Event Gallery itself is licensed under the GNU General Public License,\n'
    + 'version 2 or later.\n';

module.exports = NoticesPlugin;
