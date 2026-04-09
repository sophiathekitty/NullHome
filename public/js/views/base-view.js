/**
 * BaseView — base class for all NullHome front-end views.
 *
 * Manages a <template> element and a container element identified by their
 * HTML IDs. Subclasses must implement render().
 */
class BaseView {
    /**
     * @param {string} templateId  ID of the <template> element to clone.
     * @param {string} containerId ID of the DOM element that receives rendered output.
     */
    constructor(templateId, containerId) {
        this._template  = document.getElementById(templateId);
        this._container = document.getElementById(containerId);
    }

    /**
     * Returns a deep clone of the template's content as a DocumentFragment.
     *
     * @returns {DocumentFragment}
     */
    cloneTemplate() {
        return this._template.content.cloneNode(true);
    }

    /**
     * Empties the container element.
     *
     * @returns {void}
     */
    clear() {
        this._container.innerHTML = '';
    }

    /**
     * Renders data into the container. Subclasses must override this method.
     *
     * @param {*} _data The data to render.
     * @returns {void}
     * @throws {Error} Always — subclasses must implement render().
     */
    render(_data) {
        throw new Error('BaseView.render() must be implemented by subclass.');
    }
}

if (typeof module !== 'undefined') {
    module.exports = BaseView;
}
