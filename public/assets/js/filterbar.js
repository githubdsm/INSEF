// Barra de filtros: listas con búsqueda y selección múltiple, en cascada.

import { DIM_LABELS, GLOBAL, MODULES, optionsFor } from './model.js';
import { esc } from './format.js';
import { S, ctxModules, label } from './state.js';

let openDim = null;
let search = '';

export function renderFilterBar(onChange) {
  const bar = document.getElementById('filterBar');
  const isData = S.view === 'panel' || MODULES[S.view];
  if (!isData || !S.data) { bar.hidden = true; bar.innerHTML = ''; return; }
  bar.hidden = false;
  const mods = ctxModules();
  const own = MODULES[S.view] ? MODULES[S.view].dims : [];
  const dims = [...GLOBAL, ...own];

  const html = dims.map((d) => {
    const opts = optionsFor(S.R, mods, d, S.F);
    const sel = S.F[d] || [];
    const valid = new Set(opts.map(([v]) => v));
    const missingSel = sel.filter((v) => !valid.has(v));
    const text = sel.length === 0 ? 'Todos' : sel.length <= 2 ? sel.map((v) => label(d, v)).join(', ') : `${sel.length} seleccionados`;
    const q = openDim === d ? search.toLowerCase() : '';
    const list = [...opts.map(([v, n]) => [v, n, true]), ...missingSel.map((v) => [v, 0, false])]
      .filter(([v]) => !q || label(d, v).toLowerCase().includes(q) || v.toLowerCase().includes(q));
    return `<div class="ms${own.includes(d) ? ' sp' : ''}" data-ms="${d}">`
      + `<span class="lab" id="lab-${d}">${esc(DIM_LABELS[d])} · ${opts.length}</span>`
      + `<button type="button" class="msb${sel.length ? ' on' : ''}${missingSel.length ? ' miss' : ''}" id="f-${d}" aria-haspopup="true" aria-expanded="${openDim === d}" aria-describedby="lab-${d}" title="${esc(text)}">${esc(text)}</button>`
      + `<div class="msp"${openDim === d ? '' : ' hidden'}>`
      + `<input type="search" id="q-${d}" placeholder="Buscar…" value="${esc(openDim === d ? search : '')}" aria-label="Buscar en ${esc(DIM_LABELS[d])}">`
      + `<div class="msl">${list.map(([v, n, ok]) => `<label><input type="checkbox" data-d="${d}" value="${esc(v)}"${sel.includes(v) ? ' checked' : ''}>`
        + `<span>${esc(label(d, v))}</span><small>${ok ? n : 'sin registros aquí'}</small></label>`).join('') || '<p class="cod" style="padding:8px">Sin coincidencias</p>'}</div>`
      + `<div class="msa"><button type="button" class="link" data-all="${d}">Todos</button><button type="button" class="link" data-close>Listo</button></div>`
      + '</div></div>';
  }).join('');

  const active = Object.keys(S.F).filter((d) => S.F[d]?.length);
  const chips = `<div class="chips">${active.length
    ? `Filtros activos: ${active.flatMap((d) => S.F[d].map((v) => `<button class="chip" type="button" data-chip="${d}" data-v="${esc(v)}" aria-label="Quitar ${esc(DIM_LABELS[d])}: ${esc(label(d, v))}">${esc(DIM_LABELS[d])}: ${esc(label(d, v))} ×</button>`)).join('')}<button class="link" type="button" data-action="clear">Limpiar filtros</button>`
    : `Sin filtros: se muestra todo el historial${S.view === 'panel' ? ' de los cuatro módulos' : ' del módulo'}`}`
    + `<label class="tog"><input type="checkbox" id="showCodes"${S.showCodes ? ' checked' : ''}> Mostrar códigos</label></div>`;

  bar.innerHTML = html + chips;
  if (openDim) {
    const input = document.getElementById(`q-${openDim}`);
    if (input) { input.focus(); input.setSelectionRange(input.value.length, input.value.length); }
  }
  bar.onclick = (e) => handleClick(e, onChange);
  bar.onchange = (e) => {
    const cb = e.target.closest('input[type=checkbox][data-d]');
    if (cb) {
      const d = cb.dataset.d;
      const set = new Set(S.F[d] || []);
      if (cb.checked) set.add(cb.value); else set.delete(cb.value);
      S.F[d] = [...set];
      onChange();
    }
  };
  bar.oninput = (e) => {
    if (e.target.matches('input[type=search]')) { search = e.target.value; renderFilterBar(onChange); }
  };
}

function handleClick(e, onChange) {
  const t = e.target;
  const btn = t.closest('.msb');
  if (btn) {
    const d = btn.closest('[data-ms]').dataset.ms;
    openDim = openDim === d ? null : d;
    search = '';
    renderFilterBar(onChange);
    return;
  }
  const all = t.closest('[data-all]');
  if (all) { delete S.F[all.dataset.all]; onChange(); return; }
  if (t.closest('[data-close]')) { closeFilters(onChange); return; }
  const chip = t.closest('[data-chip]');
  if (chip) {
    const d = chip.dataset.chip;
    S.F[d] = (S.F[d] || []).filter((v) => v !== chip.dataset.v);
    onChange();
  }
}

export function closeFilters(onChange) {
  if (openDim === null) return;
  const d = openDim;
  openDim = null;
  search = '';
  renderFilterBar(onChange);
  document.getElementById(`f-${d}`)?.focus();
}

export const isOpen = () => openDim !== null;
