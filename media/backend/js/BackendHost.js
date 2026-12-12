/**
 * What the platform of the backend gives a script of the core: the messages above the page, the
 * tasks of the toolbar and of a list, and the texts of its editors (architecture/component-backend.md,
 * "The backend host"). The entry of the platform's bundle hands in its adapter; a script asks
 * backendHost() when it needs one, never the platform itself.
 *
 * Without an adapter a message goes nowhere, no task arrives and no editor answers: a script of
 * the core still runs.
 *
 * An adapter has
 * - tell(messages, options): shows messages as the platform shows them after a save, messages
 *   being {success: [...], error: [...]}; with options.keepView the page does not move to them
 *   (the inline editor of a row: the row stays where the user edits);
 * - onTask(handler): hands every task of the toolbar to handler(task) first; a task for which
 *   it returns true is done, every other one goes on to the platform;
 * - submitTask(task, options): posts the form of the screen with the task, as a button of the
 *   toolbar does (a text button of the header card of the image list); with options.check false
 *   the form is posted as it is, without the check of its required fields (the reload of the
 *   provider of a method, whose name may still be empty);
 * - listItemTask(boxId, task): posts the form of the list with the task for one row - the check
 *   box with the id alone is checked -, as a button of a row does (the drop of a dragged image);
 * - editorValue(id): the text of the editor of the platform on the text area with the id, or
 *   null where no editor runs on it (the text area holds the text then).
 */
const NONE = {
    tell() {},
    onTask() {},
    submitTask() {},
    listItemTask() {},
    editorValue() {
        return null;
    },
};

let host = NONE;

/**
 * @param {{tell?: function(Object, {keepView?: boolean}=): void, onTask?: function(function(string): boolean): void, submitTask?: function(string, {check?: boolean}=): void, listItemTask?: function(string, string): void, editorValue?: function(string): (string|null)}} adapter
 */
export function useBackendHost(adapter) {
    host = { ...NONE, ...adapter };
}

export function backendHost() {
    return host;
}
