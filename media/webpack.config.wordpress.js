/**
 * The bundles of the WordPress plugin alone: the three of the frontend and the one of the screens
 * in the dashboard (BundleGatePlugin.FRONTEND), with their chunks. The zip of the plugin carries
 * this file, the sources of these bundles and the configuration they are built with; there
 * `npm install`, then `npm run build:wordpress`, writes dist/ anew (media/BUILD.md of the plugin).
 *
 * It is webpack.config.prod.js with fewer entries, and without the cut of the stylesheet of the
 * dashboard (webpack.backend-sheet.js): the cut reads the PHP of the plugin and its build manifest,
 * which are outside the media folder. So a build from the zip writes that stylesheet with the whole
 * of Bootstrap below the wrapper of a screen. So its gate holds that sheet to no budget; every
 * other budget stays. The package build uses webpack.config.prod.js
 * (source/documentation_internal/architecture/wordpress-plugin.md, "The sources of the bundles").
 */
const base = require('./webpack.config.prod.js');
const BundleGatePlugin = require('./webpack.bundle-gate');
const BackendSheetPlugin = require('./webpack.backend-sheet');

module.exports = {
    ...base,
    entry: Object.fromEntries(BundleGatePlugin.FRONTEND.map((name) => [name, base.entry[name]])),
    plugins: base.plugins
        .filter((plugin) => !(plugin instanceof BackendSheetPlugin) && !(plugin instanceof BundleGatePlugin))
        // the uncut sheet of the dashboard is far above the budget of the cut one
        .concat(new BundleGatePlugin({ cssBudgets: { ...BundleGatePlugin.CSS_BUDGETS, 'backend-wordpress': Infinity } })),
};
