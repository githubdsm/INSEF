import { rowsOf } from '../model.js';
import { N, P, esc, group, nk, periodText, pl, rate } from '../format.js';
import { S, labelHtml, label } from '../state.js';
import { bars, columns, legend } from '../charts.js';
import { card, emptyModule, header, kpi, note, table } from '../ui.js';

// Conceptos con fórmula (deben coincidir con config/kpis.php). Comparación sin acentos ni mayúsculas.
const CONCEPTS = {
  sol: 'cantidad de solicitudes de credito',
  apr: 'solicitudes aprobadas',
  con: 'solicitudes condicionadas',
  ope: 'creditos operados',
  aso: 'creditos aprobados sin operar',
};

/** Totales por concepto. Los conceptos nuevos se guardan aparte con su nombre original. */
export function totals(rows) {
  const t = { extra: {} };
  for (const r of rows) {
    const key = Object.keys(CONCEPTS).find((k) => CONCEPTS[k] === nk(r.concepto));
    if (r.cifras === null || r.cifras === undefined) continue;
    if (key) t[key] = (t[key] ?? 0) + r.cifras;
    else t.extra[r.concepto] = (t.extra[r.concepto] ?? 0) + r.cifras;
  }
  return t;
}

export function render() {
  // Los KPI y las tasas usan todos los conceptos aunque se filtre uno: el filtro Concepto aplica al detalle.
  const rs = rowsOf(S.R, 'bancos', S.F, 'concepto');
  if (!rs.length) return header('Bancos', '') + emptyModule('Bancos');
  const t = totals(rs);
  const extra = Object.keys(t.extra);
  let h = header('Bancos', `Solicitudes y operación de créditos · ${esc(periodText(rs))} · cifras en número de solicitudes o créditos`);
  if (extra.length) h += note(`<b>Concepto nuevo sin fórmula:</b> ${extra.map(esc).join(', ')}. Se muestra su total, pero no entra en ninguna tasa.`);

  h += '<div class="k5">'
    + kpi('Solicitudes de crédito', N(t.sol), 'solicitudes', true)
    + kpi('Solicitudes aprobadas', N(t.apr), 'solicitudes')
    + kpi('Solicitudes condicionadas', N(t.con), 'solicitudes')
    + kpi('Créditos operados', N(t.ope), 'créditos')
    + kpi('Créditos aprobados sin operar', N(t.aso), 'créditos · concepto de origen')
    + extra.map((c) => kpi(c, N(t.extra[c]), 'concepto nuevo')).join('')
    + '</div><div class="k5">'
    + kpi('Tasa de aprobación', P(rate(t.apr, t.sol)), 'aprobadas ÷ solicitudes')
    + kpi('Tasa de condicionamiento', P(rate(t.con, t.sol)), 'condicionadas ÷ solicitudes')
    + kpi('Tasa de operación', P(rate(t.ope, t.sol)), 'operados ÷ solicitudes')
    + kpi('Conversión aprobados → operados', P(rate(t.ope, t.apr)), 'operados ÷ aprobadas')
    + '</div>';
  if (rate(t.ope, t.apr) > 1) h += note('La conversión supera 100%: puede haber créditos operados este periodo que se aprobaron en meses anteriores.');

  const by = (dim) => [...group(rs, dim)].map(([k, g]) => ({ k, t: totals(g), html: labelHtml(dim, k) }))
    .sort((a, b) => (b.t.sol ?? 0) - (a.t.sol ?? 0));
  const bancos = by('banco');
  const mxSol = Math.max(...bancos.map((b) => b.t.sol ?? 0)) || 1;
  const funnel = legend([['', 'Solicitudes'], ['r', 'Aprobadas'], ['g', 'Operados']]) + bancos.map((b) =>
    `<div style="margin:10px 0"><button type="button" class="link" style="padding:0" data-f="banco" data-v="${esc(b.k)}">${b.html}</button>`
    + [['', b.t.sol], ['r', b.t.apr], ['g', b.t.ope]].map(([c, v]) =>
      `<div class="bar mini"><span class="tr"><span class="t ${c}" style="width:${((v ?? 0) / mxSol * 100).toFixed(2)}%"></span></span><span class="x">${N(v)}</span></div>`).join('')
    + '</div>').join('');

  const per = period(rs);
  h += '<div class="grid">'
    + card('Embudo por banco', 'Solicitudes, aprobadas y operados · clic en el nombre para filtrar', funnel)
    + card('Ranking: tasa de aprobación por banco', 'Aprobadas ÷ solicitudes · clic para filtrar',
      bars(bancos.map((b) => ({ k: b.k, html: b.html, v: rate(b.t.apr, b.t.sol), txt: P(rate(b.t.apr, b.t.sol)), tip: `${label('banco', b.k)} · tasa de aprobación ${P(rate(b.t.apr, b.t.sol))} · ${per}` }))
        .sort((a, b) => (b.v ?? -1) - (a.v ?? -1)), 'banco', 'r'))
    + card('Solicitudes por marca', 'Número de solicitudes · clic para filtrar',
      bars(by('marca').map((b) => ({ k: b.k, html: b.html, v: b.t.sol, txt: N(b.t.sol), tip: `${label('marca', b.k)} · ${N(b.t.sol)} solicitudes · ${per}` })), 'marca'))
    + card('Solicitudes por bróker', 'Número de solicitudes · clic para filtrar',
      bars(by('broker').map((b) => ({ k: b.k, html: b.html, v: b.t.sol, txt: N(b.t.sol), tip: `${label('broker', b.k)} · ${N(b.t.sol)} solicitudes · ${per}` })), 'broker'))
    + card('Evolución mensual', 'Solicitudes y créditos operados por mes', columns(new Set(rs.map((r) => r.p)), [
      { name: 'Solicitudes', value: (p) => totals(rs.filter((r) => r.p === p)).sol ?? null, fmt: N },
      { name: 'Operados', cls: 'r', value: (p) => totals(rs.filter((r) => r.p === p)).ope ?? null, fmt: N },
    ]))
    + '</div>';

  // Detalle: una fila por periodo + banco + marca + bróker, columnas por concepto (respeta el filtro Concepto).
  const dr = rowsOf(S.R, 'bancos', S.F);
  const concepts = [...new Set(dr.map((r) => r.concepto))];
  const pivot = new Map();
  for (const r of dr) {
    const k = [r.p, r.banco, r.marca, r.broker].join('|');
    if (!pivot.has(k)) pivot.set(k, { r, c: {} });
    pivot.get(k).c[r.concepto] = (pivot.get(k).c[r.concepto] ?? 0) + (r.cifras ?? 0);
  }
  const rows = [...pivot.values()].sort((a, b) => a.r.p - b.r.p).map(({ r, c }) => ({
    cells: [esc(pl(r.p)), labelHtml('banco', r.banco), labelHtml('marca', r.marca), labelHtml('broker', r.broker), ...concepts.map((x) => N(c[x]))],
    raw: [pl(r.p), label('banco', r.banco), label('marca', r.marca), label('broker', r.broker), ...concepts.map((x) => c[x] ?? null)],
  }));
  h += card('Detalle', 'Una fila por periodo, banco, marca y bróker',
    table('bancos', 'Bancos — detalle', [{ h: 'Periodo' }, { h: 'Banco' }, { h: 'Marca' }, { h: 'Bróker' }, ...concepts.map((c) => ({ h: c, num: true }))], rows), true);
  return h;
}

const period = (rs) => periodText(rs);
