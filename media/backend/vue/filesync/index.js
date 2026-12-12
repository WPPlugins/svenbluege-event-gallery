import { mountWhenPresent } from '../../js/lazyMount.js';

// the folder sync; the app is a chunk of its own
mountWhenPresent('#filesync', () => import(/* webpackChunkName: "backend-filesync" */ './mount.js'));
