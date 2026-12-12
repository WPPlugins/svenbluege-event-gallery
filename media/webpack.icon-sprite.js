const fs = require('fs');
const path = require('path');

/**
 * Builds the icon sprite of the frontend: every SVG of frontend/icons becomes a <symbol>
 * with the id eg-<file name> in dist/icons.svg, which the templates ($this->icon()) and the
 * scripts (common/js/icon.js) reference with <use href="…/icons.svg#eg-cart">.
 *
 * A webpack plugin of thirty lines instead of a loader dependency: the glyphs are hand-written
 * 24 px strokes (the four brand marks of the share dialog keep the viewBox of their source),
 * and nothing of them needs processing beyond the concatenation. The plugin emits the sprite as
 * an asset of the compilation, so a build and the watch mode write it like the bundles.
 */
class IconSpritePlugin {
    constructor(options) {
        this.source = options.source;
        this.filename = options.filename || 'icons.svg';
    }

    apply(compiler) {
        const { sources, Compilation } = compiler.webpack;
        compiler.hooks.thisCompilation.tap('IconSpritePlugin', (compilation) => {
            compilation.hooks.processAssets.tap(
                { name: 'IconSpritePlugin', stage: Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL },
                () => {
                    compilation.fileDependencies.add(this.source);
                    const symbols = fs.readdirSync(this.source)
                        .filter((file) => file.endsWith('.svg'))
                        .sort()
                        .map((file) => {
                            compilation.fileDependencies.add(path.join(this.source, file));
                            return IconSpritePlugin.symbolOf(path.basename(file, '.svg'), fs.readFileSync(path.join(this.source, file), 'utf8'));
                        });
                    const sprite = '<svg xmlns="http://www.w3.org/2000/svg">' + symbols.join('') + '</svg>';
                    compilation.emitAsset(this.filename, new sources.RawSource(sprite));
                }
            );
        });
    }

    /**
     * The <svg> of a glyph as a <symbol>: the viewBox and the presentation attributes of the
     * root stay, the xmlns goes, the name becomes the id.
     */
    static symbolOf(name, svg) {
        const match = svg.match(/<svg([^>]*)>([\s\S]*)<\/svg>/);
        if (!match) {
            throw new Error('frontend/icons/' + name + '.svg is not an SVG document');
        }
        const attributes = match[1].replace(/\s*xmlns="[^"]*"/, '').trim();
        return '<symbol id="eg-' + name + '" ' + attributes + '>' + match[2].trim() + '</symbol>';
    }
}

module.exports = IconSpritePlugin;
