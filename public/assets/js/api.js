// Comunicación con el backend PHP. El token CSRF solo vive en memoria.

const base = document.documentElement.dataset.base || '';
let csrf = '';

export const url = (path) => `${base}/${path}`;

async function parse(res) {
  try { return await res.json(); } catch { return {}; }
}

function fail(res, body) {
  const e = new Error(body.message || `Error ${res.status}`);
  e.status = res.status;
  e.body = body;
  return e;
}

export async function loadStatus() {
  const res = await fetch(url('api/status.php'), { credentials: 'same-origin', cache: 'no-store' });
  const body = await parse(res);
  if (!res.ok) throw fail(res, body);
  csrf = body.csrf || '';
  return body;
}

export async function getJson(path) {
  const res = await fetch(url(path), { credentials: 'same-origin', cache: 'no-cache' });
  const body = await parse(res);
  if (!res.ok) throw fail(res, body);
  return body;
}

/** POST JSON con CSRF. Si la sesión expiró, renueva el token y reintenta una vez. */
export async function post(path, data = {}, { blob = false, retried = false } = {}) {
  const res = await fetch(url(path), {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
    body: JSON.stringify(data),
  });
  if (blob && res.ok) return res.blob();
  const body = await parse(res);
  if (res.status === 403 && body.error === 'CSRF' && !retried) {
    await loadStatus();
    return post(path, data, { blob, retried: true });
  }
  if (body.csrf) csrf = body.csrf;
  if (!res.ok) throw fail(res, body);
  return body;
}
