// Controlador principal: carga de datos, navegación, filtros, actualización manual y exportaciones.

import { getJson, loadStatus, post, url } from './api.js';
import { DIM_LABELS, GLOBAL, MODULES, adaptToModule, buildRows, filtersToParams, paramsToFilters, prune } from './model.js';
import { dateTime, esc } from './format.js';
import { S, ctxModules, label, setShowCodes } from './state.js';
import { closeFilters, isOpen, renderFilterBar } from './filterbar.js';
import { TABLES, toast } from './ui.js';
import * as panel from './views/panel.js';
import * as bancos from './views/bancos.js';
import * as creditos from './views/creditos.js';
import * as seguros from './views/seguros.js';
import * as bhbb from './views/bhbb.js';
import * as catalogos from './views/catalogos.js';
import * as estado from './views/estado.js';

const VIEWS = { panel, bancos, creditos, seguros, bhbb, catalogos, estado };
let failedReport = null;

/* ---------- carga ---------- */

async function loadData() {
  try {
    const data = await getJson('api/data.php');
    S.data = data;
    S.R = buildRows(data);
  } catch (e) {
    if (e.status !== 404) throw e;
    S.data = null;
    S.R = buildRows(null);
  }
}

async function loadCatalogs() {
  try { S.catalogs = await getJson('api/catalogs.php'); } catch { /* sin catálogos: se muestran códigos */ }
}

async function loadAll() {
  S.status = await loadStatus();
  await Promise.all([loadData(), loadCatalogs()]);
  failedReport = null;
  const la = S.status.lastAttempt;
  if (la && la.result === 'failed' && la.id) {
    try { failedReport = await getJson(`api/report.php?id=${encodeURIComponent(la.id)}`); } catch { /* reporte ya rotado */ }
  }
}

/* ---------- navegación y filtros ---------- */

function readUrl() {
  const { view, F } = paramsToFilters(location.search);
  S.view = VIEWS[view] ? view : 'panel';
  S.F = F;
  // Periodo inicial: el año más reciente con datos y todos sus meses.
  if (!Object.keys(F).length && S.data) {
    const years = Object.values(S.R).flat().map((r) => r.anio);
    if (years.length) S.F.anio = [String(Math.max(...years))];
  }
  adaptToModule(S.F, MODULES[S.view] ? S.view : null);
}

function writeUrl(push = false) {
  const q = '?' + filtersToParams(S.view, S.F).toString();
  if (q !== location.search) history[push ? 'pushState' : 'replaceState'](null, '', q);
}

function go(view) {
  if (!VIEWS[view] || view === S.view) return;
  const dropped = adaptToModule(S.F, MODULES[view] ? view : null);
  S.view = view;
  S.notice = dropped.length ? `Se quitó el filtro ${dropped.map((d) => DIM_LABELS[d]).join(', ')} porque no aplica en este módulo.` : '';
  writeUrl(true);
  render();
  scrollTo(0, 0);
}

function onFiltersChanged() {
  const removed = prune(S.R, ctxModules(), S.F);
  S.notice = removed.length ? `Se quitó ${removed.map(([d, v]) => `${DIM_LABELS[d]}: ${label(d, v)}`).join(', ')} porque ya no tiene registros con la selección actual.` : '';
  writeUrl();
  render();
}

/* ---------- render ---------- */

function renderHeader() {
  const st = S.status || {};
  const dot = document.getElementById('syncDot');
  const txt = document.getElementById('syncText');
  const ls = st.lastSuccess;
  const la = st.lastAttempt;
  dot.className = 'dot ' + (la?.result === 'failed' ? 'bad' : ls ? (ls.result === 'warnings' ? 'warn' : 'ok') : '');
  txt.textContent = st.running ? 'Actualización en curso…'
    : ls ? `Actualizado ${dateTime(ls.at)}${la?.result === 'failed' ? ' · último intento fallido' : ''}`
      : 'Sin datos todavía';
  document.querySelectorAll('#nav a').forEach((a) => a.toggleAttribute('aria-current', a.dataset.v === S.view));
}

function render() {
  TABLES.clear();
  renderHeader();
  renderFilterBar(onFiltersChanged);
  const app = document.getElementById('app');
  const needsData = S.view === 'panel' || MODULES[S.view];
  if (needsData && !S.data) {
    app.innerHTML = '<div class="card empty"><h3>Aún no hay información cargada</h3><p>Presione “Actualizar información” para leer el Excel de SharePoint.</p></div>';
  } else {
    app.innerHTML = S.view === 'estado' ? estado.render(failedReport) : VIEWS[S.view].render();
  }
  if (S.view === 'catalogos') {
    const link = document.getElementById('backupLink');
    if (link) link.href = url('api/admin/catalogs-backup.php');
  }
  S.notice = '';
  document.title = `${S.view === 'panel' ? 'Panel general' : (MODULES[S.view]?.title || document.querySelector(`#nav a[data-v="${S.view}"]`)?.textContent || '')} · Inteligencia Comercial`;
}

/* ---------- acciones ---------- */

async function refresh() {
  const btn = document.getElementById('refreshBtn');
  btn.disabled = true;
  btn.textContent = 'Actualizando…';
  document.getElementById('syncText').textContent = 'Leyendo el Excel de SharePoint…';
  try {
    const r = await post('api/refresh.php');
    await loadAll();
    toast(r.result === 'warnings' ? `Actualización exitosa con ${r.warnings} advertencia(s). Detalle en Estado de actualización.` : 'Actualización exitosa.');
  } catch (e) {
    if (e.status === 422) {
      await loadAll();
      toast('La actualización falló y se conservaron los datos anteriores. Detalle en Estado de actualización.', 9000);
    } else {
      toast(e.message || 'No se pudo actualizar.', 9000);
      try { S.status = await loadStatus(); } catch { /* sin conexión */ }
    }
  } finally {
    btn.disabled = false;
    btn.textContent = 'Actualizar información';
    render();
  }
}

function filtersForExport() {
  const rows = [['Vista', MODULES[S.view]?.title || 'Panel general']];
  for (const d of [...GLOBAL, ...(MODULES[S.view]?.dims || [])]) {
    rows.push([DIM_LABELS[d], S.F[d]?.length ? S.F[d].map((v) => label(d, v)).join(', ') : 'Todos']);
  }
  if (S.data) rows.push(['Datos', `Versión ${S.data.version} · ${S.data.source?.file || ''}`]);
  return rows;
}

function download(blob, filename) {
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
}

const fileBase = () => `insef-${S.view}-${new Date().toLocaleDateString('sv-SE')}`;

async function exportTable(kind, id) {
  const t = TABLES.get(id);
  if (!t) return;
  if (kind === 'csv') {
    const q = (v) => {
      if (v === null || v === undefined) return '';
      let s = String(v);
      if (/^[=+\-@\t\r]/.test(s) && typeof v !== 'number') s = "'" + s; // evita fórmulas al abrir en Excel
      return /[",\n;]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
    };
    const lines = [[t.title], [`Generado: ${new Date().toLocaleString('es-MX')}`], ...filtersForExport(), [], t.columns, ...t.rows];
    download(new Blob(['\ufeff' + lines.map((l) => l.map(q).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' }), `${fileBase()}.csv`);
  } else {
    try {
      const blob = await post('api/export.php', { title: t.title, filename: fileBase(), filters: filtersForExport(), columns: t.columns, rows: t.rows }, { blob: true });
      download(blob, `${fileBase()}.xlsx`);
    } catch (e) {
      toast(e.message || 'No se pudo generar el archivo de Excel.');
    }
  }
}

function printView() {
  const head = document.getElementById('printHead');
  head.innerHTML = `<b>${esc(MODULES[S.view]?.title || 'Panel general')}</b> · generado ${esc(new Date().toLocaleString('es-MX'))}<br>`
    + filtersForExport().slice(1).map(([k, v]) => `${esc(k)}: ${esc(v)}`).join(' · ');
  window.print();
}

async function saveCatalogs() {
  const entries = catalogos.collectEntries();
  catalogos.ui.error = '';
  try {
    const r = await post('api/admin/catalogs.php', { baseVersion: S.catalogs.version, entries });
    S.catalogs = { ...S.catalogs, version: r.version, updatedAt: r.updatedAt, updatedBy: r.updatedBy, entries: r.entries };
    catalogos.ui.draft = null;
    toast('Catálogos guardados.');
  } catch (e) {
    catalogos.ui.draft = entries;
    catalogos.ui.error = e.message;
    if (e.status === 401) S.status.isAdmin = false;
  }
  render();
}

async function login(password) {
  catalogos.ui.error = '';
  try {
    await post('api/admin/login.php', { password });
    S.status = await loadStatus();
  } catch (e) {
    catalogos.ui.error = e.message;
  }
  render();
  document.getElementById(S.status?.isAdmin ? 'onlyMissing' : 'adminPassword')?.focus();
}

async function logout() {
  try { await post('api/admin/logout.php'); } catch { /* ya expiró */ }
  S.status = await loadStatus();
  catalogos.ui.draft = null;
  render();
}

/* ---------- eventos ---------- */

document.addEventListener('click', (e) => {
  const t = e.target;
  if (isOpen() && !t.closest('.ms')) closeFilters(onFiltersChanged);

  const nav = t.closest('#nav a, [data-nav]');
  if (nav && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
    e.preventDefault();
    go(nav.dataset.v || nav.dataset.nav);
    return;
  }
  const f = t.closest('[data-f]');
  if (f && f.dataset.f) {
    const d = f.dataset.f;
    const v = f.dataset.v;
    S.F[d] = (S.F[d] || []).includes(v) && S.F[d].length === 1 ? [] : [v];
    onFiltersChanged();
    return;
  }
  const metric = t.closest('[data-metric]');
  if (metric) { S.creditMetric = metric.dataset.metric; render(); return; }
  const exp = t.closest('[data-export]');
  if (exp) {
    if (exp.dataset.export === 'print') printView(); else exportTable(exp.dataset.export, exp.dataset.t);
    return;
  }
  const action = t.closest('[data-action]')?.dataset.action;
  if (action === 'clear') { S.F = {}; onFiltersChanged(); }
  else if (action === 'clear-global') { GLOBAL.forEach((d) => delete S.F[d]); onFiltersChanged(); }
  else if (action === 'save-catalogs') saveCatalogs();
  else if (action === 'logout') logout();
});

document.addEventListener('change', (e) => {
  if (e.target.id === 'showCodes') { setShowCodes(e.target.checked); render(); }
  if (e.target.id === 'onlyMissing') { catalogos.ui.draft = catalogos.collectEntries(); catalogos.ui.onlyMissing = e.target.checked; render(); }
});

document.addEventListener('input', (e) => {
  if (e.target.matches('input[data-cat]')) e.target.classList.toggle('has', e.target.value.trim() !== '');
});

document.addEventListener('submit', (e) => {
  if (e.target.id === 'loginForm') {
    e.preventDefault();
    login(document.getElementById('adminPassword').value);
  }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && isOpen()) closeFilters(onFiltersChanged);
});

window.addEventListener('popstate', () => { readUrl(); render(); });
window.addEventListener('beforeprint', () => { if (!document.getElementById('printHead').innerHTML) printViewHeadOnly(); });
window.addEventListener('afterprint', () => { document.getElementById('printHead').innerHTML = ''; });

function printViewHeadOnly() {
  document.getElementById('printHead').innerHTML = `<b>${esc(MODULES[S.view]?.title || 'Panel general')}</b> · generado ${esc(new Date().toLocaleString('es-MX'))}<br>`
    + filtersForExport().slice(1).map(([k, v]) => `${esc(k)}: ${esc(v)}`).join(' · ');
}

document.getElementById('refreshBtn').addEventListener('click', refresh);

// Etiquetas de columna para tablas apiladas en pantallas angostas.
new MutationObserver(() => {
  for (const c of document.querySelectorAll('.stack td:not([data-l])')) {
    let i = 0; let p = c;
    while ((p = p.previousElementSibling)) i += p.colSpan;
    c.dataset.l = c.closest('table').rows[0].cells[i]?.textContent || '';
  }
}).observe(document.getElementById('app'), { childList: true, subtree: true });

/* ---------- arranque ---------- */

(async () => {
  try {
    await loadAll();
  } catch (e) {
    document.getElementById('app').innerHTML = `<div class="card empty"><h3>No se pudo cargar la información</h3><p>${esc(e.message || '')}</p></div>`;
    return;
  }
  readUrl();
  writeUrl();
  render();
})();
