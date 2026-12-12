/**
 * The pictures of the layouts (Form\LayoutPreviewField) as the control of the layout select which
 * their list names:
 *
 *   <ul data-eg-layoutpreview="event_layout"><li><button data-value="_:tiles">...</button></li></ul>
 *
 * A click on a picture selects its layout in the select, the picture of the selected layout is
 * pressed, and the select is hidden. A value of the select without a picture (Use Global of a menu
 * item, the override of a template) gets a button with its text, a picture without a value of the
 * select goes, so the buttons are the choices of the select, in its order.
 */
export default class LayoutPicker {

    /**
     * @param {Document|HTMLElement} root
     */
    static init(root = document) {
        root.querySelectorAll('ul[data-eg-layoutpreview]').forEach(list => LayoutPicker.attach(list));
    }

    /**
     * @param {HTMLElement} list
     * @returns {boolean} whether the pictures became the control of a select
     */
    static attach(list) {
        const scope = list.closest('form') || document;
        const name = list.getAttribute('data-eg-layoutpreview');
        const select = Array.from(scope.querySelectorAll('select'))
            .find(element => element.name === name || element.name.endsWith('[' + name + ']'));
        // a hidden select has its pictures already: init() may run twice on WordPress
        if (!select || select.multiple || select.hidden) {
            return false;
        }

        const pictures = new Map(Array.from(list.querySelectorAll('button[data-value]'), button => [button.getAttribute('data-value'), button.parentElement]));
        list.replaceChildren(...Array.from(select.options, option => pictures.get(option.value) || LayoutPicker.textItem(option)));

        const holder = list.closest('.control-group');
        select.after(list);
        if (holder && !holder.contains(select)) {
            holder.hidden = true;
        }
        select.hidden = true;
        const label = select.id ? scope.querySelector('label[for="' + select.id + '"]') : null;
        if (label) {
            label.id = label.id || select.id + '-lbl';
            list.setAttribute('role', 'group');
            list.setAttribute('aria-labelledby', label.id);
        }

        const show = () => list.querySelectorAll('button[data-value]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.getAttribute('data-value') === select.value));
        });
        list.addEventListener('click', event => {
            const button = event.target.closest('button[data-value]');
            if (button && select.value !== button.getAttribute('data-value')) {
                select.value = button.getAttribute('data-value');
                select.dispatchEvent(new Event('change', {bubbles: true}));
            }
        });
        select.addEventListener('change', show);
        show();

        return true;
    }

    /** a choice of the select without a picture: a button with its text */
    static textItem(option) {
        const item = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'eg-layoutpreview__item eg-layoutpreview__item--text';
        button.setAttribute('data-value', option.value);
        const title = document.createElement('strong');
        title.className = 'eg-layoutpreview__title';
        title.textContent = option.textContent;
        button.append(title);
        item.append(button);
        return item;
    }
}

document.addEventListener('DOMContentLoaded', () => LayoutPicker.init());
