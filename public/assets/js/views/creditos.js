import { rowsOf, sortValues } from '../model.js';
import { M, MESES_FMT, N, P, esc, group, periodText, pl, range } from '../format.js';
import { S, labelHtml, label } from '../state.js';
import { bars, ranges } from '../charts.js';
import { card, emptyModule, header, kpi, note, table } from '../ui.js';

const METRICS = {
  engPct: ['Enganche promedio %', P, '%'],
  engMonto: ['Enganche promedio $', M, 'MXN'],
  mensualidad: ['Mensualidad promedio $', M, 'MXN'],
  plazoMeses: ['Plazo promedio', MESES_FMT, 'meses'],
};

const rangeText = (r, fmt) => (r.min === null ? 'N/D' : r.min === r.max ? fmt(r.min) : `${fmt(r.min)} – ${fmt(r.max)}`);

export function render() {
  const rs = rowsOf(S.R, 'creditos', S.F);
  if (!rs.length) return header('Créditos por carrocería', '') + emptyModule('Créditos por carrocería');
  let h = header('Créditos por carrocería', `Condiciones de crédito por combinación · ${esc(periodText(rs))}`);
  h += note('<b>Sin ponderador:</b> cada renglón del Excel ya es un promedio. Cuando una vista agrupa varios renglones se muestra el rango (mínimo a máximo) y cuántos registros hay; no se promedian promedios. Si filtra hasta una sola combinación verá el valor exacto.');

  const missing = rs.filter((r) => r.engPct === null && r.engMonto === null && r.mensualidad === null && r.plazoMeses === null).length;
  h += '<div class="k5">' + Object.entries(METRICS).map(([f, [l, fmt, u]], i) => {
    const r = range(rs, f);
    return kpi(l, rangeText(r, fmt), `${u} · ${r.n} registro(s)`, i === 0);
  }).join('') + kpi('Registros sin datos', N(missing), 'se muestran como N/D') + '</div>';

  const m = S.creditMetric in METRICS ? S.creditMetric : 'engPct';
  const [ml, fmt, unit] = METRICS[m];
  const by = (dim) => [...group(rs, dim)].map(([k, g]) => ({ k, html: labelHtml(dim, k), ...range(g, m) })).sort((a, b) => sortValues(dim, a.k, b.k));

  h += `<div class="tabs" role="group" aria-label="Indicador">${Object.entries(METRICS).map(([f, [l]]) =>
    `<button type="button" data-metric="${f}" aria-pressed="${f === m}">${esc(l)}</button>`).join('')}</div>`;

  const plans = [...group(rs.filter((r) => r.plan !== null), 'plan')].map(([k, g]) => ({ k, html: esc(k), v: g.length, txt: N(g.length), tip: `${k} · más cotizado en ${g.length} combinación(es)` }))
    .sort((a, b) => b.v - a.v);
  const noPlan = rs.filter((r) => r.plan === null).length;

  h += '<div class="grid">'
    + card(`${ml} por carrocería`, 'Rango entre registros · clic para filtrar', ranges(by('carroceria'), 'carroceria', fmt, unit))
    + `<div class="stackcol">${card('Comparativo por banco', ml, ranges(by('banco'), 'banco', fmt, unit))}${card('Comparativo por marca', ml, ranges(by('marca'), 'marca', fmt, unit))}${card('Comparativo por bróker', ml, ranges(by('broker'), 'broker', fmt, unit))}</div>`
    + card('Planes más cotizados', 'En cuántas combinaciones fue el plan más cotizado · clic para filtrar', bars(plans, 'plan', 'r') + `<p class="fmt">${noPlan} registro(s) sin plan</p>`)
    + card('Tendencia por mes', `${ml} · rango por periodo`, ranges([...group(rs, 'p')].sort((a, b) => a[0] - b[0]).map(([p, g]) => ({ k: p, html: esc(pl(p)), ...range(g, m) })), null, fmt, unit))
    + '</div>';

  const rows = [...rs].sort((a, b) => a.p - b.p || sortValues('carroceria', a.carroceria, b.carroceria)).map((r) => ({
    cells: [esc(pl(r.p)), labelHtml('banco', r.banco), labelHtml('marca', r.marca), labelHtml('broker', r.broker), labelHtml('carroceria', r.carroceria),
      P(r.engPct), M(r.engMonto), M(r.mensualidad), MESES_FMT(r.plazoMeses), r.plan === null ? 'N/D' : esc(r.plan)],
    raw: [pl(r.p), label('banco', r.banco), label('marca', r.marca), label('broker', r.broker), label('carroceria', r.carroceria),
      r.engPct, r.engMonto, r.mensualidad, r.plazoMeses, r.plan],
  }));
  h += card('Detalle', 'Valor de origen por combinación', table('creditos', 'Créditos por carrocería — detalle', [
    { h: 'Periodo' }, { h: 'Banco' }, { h: 'Marca' }, { h: 'Bróker' }, { h: 'Carrocería' },
    { h: 'Enganche %', num: true, exp: 'pct' }, { h: 'Enganche $', num: true }, { h: 'Mensualidad $', num: true }, { h: 'Plazo (meses)', num: true }, { h: 'Plan más cotizado' },
  ], rows), true);
  return h;
}
