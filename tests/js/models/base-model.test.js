'use strict';

const BaseModel = require('../../../public/js/models/base-model');

describe('BaseModel', () => {
    let model;

    beforeEach(() => {
        model = new BaseModel('/api/devices');
        global.fetch = jest.fn();
    });

    afterEach(() => {
        jest.restoreAllMocks();
    });

    // ── Constructor ───────────────────────────────────────────────────────────

    test('constructor stores _basePath', () => {
        expect(model._basePath).toBe('/api/devices');
    });

    // ── GET ───────────────────────────────────────────────────────────────────

    test('get() calls fetch with correct URL and GET method', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: true, data: [1, 2, 3], error: null }),
        });

        const result = await model.get('');
        expect(fetch).toHaveBeenCalledWith('/api/devices', { method: 'GET' });
        expect(result).toEqual([1, 2, 3]);
    });

    test('get("/suffix") appends the suffix to the base path', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: true, data: { id: 5 }, error: null }),
        });

        await model.get('/5');
        expect(fetch).toHaveBeenCalledWith('/api/devices/5', { method: 'GET' });
    });

    // ── POST ──────────────────────────────────────────────────────────────────

    test('post() calls fetch with POST, JSON Content-Type, and serialised body', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: true, data: { id: 99 }, error: null }),
        });

        const body = { name: 'Lamp', type: 'light' };
        const result = await model.post('', body);

        expect(fetch).toHaveBeenCalledWith('/api/devices', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        expect(result).toEqual({ id: 99 });
    });

    // ── PUT ───────────────────────────────────────────────────────────────────

    test('put() calls fetch with PUT method', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: true, data: null, error: null }),
        });

        await model.put('/5', { name: 'Updated' });
        expect(fetch).toHaveBeenCalledWith('/api/devices/5', expect.objectContaining({ method: 'PUT' }));
    });

    // ── DELETE ────────────────────────────────────────────────────────────────

    test('delete() calls fetch with DELETE method', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: true, data: null, error: null }),
        });

        await model.delete('/5');
        expect(fetch).toHaveBeenCalledWith('/api/devices/5', { method: 'DELETE' });
    });

    // ── Error handling ────────────────────────────────────────────────────────

    test('throws with response.error when success is false', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: false, data: null, error: 'Not found' }),
        });

        await expect(model.get('')).rejects.toThrow('Not found');
    });

    test('throws generic message when success is false and error is absent', async () => {
        global.fetch.mockResolvedValue({
            json: async () => ({ success: false, data: null }),
        });

        await expect(model.get('')).rejects.toThrow('API request failed.');
    });
});
