// Estado compartido de la aplicación y etiquetas de catálogos.

import { CATALOG_DIMS, MODULES } from './model.js';
import { MESES, esc } from './format.js';

export const S = {
  view: 'panel',
  F: {},
  data: null, // JSON de api/data.php (null si aún no hay datos)
  R: { bancos: [], creditos: [], seguros: [], bhbb: [] },
  catalogs: { version: 0, entries: {}, dimensions: {} },
  status: null,
  showCodes: false,
  creditMetric: 'engPct',
  notice: '',
};

try { S.showCodes = localStorage.getItem('insef.showCodes') === '1'; } catch { /* almacenamiento no disponible */ }
export function setShowCodes(v) {
  S.showCodes = v;
  try { localStorage.setItem('insef.showCodes', v ? '1' : '0'); } catch { /* sin almacenamiento */ }
}

/** Contexto de filtros: el módulo actual, o los cuatro en el panel general. */
export const ctxModules = () => (MODULES[S.view] ? [S.view] : Object.keys(MODULES));

const catName = (d, v) => (CATALOG_DIMS.includes(d) ? S.catalogs.entries?.[d]?.[v] : null) || null;

/** Etiqueta en texto: nombre del catálogo (y código si se pidió); si no hay equivalencia, el código. Nunca se inventa un nombre. */
export function label(d, v) {
  if (v === null || v === undefined) return 'N/D';
  if (d === 'mes') return MESES[Number(v) - 1] ?? String(v);
  const name = catName(d, String(v));
  if (!name) return String(v);
  return S.showCodes ? `${name} (${v})` : name;
}

/** Etiqueta en HTML con el código como dato secundario. */
export function labelHtml(d, v) {
  if (v === null || v === undefined) return 'N/D';
  const name = catName(d, String(v));
  if (name && S.showCodes) return `${esc(name)} <span class="cod">${esc(v)}</span>`;
  return esc(label(d, v));
}
