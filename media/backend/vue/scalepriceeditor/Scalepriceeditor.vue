<template>
  <div class="eg-scaleprice">
    <input
      :id="inputId"
      ref="hidden"
      type="hidden"
      :name="inputName"
      :value="currentInputValue"
    />

    <table v-if="rows.length > 0" class="table eg-scaleprice__table" data-eg-scaleprice-table>
      <caption class="visually-hidden">{{ t('caption') }}</caption>
      <thead>
        <tr>
          <th scope="col">{{ t('quantity') }}</th>
          <th scope="col">{{ t('range') }}</th>
          <th scope="col">{{ t('price') }}</th>
          <th scope="col">{{ t('saving') }}</th>
          <th v-if="isPackage" scope="col">{{ t('package') }}</th>
          <th scope="col"><span class="visually-hidden">{{ t('actions') }}</span></th>
        </tr>
      </thead>
      <tbody>
        <tr class="eg-scaleprice__base" data-eg-scaleprice-base>
          <td class="eg-scaleprice__quantity">1</td>
          <td class="eg-scaleprice__range" data-eg-cell="range">{{ baseRange }}</td>
          <td class="eg-scaleprice__price" data-eg-cell="price">{{ basePriceText }}</td>
          <td class="eg-scaleprice__saving"><span class="eg-form-hint">{{ t('basePrice') }}</span></td>
          <td v-if="isPackage" class="eg-scaleprice__package"></td>
          <td class="eg-scaleprice__action"></td>
        </tr>
        <template v-for="(row, index) in rows" :key="row.id">
          <tr :data-eg-scaleprice-row="row.id" @focusout="leave(row, $event)">
            <td class="eg-scaleprice__quantity">
              <!-- no id on these labels: the form helpers of the tests find a field by the one label[id] of its control group -->
              <label class="eg-scaleprice__label" :for="fieldId(row, 'quantity')">{{ fill(t('quantityLabel'), index + 1) }}</label>
              <input
                :id="fieldId(row, 'quantity')"
                v-model="row.quantity"
                class="form-control"
                :class="{ 'eg-scaleprice__input--fix': row.touched && checked[row.id].quantity !== null }"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                :aria-invalid="row.touched && checked[row.id].quantity !== null ? 'true' : null"
                :aria-describedby="row.touched && messages(row).length ? fieldId(row, 'message') : null"
                data-eg-scaleprice-quantity
                @blur="row.touched = true"
                @keydown.enter.prevent="focusField(row, 'price')"
              />
            </td>
            <td class="eg-scaleprice__range" data-eg-cell="range">{{ rangeOf(row) }}</td>
            <td class="eg-scaleprice__price">
              <label class="eg-scaleprice__label" :for="fieldId(row, 'price')">{{ fill(t('priceLabel'), index + 1) }}</label>
              <div class="input-group">
                <input
                  :id="fieldId(row, 'price')"
                  v-model="row.price"
                  class="form-control"
                  :class="{ 'eg-scaleprice__input--fix': row.touched && checked[row.id].price !== null }"
                  type="text"
                  inputmode="decimal"
                  autocomplete="off"
                  :aria-invalid="row.touched && checked[row.id].price !== null ? 'true' : null"
                  :aria-describedby="row.touched && messages(row).length ? fieldId(row, 'message') : null"
                  data-eg-scaleprice-price
                  @blur="row.touched = true"
                  @keydown.enter.prevent="focusNext(row)"
                />
                <span v-if="money.symbol" class="input-group-text">{{ money.symbol }}</span>
              </div>
            </td>
            <td class="eg-scaleprice__saving" data-eg-cell="saving">
              <span v-if="savingOf(row) > 0" class="badge bg-success">{{ fill(t('savingText'), savingOf(row)) }}</span>
            </td>
            <td v-if="isPackage" class="eg-scaleprice__package" data-eg-cell="package">{{ packageOf(row) }}</td>
            <td class="eg-scaleprice__action">
              <button
                type="button"
                class="btn btn-link eg-scaleprice__remove"
                :aria-label="removeLabel(row, index)"
                :title="removeLabel(row, index)"
                data-eg-scaleprice-remove
                @click.prevent="remove(row)"
              >
                <span class="icon-times" aria-hidden="true"></span>
              </button>
            </td>
          </tr>
          <tr v-if="row.touched && messages(row).length" class="eg-scaleprice__messages">
            <td :id="fieldId(row, 'message')" :colspan="isPackage ? 6 : 5" data-eg-scaleprice-message>
              <p v-for="message in messages(row)" :key="message" class="eg-scaleprice__message">
                <span class="icon-warning" aria-hidden="true"></span>
                {{ message }}
              </p>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
    <p v-else class="eg-form-hint eg-scaleprice__empty" data-eg-scaleprice-empty>{{ t('empty') }}</p>

    <button
      ref="add"
      type="button"
      class="btn btn-outline-primary eg-scaleprice__add"
      data-eg-scaleprice-add
      @click.prevent="add"
    >
      <span class="icon-plus" aria-hidden="true"></span>
      {{ t('add') }}
    </button>

    <div class="visually-hidden" aria-live="polite" data-eg-scaleprice-live>{{ announcement }}</div>
  </div>
</template>
<script>
    import { nextTick } from 'vue';
    import { sprintf } from '../../js/Sprintf.js';
    import { formatMoney } from '../../js/FormatPage.js';
    import { backendHost } from '../../js/BackendHost.js';

    /**
     * A quantity as typed: a whole number, else null.
     *
     * @param {string|number} value
     * @return {number|null}
     */
    export function parseQuantity(value) {
        const text = String(value ?? '').trim();
        return /^\d+$/.test(text) ? parseInt(text, 10) : null;
    }

    /**
     * A price as typed, when it is written the way the shop reads it: digits with at most one
     * decimal point ("2.50", "2", "1.799"); null for anything else. Nothing is converted or
     * rounded, so what is posted is what the screen shows: a decimal comma ("2,50") is no price,
     * because the shop reads it as 2, and a thousands separator is none either.
     *
     * @param {string|number} value
     * @return {string|null}
     */
    export function priceOf(value) {
        const text = String(value ?? '').trim();
        return /^\d+(\.\d+)?$/.test(text) ? text : null;
    }

    /**
     * Sorts rows by their quantity; a row without a whole number goes to the end.
     */
    function byQuantity(a, b) {
        return (parseQuantity(a.quantity) ?? Infinity) - (parseQuantity(b.quantity) ?? Infinity);
    }

    /**
     * The quantity prices of a format (admin/forms/imagetype.xml, field scaleprice): a table which
     * is edited in place, with the price of the format as its first row. It posts the same JSON as
     * ever in a hidden input with the name of the field, sorted by quantity:
     * [{"quantity": 10, "price": "2.00"}, ...], and fires "change" on it after every change, so the
     * page (media/backend/js/FormatPage.js) shows Price Type and Price Scope only while quantity
     * prices exist.
     *
     * The texts come from the field (ScalepriceeditorField::TEXT_KEYS, data-i18n), the money of the
     * shop from ScalepriceeditorField::money() (data-money), the ids of the price and the price
     * type field from data-price-field and data-type-field.
     * See documentation_internal/concepts/format-screens.md, "The quantity price editor".
     */
    export default {
        props: {
            inputName: null,
            inputId: null,
            inputValue: null,
            i18n: null,
            money: {
                type: Object,
                default: () => ({}),
            },
            priceFieldId: {
                type: String,
                default: '',
            },
            typeFieldId: {
                type: String,
                default: '',
            },
        },
        data() {
            return {
                rows: [],
                basePrice: '',
                priceType: '',
                announcement: '',
                currentId: 0,
            };
        },
        computed: {
            /**
             * Per row: what is wrong with its quantity and its price (null for nothing), whether
             * it is posted, and the numbers it holds.
             */
            checked: function() {
                const result = {};
                const seen = new Set();
                this.rows.forEach((row) => {
                    const count = parseQuantity(row.quantity);
                    const price = priceOf(row.price);
                    const amount = price === null ? null : Number(price);
                    let quantity = null;
                    if (count === null || count < 2) {
                        quantity = this.t('errorQuantity');
                    } else if (seen.has(count)) {
                        quantity = this.fill(this.t('errorDuplicate'), count);
                    } else {
                        seen.add(count);
                    }
                    const priceError = price === null ? this.t('errorPrice') : null;
                    result[row.id] = {quantity, price: priceError, valid: quantity === null && priceError === null, count, amount, text: price};
                });
                return result;
            },
            /**
             * The rows which are posted, sorted by quantity.
             */
            validRows: function() {
                return this.rows.filter((row) => this.checked[row.id].valid).sort(byQuantity);
            },
            currentInputValue: function() {
                return JSON.stringify(this.validRows.map((row) => ({
                    quantity: this.checked[row.id].count,
                    price: this.checked[row.id].text,
                })));
            },
            baseAmount: function() {
                const price = priceOf(this.basePrice);
                return price === null ? null : Number(price);
            },
            basePriceText: function() {
                return this.baseAmount === null ? '–' : this.priceText(this.baseAmount);
            },
            baseRange: function() {
                const first = this.validRows[0];
                return first ? this.range(1, this.checked[first.id].count - 1) : this.fill(this.t('orMore'), 1);
            },
            isPackage: function() {
                return this.priceType === 'package' || this.priceType === 'singlepackage';
            },
        },
        watch: {
            currentInputValue: {
                // after the DOM has the new value, so a listener reads it from the input
                flush: 'post',
                handler() {
                    if (this.$refs.hidden) {
                        this.$refs.hidden.dispatchEvent(new Event('change', {bubbles: true}));
                    }
                },
            },
        },
        mounted() {
            let data = [];
            try {
                data = JSON.parse(this.inputValue || '[]');
            } catch (e) {
                data = [];
            }
            (Array.isArray(data) ? data : []).forEach((entry) => {
                if (entry !== null && typeof entry === 'object') {
                    this.rows.push(this.createRow(entry.quantity, entry.price, true));
                }
            });
            this.rows.sort(byQuantity);

            this.fields = [this.priceFieldId, this.typeFieldId]
                .map((id) => (id ? document.getElementById(id) : null))
                .filter((field) => field !== null);
            this.readFields = () => {
                const price = this.priceFieldId ? document.getElementById(this.priceFieldId) : null;
                const type = this.typeFieldId ? document.getElementById(this.typeFieldId) : null;
                this.basePrice = price ? price.value : '';
                this.priceType = type ? type.value : '';
            };
            this.readFields();
            // every task of the toolbar but Close passes the rows first
            this.mountedNow = true;
            backendHost().onTask((task) => this.mountedNow && !String(task).endsWith('.cancel') && this.stopsSave());
            this.fields.forEach((field) => {
                field.addEventListener('input', this.readFields);
                field.addEventListener('change', this.readFields);
            });
        },
        beforeUnmount() {
            this.mountedNow = false;
            this.fields.forEach((field) => {
                field.removeEventListener('input', this.readFields);
                field.removeEventListener('change', this.readFields);
            });
        },
        methods: {
            t: function(key) {
                return (this.i18n && typeof this.i18n[key] === 'string') ? this.i18n[key] : key;
            },
            fill: function(text, ...args) {
                return sprintf(text, ...args);
            },
            priceText: function(amount) {
                return formatMoney(amount, this.money) ?? String(amount);
            },
            /**
             * Whether a save has to stop, asked for every task of the toolbar but Close (Save, Save
             * & Close, Save as Copy): a row which is not posted as it stands stops it, shows its
             * messages and gets the focus, and the backend host says why, so the format is never
             * saved with other prices than the ones on the screen.
             *
             * @return {boolean} true when the save stops
             */
            stopsSave: function() {
                const faulty = this.rows.filter((row) => !this.checked[row.id].valid);
                if (faulty.length === 0) {
                    return false;
                }
                faulty.forEach((row) => { row.touched = true; });
                const first = faulty[0];
                this.focusField(first, this.checked[first.id].quantity !== null ? 'quantity' : 'price');
                backendHost().tell({error: [this.t('saveBlocked')]});
                return true;
            },
            fieldId: function(row, part) {
                return this.inputId + '_' + part + '_' + row.id;
            },
            range: function(from, to) {
                return to <= from ? String(from) : this.fill(this.t('rangeText'), from, to);
            },
            announce: function(text) {
                // a new text, also when it repeats the last one
                this.announcement = '';
                nextTick(() => { this.announcement = text; });
            },
            createRow: function(quantity, price, stored) {
                const text = price === undefined || price === null ? '' : String(price);
                return {
                    id: this.currentId++,
                    quantity: quantity === undefined || quantity === null ? '' : String(quantity),
                    price: text,
                    // a stored row shows its messages at once, a new one after it was left
                    touched: !!stored,
                };
            },
            messages: function(row) {
                const check = this.checked[row.id];
                const result = [check.quantity, check.price].filter((message) => message !== null);
                if (!check.valid) {
                    result.push(this.t('fixRow'));
                    return result;
                }
                const index = this.validRows.indexOf(row);
                const before = index > 0 ? this.checked[this.validRows[index - 1].id].amount : this.baseAmount;
                if (before !== null && check.amount >= before) {
                    result.push(this.fill(this.t('warningNotCheaper'), this.priceText(before)));
                }
                return result;
            },
            rangeOf: function(row) {
                const index = this.validRows.indexOf(row);
                if (index < 0) {
                    return '–';
                }
                const from = this.checked[row.id].count;
                const next = this.validRows[index + 1];
                return next ? this.range(from, this.checked[next.id].count - 1) : this.fill(this.t('orMore'), from);
            },
            savingOf: function(row) {
                const check = this.checked[row.id];
                if (!check.valid || this.baseAmount === null || check.amount >= this.baseAmount) {
                    return 0;
                }
                // rounded down like the saving buyers read (Library\Pricing\ScalePriceState)
                return Math.floor((1 - check.amount / this.baseAmount) * 100 + 1e-9);
            },
            packageOf: function(row) {
                const check = this.checked[row.id];
                return check.valid ? this.fill(this.t('packageText'), check.count, this.priceText(check.count * check.amount)) : '–';
            },
            removeLabel: function(row, index) {
                const quantity = parseQuantity(row.quantity);
                return quantity !== null ? this.fill(this.t('removeLabel'), quantity) : this.fill(this.t('removeRowLabel'), index + 1);
            },
            focusField: function(row, part) {
                const input = document.getElementById(this.fieldId(row, part));
                if (input) {
                    input.focus();
                }
            },
            focusNext: function(row) {
                row.touched = true;
                const next = this.rows[this.rows.indexOf(row) + 1];
                if (next) {
                    this.focusField(next, 'quantity');
                }
            },
            /**
             * The focus left a row: it shows its messages from now on, and the rows are sorted by
             * quantity - only now, not while the focus moves from the quantity to the price of the
             * same row. A row which moves takes the focus of the element it went to with it in a
             * browser, so that element gets it back; where the row is now is announced.
             */
            leave: function(row, event) {
                const target = event.relatedTarget;
                if (target && event.currentTarget.contains(target)) {
                    return;
                }
                row.touched = true;
                const before = this.rows.indexOf(row);
                this.rows.sort(byQuantity);
                const after = this.rows.indexOf(row);
                if (before === after) {
                    return;
                }
                nextTick(() => {
                    if (target && target !== document.activeElement && document.contains(target)) {
                        target.focus();
                    }
                });
                const quantity = parseQuantity(row.quantity);
                if (quantity !== null) {
                    this.announce(this.fill(this.t('moved'), quantity, after + 1, this.rows.length));
                }
            },
            /**
             * Adds a row with a suggested quantity - 10, or twice the largest - and puts the focus
             * on it, selected, so typing replaces it.
             */
            add: function() {
                const last = this.validRows[this.validRows.length - 1];
                const row = this.createRow(last ? this.checked[last.id].count * 2 : 10, '', false);
                this.rows.push(row);
                this.announce(this.fill(this.t('added'), this.rows.length));
                nextTick(() => {
                    const input = document.getElementById(this.fieldId(row, 'quantity'));
                    if (input) {
                        input.focus();
                        input.select();
                    }
                });
            },
            /**
             * Removes a row; the focus goes to the remove button of the row which took its place,
             * else of the row before, else to "Add a quantity price".
             */
            remove: function(row) {
                const index = this.rows.indexOf(row);
                const quantity = parseQuantity(row.quantity);
                this.rows.splice(index, 1);
                this.announce(quantity !== null ? this.fill(this.t('removed'), quantity) : this.fill(this.t('removedRow'), index + 1));
                nextTick(() => {
                    const buttons = this.$el.querySelectorAll('[data-eg-scaleprice-remove]');
                    const target = buttons[Math.min(index, buttons.length - 1)] || this.$refs.add;
                    if (target) {
                        target.focus();
                    }
                });
            },
        }
    };
</script>
