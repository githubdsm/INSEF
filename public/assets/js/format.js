// Formatos y utilidades compartidas. Todo texto que viene de datos se escapa antes de insertarse como HTML.

export const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

const nf = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 });
const mf = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });

const ok = (x) => x !== null && x !== undefined && Number.isFinite(x);

/** Número entero con separadores. */
export const N = (x) => (ok(x) ? nf.format(x) : 'N/D');
/** Moneda MXN sin decimales. */
export const M = (x) => (ok(x) ? mf.format(x) : 'N/D');
const mc = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', notation: 'compact', maximumFractionDigits: 1 });
/** Moneda compacta para resúmenes ($59.5 M); el valor exacto va en el detalle. */
export const MC = (x) => (ok(x) ? mc.format(x) : 'N/D');
/** Porcentaje desde escala 0 a 1 (0.32 → 32.0%). Nunca multiplica dos veces. */
export const P = (x) => (ok(x) ? (x * 100).toFixed(1) + '%' : 'N/D');
/** Plazo en meses. */
export const MESES_FMT = (x) => (ok(x) ? x.toFixed(1) + ' meses' : 'N/D');

export const rate = (a, b) => (ok(a) && ok(b) && b !== 0 ? a / b : null);

export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/** Clave de comparación sin acentos ni mayúsculas. */
export const nk = (s) => String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();

/** Periodo compacto: p = año*100 + mes → "Ene 2026". */
export const pl = (p) => MESES[(p % 100) - 1].slice(0, 3) + ' ' + Math.floor(p / 100);

export const periodText = (rows) => {
  if (!rows.length) return 'sin registros';
  const ps = [...new Set(rows.map((r) => r.p))].sort((a, b) => a - b);
  return ps.length === 1 ? pl(ps[0]) : `${pl(ps[0])} – ${pl(ps[ps.length - 1])} (${ps.length} meses)`;
};

export const dateTime = (iso) => {
  if (!iso) return '—';
  const d = new Date(iso);
  return Number.isNaN(d.getTime()) ? '—' : d.toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' });
};

export const sum = (rows, f) => {
  let s = 0;
  let any = false;
  for (const r of rows) if (ok(r[f])) { s += r[f]; any = true; }
  return any ? s : null;
};

export const group = (rows, key) => {
  const g = new Map();
  for (const r of rows) {
    const k = typeof key === 'function' ? key(r) : r[key];
    if (!g.has(k)) g.set(k, []);
    g.get(k).push(r);
  }
  return g;
};

export const range = (rows, f) => {
  const v = rows.map((r) => r[f]).filter(ok);
  return { min: v.length ? Math.min(...v) : null, max: v.length ? Math.max(...v) : null, n: v.length };
};
