import { createApp } from 'vue';
import Filesync from './Filesync.vue';

/**
 * The chunk of the folder sync (index.js loads it on a page with #filesync).
 *
 * @param {Element[]} nodes the #filesync of the page
 */
export function mount(nodes) {
    const rootElement = nodes[0];
    createApp(Filesync, {
        loadFoldersUrl: rootElement.getAttribute('data-load-folders-url'),
        fileSyncUrl: rootElement.getAttribute('data-file-sync-url'),
        folderSyncUrl: rootElement.getAttribute('data-folder-sync-url'),
        csrfToken: rootElement.getAttribute('data-csrf-token'),
        // the header the token travels in; an older template names none
        tokenHeader: rootElement.getAttribute('data-token-header') || '',
        fileBatchSize: parseInt(rootElement.getAttribute('data-file-batch-size')),
        maxParallelRequests: parseInt(rootElement.getAttribute('data-max-parallel-requests')),
        // one JSON attribute instead of one attribute per string,
        // the way the uploader does it; BatchrunHelper builds it
        i18n: JSON.parse(rootElement.getAttribute('data-i18n')),
    }).mount(rootElement);
}
