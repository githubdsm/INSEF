// Gráficas ligeras en HTML/CSS (sin librerías). Cada barra puede aplicar un filtro cruzado con un clic.

import { esc, pl } from './format.js';
import { S } from './state.js';

const isSel = (f, k) => f && Array.isArray(S.F[f]) && S.F[f].includes(String(k));

/**
 * Barras horizontales.
 * items: [{k, html, v, txt, tip}] · f: dimensión a filtrar al hacer clic (opcional) · cls: '' | 'r' | 'g'
 */
export function bars(items, f = null, cls = '') {
  if (!items.length) return '<p class="empty">Sin datos</p>';
  const mx = Math.max(...items.map((i) => Math.abs(i.v ?? 0)), 0) || 1;
  return `<div class="bars">${items.map((i) => {
    const w = Math.max(0, i.v ?? 0) / mx * 100;
    const attrs = f ? ` data-f="${esc(f)}" data-v="${esc(i.k)}"` : ' tabindex="-1"';
    return `<button type="button" class="bar${f ? ' c' : ''}${isSel(f, i.k) ? ' sel' : ''}"${attrs} title="${esc(i.tip || '')}">`
      + `<span class="n">${i.html ?? esc(i.k)}</span><span class="tr"><span class="t ${cls}" style="width:${w.toFixed(2)}%"></span></span>`
      + `<span class="x">${esc(i.txt)}</span></button>`;
  }).join('')}</div>`;
}

/** Rangos mínimo–máximo (para promedios sin ponderador). items: [{k, html, min, max, n}] */
export function ranges(items, f, fmt, unit = '') {
  if (!items.length) return '<p class="empty">Sin datos</p>';
  const mx = Math.max(...items.map((i) => i.max ?? 0), 0) || 1;
  return `<div class="bars">${items.map((i) => {
    const l = (i.min ?? 0) / mx * 100;
    const w = ((i.max ?? 0) - (i.min ?? 0)) / mx * 100;
    const txt = i.min === null ? 'N/D' : i.min === i.max ? fmt(i.min) : `${fmt(i.min)} – ${fmt(i.max)}`;
    const attrs = f ? ` data-f="${esc(f)}" data-v="${esc(i.k)}"` : ' tabindex="-1"';
    return `<button type="button" class="bar rg${f ? ' c' : ''}${isSel(f, i.k) ? ' sel' : ''}"${attrs} title="${esc(`${txt} ${unit} · ${i.n} registro(s)`)}">`
      + `<span class="n">${i.html ?? esc(i.k)}</span><span class="tr"><span class="t" style="left:${l.toFixed(2)}%;width:${w.toFixed(2)}%"></span></span>`
      + `<span class="x">${esc(txt)} <span class="cod">· ${i.n}</span></span></button>`;
  }).join('')}</div>`;
}

/** Columnas por periodo. series: [{name, cls, value:(p)=>number|null, fmt}] */
export function columns(periods, series, unit = '') {
  const ps = [...periods].sort((a, b) => a - b);
  if (!ps.length) return '<p class="empty">Sin datos</p>';
  const mx = Math.max(...series.flatMap((s) => ps.map((p) => s.value(p) ?? 0)), 0) || 1;
  return `<div class="leg">${series.map((s) => `<span><i class="${s.cls || ''}"></i>${esc(s.name)}</span>`).join('')}</div>`
    + `<div class="cols">${ps.map((p) => `<div class="cg">${series.map((s) => {
      const v = s.value(p);
      return `<div class="cc ${s.cls || ''}" style="height:${((v ?? 0) / mx * 85).toFixed(2)}%" title="${esc(`${s.name} · ${pl(p)}: ${s.fmt(v)} ${unit}`)}"><span>${esc(s.fmt(v))}</span></div>`;
    }).join('')}</div>`).join('')}</div>`
    + `<div class="cl">${ps.map((p) => `<div>${esc(pl(p))}</div>`).join('')}</div>`;
}

export const legend = (items) => `<div class="leg">${items.map(([cls, name]) => `<span><i class="${cls}"></i>${esc(name)}</span>`).join('')}</div>`;
