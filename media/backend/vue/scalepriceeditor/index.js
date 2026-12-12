import { mountWhenPresent } from '../../js/lazyMount.js';

// the quantity price editor of every `.scale-price-editor` of the page; the app is a chunk of its own
mountWhenPresent('.scale-price-editor', () => import(/* webpackChunkName: "backend-scalepriceeditor" */ './mount.js'));
