/**
 * A number of bytes in words for a question like "Clear 3 caches (712 MB)?": B, KB, MB, GB and TB
 * with a factor of 1024, one decimal below 100 of a unit.
 *
 * @param {number} bytes
 * @returns {string}
 */
export function formatBytes(bytes) {
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let value = Number(bytes) || 0;
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return (unit === 0 || value >= 100 ? Math.round(value) : Math.round(value * 10) / 10) + ' ' + units[unit];
}
