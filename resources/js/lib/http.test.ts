import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { extractErrorMessage, HttpError, requestJson, setCsrfToken } from './http';

describe('http helpers', () => {
    beforeEach(() => {
        setCsrfToken('secret-csrf-token');
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('sends CSRF token only to same-origin endpoints', async () => {
        const fetchMock = vi.fn().mockResolvedValue(
            new Response(JSON.stringify({ ok: true }), {
                status: 200,
                headers: { 'Content-Type': 'application/json' },
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        await requestJson('/!/statamic-admin-bar/actions/test', { method: 'POST', body: {} });
        const sameOriginHeaders = fetchMock.mock.calls[0]?.[1]?.headers as Record<string, string>;
        expect(sameOriginHeaders['X-CSRF-TOKEN']).toBe('secret-csrf-token');

        await requestJson('https://external.example/webhook', { method: 'POST', body: {} });
        const crossOriginHeaders = fetchMock.mock.calls[1]?.[1]?.headers as Record<string, string>;
        expect(crossOriginHeaders['X-CSRF-TOKEN']).toBeUndefined();
    });

    it('extracts structured server error messages with fallback', () => {
        expect(extractErrorMessage(new HttpError(422, { error: 'Invalid URL' }), 'Fallback')).toBe('Invalid URL');
        expect(extractErrorMessage(new HttpError(500, { message: 'Server error' }), 'Fallback')).toBe('Server error');
        expect(extractErrorMessage(new Error('network'), 'Fallback')).toBe('Fallback');
    });
});
