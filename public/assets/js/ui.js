// Componentes de interfaz: tarjetas, KPI, tablas con exportación, avisos.

import { esc } from './format.js';
import { S } from './state.js';

export const kpi = (l, v, u, hi = false) =>
  `<div class="card kpi${hi ? ' hi' : ''}"><div class="l">${esc(l)}</div><div class="v">${esc(v)}</div><div class="u">${esc(u)}</div></div>`;

/** body es HTML ya construido de forma segura. */
export const card = (title, sub, body, wide = false) =>
  `<div class="card${wide ? ' wide' : ''}"><h3>${esc(title)}</h3>${sub ? `<p class="sub">${esc(sub)}</p>` : ''}${body}</div>`;

export const header = (title, subHtml) =>
  `<div class="hd"><div><h1>${esc(title)}</h1><p>${subHtml}</p></div></div>${S.notice ? `<div class="note">${esc(S.notice)}</div>` : ''}`;

export const note = (html, cls = '') => `<div class="note ${cls}">${html}</div>`;

/** Tablas registradas para exportar: id → {title, columns, rows} */
export const TABLES = new Map();

/**
 * Tabla con exportación a CSV, Excel e impresión.
 * cols: [{h, num?:bool, exp?:'pct'|'num'|'text'}] · rows: [{cells:[html...], raw:[valor...]}]
 */
export function table(id, title, cols, rows, limit = 200) {
  TABLES.set(id, {
    title,
    columns: cols.map((c) => (c.exp === 'pct' ? `${c.h} (%)` : c.h)),
    rows: rows.map((r) => r.raw.map((v, i) => (cols[i].exp === 'pct' && v !== null && v !== undefined ? Math.round(v * 10000) / 100 : v))),
  });
  const shown = rows.slice(0, limit);
  return `<div class="scroll"><table class="stack"><thead><tr>${cols.map((c) => `<th${c.num ? ' class="n"' : ''}>${esc(c.h)}</th>`).join('')}</tr></thead>`
    + `<tbody>${shown.map((r) => `<tr>${r.cells.map((c, i) => `<td class="${cols[i].num ? 'n' : ''}${c === 'N/D' ? ' d' : ''}">${c}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`
    + `<div class="tbar"><p class="fmt">${rows.length} renglones${rows.length > limit ? ` · se muestran ${limit}; la exportación incluye todos` : ''}</p>`
    + `<button class="btn sec sm" type="button" data-export="csv" data-t="${esc(id)}">CSV</button>`
    + `<button class="btn sec sm" type="button" data-export="xlsx" data-t="${esc(id)}">Excel</button>`
    + `<button class="btn sec sm" type="button" data-export="print">Imprimir / PDF</button></div>`;
}

let toastTimer = null;
export function toast(msg, ms = 6000) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.hidden = true; }, ms);
}

export const emptyModule = (title) => `<div class="card empty"><h3>${esc(title)} no tiene registros para esta selección</h3>`
  + '<p>El periodo o la combinación de filtros globales no existe en esta pestaña del Excel.</p>'
  + '<button class="btn sec" type="button" data-action="clear-global">Quitar filtros globales</button></div>';
