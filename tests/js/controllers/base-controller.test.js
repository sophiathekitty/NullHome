'use strict';

const BaseController = require('../../../public/js/controllers/base-controller');

describe('BaseController', () => {
    let ctrl;

    beforeEach(() => {
        jest.useFakeTimers();
        ctrl = new BaseController();
    });

    afterEach(() => {
        jest.useRealTimers();
        jest.clearAllTimers();
    });

    // ── Constructor ───────────────────────────────────────────────────────────

    test('constructor sets _pollInterval to null', () => {
        expect(ctrl._pollInterval).toBeNull();
    });

    // ── init ──────────────────────────────────────────────────────────────────

    test('init() is a no-op that does not throw', () => {
        expect(() => ctrl.init()).not.toThrow();
    });

    // ── refresh ───────────────────────────────────────────────────────────────

    test('refresh() rejects with "must be implemented by subclass"', async () => {
        await expect(ctrl.refresh()).rejects.toThrow(
            'BaseController.refresh() must be implemented by subclass.'
        );
    });

    // ── startPolling ──────────────────────────────────────────────────────────

    test('startPolling() calls refresh() on an interval', () => {
        const refreshSpy = jest
            .spyOn(ctrl, 'refresh')
            .mockResolvedValue(undefined);

        ctrl.startPolling(1000);

        jest.advanceTimersByTime(3000);

        expect(refreshSpy).toHaveBeenCalledTimes(3);
    });

    test('startPolling() stores the interval ID (non-null)', () => {
        jest.spyOn(ctrl, 'refresh').mockResolvedValue(undefined);
        ctrl.startPolling(1000);
        expect(ctrl._pollInterval).not.toBeNull();
    });

    // ── stopPolling ───────────────────────────────────────────────────────────

    test('stopPolling() clears the interval and sets _pollInterval to null', () => {
        jest.spyOn(ctrl, 'refresh').mockResolvedValue(undefined);
        ctrl.startPolling(1000);
        ctrl.stopPolling();
        expect(ctrl._pollInterval).toBeNull();
    });

    test('stopPolling() with no active interval does not throw', () => {
        expect(() => ctrl.stopPolling()).not.toThrow();
    });

    test('startPolling() called twice does not stack intervals', () => {
        const refreshSpy = jest
            .spyOn(ctrl, 'refresh')
            .mockResolvedValue(undefined);

        ctrl.startPolling(1000);
        ctrl.startPolling(1000);

        jest.advanceTimersByTime(3000);

        // Should have been called exactly 3 times (only one active interval).
        expect(refreshSpy).toHaveBeenCalledTimes(3);
    });
});
