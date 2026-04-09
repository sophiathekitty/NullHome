/**
 * BaseModel — HTTP client base class for NullHome front-end models.
 *
 * Wraps the Fetch API and unwraps the standard API envelope
 * ({ success, data, error }). Callers always receive the unwrapped data;
 * errors in the envelope are thrown as Error instances.
 */
class BaseModel {
    /**
     * @param {string} basePath Base URL path for the resource (e.g. '/api/devices').
     */
    constructor(basePath) {
        this._basePath = basePath;
    }

    /**
     * Performs a GET request.
     *
     * @async
     * @param {string} [path=''] Additional path to append to the base path.
     * @returns {Promise<*>} Unwrapped response data.
     */
    async get(path = '') {
        return this.request('GET', path);
    }

    /**
     * Performs a POST request.
     *
     * @async
     * @param {string} path Additional path to append to the base path.
     * @param {*}      body Request body (will be JSON-serialised).
     * @returns {Promise<*>} Unwrapped response data.
     */
    async post(path, body) {
        return this.request('POST', path, body);
    }

    /**
     * Performs a PUT request.
     *
     * @async
     * @param {string} path Additional path to append to the base path.
     * @param {*}      body Request body (will be JSON-serialised).
     * @returns {Promise<*>} Unwrapped response data.
     */
    async put(path, body) {
        return this.request('PUT', path, body);
    }

    /**
     * Performs a DELETE request.
     *
     * @async
     * @param {string} path Additional path to append to the base path.
     * @returns {Promise<*>} Unwrapped response data.
     */
    async delete(path) {
        return this.request('DELETE', path);
    }

    /**
     * Performs an HTTP request and unwraps the standard API envelope.
     *
     * This is the ONLY method that reads response.success, response.data, and
     * response.error. If response.success is false, throws an Error using
     * response.error (or a generic message when error is absent).
     *
     * @async
     * @param {string} method HTTP method (GET, POST, PUT, DELETE).
     * @param {string} path   Path to append to the base path.
     * @param {*}      [body] Optional request body.
     * @returns {Promise<*>} Unwrapped data from response.data.
     * @throws {Error} When response.success is false.
     */
    async request(method, path, body) {
        /** @type {RequestInit} */
        const options = { method };

        if (body !== undefined) {
            options.headers = { 'Content-Type': 'application/json' };
            options.body    = JSON.stringify(body);
        }

        const response = await fetch(this._basePath + path, options);
        const json     = await response.json();

        if (!json.success) {
            throw new Error(json.error ?? 'API request failed.');
        }

        return json.data;
    }
}

if (typeof module !== 'undefined') {
    module.exports = BaseModel;
}
