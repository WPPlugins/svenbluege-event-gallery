/**
 * The editor of the formats of a format set (admin/tmpl/imagetypeset/default.php).
 *
 * The page writes what the editor starts from as JSON into an attribute of it
 * (Administrator\Library\Format\FormatSetEditorData with its texts) - the output contract of the
 * templates has no context for a script element:
 *
 *   <div data-eg-formatset-editor hidden data-eg-formatset-data='
 *       {"formats": [...every format of the site, in the order of the format list...],
 *        "groups": [...], "order": [4, 5, 10], "fallback": 6, "published": true,
 *        "create": "index.php?...", "texts": {...}}'></div>
 *
 * The editor removes the plain fields of the form ([data-eg-formatset-plain]: the multi-select and
 * the fallback select, the page without JavaScript) and draws one block per tab of the format
 * dialog in tab order - the order in which a group first occurs among the formats of the set -,
 * the formats without a group in a block "No tab" at the end, and the formats which are not in
 * the set under "Add formats". It posts the set the way the plain fields did, so
 * ImagetypesetModel::save() stays as it is: one hidden jform[imagetypes][] per format in the order
 * the editor shows, block by block, and jform[imagetypesdefault].
 *
 * It also fills "How buyers see it" ([data-eg-formatset-preview]) and the summary of the card
 * ([data-eg-summary]), follows the Published switch of the form, and asks before the button
 * "Make this the default set" ([data-eg-make-default]) leaves the page with unsaved changes.
 *
 * Every button names its format or tab. A move keeps the focus on the button which was pressed, a
 * removal moves it to the next row, and every change is announced in a polite live region.
 * See documentation_internal/concepts/format-screens.md, "The format set page".
 */

import { sprintf } from './Sprintf.js';

/**
 * The formats of a set and its fallback format, and what can be done to them. Pure: no DOM.
 */
export class FormatSetModel {

    /**
     * @param {Array<{id: number, group: number|null, published: boolean}>} formats every format of the site
     * @param {number[]} order the formats of the set in their order
     * @param {number} fallback the fallback format as it is stored, 0 for none
     */
    constructor(formats, order, fallback) {
        /** @type {Map<number, object>} */
        this.formats = new Map(formats.map(format => [Number(format.id), format]));
        /** @type {number[]} */
        this.order = [];
        (order || []).map(Number).forEach(id => {
            if (this.formats.has(id) && !this.order.includes(id)) {
                this.order.push(id);
            }
        });
        this.order = FormatSetModel.flatten(this.blocks());
        this.fallback = this.order.includes(Number(fallback)) ? Number(fallback) : this.firstFallback();
    }

    /**
     * One block per tab in tab order, then the formats without a group.
     *
     * @returns {Array<{group: number|null, ids: number[]}>}
     */
    blocks() {
        const tabs = [];
        const withoutTab = [];
        this.order.forEach(id => {
            const group = this.groupOf(id);
            if (group === null) {
                withoutTab.push(id);
                return;
            }
            let block = tabs.find(candidate => candidate.group === group);
            if (!block) {
                block = {group, ids: []};
                tabs.push(block);
            }
            block.ids.push(id);
        });
        if (withoutTab.length > 0) {
            tabs.push({group: null, ids: withoutTab});
        }
        return tabs;
    }

    /**
     * @returns {Array<{group: number, ids: number[]}>} the blocks which are tabs
     */
    tabs() {
        return this.blocks().filter(block => block.group !== null);
    }

    /**
     * @param {Array<{ids: number[]}>} blocks
     * @returns {number[]}
     */
    static flatten(blocks) {
        return blocks.reduce((all, block) => all.concat(block.ids), []);
    }

    /**
     * @param {number} id
     * @returns {number|null}
     */
    groupOf(id) {
        const format = this.formats.get(Number(id));
        return format && format.group !== null && format.group !== undefined ? Number(format.group) : null;
    }

    /**
     * @param {number} id
     * @returns {boolean}
     */
    isPublished(id) {
        const format = this.formats.get(Number(id));
        return !!(format && format.published);
    }

    /**
     * @param {number} id
     * @returns {boolean}
     */
    has(id) {
        return this.order.includes(Number(id));
    }

    /**
     * The fallback a set gets when it needs a new one: its first published format, else its first.
     *
     * @returns {number}
     */
    firstFallback() {
        const published = this.order.find(id => this.isPublished(id));
        return published ?? this.order[0] ?? 0;
    }

    /**
     * @returns {number}
     */
    publishedCount() {
        return this.order.filter(id => this.isPublished(id)).length;
    }

    /**
     * Moves a format within its block.
     *
     * @param {number} id
     * @param {number} delta -1 up, 1 down
     * @returns {boolean} whether it moved
     */
    moveFormat(id, delta) {
        const blocks = this.blocks();
        const block = blocks.find(candidate => candidate.ids.includes(Number(id)));
        if (!block) {
            return false;
        }
        const from = block.ids.indexOf(Number(id));
        const to = from + delta;
        if (to < 0 || to >= block.ids.length) {
            return false;
        }
        [block.ids[from], block.ids[to]] = [block.ids[to], block.ids[from]];
        this.order = FormatSetModel.flatten(blocks);
        return true;
    }

    /**
     * Moves a tab among the tabs; the block without a tab stays last.
     *
     * @param {number} group
     * @param {number} delta -1 up, 1 down
     * @returns {boolean} whether it moved
     */
    moveTab(group, delta) {
        const blocks = this.blocks();
        const tabs = blocks.filter(block => block.group !== null);
        const from = tabs.findIndex(block => block.group === Number(group));
        const to = from + delta;
        if (from < 0 || to < 0 || to >= tabs.length) {
            return false;
        }
        [tabs[from], tabs[to]] = [tabs[to], tabs[from]];
        this.order = FormatSetModel.flatten(tabs.concat(blocks.filter(block => block.group === null)));
        return true;
    }

    /**
     * Removes a format from the set. When it was the fallback format, the first published format
     * of the set becomes the fallback.
     *
     * @param {number} id
     * @returns {boolean} whether the fallback changed
     */
    remove(id) {
        this.order = this.order.filter(candidate => candidate !== Number(id));
        if (this.fallback === Number(id)) {
            this.fallback = this.firstFallback();
            return true;
        }
        return false;
    }

    /**
     * Adds formats: each goes to the end of the block of its group; a group which has no block yet
     * becomes the last tab, a format without a group goes to the block without a tab.
     *
     * @param {number[]} ids in the order they should be added
     * @returns {number[]} the ids which were added
     */
    add(ids) {
        const blocks = this.blocks();
        const added = [];
        ids.map(Number).forEach(id => {
            if (!this.formats.has(id) || blocks.some(block => block.ids.includes(id))) {
                return;
            }
            const group = this.groupOf(id);
            let block = blocks.find(candidate => candidate.group === group);
            if (!block) {
                block = {group, ids: []};
                const withoutTab = blocks.findIndex(candidate => candidate.group === null);
                if (group !== null && withoutTab >= 0) {
                    blocks.splice(withoutTab, 0, block);
                } else {
                    blocks.push(block);
                }
            }
            block.ids.push(id);
            added.push(id);
        });
        this.order = FormatSetModel.flatten(blocks);
        if (!this.order.includes(this.fallback)) {
            this.fallback = this.firstFallback();
        }
        return added;
    }

    /**
     * @param {number} id a published format of the set
     * @returns {boolean} whether it is the fallback now
     */
    setFallback(id) {
        if (!this.has(id) || !this.isPublished(id)) {
            return false;
        }
        this.fallback = Number(id);
        return true;
    }
}

const SELECTOR = '[data-eg-formatset-editor]';

export default class FormatSetEditor {

    /**
     * @param {ParentNode} root
     * @returns {FormatSetEditor[]}
     */
    static init(root = document) {
        return Array.from(root.querySelectorAll(SELECTOR)).map(element => new FormatSetEditor(element));
    }

    /**
     * @param {HTMLElement} element
     */
    constructor(element) {
        const data = JSON.parse(element.getAttribute('data-eg-formatset-data') || '{}');

        this.element = element;
        this.form = element.closest('form') || document;
        this.texts = data.texts || {};
        this.groups = new Map((data.groups || []).map(group => [Number(group.id), group]));
        /** every format of the site in the order of the format list, which is the order of "Add formats" */
        this.list = (data.formats || []).map(format => Object.assign({}, format, {id: Number(format.id)}));
        this.model = new FormatSetModel(this.list, data.order || [], data.fallback || 0);
        this.createUrl = data.create || '';
        this.publishedFallback = data.published !== false;
        this.dirty = false;
        this.uid = element.id || 'eg-formatset';

        this.form.querySelectorAll('[data-eg-formatset-plain]').forEach(plain => plain.remove());
        this.build();
        this.element.hidden = false;
        this.render();
        this.listen();
    }

    t(key, ...args) {
        return sprintf(this.texts[key] ?? key, ...args);
    }

    /**
     * @param {string} key
     * @param {number} n
     * @param {...(string|number)} args more values after the number
     */
    plural(key, n, ...args) {
        const text = n === 1 && this.texts[key + '_1'] !== undefined ? this.texts[key + '_1'] : this.texts[key];
        return sprintf(text ?? key, n, ...args);
    }

    format(id) {
        return this.model.formats.get(Number(id));
    }

    groupName(group) {
        const entry = this.groups.get(Number(group));
        return entry ? entry.name : '';
    }

    /**
     * The parts which stay: the live region, the empty state, the blocks, "Add formats", the hint
     * and the hidden inputs.
     */
    build() {
        const element = this.element;

        this.live = el('div', {class: 'visually-hidden', role: 'status', 'aria-live': 'polite', 'data-eg-live': ''});
        this.emptyState = el('div', {class: 'alert alert-info eg-formatset-empty', 'data-eg-empty': ''}, [
            el('span', {}, this.t('empty')),
            ' ',
            el('button', {type: 'button', class: 'btn btn-link eg-formatset-empty__add', 'data-eg-action': 'open-add'}, this.t('add')),
        ]);
        this.blocksHolder = el('div', {class: 'eg-formatset-blocks', 'data-eg-blocks': ''});
        this.addPanel = el('details', {class: 'eg-formatset-add', 'data-eg-add': ''});
        this.addSummary = el('summary', {'data-eg-focus': 'add-summary'});
        this.addBody = el('div', {class: 'eg-formatset-add__body'});
        this.addPanel.append(this.addSummary, this.addBody);
        this.hint = el('p', {class: 'eg-form-hint eg-formatset-hint'}, this.t('fallbackHint'));
        this.hidden = el('div', {'data-eg-hidden-inputs': ''});

        element.append(this.live, this.emptyState, this.blocksHolder, this.addPanel, this.hint, this.hidden);
        // an empty set opens "Add formats" - once, the site owner may close it again
        this.addPanel.open = this.model.order.length === 0;
    }

    listen() {
        this.element.addEventListener('click', event => this.onClick(event));
        this.element.addEventListener('change', event => this.onChange(event));

        this.form.addEventListener('input', () => { this.dirty = true; });
        this.form.addEventListener('change', event => {
            this.dirty = true;
            if (event.target && event.target.name === 'jform[published]') {
                this.renderPreview();
            }
        });

        document.querySelectorAll('[data-eg-make-default]').forEach(button => {
            button.addEventListener('click', event => {
                if (this.dirty && !window.confirm(button.getAttribute('data-eg-unsaved') || '')) {
                    event.preventDefault();
                }
            });
        });
    }

    onClick(event) {
        const button = event.target.closest ? event.target.closest('[data-eg-action]') : null;
        if (!button || !this.element.contains(button)) {
            return;
        }
        event.preventDefault();
        if (button.getAttribute('aria-disabled') === 'true') {
            return;
        }

        const id = Number(button.getAttribute('data-eg-id'));
        switch (button.getAttribute('data-eg-action')) {
            case 'up':
            case 'down':
                this.moveFormat(id, button.getAttribute('data-eg-action') === 'up' ? -1 : 1);
                break;
            case 'tab-up':
            case 'tab-down':
                this.moveTab(id, button.getAttribute('data-eg-action') === 'tab-up' ? -1 : 1);
                break;
            case 'remove':
                this.remove(id);
                break;
            case 'add':
                this.addSelected();
                break;
            case 'open-add':
                this.addPanel.open = true;
                this.focus([this.addBody.querySelector('[data-eg-pick]') ? 'pick:' + this.addBody.querySelector('[data-eg-pick]').value : 'add-summary']);
                break;
        }
    }

    onChange(event) {
        const target = event.target;
        if (target.matches && target.matches('[data-eg-fallback-radio]') && target.checked) {
            if (this.model.setFallback(Number(target.value))) {
                this.dirty = true;
                this.syncFallback();
                this.renderSummary();
                this.renderPreview();
                this.renderHidden();
                this.announce(this.t('fallbackNow', this.format(this.model.fallback).label));
            }
        }
    }

    moveFormat(id, delta) {
        if (!this.model.moveFormat(id, delta)) {
            return;
        }
        this.changed();
        const block = this.model.blocks().find(candidate => candidate.ids.includes(id));
        const title = block.group === null ? this.t('noTab') : this.groupName(block.group);
        this.focus([(delta < 0 ? 'up:' : 'down:') + id]);
        this.announce(this.t('moved', this.format(id).label, block.ids.indexOf(id) + 1, block.ids.length, title));
    }

    moveTab(group, delta) {
        if (!this.model.moveTab(group, delta)) {
            return;
        }
        this.changed();
        const tabs = this.model.tabs();
        this.focus([(delta < 0 ? 'tab-up:' : 'tab-down:') + group]);
        this.announce(this.t('tabMoved', this.groupName(group), tabs.findIndex(tab => tab.group === group) + 1, tabs.length));
    }

    remove(id) {
        const before = this.model.order.slice();
        const position = before.indexOf(id);
        const fallbackChanged = this.model.remove(id);
        this.changed();

        const next = this.model.order[position] ?? this.model.order[position - 1];
        this.focus(next === undefined ? ['add-summary'] : ['remove:' + next]);

        let message = this.t('removed', this.format(id).label);
        if (fallbackChanged) {
            message += ' ' + (this.model.fallback ? this.t('fallbackNow', this.format(this.model.fallback).label) : this.t('noFallback'));
        }
        this.announce(message);
    }

    addSelected() {
        const picked = Array.from(this.addBody.querySelectorAll('[data-eg-pick]:checked')).map(box => Number(box.value));
        if (picked.length === 0) {
            this.announce(this.t('nothingSelected'));
            return;
        }
        const added = this.model.add(picked);
        this.changed();
        this.focus(['add', 'add-summary']);
        this.announce(this.plural('added', added.length));
    }

    changed() {
        this.dirty = true;
        this.render();
    }

    render() {
        this.renderBlocks();
        this.renderAdd();
        this.renderSummary();
        this.renderPreview();
        this.renderHidden();
        this.emptyState.hidden = this.model.order.length > 0;
    }

    renderBlocks() {
        const blocks = this.model.blocks();
        const tabs = blocks.filter(block => block.group !== null);
        this.blocksHolder.replaceChildren(...blocks.map(block => this.renderBlock(block, tabs)));
    }

    renderBlock(block, tabs) {
        const isTab = block.group !== null;
        const key = isTab ? String(block.group) : 'none';
        const headingId = this.uid + '-block-' + key;
        const section = el('section', {
            class: 'eg-formatset-block' + (isTab ? '' : ' eg-formatset-block--orphans'),
            'data-eg-block': key,
            'aria-labelledby': headingId,
        });

        const header = el('div', {class: 'eg-formatset-block__header'});
        const arrows = el('span', {class: 'eg-formatset-arrows'});
        if (isTab) {
            const position = tabs.indexOf(block);
            const name = this.groupName(block.group);
            arrows.append(
                arrowButton('tab-up', block.group, this.t('tabUp', name), position === 0),
                arrowButton('tab-down', block.group, this.t('tabDown', name), position === tabs.length - 1)
            );
            const group = this.groups.get(block.group);
            header.append(
                arrows,
                el('h3', {class: 'eg-formatset-block__title', id: headingId}, [group && group.edit ? el('a', {href: group.edit}, name) : name]),
                el('span', {class: 'eg-formatset-block__meta', 'data-eg-block-meta': ''},
                    this.t('tabOf', position + 1, tabs.length) + ' · ' + this.plural('formats', block.ids.length))
            );
        } else {
            header.append(
                arrows,
                el('h3', {class: 'eg-formatset-block__title', id: headingId}, [
                    el('span', {class: 'icon-exclamation-triangle', 'aria-hidden': 'true'}),
                    ' ' + this.t('noTab'),
                ]),
                el('span', {class: 'eg-formatset-block__meta', 'data-eg-block-meta': ''}, this.plural('formats', block.ids.length)),
                el('span', {class: 'eg-formatset-block__hint'}, this.t('noTabHint'))
            );
        }

        const rows = el('ul', {class: 'eg-formatset-rows', 'aria-labelledby': headingId});
        block.ids.forEach((id, index) => rows.append(this.renderRow(id, index, block.ids.length)));
        section.append(header, rows);
        return section;
    }

    renderRow(id, index, count) {
        const format = this.format(id);
        const isFallback = this.model.fallback === id;
        const row = el('li', {
            class: 'eg-formatset-row',
            'data-eg-format': String(id),
            'data-eg-format-name': format.internal,
            'data-eg-published': format.published ? '1' : '0',
            'data-eg-fallback': isFallback ? '1' : '0',
        });

        const arrows = el('span', {class: 'eg-formatset-arrows'}, [
            arrowButton('up', id, this.t('moveUp', format.label), index === 0),
            arrowButton('down', id, this.t('moveDown', format.label), index === count - 1),
        ]);

        const radioId = this.uid + '-fallback-' + id;
        const radio = el('input', {
            type: 'radio',
            class: 'form-check-input',
            name: this.uid + '-fallback',
            id: radioId,
            value: String(id),
            'data-eg-fallback-radio': '',
            'data-eg-focus': 'fallback:' + id,
        });
        radio.checked = isFallback;
        radio.disabled = !format.published;
        const fallback = el('span', {class: 'eg-formatset-row__fallback'}, [
            el('label', {class: 'eg-formatset-fallback', for: radioId}, [
                radio,
                el('span', {'aria-hidden': 'true'}, this.t('fallback')),
                el('span', {class: 'visually-hidden'}, this.t('makeFallback', format.label)),
            ]),
        ]);
        if (!format.published) {
            fallback.append(el('span', {class: 'eg-formatset-row__publish-first' + (isFallback ? ' eg-list-warning' : ''), 'data-eg-publish-first': ''}, this.t('publishFirst')));
        }

        row.append(
            arrows,
            this.renderName(format),
            this.renderPrice(format),
            fallback,
            el('button', {
                type: 'button',
                class: 'eg-list-action eg-formatset-remove',
                'data-eg-action': 'remove',
                'data-eg-id': String(id),
                'data-eg-focus': 'remove:' + id,
                'aria-label': this.t('remove', format.label),
                title: this.t('remove', format.label),
            }, [el('span', {class: 'icon-times', 'aria-hidden': 'true'})])
        );
        return row;
    }

    /**
     * The display name as the link to the format, the badges, and a muted line with the internal
     * name (where it differs) and the size.
     */
    renderName(format, label = null) {
        const line = el('span', {class: 'eg-list-name__line'}, [
            label || el('a', {class: 'eg-list-name__link', href: format.edit}, format.name),
        ]);
        this.badges(format).forEach(badge => line.append(badge));
        const details = [format.internal !== format.name ? format.internal : '', format.size].filter(part => part);
        return el('span', {class: 'eg-formatset-row__name'}, [
            line,
            details.length ? el('span', {class: 'eg-list-muted'}, details.join(' · ')) : '',
        ]);
    }

    renderPrice(format) {
        return el('span', {class: 'eg-formatset-row__price'}, [
            el('span', {class: 'eg-formatset-row__amount'}, format.price),
            // a format without VAT has no line, as in the format list
            format.vat ? el('span', {class: 'eg-list-muted'}, format.vat) : '',
        ]);
    }

    badges(format) {
        const badges = [];
        if (format.digital) {
            badges.push(el('span', {class: 'badge bg-success', 'data-eg-badge': 'digital'}, this.t('badgeDigital')));
        }
        if (format.media === 'videos') {
            badges.push(el('span', {class: 'badge bg-secondary', 'data-eg-badge': 'videos'}, this.t('badgeVideos')));
        } else if (format.media === 'images-and-videos') {
            badges.push(el('span', {class: 'badge bg-secondary', 'data-eg-badge': 'images-and-videos'}, this.t('badgeImagesAndVideos')));
        }
        if (!format.published) {
            badges.push(el('span', {class: 'badge eg-badge-warning', 'data-eg-badge': 'unpublished'}, this.t('badgeUnpublished')));
        }
        return badges;
    }

    /**
     * "Add formats": the formats which are not in the set, grouped like the format list, each with
     * a check box and its visible label.
     */
    renderAdd() {
        const missing = this.list.filter(format => !this.model.has(format.id));
        const picked = new Set(Array.from(this.addBody.querySelectorAll('[data-eg-pick]:checked')).map(box => Number(box.value)));

        this.addSummary.replaceChildren(
            el('span', {class: 'icon-plus', 'aria-hidden': 'true'}),
            ' ' + this.t('add') + ' ',
            el('span', {class: 'eg-list-muted-inline', 'data-eg-add-count': String(missing.length)}, this.t('notInSet', missing.length))
        );

        const parts = [];
        const groups = [];
        missing.forEach(format => {
            const key = format.group === null || format.group === undefined ? null : Number(format.group);
            let group = groups.find(candidate => candidate.key === key);
            if (!group) {
                group = {key, formats: []};
                groups.push(group);
            }
            group.formats.push(format);
        });
        groups.forEach(group => {
            const list = el('ul', {class: 'eg-formatset-add__list'});
            group.formats.forEach(format => {
                const boxId = this.uid + '-pick-' + format.id;
                const box = el('input', {
                    type: 'checkbox',
                    class: 'form-check-input',
                    id: boxId,
                    value: String(format.id),
                    'data-eg-pick': '',
                    'data-eg-focus': 'pick:' + format.id,
                });
                box.checked = picked.has(format.id);
                list.append(el('li', {class: 'eg-formatset-add__row', 'data-eg-add-format': String(format.id), 'data-eg-format-name': format.internal}, [
                    box,
                    this.renderName(format, el('label', {class: 'eg-formatset-add__label', for: boxId}, format.label)),
                    this.renderPrice(format),
                ]));
            });
            parts.push(el('fieldset', {class: 'eg-formatset-add__group', 'data-eg-add-group': group.key === null ? 'none' : String(group.key)}, [
                el('legend', {}, group.key === null ? this.t('noTab') : this.groupName(group.key)),
                list,
            ]));
        });

        const actions = el('div', {class: 'eg-formatset-add__actions'});
        if (missing.length > 0) {
            actions.append(
                el('button', {type: 'button', class: 'btn btn-secondary', 'data-eg-action': 'add', 'data-eg-focus': 'add'}, [
                    el('span', {class: 'icon-plus', 'aria-hidden': 'true'}),
                    ' ' + this.t('addSelected'),
                ]),
                el('span', {class: 'eg-list-muted eg-formatset-add__hint'}, this.t('addHint'))
            );
        } else {
            actions.append(el('span', {class: 'eg-list-muted', 'data-eg-all-in-set': ''}, this.t('allInSet')));
        }
        if (this.createUrl) {
            actions.append(el('a', {class: 'eg-formatset-add__create', href: this.createUrl}, this.t('create')));
        }
        parts.push(actions);
        this.addBody.replaceChildren(...parts);
    }

    renderSummary() {
        const summary = document.querySelector('[data-eg-summary]');
        if (!summary) {
            return;
        }
        const count = this.model.order.length;
        if (count === 0) {
            summary.textContent = this.t('noFormats');
            return;
        }
        const parts = [this.t('ofFormats', count, this.list.length), this.plural('tabs', this.model.tabs().length)];
        if (this.model.fallback) {
            parts.push(this.t('fallbackSummary', this.format(this.model.fallback).label));
        }
        summary.textContent = parts.join(' · ');
    }

    /**
     * "How buyers see it": the tabs in their order with their first three published formats, the
     * fallback in bold, the formats buyers cannot reach, and the status lines which are true.
     */
    renderPreview() {
        const preview = document.querySelector('[data-eg-formatset-preview]');
        if (!preview) {
            return;
        }
        const shown = 3;

        const tabs = preview.querySelector('[data-eg-preview-tabs]');
        if (tabs) {
            const items = [];
            this.model.tabs().forEach(tab => {
                const published = tab.ids.filter(id => this.model.isPublished(id));
                if (published.length === 0) {
                    return;
                }
                const names = [];
                published.slice(0, shown).forEach(id => {
                    // the display name: what the buyer reads in the dialog
                    const label = this.format(id).name;
                    names.push(id === this.model.fallback
                        ? el('strong', {'data-eg-preview-fallback': ''}, this.t('previewFallback', label))
                        : label);
                });
                if (published.length > shown) {
                    names.push(this.t('more', published.length - shown));
                }
                const text = el('span', {class: 'eg-formatset-preview__text'}, [el('strong', {}, this.groupName(tab.group)), ' – ']);
                names.forEach((name, index) => {
                    text.append(name);
                    if (index < names.length - 1) {
                        text.append(', ');
                    }
                });
                items.push(el('li', {'data-eg-preview-tab': String(tab.group)}, [
                    el('span', {class: 'eg-formatset-preview__number', 'aria-hidden': 'true'}, String(items.length + 1)),
                    text,
                ]));
            });
            tabs.replaceChildren(...items);
            tabs.hidden = items.length === 0;
        }

        const notShown = preview.querySelector('[data-eg-preview-not-shown]');
        if (notShown) {
            const orphans = this.model.order.filter(id => this.model.groupOf(id) === null && this.model.isPublished(id));
            notShown.textContent = orphans.length ? this.t('notShown', orphans.map(id => this.format(id).name).join(', ')) : '';
            notShown.hidden = orphans.length === 0;
        }

        const status = preview.querySelector('[data-eg-preview-status]');
        if (status) {
            const lines = [];
            if (this.model.fallback && !this.model.isPublished(this.model.fallback)) {
                lines.push(statusLine('fallback-unpublished', this.t('fallbackUnpublished')));
            }
            if (this.model.publishedCount() === 0) {
                lines.push(statusLine('no-published', this.t('noPublished')));
            }
            if (!this.isSetPublished()) {
                lines.push(statusLine('set-unpublished', this.t('setUnpublished')));
            }
            status.replaceChildren(...lines);
        }
    }

    /**
     * @returns {boolean} what the Published switch of the form says now
     */
    isSetPublished() {
        const checked = this.form.querySelector('input[name="jform[published]"]:checked');
        return checked ? checked.value === '1' : this.publishedFallback;
    }

    renderHidden() {
        const inputs = this.model.order.map(id => el('input', {type: 'hidden', name: 'jform[imagetypes][]', value: String(id)}));
        inputs.push(el('input', {type: 'hidden', name: 'jform[imagetypesdefault]', value: String(this.model.fallback || '')}));
        this.hidden.replaceChildren(...inputs);
    }

    /**
     * The fallback changed by its radio: the rows keep their elements, so the focus stays.
     */
    syncFallback() {
        this.blocksHolder.querySelectorAll('[data-eg-format]').forEach(row => {
            row.setAttribute('data-eg-fallback', Number(row.getAttribute('data-eg-format')) === this.model.fallback ? '1' : '0');
        });
    }

    /**
     * Focuses the first of the elements named by their data-eg-focus key which exists.
     *
     * @param {string[]} keys
     */
    focus(keys) {
        for (const key of keys) {
            const target = this.element.querySelector('[data-eg-focus="' + key + '"]');
            if (target && !target.closest('[hidden]')) {
                target.focus();
                return;
            }
        }
    }

    announce(text) {
        // the same words twice in a row are announced again only when the region's text changes
        this.live.textContent = this.live.textContent === text ? text + ' ' : text;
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
 * An arrow button which names its item. At the end of a list it stays in place, focusable and
 * marked aria-disabled, so the focus does not jump away after the last move.
 */
function arrowButton(action, id, label, disabled) {
    const up = action === 'up' || action === 'tab-up';
    const button = el('button', {
        type: 'button',
        class: 'eg-list-action',
        'data-eg-action': action,
        'data-eg-id': String(id),
        'data-eg-focus': action + ':' + id,
        'aria-label': label,
        title: label,
    }, [el('span', {class: up ? 'icon-chevron-up' : 'icon-chevron-down', 'aria-hidden': 'true'})]);
    if (disabled) {
        button.setAttribute('aria-disabled', 'true');
    }
    return button;
}

function statusLine(key, text) {
    return el('p', {class: 'eg-form-status eg-form-status--warning', 'data-eg-status': key}, [
        el('span', {class: 'icon-exclamation-triangle', 'aria-hidden': 'true'}),
        el('span', {}, text),
    ]);
}

// on Joomla; the WordPress plugin starts the editor from the chunk of the set page, which arrives
// after the page was parsed (media/platform/wordpress/formatSetPage.js)
document.addEventListener('DOMContentLoaded', () => FormatSetEditor.init());
