export function round(value, decimals = 0) {
    const factor = 10 ** decimals;
    return Math.round((value || 0) * factor) / factor;
}

function compare(a, b) {
    if (typeof a === "string" && typeof b === "string") {
        return a.localeCompare(b, undefined, { numeric: true, sensitivity: "base" });
    }
    if (a === b) return 0;
    if (a === undefined || a === null) return 1;
    if (b === undefined || b === null) return -1;
    return a < b ? -1 : 1;
}

/** Sorts an array or the values of an object, each key being a property name (prefixed by "-" to reverse) or a function */
export function sortBy(items, ...keys) {
    return Object.values(items || {}).sort((a, b) => {
        for (const key of keys) {
            const isFunction = typeof key === "function";
            const reverse = !isFunction && key.startsWith("-");
            const property = reverse ? key.slice(1) : key;
            const result = isFunction ? compare(key(a), key(b)) : compare(a[property], b[property]);
            if (result) {
                return reverse ? -result : result;
            }
        }
        return 0;
    });
}

export function keyBy(items, key) {
    return Object.fromEntries(items.map((item) => [item[key], item]));
}

const dateFormatter = new Intl.DateTimeFormat("en-GB", { dateStyle: "medium", timeStyle: "short" });

export function formatDate(date) {
    return date ? dateFormatter.format(new Date(date)) : null;
}
