/**
 * The breakpoint editor of a list (Site\Library\Form\BreakpointEditorField): in the options of
 * the component, of a menu item and of a module.
 *
 * The field writes what the editor starts from into the page, the presets and the texts as the
 * JSON of an attribute (a script element would not pass the escaping of every platform):
 *
 *   <div class="eg-breakpoints" data-eg-breakpoint-editor data-eg-breakpoint-data='{"presets": {...}, "texts": {...}}'>
 *     <input type="hidden" name="jform[...]" value='{"breakpoints":[...]}'>
 *     <ul data-eg-breakpoint-plain>...the breakpoints as lines, the page without JavaScript...</ul>
 *   </div>
 *
 * The editor replaces the plain lines with the presets, one card per breakpoint (the kind of
 * screen, "From N px", a small picture of the columns, the column buttons, Remove) and Add
 * breakpoint, and writes the hidden input in the shape CSSRenderer reads, so the field posts what
 * it posted before.
 *
 * Every button names its breakpoint. The focus stays on the control which was used, also when a
 * changed width moves its card; a removal moves it to the next card, and every change is announced
 * in a polite live region. See documentation_internal/concepts/frontend-lists.md,
 * "The breakpoint editor".
 */

import { sprintf, plural } from './Sprintf.js';

/** the most columns the buttons offer */
export const MAX_COLUMNS = 12;

/** the widths Add breakpoint offers, the first one not taken yet */
const ADD_WIDTHS = [1, 576, 768, 992, 1200, 1400, 1600, 1920];

/**
 * The breakpoints of one list and what can be done to them. Pure: no DOM.
 */
export class BreakpointModel {

    /**
     * @param {Array<{width: *, itemsPerRow: *}>} breakpoints as they are stored
     */
    constructor(breakpoints) {
        this.nextKey = 1;
        /** @type {Array<{key: number, width: number, itemsPerRow: number}>} */
        this.items = [];
        (Array.isArray(breakpoints) ? breakpoints : []).forEach(item => {
            if (item && item.width !== undefined && item.itemsPerRow !== undefined) {
                this.items.push(this.item(item.width, item.itemsPerRow));
            }
        });
        this.sort();
    }

    item(width, itemsPerRow) {
        return {
            key: this.nextKey++,
            width: BreakpointModel.width(width) ?? 0,
            itemsPerRow: BreakpointModel.columns(itemsPerRow),
        };
    }

    /**
     * A width as a whole number of at least 0, or null when it is none.
     *
     * @param {*} value
     * @returns {number|null}
     */
    static width(value) {
        const text = String(value ?? '').trim();
        if (!/^\d+$/.test(text)) {
            return null;
        }
        return parseInt(text, 10);
    }

    static columns(value) {
        const number = parseInt(value, 10);
        return Math.min(MAX_COLUMNS, Math.max(1, isNaN(number) ? 1 : number));
    }

    sort() {
        // stable, so two breakpoints of one width keep their order and the later one still wins
        this.items.sort((a, b) => a.width - b.width);
    }

    find(key) {
        return this.items.find(item => item.key === Number(key)) || null;
    }

    /**
     * Adds the first usual width not taken yet with the columns usual for it.
     *
     * @returns {{key: number, width: number, itemsPerRow: number}}
     */
    add() {
        const taken = this.items.map(item => item.width);
        let width = ADD_WIDTHS.find(candidate => !taken.includes(candidate));
        if (width === undefined) {
            width = Math.max(...taken) + 300;
        }
        const added = this.item(width, BreakpointModel.usualColumns(width));
        this.items.push(added);
        this.sort();
        return added;
    }

    static usualColumns(width) {
        if (width < 576) {
            return 2;
        }
        if (width < 992) {
            return 3;
        }
        if (width < 1400) {
            return 4;
        }
        return 6;
    }

    remove(key) {
        const index = this.items.findIndex(item => item.key === Number(key));
        if (index < 0) {
            return null;
        }
        return this.items.splice(index, 1)[0];
    }

    /**
     * @returns {boolean} whether the width was taken; a value which is no width is refused
     */
    setWidth(key, value) {
        const item = this.find(key);
        const width = BreakpointModel.width(value);
        if (!item || width === null) {
            return false;
        }
        item.width = width;
        this.sort();
        return true;
    }

    step(key, by) {
        const item = this.find(key);
        if (item) {
            item.itemsPerRow = BreakpointModel.columns(item.itemsPerRow + by);
        }
        return item;
    }

    apply(breakpoints) {
        this.items = [];
        (breakpoints || []).forEach(item => this.items.push(this.item(item.width, item.itemsPerRow)));
        this.sort();
    }

    /**
     * Whether the breakpoints are those of a preset: same widths, same columns.
     */
    equals(breakpoints) {
        const other = (breakpoints || []).map(item => [Number(item.width), Number(item.itemsPerRow)])
            .sort((a, b) => a[0] - b[0]);
        return other.length === this.items.length
            && other.every(([width, columns], index) =>
                this.items[index].width === width && this.items[index].itemsPerRow === columns);
    }

    /**
     * The widths which more than one breakpoint starts at.
     *
     * @returns {number[]}
     */
    duplicateWidths() {
        const seen = new Set();
        const twice = new Set();
        this.items.forEach(item => (seen.has(item.width) ? twice : seen).add(item.width));
        return [...twice];
    }

    /**
     * The value of the field, in the shape CSSRenderer reads.
     */
    toJSON() {
        return {breakpoints: this.items.map(item => ({width: item.width, itemsPerRow: item.itemsPerRow}))};
    }
}

/**
 * The kind of screen a breakpoint starts on, by the breakpoints of Bootstrap.
 *
 * @param {number} width
 * @returns {'phone'|'tablet'|'desktop'|'wide'}
 */
export function deviceOf(width) {
    if (width < 576) {
        return 'phone';
    }
    if (width < 992) {
        return 'tablet';
    }
    if (width < 1400) {
        return 'desktop';
    }
    return 'wide';
}

const DEVICE_ICONS = {
    phone: 'M11 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zM5 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2zm3 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2',
    tablet: 'M12 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zM4 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2zm4 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2',
    desktop: 'M13.5 3a.5.5 0 0 1 .5.5V11H2V3.5a.5.5 0 0 1 .5-.5zm-11-1A1.5 1.5 0 0 0 1 3.5V12h14V3.5A1.5 1.5 0 0 0 13.5 2zM0 12.5h16a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 0 12.5',
    wide: 'M1.5 1A1.5 1.5 0 0 0 0 2.5v7A1.5 1.5 0 0 0 1.5 11H7v2.5H5.5a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1H9V11h5.5A1.5 1.5 0 0 0 16 9.5v-7A1.5 1.5 0 0 0 14.5 1zM1 2.5a.5.5 0 0 1 .5-.5h13a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5z',
};

const SVG = 'http://www.w3.org/2000/svg';

export default class BreakpointEditor {

    /**
     * Starts an editor on every field of the page which has none yet.
     */
    static init(root = document) {
        root.querySelectorAll('[data-eg-breakpoint-editor]').forEach(element => {
            if (!element.egBreakpointEditor) {
                element.egBreakpointEditor = new BreakpointEditor(element);
            }
        });
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector('input[type="hidden"]');
        const data = BreakpointEditor.readJson(element.getAttribute('data-eg-breakpoint-data'), {});
        this.texts = data.texts || {};
        this.presets = data.presets || {};
        this.id = this.input ? this.input.id : 'eg-breakpoints';
        this.model = new BreakpointModel(BreakpointEditor.readJson(this.input?.value, {}).breakpoints);

        element.querySelector('[data-eg-breakpoint-plain]')?.remove();
        this.build();
        this.render();
    }

    static readJson(text, fallback) {
        try {
            return JSON.parse(text || '') || fallback;
        } catch (e) {
            return fallback;
        }
    }

    t(key, ...args) {
        return sprintf(this.texts[key] ?? key, ...args);
    }

    columns(count) {
        return plural(this.texts, 'columns', count, count);
    }

    build() {
        const presetsLabel = this.id + '-presets';
        this.presetButtons = Object.keys(this.presets).map(name => el('button', {
            type: 'button',
            class: 'btn btn-sm btn-outline-secondary eg-breakpoints__preset',
            'data-eg-preset': name,
            'data-eg-focus': 'preset:' + name,
            'aria-pressed': 'false',
        }, [
            el('span', {class: 'icon-check', 'aria-hidden': 'true'}),
            this.t('preset_' + name),
        ]));
        this.presetBar = el('div', {class: 'eg-breakpoints__presets', role: 'group', 'aria-labelledby': presetsLabel}, [
            el('span', {class: 'eg-breakpoints__presets-label', id: presetsLabel}, this.t('presets')),
            ...this.presetButtons,
        ]);
        this.empty = el('p', {class: 'eg-form-hint eg-breakpoints__empty'}, this.t('empty'));
        this.cards = el('ul', {class: 'eg-breakpoints__cards', 'aria-label': this.t('list')});
        this.status = el('div', {class: 'eg-breakpoints__status'});
        this.addButton = el('button', {
            type: 'button',
            class: 'btn btn-sm btn-outline-secondary eg-breakpoints__add',
            'data-eg-action': 'add',
            'data-eg-focus': 'add',
        }, [el('span', {class: 'icon-plus', 'aria-hidden': 'true'}), this.t('add')]);
        this.live = el('div', {class: 'visually-hidden', role: 'status', 'aria-live': 'polite'});

        this.element.append(this.presetBar, this.empty, this.cards, this.status, this.addButton, this.live);

        this.element.addEventListener('click', event => this.onClick(event));
        this.element.addEventListener('change', event => this.onChange(event));
        this.element.addEventListener('keydown', event => {
            // Enter in the width would send the form of the options
            if (event.key === 'Enter' && event.target.matches('[data-eg-width]')) {
                event.preventDefault();
                this.onChange(event);
            }
        });
    }

    onClick(event) {
        const button = event.target.closest('button');
        if (!button || !this.element.contains(button) || button.getAttribute('aria-disabled') === 'true') {
            return;
        }
        const key = button.getAttribute('data-eg-key');
        const action = button.getAttribute('data-eg-action');
        const preset = button.getAttribute('data-eg-preset');

        if (preset !== null) {
            this.model.apply(this.presets[preset]);
            this.update('preset:' + preset, this.t('presetApplied', this.t('preset_' + preset)));
        } else if (action === 'add') {
            const added = this.model.add();
            this.update('width:' + added.key, this.t('added', added.width));
        } else if (action === 'remove') {
            const index = this.model.items.findIndex(item => item.key === Number(key));
            const removed = this.model.remove(key);
            if (removed) {
                const next = this.model.items[index] || this.model.items[index - 1];
                this.update(next ? 'remove:' + next.key : 'add', this.t('removed', removed.width));
            }
        } else if (action === 'more' || action === 'fewer') {
            const item = this.model.step(key, action === 'more' ? 1 : -1);
            if (item) {
                this.update(action + ':' + key, this.t('changed', item.width, this.columns(item.itemsPerRow)));
            }
        }
    }

    onChange(event) {
        const input = event.target.closest('[data-eg-width]');
        if (!input) {
            return;
        }
        const key = input.getAttribute('data-eg-key');
        const item = this.model.find(key);
        if (!item) {
            return;
        }
        if (BreakpointModel.width(input.value) === item.width) {
            return;
        }
        if (!this.model.setWidth(key, input.value)) {
            // a value which is no width: back to the width the breakpoint has
            input.value = String(item.width);
            this.announce(this.t('invalidWidth', item.width));
            return;
        }
        this.update('width:' + key, this.t('changed', item.width, this.columns(item.itemsPerRow)));
    }

    update(focusKey, message) {
        this.render();
        this.write();
        this.focus(focusKey);
        this.announce(message);
    }

    write() {
        if (!this.input) {
            return;
        }
        this.input.value = JSON.stringify(this.model.toJSON());
        this.input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    render() {
        this.presetButtons.forEach(button => {
            const pressed = this.model.equals(this.presets[button.getAttribute('data-eg-preset')]);
            button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
        });

        this.empty.hidden = this.model.items.length > 0;
        this.cards.hidden = this.model.items.length === 0;
        this.cards.replaceChildren(...this.model.items.map(item => this.card(item)));

        this.status.replaceChildren(...this.model.duplicateWidths().map(width =>
            el('p', {class: 'eg-form-status eg-form-status--warning'}, [
                el('span', {class: 'icon-exclamation-triangle', 'aria-hidden': 'true'}),
                el('span', {}, this.t('duplicate', width)),
            ])));
    }

    card(item) {
        const device = deviceOf(item.width);
        const widthId = this.id + '-width-' + item.key;
        const columnsId = this.id + '-columns-' + item.key;

        const picture = el('div', {class: 'eg-breakpoints__screen', 'aria-hidden': 'true'});
        picture.style.setProperty('--eg-bp-columns', String(item.itemsPerRow));
        for (let i = 0; i < item.itemsPerRow * 2; i++) {
            picture.append(el('span', {class: 'eg-breakpoints__tile'}));
        }

        return el('li', {class: 'eg-breakpoints__card eg-breakpoints__card--' + device, 'data-eg-key': String(item.key)}, [
            el('div', {class: 'eg-breakpoints__head'}, [
                el('span', {class: 'eg-breakpoints__device'}, [deviceIcon(device), this.t('device_' + device)]),
                iconButton('remove', item.key, 'icon-trash', this.t('remove', item.width)),
            ]),
            el('div', {class: 'eg-breakpoints__width'}, [
                el('label', {for: widthId}, this.t('from')),
                el('input', {
                    type: 'number',
                    min: '0',
                    step: '1',
                    inputmode: 'numeric',
                    class: 'form-control form-control-sm',
                    id: widthId,
                    value: String(item.width),
                    'data-eg-width': '',
                    'data-eg-key': String(item.key),
                    'data-eg-focus': 'width:' + item.key,
                }),
                el('span', {}, 'px'),
            ]),
            picture,
            el('div', {class: 'eg-breakpoints__columns'}, [
                el('span', {id: columnsId}, this.t('columnsLabel')),
                el('div', {class: 'eg-breakpoints__stepper'}, [
                    iconButton('fewer', item.key, 'icon-minus', this.t('fewer', item.width), item.itemsPerRow <= 1),
                    el('output', {'aria-labelledby': columnsId}, String(item.itemsPerRow)),
                    iconButton('more', item.key, 'icon-plus', this.t('more', item.width), item.itemsPerRow >= MAX_COLUMNS),
                ]),
            ]),
        ]);
    }

    focus(key) {
        const target = this.element.querySelector('[data-eg-focus="' + key + '"]');
        (target || this.addButton).focus();
    }

    announce(text) {
        // the same words twice in a row are announced again only when the region's text changes
        this.live.textContent = this.live.textContent === text ? text + ' ' : text;
    }
}

/**
 * @param {string} tag
 * @param {Object<string, string>} attributes
 * @param {string|Node|Array<string|Node>} [children]
 * @returns {HTMLElement}
 */
function el(tag, attributes = {}, children = []) {
    const element = document.createElement(tag);
    Object.keys(attributes).forEach(name => element.setAttribute(name, attributes[name]));
    [].concat(children).forEach(child => {
        if (child === '' || child === null || child === undefined) {
            return;
        }
        element.append(child instanceof Node ? child : document.createTextNode(String(child)));
    });
    return element;
}

/**
 * A quiet icon button which names its breakpoint. At a limit it stays in place, focusable and
 * marked aria-disabled, so the focus does not jump away after the last step.
 */
function iconButton(action, key, icon, label, disabled = false) {
    const button = el('button', {
        type: 'button',
        class: 'eg-list-action',
        'data-eg-action': action,
        'data-eg-key': String(key),
        'data-eg-focus': action + ':' + key,
        'aria-label': label,
        title: label,
    }, [el('span', {class: icon, 'aria-hidden': 'true'})]);
    if (disabled) {
        button.setAttribute('aria-disabled', 'true');
    }
    return button;
}

function deviceIcon(device) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 16 16');
    svg.setAttribute('width', '16');
    svg.setAttribute('height', '16');
    svg.setAttribute('fill', 'currentColor');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const path = document.createElementNS(SVG, 'path');
    path.setAttribute('d', DEVICE_ICONS[device]);
    svg.append(path);
    return svg;
}

document.addEventListener('DOMContentLoaded', () => BreakpointEditor.init());
