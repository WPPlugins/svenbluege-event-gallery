import { showOn } from './WordPressBackendHost.js';

/**
 * The rows of the subforms in the dashboard of WordPress (the rules and the codes of a promotion), a
 * chunk of the bundle of the screens which only a screen with a subform loads
 * (architecture/form-engine.md, "subform"; architecture/wordpress-backend-view.md, "What a page
 * loads").
 */

/** The attributes of a row of a subform which carry the name of its group (`codesX`). */
const ROW_ATTRIBUTES = ['name', 'id', 'for', 'aria-describedby', 'data-group', 'data-showon'];

/**
 * The rows of a subform (joomla-field-subform, the layout repeatable of Joomla): the add button of
 * the header appends a row at the end, the add button of a row inserts one after that row, each a
 * copy of the template with the next number of the field (`codesX` becomes `codes3`) and its
 * showon wired; the remove button takes its row. `minimum` and `maximum` hold, as Joomla's web
 * component holds them.
 *
 * @param {Element[]} elements the joomla-field-subform elements of the page
 */
export function subforms(elements) {
    elements.forEach((subform) => {
        const template = Array.from(subform.children).find((child) => child.matches('template.subform-repeatable-template-section'));
        if (!template) {
            return;
        }
        const minimum = parseInt(subform.getAttribute('minimum') || '0', 10) || 0;
        const maximum = parseInt(subform.getAttribute('maximum') || '1000', 10) || 1000;
        const rows = () => Array.from(subform.children).filter((child) => child.matches('.subform-repeatable-group'));
        const newRow = () => {
            const row = template.content.firstElementChild.cloneNode(true);
            const base = row.getAttribute('data-base-name') || '';
            const numbers = rows()
                .map((current) => parseInt((current.getAttribute('data-group') || '').slice(base.length), 10))
                .filter((number) => !Number.isNaN(number));
            const next = String(numbers.length ? Math.max(...numbers) + 1 : 0);
            [row, ...row.querySelectorAll('*')].forEach((element) => {
                ROW_ATTRIBUTES.forEach((attribute) => {
                    const value = element.getAttribute(attribute);
                    if (value !== null) {
                        element.setAttribute(attribute, value.split(base + 'X').join(base + next));
                    }
                });
            });

            return row;
        };

        subform.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (!button || button.closest('joomla-field-subform') !== subform) {
                return;
            }
            const row = button.closest('.subform-repeatable-group');
            if (button.classList.contains('group-add')) {
                event.preventDefault();
                if (rows().length >= maximum) {
                    return;
                }
                const added = newRow();
                if (row) {
                    row.after(added);
                } else {
                    template.before(added);
                }
                showOn(added);
            } else if (button.classList.contains('group-remove') && row) {
                event.preventDefault();
                if (rows().length > minimum) {
                    row.remove();
                }
            }
        });
    });
}

/**
 * Starts the rows of the subforms of the page.
 *
 * @param {Element[]} elements the joomla-field-subform elements
 * @returns {Element[]}
 */
export function mount(elements) {
    subforms(elements);

    return elements;
}
