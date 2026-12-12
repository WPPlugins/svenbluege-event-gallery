import { createApp } from 'vue';
import Uploader from './Uploader.vue';
import { propsFrom } from './uploaderProps';

/**
 * The chunk of the uploader (index.js loads it on a page with #uploader). The stylesheet of the
 * screen (upload.css) comes with eventgallery-backend.js, like the one of the batch panel.
 *
 * @param {Element[]} nodes the #uploader of the page
 */
export function mount(nodes) {
    createApp(Uploader, propsFrom(nodes[0])).mount(nodes[0]);
}
