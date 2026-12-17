import { MODULES, rowsOf } from '../model.js';
import { M, MC, N, P, esc, group, periodText, pl, range, rate, sum } from '../format.js';
import { S, label } from '../state.js';
import { bars } from '../charts.js';
import { card, header } from '../ui.js';
import { totals } from './bancos.js';
import { qualityList } from './estado.js';

const lastMonth = (rs) => (rs.length ? pl(Math.max(...rs.map((r) => r.p))) : '—');

function moduleCard(mod, rs, items) {
  return `<div class="card"><h3>${esc(MODULES[mod].title)}</h3>`
    + `<p class="sub">${esc(periodText(rs))} · último mes con datos: ${esc(lastMonth(rs))}</p>`
    + (rs.length
      ? `<div class="mk">${items.map(([v, l, full]) => `<div><div class="v"${full ? ` title="${esc(full)}"` : ''}>${esc(v)}</div><div class="l">${esc(l)}</div></div>`).join('')}</div>`
      : '<p class="empty">Sin registros para esta selección</p>')
    + `<a class="link" style="padding:0" href="?v=${mod}" data-nav="${mod}">Abrir módulo →</a></div>`;
}

export function render() {
  const b = rowsOf(S.R, 'bancos', S.F);
  const c = rowsOf(S.R, 'creditos', S.F);
  const s = rowsOf(S.R, 'seguros', S.F);
  const x = rowsOf(S.R, 'bhbb', S.F);
  const t = totals(b);
  const eng = range(c, 'engPct');
  const plazo = range(c, 'plazoMeses');
  const aseg = [...group(s, 'aseguradora')].map(([k, g]) => [k, sum(g, 'polizas') ?? 0]).sort((p, q) => q[1] - p[1]);
  const prog = (p) => sum(x.filter((r) => r.programa === p), 'siniestros');

  let h = header('Panel general', 'Resumen por módulo. Cada indicador conserva su unidad y su periodo; no se suman universos distintos.');
  h += '<div class="mods">'
    + moduleCard('bancos', b, [[N(t.sol), 'solicitudes de crédito'], [N(t.ope), 'créditos operados'], [P(rate(t.apr, t.sol)), 'tasa de aprobación'], [P(rate(t.ope, t.sol)), 'tasa de operación']])
    + moduleCard('creditos', c, [
      [eng.min === null ? 'N/D' : `${P(eng.min)} – ${P(eng.max)}`, 'rango de enganche %'],
      [plazo.min === null ? 'N/D' : `${plazo.min.toFixed(0)} – ${plazo.max.toFixed(0)} m`, 'rango de plazo (meses)'],
      [N(new Set(c.map((r) => r.carroceria)).size), 'carrocerías'], [N(c.length), 'combinaciones']])
    + moduleCard('seguros', s, [[N(sum(s, 'polizas')), 'pólizas colocadas'], [aseg[0] ? label('aseguradora', aseg[0][0]) : 'N/D', 'aseguradora líder'],
      [N(new Set(s.map((r) => r.aseguradora)).size), 'aseguradoras'], [N(new Set(s.map((r) => r.planSeguro)).size), 'planes']])
    + moduleCard('bhbb', x, [[N(sum(x, 'siniestros')), 'siniestros'], [MC(sum(x, 'monto')), 'monto MXN', M(sum(x, 'monto'))],
      [N(prog('BtoH')), `${label('programa', 'BtoH')} · siniestros`], [N(prog('BtoB')), `${label('programa', 'BtoB')} · siniestros`]])
    + '</div>';

  const counts = S.data?.counts || {};
  h += '<div class="grid">'
    + card('Registros procesados por pestaña', `Última actualización exitosa · ${esc(S.data?.source?.file || '')}`,
      bars(Object.keys(MODULES).map((m) => ({ k: MODULES[m].title, v: counts[MODULES[m].sheet] ?? 0, txt: N(counts[MODULES[m].sheet] ?? 0) }))))
    + card('Alertas de calidad de datos', '', qualityList(S.data?.quality || [], 6) + '<p class="fmt"><a class="link" style="padding:0" href="?v=estado" data-nav="estado">Ver reporte completo →</a></p>')
    + '</div>';
  return h;
}
