import { reactive, toRefs } from "vue";
import axios from "axios";

axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

// Asks the OVHcloud API for expanded object lists, ie. full objects instead of a list of ids
const LIST_HEADERS = {
    "X-Pagination-Mode": "CachedObjectList-Pages",
    "X-Pagination-Size": 50000,
};

// Each request holds a PHP worker while the OVHcloud API answers, don't take them all
const MAX_CONCURRENT_REQUESTS = 12;
let running = 0;
const waiting = [];

async function limited(callback) {
    if (running >= MAX_CONCURRENT_REQUESTS) {
        await new Promise((resolve) => waiting.push(resolve));
    } else {
        running++;
    }
    try {
        return await callback();
    } finally {
        // The slot is handed over to the next waiting request, if any
        const next = waiting.shift();
        next ? next() : running--;
    }
}

export function httpRequester() {
    const state = reactive({
        loading: false,
        errors: null,
    });
    let pending = 0;

    const get = (url, options = {}) => request({ url, method: "get" }, options);
    const getList = (url, options = {}) => request({ url, method: "get", headers: LIST_HEADERS }, options);

    /** Returns undefined when the request fails, the error being displayed unless it's a silent one */
    const request = async (config, { silent = false } = {}) => {
        const key = JSON.stringify(config);
        pending++;
        state.loading = true;
        try {
            const response = await limited(() => axios.request(config));
            if (state.errors) {
                delete state.errors[key];
            }
            return response.data;
        } catch (err) {
            if (!silent) {
                state.errors = { ...state.errors, [key]: getErrorsFromAxiosException(err) };
            }
        } finally {
            pending--;
            state.loading = pending > 0;
        }
    };

    return { ...toRefs(state), request, get, getList };
}

const STATUS_MESSAGES = {
    401: "Your session has expired, please sign in again",
    403: "Access refused",
    404: "Page not found",
    405: "Method not allowed",
    419: "Your session has expired, please reload the page",
};

export default function getErrorsFromAxiosException(err) {
    const { config, response, request } = err;
    let message = err.message;
    if (response) {
        message = response.data?.message || STATUS_MESSAGES[response.status] || `Error ${response.status}`;
    } else if (request) {
        message = "No answer from the server, check your connection";
    }
    return { config, message, errors: response?.data?.errors };
}
