export class HttpError extends Error {
    public readonly status: number;
    public readonly data: unknown;

    public constructor(status: number, data: unknown) {
        super(`HTTP ${status}`);
        this.name = 'HttpError';
        this.status = status;
        this.data = data;
    }
}

let csrfToken = '';

export function setCsrfToken(token: string): void {
    csrfToken = token;
}

export function currentPageUrl(): string {
    return window.location.href.split('#')[0];
}

export function extractErrorMessage(error: unknown, fallback: string): string {
    if (error instanceof HttpError && error.data && typeof error.data === 'object') {
        const record = error.data as { error?: unknown; message?: unknown };
        if (typeof record.error === 'string' && record.error.trim() !== '') {
            return record.error;
        }
        if (typeof record.message === 'string' && record.message.trim() !== '') {
            return record.message;
        }
    }

    return fallback;
}

function isSameOrigin(url: string): boolean {
    try {
        return new URL(url, window.location.origin).origin === window.location.origin;
    } catch {
        return false;
    }
}

export async function requestJson<T>(
    url: string,
    options: {
        method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
        body?: Record<string, unknown>;
        signal?: AbortSignal;
    } = {},
): Promise<{ status: number; data: T | null }> {
    const method = options.method ?? 'GET';
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    // Never leak the live CSRF token to third-party origins on custom external ActionItems.
    if (method !== 'GET' && csrfToken && isSameOrigin(url)) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    let payload: string | undefined;
    if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(options.body);
    }

    const response = await fetch(url, {
        method,
        headers,
        body: payload,
        credentials: 'same-origin',
        signal: options.signal,
    });

    if (response.status === 204) {
        return { status: 204, data: null };
    }

    let data: unknown = null;
    const contentType = response.headers.get('content-type') ?? '';
    if (contentType.includes('application/json')) {
        try {
            data = await response.json();
        } catch {
            data = null;
        }
    }

    if (!response.ok) {
        throw new HttpError(response.status, data);
    }

    return { status: response.status, data: data as T };
}
