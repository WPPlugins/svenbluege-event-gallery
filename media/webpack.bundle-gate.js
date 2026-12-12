/**
 * The gate of the bundles: the build fails when the script or the stylesheet a page loads first
 * grows past its budget, or when a bundle of the WordPress plugin reaches a chunk outside the folders the plugin
 * takes (source/documentation_internal/architecture/frontend.md, "Bundles").
 *
 * The budget is the size of the initial script of an entry: its file and the chunks it loads
 * with it, minified, without the source maps and the stylesheets. A chunk the bundle loads on
 * demand (import()) does not count. The budget of the stylesheet is the size of the stylesheet of
 * an entry the same way: after the cut of the dashboard sheet (webpack.backend-sheet.js) and the
 * minifier, without the stylesheets of the Vue apps, which come with their chunk. The budgets are
 * a little above what the build writes: a change which adds a few kilobytes passes, a library
 * which comes into a bundle stops the build and asks whether it belongs into a chunk.
 *
 * The WordPress plugin takes two folders of chunks (build-manifest.json of the plugin), and no
 * other chunk of the backend of Joomla:
 *
 * - chunks/frontend/: a chunk whose name starts with "frontend-" (the webpackChunkName of its
 *   import()), which the bundles of the frontend load;
 * - chunks/backend-wordpress/: every other chunk which the bundle of the screens of the plugin
 *   reaches - the Vue apps of its tools, Vue, a split chunk webpack made. The backend of Joomla
 *   loads these chunks from there as well: one chunk, one file.
 *
 * Every other chunk goes into chunks/backend/. Which folder a chunk takes follows from the graph
 * of the chunks when its file is named, so a chunk the bundle of the plugin needs cannot land
 * in the folder the plugin leaves out; the check below holds the bundles of the plugin to their
 * folders all the same.
 */
class BundleGatePlugin {
    /**
     * @param {{budgets?: Object<string, number>, cssBudgets?: Object<string, number>, frontend?: string[], folders?: Object<string, string[]>}} options
     *        budgets: the bytes of initial script per entry; cssBudgets: the bytes of stylesheet per entry; frontend: the entries the WordPress
     *        plugin ships; folders: the folders of chunks an entry may reach, where not chunks/frontend/
     */
    constructor(options = {}) {
        this.budgets = options.budgets || BundleGatePlugin.BUDGETS;
        this.cssBudgets = options.cssBudgets || BundleGatePlugin.CSS_BUDGETS;
        this.frontend = options.frontend || BundleGatePlugin.FRONTEND;
        this.folders = options.folders || BundleGatePlugin.FOLDERS;
    }

    apply(compiler) {
        const { Compilation, WebpackError } = compiler.webpack;
        compiler.hooks.thisCompilation.tap('BundleGatePlugin', (compilation) => {
            compilation.hooks.processAssets.tap(
                // after the minimizers: the sizes of the files as they are shipped
                { name: 'BundleGatePlugin', stage: Compilation.PROCESS_ASSETS_STAGE_REPORT },
                () => {
                    const errors = BundleGatePlugin.check(
                        BundleGatePlugin.initialSizes(compilation),
                        this.budgets,
                        BundleGatePlugin.chunkFilesOf(compilation, this.frontend),
                        this.folders,
                        BundleGatePlugin.initialSizes(compilation, 'css'),
                        this.cssBudgets
                    );
                    for (const message of errors) {
                        compilation.errors.push(new WebpackError('BundleGatePlugin: ' + message));
                    }
                }
            );
        });
    }

    /**
     * Where a chunk is written: the chunks of the frontend and those of the bundle of the screens
     * of the WordPress plugin into folders of their own.
     *
     * @param {string} extension "js" or "css"
     * @return {function({chunk: Object}): string} the chunkFilename of webpack
     */
    static chunkFilename(extension) {
        return (pathData) => 'chunks/' + BundleGatePlugin.folderOf(pathData.chunk)
            + '/[name].[contenthash].' + extension;
    }

    /**
     * @param {?{name?: ?string, groupsIterable?: Iterable<Object>}} chunk a chunk of webpack
     * @return {string} "frontend", "backend-wordpress" or "backend"
     */
    static folderOf(chunk) {
        const name = chunk ? chunk.name : null;
        if (typeof name === 'string' && name.startsWith('frontend-')) {
            return 'frontend';
        }
        return BundleGatePlugin.entriesOf(chunk).has(BundleGatePlugin.WORDPRESS_BACKEND) ? BundleGatePlugin.WORDPRESS_BACKEND : 'backend';
    }

    /**
     * The entries which reach a chunk: the entry points above the groups which hold it.
     *
     * @param {?{groupsIterable?: Iterable<{isInitial?: function(): boolean, name?: ?string, parentsIterable?: Iterable<Object>}>}} chunk
     * @return {Set<string>}
     */
    static entriesOf(chunk) {
        const entries = new Set();
        const seen = new Set();
        const visit = (group) => {
            if (!group || seen.has(group)) {
                return;
            }
            seen.add(group);
            if (typeof group.isInitial === 'function' && group.isInitial() && typeof group.name === 'string') {
                entries.add(group.name);
            }
            for (const parent of group.parentsIterable || []) {
                visit(parent);
            }
        };
        for (const group of (chunk && chunk.groupsIterable) || []) {
            visit(group);
        }
        return entries;
    }

    /**
     * The bytes of initial script or stylesheet of every entry.
     *
     * @param {{entrypoints: Map<string, {getFiles: function(): string[]}>, getAsset: function(string): ?{source: {size: function(): number}}}} compilation
     * @param {string} extension "js" or "css"
     * @return {Object<string, number>}
     */
    static initialSizes(compilation, extension = 'js') {
        const sizes = {};
        for (const [name, entrypoint] of compilation.entrypoints) {
            sizes[name] = 0;
            for (const file of entrypoint.getFiles()) {
                const asset = file.endsWith('.' + extension) ? compilation.getAsset(file) : null;
                if (asset) {
                    sizes[name] += asset.source.size();
                }
            }
        }
        return sizes;
    }

    /**
     * The files of the chunks every entry of the frontend loads on demand.
     *
     * @param {{entrypoints: Map<string, {getEntrypointChunk: function(): {getAllAsyncChunks: function(): Iterable<{files: Iterable<string>}>}}>}} compilation
     * @param {string[]} frontend the entries of the frontend
     * @return {Object<string, string[]>} entry => files
     */
    static chunkFilesOf(compilation, frontend) {
        const files = {};
        for (const name of frontend) {
            const entrypoint = compilation.entrypoints.get(name);
            if (!entrypoint) {
                continue;
            }
            files[name] = [];
            for (const chunk of entrypoint.getEntrypointChunk().getAllAsyncChunks()) {
                files[name].push(...chunk.files);
            }
        }
        return files;
    }

    /**
     * What stands against the bundles.
     *
     * @param {Object<string, number>} sizes the bytes of initial script per entry
     * @param {Object<string, number>} budgets the budget per entry
     * @param {Object<string, string[]>} chunkFiles the files of the chunks of the entries of the plugin
     * @param {Object<string, string[]>} folders the folders an entry may reach, where not chunks/frontend/
     * @param {Object<string, number>} cssSizes the bytes of stylesheet per entry
     * @param {Object<string, number>} cssBudgets the stylesheet budget per entry
     * @return {string[]} one message per problem; none when the bundles pass
     */
    static check(sizes, budgets, chunkFiles = {}, folders = BundleGatePlugin.FOLDERS, cssSizes = {}, cssBudgets = {}) {
        const errors = [];
        const kb = (bytes) => (bytes / 1024).toFixed(1) + ' KB';

        for (const [kind, measured, limits] of [['script', sizes, budgets], ['stylesheet', cssSizes, cssBudgets]]) {
            for (const [name, size] of Object.entries(measured)) {
                if (!(name in limits)) {
                    errors.push('the entry ' + name + ' has no budget of ' + kind + '. Give it one in webpack.bundle-gate.js.');
                } else if (size > limits[name]) {
                    errors.push(name + ' loads ' + kb(size) + ' of ' + kind + ' on every page which loads it, more than its budget of '
                        + kb(limits[name]) + '. ' + (kind === 'script' ? 'Load what only some pages need as a chunk (import()), or raise the budget'
                            : 'Cut what only some pages need from the stylesheet, or raise the budget')
                        + ' in webpack.bundle-gate.js and say why in the commit.');
                }
            }
        }

        for (const [name, files] of Object.entries(chunkFiles)) {
            const allowed = folders[name] || ['chunks/frontend/'];
            for (const file of files) {
                if (!allowed.some((folder) => file.startsWith(folder)) && !/\.map$/.test(file)) {
                    errors.push(name + ' loads ' + file + ', which is outside the folders the WordPress plugin takes for it: '
                        + allowed.join(', ') + '. Name the chunk of its import() "frontend-..." (webpackChunkName).');
                }
            }
        }

        return errors;
    }
}

/**
 * The entries the WordPress plugin ships: the three of the frontend and the bundle of its screens
 * in the dashboard. Their chunks have to reach the plugin.
 */
BundleGatePlugin.FRONTEND = ['eventgallery', 'eventgallery-cart', 'eventgallery-checkout-change', 'backend-wordpress'];

/** The bundle of the screens of the WordPress plugin, and the name of the folder of its chunks. */
BundleGatePlugin.WORDPRESS_BACKEND = 'backend-wordpress';

/** The folders of chunks an entry of the plugin may reach, where not chunks/frontend/ alone. */
BundleGatePlugin.FOLDERS = {
    'backend-wordpress': ['chunks/frontend/', 'chunks/backend-wordpress/'],
};

/** The bytes of initial script per entry (see the head of this file). */
BundleGatePlugin.BUDGETS = {
    'eventgallery': 148 * 1024,
    'eventgallery-cart': 12 * 1024,
    'eventgallery-checkout-change': 8 * 1024,
    'backend': 92 * 1024,
    // the screens of the plugin: the host, the watermark preview, the disclosures, the counter of
    // the missing thumbnails of the overview and Copy for support of the system check (5-S13),
    // the runtime of webpack which loads the chunks of the apps of the tools (5-S19), the host of
    // the backend forms: Media Library, password, editor per language (5-S9), the mount of
    // the uploader with its chunk in the runtime (5-S18, 1.3 KB), and EventList.js with the batch
    // dialog of the host for the event list (5-S15); all together: 19.4 KB. The event form (5-S16):
    // the tabs of the host and the mount of the chunk of the form, whose scripts (the texts per
    // language, the source) only its screen loads. The format page (6-S5): the mounts of the
    // quantity price editor and of the chunk of the page, 21.9 KB before, 22.3 KB after. The form
    // of an email template (6-S15): the code editor of the host (editorValue(), the save before a
    // post) and the mount of the chunk of the preview, 23.4 KB after. The handle of the event list: the mount
    // of the chunk of the drag script and the post of the new position, 24.6 KB after. The copy
    // button without the Clipboard API (a site on http), 25.3 KB after
    'backend-wordpress': 26 * 1024,
    'editor-button': 20 * 1024,
    // the three scripts of the S3 account screens (7-S5), no chunk: 6.2 KB, the file of the entry and the runtime of webpack
    'backend-wordpress-s3accounts': 7 * 1024,
    // the connection check and the dialog of the Flickr albums (#2715), no chunk
    'backend-wordpress-flickr': 16 * 1024,
    // the design editor with Vue, no chunk: 87.7 KB, only the page Design of the paid plugin loads it
    'backend-wordpress-design': 92 * 1024,
};

/**
 * The bytes of stylesheet per entry (see the head of this file). 0: the entry writes none.
 * The sheet of the frontend: 87.3 KB, of the backend: 69.7 KB, of the screens of the WordPress plugin
 * (cut to the classes of the plugin): 156.7 KB with the rules of the design editor of the paid plugin, each a few kilobytes of room above.
 */
BundleGatePlugin.CSS_BUDGETS = {
    'eventgallery': 92 * 1024,
    'eventgallery-cart': 0,
    'eventgallery-checkout-change': 0,
    'backend': 74 * 1024,
    'backend-wordpress': 161 * 1024,
    'editor-button': 0,
    'backend-wordpress-s3accounts': 0,
    'backend-wordpress-flickr': 0,
    'backend-wordpress-design': 0,
};

module.exports = BundleGatePlugin;
