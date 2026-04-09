/**
 * BaseController — base class for all NullHome front-end controllers.
 *
 * Manages an optional polling interval that repeatedly calls refresh().
 * Subclasses must override refresh() to fetch and re-render data.
 */
class BaseController {
    /**
     * Initialises the controller with no active poll interval.
     */
    constructor() {
        this._pollInterval = null;
    }

    /**
     * Lifecycle hook called once when the controller is ready to run.
     * Subclasses should override this to set up event listeners and render
     * initial state.
     *
     * @returns {void}
     */
    init() {}

    /**
     * Fetches fresh data and updates the view. Subclasses must implement this.
     *
     * @async
     * @returns {Promise<void>}
     * @throws {Error} Always — subclasses must implement refresh().
     */
    async refresh() {
        throw new Error('BaseController.refresh() must be implemented by subclass.');
    }

    /**
     * Starts polling by calling refresh() on a fixed interval.
     * If polling is already active, the existing interval is cleared first
     * so that only one interval is ever running.
     *
     * @param {number} intervalMs Interval in milliseconds between refresh calls.
     * @returns {void}
     */
    startPolling(intervalMs) {
        this.stopPolling();
        this._pollInterval = setInterval(() => {
            this.refresh();
        }, intervalMs);
    }

    /**
     * Stops the active polling interval and resets the reference to null.
     * Safe to call even when no interval is active.
     *
     * @returns {void}
     */
    stopPolling() {
        if (this._pollInterval !== null) {
            clearInterval(this._pollInterval);
            this._pollInterval = null;
        }
    }
}

if (typeof module !== 'undefined') {
    module.exports = BaseController;
}
