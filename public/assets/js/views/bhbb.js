import { rowsOf, sortValues } from '../model.js';
import { M, N, P, esc, group, periodText, pl, rate, sum } from '../format.js';
import { S, labelHtml, label } from '../state.js';
import { bars, columns, legend } from '../charts.js';
import { card, emptyModule, header, kpi, note, table } from '../ui.js';

/** % calculado con la definición confirmada: siniestros ÷ total de mes + programa + marca + bróker. */
export function attendedCalculator(all) {
  const key = (r) => [r.p, r.programa, r.marca, r.broker].join('|');
  const tot = new Map();
  for (const r of all) tot.set(key(r), (tot.get(key(r)) ?? 0) + (r.siniestros ?? 0));
  return (r) => rate(r.siniestros, tot.get(key(r)));
}

export function render() {
  const title = 'BH&BB · Back to Home y Back to Brand';
  const rs = rowsOf(S.R, 'bhbb', S.F);
  if (!rs.length) return header(title, '') + emptyModule('BH&BB');
  const programs = [...new Set(rs.map((r) => r.programa))].sort((a, b) => sortValues('programa', a, b));
  const pg = programs.map((p) => {
    const g = rs.filter((r) => r.programa === p);
    return { p, s: sum(g, 'siniestros'), m: sum(g, 'monto') };
  });
  const by = (dim, f, fmt, unit) => [...group(rs, dim)].map(([k, g]) => {
    const v = sum(g, f);
    return { k, html: labelHtml(dim, k), v, txt: fmt(v), tip: `${label(dim, k)} · ${fmt(v)} ${unit} · ${periodText(g)}` };
  }).sort((a, b) => (b.v ?? 0) - (a.v ?? 0));

  let h = header(title, `Siniestros y monto · ${esc(periodText(rs))}`);
  h += '<div class="k5">'
    + kpi('Siniestros del mes', N(sum(rs, 'siniestros')), 'siniestros · suma del periodo', true)
    + kpi('Monto', M(sum(rs, 'monto')), 'MXN · suma del periodo')
    + pg.map((x) => kpi(label('programa', x.p), N(x.s), `siniestros · ${M(x.m)}`)).join('')
    + '</div>';

  const mxS = Math.max(...pg.map((x) => x.s ?? 0), 1);
  const mxM = Math.max(...pg.map((x) => x.m ?? 0), 1);
  const compare = legend([['r', 'Siniestros'], ['', 'Monto']]) + pg.map((x) =>
    `<div style="margin:10px 0"><button type="button" class="link" style="padding:0" data-f="programa" data-v="${esc(x.p)}">${labelHtml('programa', x.p)}</button>`
    + `<div class="bar mini"><span class="tr"><span class="t r" style="width:${((x.s ?? 0) / mxS * 100).toFixed(2)}%"></span></span><span class="x">${N(x.s)}</span></div>`
    + `<div class="bar mini"><span class="tr"><span class="t" style="width:${((x.m ?? 0) / mxM * 100).toFixed(2)}%"></span></span><span class="x">${M(x.m)}</span></div></div>`).join('');

  h += '<div class="grid">'
    + card('Back to Home vs Back to Brand', 'Cantidad de siniestros y monto, siempre por separado', compare)
    + card('Ranking de aseguradoras por siniestros', 'Siniestros · clic para filtrar', bars(by('aseguradora', 'siniestros', N, 'siniestros'), 'aseguradora', 'r'))
    + card('Monto por aseguradora', 'MXN · clic para filtrar', bars(by('aseguradora', 'monto', M, ''), 'aseguradora'))
    + `<div class="stackcol">${card('Siniestros por bróker', '', bars(by('broker', 'siniestros', N, 'siniestros'), 'broker'))}${card('Siniestros por marca', '', bars(by('marca', 'siniestros', N, 'siniestros'), 'marca'))}</div>`
    + card('Evolución mensual', 'Siniestros por mes', columns(new Set(rs.map((r) => r.p)), [
      { name: 'Siniestros', cls: 'r', value: (p) => sum(rs.filter((r) => r.p === p), 'siniestros'), fmt: N },
    ], 'siniestros'))
    + '</div>';

  h += note('<b>% siniestros atendidos</b> es la participación de cada aseguradora en los siniestros de su mes, programa, marca y bróker. No es una tasa de resolución ni de cierre.');

  const calc = attendedCalculator(S.R.bhbb);
  const rows = [...rs].sort((a, b) => a.p - b.p).map((r) => ({
    cells: [esc(pl(r.p)), labelHtml('broker', r.broker), labelHtml('marca', r.marca), labelHtml('aseguradora', r.aseguradora), labelHtml('programa', r.programa),
      N(r.siniestros), M(r.monto), P(r.pctAtendidos), P(calc(r))],
    raw: [pl(r.p), label('broker', r.broker), label('marca', r.marca), label('aseguradora', r.aseguradora), label('programa', r.programa),
      r.siniestros, r.monto, r.pctAtendidos, calc(r)],
  }));
  h += card('Detalle', '% atendidos del archivo junto al cálculo con la definición confirmada', table('bhbb', 'BH&BB — detalle', [
    { h: 'Periodo' }, { h: 'Bróker' }, { h: 'Marca' }, { h: 'Aseguradora' }, { h: 'Programa' },
    { h: 'Siniestros', num: true }, { h: 'Monto $', num: true }, { h: '% atendidos (archivo)', num: true, exp: 'pct' }, { h: '% calculado', num: true, exp: 'pct' },
  ], rows), true);
  return h;
}
