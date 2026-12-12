import { mountWhenPresent } from '../../js/lazyMount.js';

// the upload screen of both clients (concepts/upload-screen.md); the app is a chunk of its own
mountWhenPresent('#uploader', () => import(/* webpackChunkName: "backend-uploader" */ './mount.js'));
