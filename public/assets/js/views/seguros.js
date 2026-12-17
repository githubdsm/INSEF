import { rowsOf } from '../model.js';
import { N, P, esc, group, periodText, pl, rate, sum } from '../format.js';
import { S, labelHtml, label } from '../state.js';
import { bars, columns } from '../charts.js';
import { card, emptyModule, header, kpi, note, table } from '../ui.js';

/** % calculado con la definición confirmada: pólizas ÷ total de bróker + marca + plan del mes (sobre todo el archivo). */
export function shareCalculator(all) {
  const key = (r) => [r.p, r.broker, r.marca, r.planSeguro].join('|');
  const tot = new Map();
  for (const r of all) tot.set(key(r), (tot.get(key(r)) ?? 0) + (r.polizas ?? 0));
  return (r) => rate(r.polizas, tot.get(key(r)));
}

/** Acumulado del año: se toma el último mes de la selección (nunca se suman acumulados de varios meses). */
export function latestCumulative(rs) {
  if (!rs.length) return { p: null, value: null };
  const lp = Math.max(...rs.map((r) => r.p));
  return { p: lp, value: sum(rs.filter((r) => r.p === lp), 'acumAnual') };
}

export function render() {
  const rs = rowsOf(S.R, 'seguros', S.F);
  if (!rs.length) return header('Seguros', '') + emptyModule('Seguros');
  const tot = sum(rs, 'polizas');
  const acum = latestCumulative(rs);
  const share = (dim) => [...group(rs, dim)].map(([k, g]) => {
    const s = sum(g, 'polizas');
    return { k, html: labelHtml(dim, k), v: s, txt: `${N(s)} · ${P(rate(s, tot))}`, tip: `${label(dim, k)} · ${N(s)} pólizas · ${P(rate(s, tot))} de la selección · ${periodText(g)}` };
  }).sort((a, b) => (b.v ?? 0) - (a.v ?? 0));
  const aseg = share('aseguradora');
  const leader = aseg[0];

  let h = header('Seguros', `Colocación de pólizas · ${esc(periodText(rs))}`);
  h += '<div class="k5">'
    + kpi('Pólizas colocadas', N(tot), 'pólizas · suma del periodo', true)
    + kpi('Acumulado de ventas', N(acum.value), `pólizas · acumulado del año a ${acum.p ? pl(acum.p) : '—'}`)
    + kpi('Aseguradoras con colocación', N(aseg.filter((a) => (a.v ?? 0) > 0).length), `de ${aseg.length} en la selección`)
    + kpi('Aseguradora líder', leader ? label('aseguradora', leader.k) : 'N/D', leader ? `${P(rate(leader.v, tot))} de las pólizas de la selección` : '')
    + '</div>';

  h += '<div class="grid">'
    + card('Ranking de aseguradoras', 'Pólizas · participación en la selección · clic para filtrar', bars(aseg, 'aseguradora', 'r'))
    + `<div class="stackcol">${card('Pólizas por bróker', 'Participación en la selección', bars(share('broker'), 'broker'))}${card('Pólizas por marca', 'Participación en la selección', bars(share('marca'), 'marca'))}</div>`
    + card('Pólizas por plan', 'Participación en la selección · clic para filtrar', bars(share('planSeguro'), 'planSeguro'))
    + card('Evolución mensual', 'Pólizas colocadas en el mes y acumulado del año', columns(new Set(rs.map((r) => r.p)), [
      { name: 'Pólizas del mes', cls: 'r', value: (p) => sum(rs.filter((r) => r.p === p), 'polizas'), fmt: N },
      { name: 'Acumulado del año', value: (p) => sum(rs.filter((r) => r.p === p), 'acumAnual'), fmt: N },
    ], 'pólizas'))
    + '</div>';

  h += note('Las gráficas calculan la participación con las pólizas de la selección actual. En la tabla, <b>% Ventas mes</b> es el valor del archivo y <b>% calculado</b> aplica la definición confirmada (pólizas ÷ total de bróker + marca + plan del mes). Las diferencias se reportan en Estado de actualización.');

  const calc = shareCalculator(S.R.seguros);
  const rows = [...rs].sort((a, b) => a.p - b.p).map((r) => ({
    cells: [esc(pl(r.p)), labelHtml('broker', r.broker), labelHtml('marca', r.marca), labelHtml('aseguradora', r.aseguradora), esc(r.planSeguro),
      N(r.polizas), P(r.pctMes), P(calc(r)), N(r.acumAnual), P(r.pctAcum)],
    raw: [pl(r.p), label('broker', r.broker), label('marca', r.marca), label('aseguradora', r.aseguradora), r.planSeguro,
      r.polizas, r.pctMes, calc(r), r.acumAnual, r.pctAcum],
  }));
  h += card('Detalle', 'Valores del archivo', table('seguros', 'Seguros — detalle', [
    { h: 'Periodo' }, { h: 'Bróker' }, { h: 'Marca' }, { h: 'Aseguradora' }, { h: 'Plan' },
    { h: 'Pólizas', num: true }, { h: '% Ventas mes', num: true, exp: 'pct' }, { h: '% calculado', num: true, exp: 'pct' },
    { h: 'Acumulado', num: true }, { h: '% Acumulado', num: true, exp: 'pct' },
  ], rows), true);
  return h;
}
