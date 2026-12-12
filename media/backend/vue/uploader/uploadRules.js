/**
 * The rules of the upload screen which need neither a DOM nor a language: what a
 * file is called, whether it may be sent, how two selections of one file are
 * recognised and how a number of bytes is written.
 *
 * They are functions of their arguments only, so the queue, the rows and the specs
 * can share them. No text is made here: a refusal is a code with parameters, and
 * the caller turns that into a sentence in the language of the page.
 */

const UNITS = ['B', 'KB', 'MB', 'GB'];

/**
 * The extension of a file name: lower case, without the dot.
 *
 * The name decides and not the browser's `file.type`: that one is empty for a HEIC
 * or a RAW file on most systems and for every file on some, while the server
 * decides by the extension as well.
 *
 * @param {string} name
 * @return {string} '' when the name has no dot or ends with one
 */
export function extensionOf(name) {
    if (typeof name !== 'string') {
        return '';
    }

    const dot = name.lastIndexOf('.');

    if (dot === -1 || dot === name.length - 1) {
        return '';
    }

    return name.substring(dot + 1).toLowerCase();
}

/**
 * PHP hands over 0 when neither post_max_size nor upload_max_filesize sets a limit.
 * Everything which is not a positive number is read the same way: a limit nobody
 * can name must not turn every file away.
 *
 * @param {*} limit bytes
 * @return {boolean}
 */
export function isUnlimited(limit) {
    if (limit === null || limit === undefined) {
        return true;
    }

    // written this way round so that NaN lands here too
    return !(Number(limit) > 0);
}

/**
 * Says whether a file may be sent at all, before a request is spent on it.
 *
 * This is a courtesy and not the guard: the server checks the type and the size
 * again. So wherever this side can not know, it lets the file through -
 * no list of extensions means no type check, an unknown size means no size check.
 *
 * @param {{name: string, size: number}} file
 * @param {{allowedExtensions: string[], maxFileSize: number}} rules
 * @return {null|{code: string, params: Object}} null when the file is fine
 */
export function checkFile({ name, size } = {}, { allowedExtensions, maxFileSize } = {}) {
    const allowed = Array.isArray(allowedExtensions)
        ? allowedExtensions.map((one) => String(one).replace(/^\./, '').toLowerCase()).filter((one) => one !== '')
        : [];

    if (allowed.length > 0 && !allowed.includes(extensionOf(name))) {
        return {
            code: 'reject-type',
            params: { name, allowed: allowed.map((one) => one.toUpperCase()).join(', ') },
        };
    }

    // a Google item has no size before it is fetched; the queue asks again then
    const sizeIsKnown = typeof size === 'number' && size > 0;

    if (sizeIsKnown && !isUnlimited(maxFileSize) && size > Number(maxFileSize)) {
        return {
            code: 'reject-size',
            params: { name, size, limit: Number(maxFileSize) },
        };
    }

    return null;
}

/**
 * Two selections of the same file get the same key, so a file which is already
 * waiting is not queued a second time. The path is not available to a page, and
 * name, size and modification time together are as close as it gets.
 *
 * @param {{name: string, size: number, lastModified: number}} file
 * @return {string}
 */
export function fileKey({ name, size, lastModified }) {
    return `${name}|${size}|${lastModified}`;
}

/**
 * @param {string} locale
 * @param {number} digits
 * @return {Intl.NumberFormat}
 */
function numberFormat(locale, digits) {
    const options = { minimumFractionDigits: digits, maximumFractionDigits: digits };

    try {
        return new Intl.NumberFormat(locale, options);
    } catch (ignored) {
        // Joomla knows language tags Intl does not accept; a number in the
        // browser's own notation is better than a screen which does not start
        return new Intl.NumberFormat(undefined, options);
    }
}

/**
 * Writes a number of bytes the way a file manager does: 1024 based, B and KB
 * without decimals, MB and GB with one.
 *
 * @param {number} bytes
 * @param {string} locale a language tag, e.g. 'de-DE'
 * @return {string} '0 B' for everything which is not a number of bytes
 */
export function formatBytes(bytes, locale) {
    if (typeof bytes !== 'number' || !Number.isFinite(bytes) || bytes < 0) {
        return '0 B';
    }

    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < UNITS.length - 1) {
        value /= 1024;
        unit += 1;
    }

    const digits = (index) => (index < 2 ? 0 : 1);
    const scale = 10 ** digits(unit);

    // 1 048 575 bytes are 1023.999 KB, which rounds to "1,024 KB": say "1.0 MB"
    if (unit < UNITS.length - 1 && Math.round(value * scale) / scale >= 1024) {
        value /= 1024;
        unit += 1;
    }

    return numberFormat(locale, digits(unit)).format(value) + ' ' + UNITS[unit];
}
