/**
 * Drag and drop of the rows of a backend list by a handle - the image list (FileList.js,
 * files.moveto) and the event list (EventList.js, events.moveto) share it. The handle starts
 * the drag; the row follows the pointer over the other rows of the page; a drop at another
 * place names the new position: the position of the first row of the page plus the index, so a
 * page behind the first keeps its numbers. A row dropped outside the list goes back where it
 * was. Only the handle drags: a dragged thumbnail or link stays the browser's. The arrows next
 * to the handle are the keyboard's way.
 *
 * See documentation_internal/concepts/image-screens.md, "Ordering".
 */
export default class RowDrag {

    /**
     * @param {HTMLElement|null} tbody the body of the list
     * @param {{row: string, handle: string, dragging: string, onStart?: function(HTMLElement): void, onDrop: function(HTMLElement, number): void}} options
     *        row: the selector of a row (with data-eg-position); handle: the selector of its
     *        handle; dragging: the class of the row while it is dragged; onStart: called with the
     *        row before a drag; onDrop: called with the row and its new position
     */
    static init(tbody, options) {
        if (!tbody || !tbody.querySelector(options.handle)) {
            return;
        }
        const rows = () => Array.from(tbody.querySelectorAll(options.row));
        const state = {row: null, index: -1, start: 1, dropped: false};
        const end = () => {
            if (state.row) {
                state.row.classList.remove(options.dragging);
            }
            state.row = null;
        };

        tbody.addEventListener('dragstart', event => {
            const handle = event.target && event.target.closest ? event.target.closest(options.handle) : null;
            if (!handle) {
                return;
            }
            const row = handle.closest('tr');
            if (options.onStart) {
                options.onStart(row);
            }
            const all = rows();
            state.row = row;
            state.index = all.indexOf(row);
            state.start = Math.min(...all.map(other => parseInt(other.getAttribute('data-eg-position'), 10) || 1));
            state.dropped = false;

            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.id || '');
                if (typeof event.dataTransfer.setDragImage === 'function') {
                    event.dataTransfer.setDragImage(row, 16, 16);
                }
            }
            row.classList.add(options.dragging);
        });

        tbody.addEventListener('dragover', event => {
            if (!state.row) {
                return;
            }
            const over = event.target && event.target.closest ? event.target.closest(options.row) : null;
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            if (!over || over === state.row) {
                return;
            }
            const box = over.getBoundingClientRect();
            if (event.clientY < box.top + box.height / 2) {
                over.before(state.row);
            } else {
                over.after(state.row);
            }
        });

        tbody.addEventListener('drop', event => {
            if (!state.row) {
                return;
            }
            event.preventDefault();
            state.dropped = true;
            const index = rows().indexOf(state.row);
            const row = state.row;
            end();
            if (index !== state.index) {
                options.onDrop(row, state.start + index);
            }
        });

        tbody.addEventListener('dragend', () => {
            if (!state.row) {
                return;
            }
            if (!state.dropped) {
                // dropped outside the list: the row goes back where it was
                const others = rows().filter(other => other !== state.row);
                if (state.index >= others.length) {
                    tbody.appendChild(state.row);
                } else {
                    others[state.index].before(state.row);
                }
            }
            end();
        });
    }
}
