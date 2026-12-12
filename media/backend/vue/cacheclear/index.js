import { mountWhenPresent } from '../../js/lazyMount.js';

// the cache clearing; the app is a chunk of its own
mountWhenPresent('#cacheclear', () => import(/* webpackChunkName: "backend-cacheclear" */ './mount.js'));
