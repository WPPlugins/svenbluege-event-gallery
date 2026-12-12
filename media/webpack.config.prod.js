const path = require('path');
const MiniCssExtractPlugin = require("mini-css-extract-plugin");
const { VueLoaderPlugin } = require('vue-loader');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
const TerserPlugin = require("terser-webpack-plugin");
const webpack = require('webpack');
const BundleAnalyzerPlugin = require('webpack-bundle-analyzer').BundleAnalyzerPlugin;
const ESLintPlugin = require('eslint-webpack-plugin');
const IconSpritePlugin = require('./webpack.icon-sprite');
const NoticesPlugin = require('./webpack.notices');
const BundleGatePlugin = require('./webpack.bundle-gate');
const BackendSheetPlugin = require('./webpack.backend-sheet');

module.exports = {
    mode: "production",
    target: 'browserslist',
    entry: {
            'eventgallery': './eventgallery.js',
            'eventgallery-checkout-change': './eventgallery-checkout-change.js',
            'eventgallery-cart': './eventgallery-cart.js',
            'backend': './eventgallery-backend.js',
            // the screens of the WordPress plugin in the dashboard, with their stylesheet (Admin\Screens)
            'backend-wordpress': './eventgallery-backend-wordpress.js',
            // the action of the editor buttons in the page of an editor (EditorButtonHelper)
            'editor-button': './eventgallery-editor-button.js',
            // the scripts of the S3 account screens: only the paid WordPress plugin ships it (Admin\S3AccountScreens)
            'backend-wordpress-s3accounts': './platform/wordpress/s3Accounts.js',
            // the scripts of the Flickr account screens and of the album dialog of the event form: the paid plugin only (Admin\FlickrAccountScreens)
            'backend-wordpress-flickr': './platform/wordpress/flickr.js',
            // the design editor of the page Design: the paid plugin only (Admin\DesignScreens). It shares the modules and the
            // runtime of the bundle of the screens, which the page loads first: one backend host for both
            'backend-wordpress-design': { import: './platform/wordpress/design.js', dependOn: 'backend-wordpress' },
    },
    output: {
        path: path.resolve(__dirname, 'dist'),
        filename: "[name].js",
        // a chunk which an entry loads on demand (import()): the query of the bundle does not
        // reach it, so the hash of its content names every build anew; the chunks of the
        // frontend in a folder of their own, which the WordPress plugin takes (webpack.bundle-gate.js)
        chunkFilename: BundleGatePlugin.chunkFilename('js'),
        // the folder of the script which loads the chunk; common/js/chunks.js prefers the
        // folder of the icon sprite, which the page names
        publicPath: 'auto',
        // the source maps in a folder of their own, so that the folder of the frontend chunks
        // holds the scripts alone
        sourceMapFilename: 'maps/[file].map',
        // the chunks of an earlier build go: their names change with their content
        clean: true,
    },
    devtool:  'source-map',
    // the budgets of the bundles are BundleGatePlugin's, per entry
    performance: { hints: false },
    optimization: {
        splitChunks: {
            cacheGroups: {
                // Vue, which every app of the backend needs: one chunk with a name, loaded once
                vue: {
                    test: /[\\/]node_modules[\\/]@?vue[\\/]/,
                    name: 'backend-vue',
                    chunks: 'async',
                    priority: 10,
                },
            },
        },
        minimize: true,
        minimizer: [
            new TerserPlugin({
                terserOptions: {
                    format: {
                        comments: false,
                    },
                    compress: {
                        drop_console: false,
                    },
                },
                extractComments: false,
            }),
            new CssMinimizerPlugin(),
        ],
    },
    module: {
        rules: [
            {
                test: /\.vue$/,
                loader: 'vue-loader'
            },
            {
                test: /\.tsx?$/,
                use: {
                    loader: 'ts-loader',
                    options: {
                        configFile: path.resolve(__dirname, "", "tsconfig.json"),
                        // transpileOnly is a fix for: TS2578: Unused @ts-expect-error directive.
                        // https://github.com/TypeStrong/fork-ts-checker-webpack-plugin could be used for type checking instead.
                        transpileOnly: true
                    }
                },
                exclude: /node_modules/,
            },
            {
                test: /\.js$/,
                exclude: /(node_modules|bower_components)/,
                use: {
                    loader: 'babel-loader'
                }
            },
            {
                test: /\.less$/,
                use: [
                    {
                        loader: MiniCssExtractPlugin.loader, 
                        options: {publicPath: ''}
                    },
                    {
                        loader: "css-loader", 
                        options: { 
                            importLoaders: 2,
                            sourceMap: true
                        }
                    },
                    {
                        loader: "postcss-loader",
                        options: {
                            postcssOptions: {
                                plugins: [
                                    "autoprefixer",
                                ],
                            },
                        },
                    },
                    {
                        loader: "less-loader", 
                        options: { 
                            sourceMap: true
                        }
                    }
                ]
            },
            {
                // the stylesheet of the backend of WordPress: Bootstrap from its Sass sources, cut
                // to what the screens use (platform/wordpress/backend.scss)
                test: /\.scss$/,
                use: [
                    {
                        loader: MiniCssExtractPlugin.loader,
                        options: {publicPath: ''}
                    },
                    {
                        loader: "css-loader",
                        options: {
                            importLoaders: 2,
                            sourceMap: true
                        }
                    },
                    {
                        loader: "postcss-loader",
                        options: {
                            postcssOptions: {
                                plugins: [
                                    "autoprefixer",
                                ],
                            },
                        },
                    },
                    {
                        loader: "sass-loader",
                        options: {
                            sourceMap: true,
                            sassOptions: {
                                // Bootstrap 5.3 is written with @import and the global functions
                                // of Sass, which Dart Sass reports on every build
                                quietDeps: true,
                                silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
                            },
                        },
                    }
                ]
            },
            {
                // a stylesheet as text (import styles from './x.css?raw'), as Vite and Vitest read it:
                // the cards of the tags in TinyMCE put it into their shadow roots (editorCards.js)
                resourceQuery: /raw/,
                type: 'asset/source',
            },
            {
                test: /\.css$/,
                resourceQuery: { not: [/raw/] },
                use: [
                    {
                        loader: MiniCssExtractPlugin.loader, 
                        options: {publicPath: ''}
                    }, 
                    {
                        loader: "css-loader", 
                        options: { 
                            importLoaders: 2,
                            sourceMap: true
                        }
                    },
                    {
                        loader: "postcss-loader",
                        options: {
                            postcssOptions: {
                                plugins: [
                                    "autoprefixer",
                                ],
                            },
                        },
                    }
                ],
            },
            {
                test: /\.(png|svg|jpg|jpeg|gif)$/i,
                type: 'asset',
                parser: {
                    dataUrlCondition: {
                        maxSize: 8 * 1024 // 8kb
                    }
                }
            },
            {
                test: /\.(woff|woff2|eot|ttf|otf)$/i,
                type: 'asset/resource'
            }
        ]
    },
    resolveLoader: {
        modules: [
            "node_modules"
        ]
    },
    resolve: {
        modules: [
            "node_modules"
        ],
        extensions: [ '.tsx', '.ts', '.vue', '.js' ]
    },
    plugins: [
        new VueLoaderPlugin(),
        new MiniCssExtractPlugin({
            filename: "[name].css",
            // only the scoped styles of a Vue app of the backend come with its chunk; every
            // other stylesheet is part of the stylesheet of its bundle
            chunkFilename: BundleGatePlugin.chunkFilename('css'),
        }),
        new webpack.DefinePlugin({
            // Diese Flags sind wichtig für einen korrekten und optimierten Vue-Build
            __VUE_PROD_DEVTOOLS__: false,
            __VUE_OPTIONS_API__: true,
            __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false
        }),
        new BundleAnalyzerPlugin({"analyzerMode": "static"}),
        // the icon sprite of the frontend: frontend/icons/*.svg -> dist/icons.svg
        new IconSpritePlugin({ source: path.resolve(__dirname, 'frontend/icons') }),
        // whose code the bundles hold and whose drawings the sprite: dist/THIRD-PARTY-NOTICES.txt
        // Bootstrap is compiled from its Sass into the stylesheet of the backend of WordPress: no module of webpack is its
        new NoticesPlugin({
            notices: [path.resolve(__dirname, 'frontend/icons/NOTICE.txt')],
            compiled: [path.dirname(require.resolve('bootstrap/package.json'))],
        }),
        // the budget of the initial script of every entry, and the folder of the frontend chunks
        new BundleGatePlugin(),
        // the stylesheet of the backend of WordPress: cut to the classes the plugin prints, and the build
        // stops for a class without a rule (platform/wordpress/backend-sheet.json lists those which have none)
        new BackendSheetPlugin({
            asset: 'backend-wordpress.css',
            // the scripts of the bundle and of the account screens of the paid plugin: the one sheet styles all of them
            chunk: ['backend-wordpress', 'backend-wordpress-s3accounts', 'backend-wordpress-flickr', 'backend-wordpress-design'],
            // the paths of the plugin start at source/, in the working copy and in the copy the build makes
            sourceRoot: path.resolve(__dirname, '../../..'),
            // the templates of the free plugin and of the paid one, which adds the S3 screens
            manifest: [
                path.resolve(__dirname, '../../../wordpress/svenbluege-event-gallery/build-manifest.json'),
                path.resolve(__dirname, '../../../wordpress/eventgallery-extended/build-manifest.json'),
            ],
            php: [path.resolve(__dirname, '../../../wordpress/svenbluege-event-gallery/src/Admin')],
            forms: [path.resolve(__dirname, '../site/src/Library/Form')],
            lists: path.resolve(__dirname, 'platform/wordpress/backend-sheet.json'),
        }),
        new ESLintPlugin({
            extensions: ['js', 'ts', 'vue'],
            fix: true,
            emitWarning: true,
            failOnError: false,
            cache: true
        })

    ]
};
