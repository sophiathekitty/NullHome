'use strict';

const BaseView = require('../../../public/js/views/base-view');

describe('BaseView', () => {
    let view;

    beforeEach(() => {
        // Build a minimal DOM environment for every test.
        document.body.innerHTML = `
            <template id="test-tpl">
                <div class="card"><span class="card-title">title</span></div>
            </template>
            <div id="test-container"></div>
        `;
        view = new BaseView('test-tpl', 'test-container');
    });

    // ── Constructor ───────────────────────────────────────────────────────────

    test('constructor selects template by ID', () => {
        expect(view._template).toBe(document.getElementById('test-tpl'));
    });

    test('constructor selects container by ID', () => {
        expect(view._container).toBe(document.getElementById('test-container'));
    });

    // ── cloneTemplate ─────────────────────────────────────────────────────────

    test('cloneTemplate() returns a DocumentFragment', () => {
        const fragment = view.cloneTemplate();
        expect(fragment.nodeType).toBe(Node.DOCUMENT_FRAGMENT_NODE);
    });

    test('cloneTemplate() returns a deep clone containing template content', () => {
        const fragment = view.cloneTemplate();
        expect(fragment.querySelector('.card')).not.toBeNull();
    });

    test('successive clones are independent objects', () => {
        const a = view.cloneTemplate();
        const b = view.cloneTemplate();
        expect(a).not.toBe(b);
    });

    // ── clear ─────────────────────────────────────────────────────────────────

    test('clear() empties the container', () => {
        document.getElementById('test-container').innerHTML = '<p>some content</p>';
        view.clear();
        expect(document.getElementById('test-container').innerHTML).toBe('');
    });

    // ── render ────────────────────────────────────────────────────────────────

    test('render() throws requiring subclass override', () => {
        expect(() => view.render({})).toThrow('BaseView.render() must be implemented by subclass.');
    });
});
