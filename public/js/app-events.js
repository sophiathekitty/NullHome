/**
 * AppEvents — static event dispatcher for the NullHome application.
 *
 * Provides a lightweight publish/subscribe system. All subscribers registered
 * under the wildcard name '*' receive every event, called with
 * (eventName, payload) as arguments.
 */
class AppEvents {
    /** @type {Object.<string, Function[]>} */
    static #listeners = {};

    /**
     * Registers a listener for the given event name.
     *
     * @param {string}   eventName The event to listen for (or '*' for all events).
     * @param {Function} callback  Function to call when the event is emitted.
     * @returns {void}
     */
    static on(eventName, callback) {
        if (!AppEvents.#listeners[eventName]) {
            AppEvents.#listeners[eventName] = [];
        }
        AppEvents.#listeners[eventName].push(callback);
    }

    /**
     * Removes a previously registered listener.
     *
     * @param {string}   eventName The event name.
     * @param {Function} callback  The exact function reference to remove.
     * @returns {void}
     */
    static off(eventName, callback) {
        if (!AppEvents.#listeners[eventName]) return;
        AppEvents.#listeners[eventName] = AppEvents.#listeners[eventName].filter(
            (cb) => cb !== callback
        );
    }

    /**
     * Emits an event, calling all registered listeners for that event and all
     * wildcard ('*') listeners.
     *
     * @param {string} eventName The event name.
     * @param {Object} [payload={}] Data to pass to the listeners.
     * @returns {void}
     */
    static emit(eventName, payload = {}) {
        const specific = AppEvents.#listeners[eventName] ?? [];
        specific.forEach((cb) => cb(payload));

        const wildcards = AppEvents.#listeners['*'] ?? [];
        wildcards.forEach((cb) => cb(eventName, payload));
    }
}

if (typeof module !== 'undefined') {
    module.exports = AppEvents;
}
