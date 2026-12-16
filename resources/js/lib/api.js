/**
 * Panggil REST API v1 MES. Mengembalikan { ok, status, json } tanpa melempar error HTTP.
 */
export async function api(path, { method = 'GET', body } = {}) {
    try {
        const response = await fetch(`/api/v1${path}`, {
            method,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: body ? JSON.stringify(body) : undefined,
        });
        const json = await response.json().catch(() => null);

        return { ok: response.ok, status: response.status, json };
    } catch {
        return { ok: false, status: 0, json: { message: 'Tidak dapat terhubung ke server.' } };
    }
}
