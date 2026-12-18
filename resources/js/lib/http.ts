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

export async function requestJson<T>(
    url: string,
    options: {
        method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
        body?: Record<string, unknown>;
    } = {},
): Promise<T> {
    const method = options.method ?? 'GET';
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (method !== 'GET' && csrfToken) {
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
    });

    const contentType = response.headers.get('content-type') ?? '';
    const data: unknown = contentType.includes('application/json') ? await response.json() : null;

    if (!response.ok) {
        throw new HttpError(response.status, data);
    }

    return data as T;
}
