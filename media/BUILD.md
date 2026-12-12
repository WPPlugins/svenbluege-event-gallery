# Build the scripts and styles of Event Gallery

The folder `dist/` holds the minified scripts and stylesheets which the plugin loads. This folder
holds their sources and the configuration to build them again.

You need Node.js (a version of the range in `engines` of `package.json`) and npm.

    cd wp-content/plugins/svenbluege-event-gallery/media
    npm install
    npm run build:wordpress

The build writes `dist/` again. `webpack.config.wordpress.js` names the four bundles of the plugin:
the gallery (`eventgallery.js` and `eventgallery.css`), the cart page, the change page of the
checkout and the screens in the dashboard (`backend-wordpress.js` and `backend-wordpress.css`).

The stylesheet of the dashboard from this build is larger than the shipped one. The shipped
build cuts it to the classes the screens print. That step reads the PHP of the plugin, which is
not in this folder.

The licences of the packages which the bundles hold are in `dist/THIRD-PARTY-NOTICES.txt`.
