import { createApp } from 'vue';
import Thumbnailcreator from './Thumbnailcreator.vue';

/**
 * The chunk of the thumbnail creator (index.js loads it on a page with #thumbnailcreator).
 *
 * @param {Element[]} nodes the #thumbnailcreator of the page
 */
export function mount(nodes) {
    const rootElement = nodes[0];
    createApp(Thumbnailcreator, {
        loadFoldersUrl: rootElement.getAttribute('data-load-folders-url'),
        fileSyncUrl: rootElement.getAttribute('data-file-sync-url'),
        folderSyncUrl: rootElement.getAttribute('data-folder-sync-url'),
        csrfToken: rootElement.getAttribute('data-csrf-token'),
        // the header the token travels in; an older template names none
        tokenHeader: rootElement.getAttribute('data-token-header') || '',
        fileBatchSize: parseInt(rootElement.getAttribute('data-file-batch-size')),
        maxParallelRequests: parseInt(rootElement.getAttribute('data-max-parallel-requests')),
        i18n: JSON.parse(rootElement.getAttribute('data-i18n')),
    }).mount(rootElement);
}
