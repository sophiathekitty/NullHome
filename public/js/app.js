/**
 * app.js — NullHome application bootstrap.
 *
 * Instantiates all controllers and calls init() on each after the DOM is ready.
 * Emits 'app:ready' when all controllers have been initialised.
 */
document.addEventListener('DOMContentLoaded', () => {
    // Instantiate controllers here as the application grows.
    const controllers = [];

    controllers.forEach((ctrl) => ctrl.init());

    AppEvents.emit('app:ready', {});
});

if (typeof module !== 'undefined') {
    module.exports = {};
}
