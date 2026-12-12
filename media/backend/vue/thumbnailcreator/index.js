import { mountWhenPresent } from '../../js/lazyMount.js';

// the thumbnail creator; the app is a chunk of its own
mountWhenPresent('#thumbnailcreator', () => import(/* webpackChunkName: "backend-thumbnailcreator" */ './mount.js'));
