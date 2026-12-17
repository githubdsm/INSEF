// Pruebas de filtros relacionales y fórmulas:  node --test tests/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const here = dirname(fileURLToPath(import.meta.url));
const js = (f) => join(here, '..', 'public', 'assets', 'js', f);
const data = JSON.parse(execFileSync('php', [join(here, 'fixture-json.php')], { maxBuffer: 50e6 }).toString());

const { buildRows, optionsFor, prune, adaptToModule, rowsOf, filtersToParams, paramsToFilters } = await import(js('model.js'));
const { totals } = await import(js('views/bancos.js'));
const { shareCalculator, latestCumulative } = await import(js('views/seguros.js'));
const { attendedCalculator } = await import(js('views/bhbb.js'));
const { rate } = await import(js('format.js'));

const R = buildRows(data);

test('conteos por módulo', () => {
  assert.equal(R.bancos.length, 30);
  assert.equal(R.creditos.length, 51);
  assert.equal(R.seguros.length, 120);
  assert.equal(R.bhbb.length, 80);
});

test('cascada: con BRO2 solo existe el banco B3', () => {
  const F = { broker: ['BRO2'] };
  assert.deepEqual(optionsFor(R, ['bancos'], 'banco', F).map(([v]) => v), ['B3']);
});

test('las opciones de una dimensión ignoran su propio filtro', () => {
  const F = { banco: ['B1'] };
  assert.deepEqual(optionsFor(R, ['bancos'], 'banco', F).map(([v]) => v), ['B1', 'B2', 'B3']);
});

test('prune limpia solo la selección que quedó inválida', () => {
  const F = { banco: ['B1'], broker: ['BRO2'] };
  const removed = prune(R, ['bancos'], F);
  assert.deepEqual(removed, [['banco', 'B1']]);
  assert.deepEqual(F, { banco: [], broker: ['BRO2'] });
});

test('los filtros globales no se limpian aunque el módulo no tenga datos', () => {
  const F = { mes: ['2'] };
  prune(R, ['bhbb'], F);
  assert.deepEqual(F.mes, ['2']);
  assert.equal(rowsOf(R, 'bhbb', F).length, 0);
});

test('Aseguradora se conserva entre Seguros y BH&BB; Banco no pasa a Seguros', () => {
  const F = { aseguradora: ['ASEG1'], banco: ['B1'], marca: ['M1'] };
  adaptToModule(F, 'bhbb');
  assert.deepEqual(Object.keys(F).sort(), ['aseguradora', 'marca']);
});

test('enlaces compartibles: ida y vuelta', () => {
  const p = filtersToParams('seguros', { anio: ['2026'], marca: ['M1', 'M2'] });
  assert.deepEqual(paramsToFilters('?' + p.toString()), { view: 'seguros', F: { anio: ['2026'], marca: ['M1', 'M2'] } });
});

test('Bancos: tasa de aprobación 72.8% en enero 2026', () => {
  const t = totals(R.bancos);
  assert.equal(t.sol, 13594);
  assert.equal(Math.round(rate(t.apr, t.sol) * 1000) / 10, 72.8);
  assert.equal(rate(1, 0), null, 'denominador cero = N/D');
});

test('Seguros: % Ventas mes del archivo = definición confirmada', () => {
  const calc = shareCalculator(R.seguros);
  for (const r of R.seguros) assert.ok(Math.abs(r.pctMes - calc(r)) < 0.005, `renglón ${r._row}`);
});

test('Seguros: el acumulado usa solo el último mes', () => {
  const { p, value } = latestCumulative(R.seguros);
  assert.equal(p, 202602);
  assert.equal(value, R.seguros.filter((r) => r.p === 202602).reduce((s, r) => s + r.acumAnual, 0));
});

test('BH&BB: % siniestros atendidos = definición confirmada', () => {
  const calc = attendedCalculator(R.bhbb);
  for (const r of R.bhbb) assert.ok(Math.abs(r.pctAtendidos - calc(r)) < 0.005, `renglón ${r._row}`);
});
