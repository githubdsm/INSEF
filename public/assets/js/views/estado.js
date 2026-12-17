import { MODULES } from '../model.js';
import { N, dateTime, esc } from '../format.js';
import { S } from '../state.js';
import { card, header, kpi, note } from '../ui.js';

const LEVEL = { critical: 'Crítico', warning: 'Revisar', info: 'Info' };
const SHEETS = Object.fromEntries(Object.values(MODULES).map((m) => [m.sheet, m.title]));

export function qualityList(issues, limit = Infinity) {
  if (!issues.length) return '<ul class="q"><li><span class="badge ok">OK</span><span>Sin hallazgos de calidad.</span></li></ul>';
  const shown = issues.slice(0, limit);
  return `<ul class="q">${shown.map((i) => `<li><span class="badge ${esc(i.level)}">${LEVEL[i.level] || esc(i.level)}</span><span>`
    + `${i.sheet ? `<b>${esc(SHEETS[i.sheet] || i.sheet)}:</b> ` : ''}${esc(i.message)}${i.count > 1 ? ` (${N(i.count)})` : ''}`
    + `${i.rows?.length ? `<br><small>Renglones de Excel: ${esc(i.rows.slice(0, 15).join(', '))}${i.rows.length > 15 || i.count > i.rows.length ? '…' : ''}</small>` : ''}`
    + '</span></li>').join('')}</ul>${issues.length > shown.length ? `<p class="fmt">y ${issues.length - shown.length} más</p>` : ''}`;
}

const RESULT = { ok: 'Exitosa', warnings: 'Exitosa con advertencias', failed: 'Fallida', running: 'En curso' };

export function render(report) {
  const st = S.status || {};
  const ls = st.lastSuccess;
  const la = st.lastAttempt;
  let h = header('Estado de actualización', 'La información solo se actualiza con el botón “Actualizar información”. No hay actualizaciones automáticas.');
  if (!st.sourceConfigured) h += note('<b>SharePoint aún no está configurado en el servidor.</b> Mientras tanto, la información puede cargarse con <code>php bin/refresh.php --file=…</code> (ver docs/operacion.md).', 'bad');
  if (la && la.result === 'failed') h += note(`<b>El último intento falló</b> (${esc(dateTime(la.at))}): ${esc(la.message || '')}. Se siguen mostrando los datos de la última actualización válida.`, 'bad');

  h += '<div class="k5">'
    + kpi('Última actualización exitosa', ls ? dateTime(ls.at) : '—', ls ? RESULT[ls.result] || '' : 'aún no hay datos', true)
    + kpi('Último intento', la ? dateTime(la.at) : '—', la ? RESULT[la.result] || la.result : '')
    + kpi('Origen', st.sourceConfigured ? 'SharePoint' : 'Sin configurar', S.data?.source?.file || '')
    + kpi('Registros procesados', N(Object.values(S.data?.counts || {}).reduce((a, b) => a + b, 0)), '4 pestañas')
    + '</div>';

  const counts = S.data?.counts || {};
  h += '<div class="grid">'
    + card('Registros por pestaña', S.data ? `Versión ${esc(S.data.version)} · archivo modificado ${esc(dateTime(S.data.source?.lastModified))}` : '',
      `<ul class="q">${Object.values(MODULES).map((m) => `<li><span class="badge info">${N(counts[m.sheet] ?? 0)}</span><span>${esc(m.title)}</span></li>`).join('')}</ul>`)
    + card('Reporte de calidad de la versión vigente', 'Advertencias de filas vacías, valores faltantes, duplicados y conciliaciones', qualityList(S.data?.quality || []))
    + (report ? card('Reporte del último intento fallido', dateTime(report.at), qualityList(report.issues || [])) : '')
    + '</div>';
  return h;
}
