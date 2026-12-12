/**
 * Cuts a list of items into batches of at most max_items_per_batch.
 *
 * Nothing in, nothing out: an empty list produces no batch at all. It used to
 * produce one empty batch, which both callers had to work around - a batch is a
 * request, and a request with no items in it is a request for nothing.
 *
 * @param items                array of items
 * @param max_items_per_batch  how many items one batch may hold; anything below
 *                             one is treated as one, because a batch size of zero
 *                             cannot describe any grouping
 * @return array[]             the batches
 */
export function createBatches(items, max_items_per_batch) {

    let batches = [],
        currentBatch = [],
        size = Math.max(1, parseInt(max_items_per_batch, 10) || 1),
        i;

    if (!items || items.length === 0) {
        return batches;
    }

    for(i = 0; i < items.length; i++) {
        if (currentBatch.length === size) {
            batches.push(currentBatch);
            currentBatch = [];
        }

        currentBatch.push(items[i]);
    }

    batches.push(currentBatch);

    return batches;
}
