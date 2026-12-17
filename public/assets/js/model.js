// Modelo de datos y filtros relacionales. Funciones puras (sin DOM) para poder probarlas en Node.

export const GLOBAL = ['anio', 'mes', 'marca', 'broker'];

export const MODULES = {
  bancos: { title: 'Bancos', sheet: 'bancos', dims: ['banco', 'concepto'] },
  creditos: { title: 'Créditos por carrocería', sheet: 'creditos', dims: ['banco', 'carroceria', 'plan'] },
  seguros: { title: 'Seguros', sheet: 'seguros', dims: ['aseguradora', 'planSeguro'] },
  bhbb: { title: 'BH&BB · Back to Home y Back to Brand', sheet: 'bhbb', dims: ['aseguradora', 'programa'] },
};

export const DIM_LABELS = {
  anio: 'Año', mes: 'Mes', marca: 'Marca', broker: 'Bróker', banco: 'Banco', concepto: 'Concepto',
  carroceria: 'Carrocería', plan: 'Plan más cotizado', aseguradora: 'Aseguradora', planSeguro: 'Plan de seguro', programa: 'Programa',
};

/** Dimensiones que se traducen con el administrador de catálogos. */
export const CATALOG_DIMS = ['banco', 'marca', 'carroceria', 'broker', 'aseguradora', 'programa'];

/** Renombres para evitar choques: "plan" de Seguros ≠ "plan más cotizado" de Créditos. */
const RENAME = { seguros: { plan: 'planSeguro' } };

export const dimsOf = (mod) => [...GLOBAL, ...MODULES[mod].dims];

/** Convierte el JSON del backend en arreglos de objetos por módulo; p = año*100 + mes. */
export function buildRows(data) {
  const R = {};
  for (const [mod, def] of Object.entries(MODULES)) {
    const sheet = data?.sheets?.[def.sheet];
    if (!sheet) { R[mod] = []; continue; }
    const fields = sheet.fields.map((f) => RENAME[mod]?.[f] || f);
    R[mod] = sheet.rows.map((row, i) => {
      const o = { _row: sheet.excelRows?.[i] ?? null };
      fields.forEach((f, j) => { o[f] = row[j]; });
      o.p = o.anio * 100 + o.mes;
      return o;
    });
  }
  return R;
}

const has = (F, d) => Array.isArray(F[d]) && F[d].length > 0;

/** ¿La fila cumple todos los filtros activos del módulo, excepto `except`? (OR dentro de un filtro, AND entre filtros) */
export function matches(row, mod, F, except = null) {
  for (const d of dimsOf(mod)) {
    if (d === except || !has(F, d)) continue;
    if (!F[d].includes(String(row[d]))) return false;
  }
  return true;
}

export const rowsOf = (R, mod, F, except = null) => R[mod].filter((r) => matches(r, mod, F, except));

/**
 * Opciones válidas para una dimensión dentro de los módulos del contexto:
 * se calculan con todos los DEMÁS filtros activos. Devuelve [[valor, nRegistros], ...].
 */
export function optionsFor(R, mods, d, F) {
  const counts = new Map();
  for (const mod of mods) {
    if (!dimsOf(mod).includes(d)) continue;
    for (const r of rowsOf(R, mod, F, d)) {
      if (r[d] === null || r[d] === undefined) continue;
      const k = String(r[d]);
      counts.set(k, (counts.get(k) || 0) + 1);
    }
  }
  return [...counts.entries()].sort((a, b) => sortValues(d, a[0], b[0]));
}

export function sortValues(d, a, b) {
  if (d === 'anio' || d === 'mes') return Number(a) - Number(b);
  return String(a).localeCompare(String(b), 'es', { numeric: true });
}

/**
 * Quita de los filtros propios del módulo los valores que dejaron de tener registros.
 * Los filtros globales no se tocan: si un módulo no tiene datos para ellos se muestra un aviso.
 * Devuelve la lista de [dimensión, valor] eliminados.
 */
export function prune(R, mods, F) {
  const removed = [];
  for (let pass = 0; pass < 4; pass++) {
    let changed = false;
    for (const mod of mods) {
      for (const d of MODULES[mod].dims) {
        if (!has(F, d)) continue;
        const valid = new Set(optionsFor(R, mods, d, F).map(([v]) => v));
        const keep = F[d].filter((v) => valid.has(v));
        if (keep.length !== F[d].length) {
          F[d].filter((v) => !valid.has(v)).forEach((v) => removed.push([d, v]));
          F[d] = keep;
          changed = true;
        }
      }
    }
    if (!changed) break;
  }
  return removed;
}

/** Al cambiar de módulo se conservan los globales y los propios que también existan en el nuevo módulo. */
export function adaptToModule(F, mod) {
  const keep = new Set([...GLOBAL, ...(mod && MODULES[mod] ? MODULES[mod].dims : [])]);
  const dropped = [];
  for (const d of Object.keys(F)) {
    if (!keep.has(d)) {
      if (has(F, d)) dropped.push(d);
      delete F[d];
    }
  }
  return dropped;
}

/** Filtros ↔ parámetros de la dirección (enlaces compartibles). */
export function filtersToParams(view, F) {
  const p = new URLSearchParams();
  p.set('v', view);
  for (const [d, vals] of Object.entries(F)) if (has(F, d)) vals.forEach((v) => p.append(d, v));
  return p;
}

export function paramsToFilters(search) {
  const p = new URLSearchParams(search);
  const F = {};
  for (const d of Object.keys(DIM_LABELS)) {
    const vals = p.getAll(d).filter((v) => v !== '').slice(0, 200);
    if (vals.length) F[d] = [...new Set(vals)];
  }
  return { view: p.get('v') || 'panel', F };
}
