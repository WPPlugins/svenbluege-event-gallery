/**
 * Fills %s, %d, %1$s, %2$d and %% of a translated text, like PHP's sprintf. The backend scripts
 * and Vue apps get their texts translated from the page (Joomla's Text::_()) and fill in the values
 * here; a new script uses it instead of a replace() of its own.
 *
 * @param {string} text
 * @param {...(string|number)} args
 * @returns {string}
 */
export function sprintf(text, ...args) {
    let next = 0;
    return String(text ?? '').replace(/%(?:(\d+)\$)?([sd%])/g, (match, position, type) => {
        if (type === '%') {
            return '%';
        }
        const value = position ? args[Number(position) - 1] : args[next++];
        if (value === undefined || value === null) {
            return '';
        }
        return type === 'd' ? String(Math.trunc(Number(value))) : String(value);
    });
}

/**
 * Fills the singular or the plural form of a translated text, like Joomla's Text::plural(): the
 * text of `key + '_1'` when the count is 1 and the page carries that key, else the text of `key`.
 * The count decides; the values fill the placeholders, so a count which is also shown is passed
 * twice.
 *
 * @param {Object<string, string>} texts  the translations of the page
 * @param {string} key
 * @param {number} count
 * @param {...(string|number)} args
 * @returns {string}
 */
export function plural(texts, key, count, ...args) {
    const singular = key + '_1';
    const chosen = Number(count) === 1 && texts[singular] !== undefined ? singular : key;
    return sprintf(texts[chosen], ...args);
}
