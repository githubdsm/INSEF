import { CATALOG_DIMS, DIM_LABELS, MODULES, sortValues } from '../model.js';
import { dateTime, esc } from '../format.js';
import { S } from '../state.js';
import { card, header, note } from '../ui.js';

/** Códigos detectados en los datos por dimensión (unión de los cuatro módulos). */
export function detectedCodes() {
  const out = {};
  for (const d of CATALOG_DIMS) out[d] = new Set();
  for (const mod of Object.keys(MODULES)) {
    for (const r of S.R[mod]) for (const d of CATALOG_DIMS) if (r[d] !== undefined && r[d] !== null) out[d].add(String(r[d]));
  }
  return out;
}

export const ui = { onlyMissing: false, error: '', draft: null };

export function render() {
  const det = detectedCodes();
  const admin = !!S.status?.isAdmin;
  const entries = ui.draft || S.catalogs.entries || {};
  const missing = CATALOG_DIMS.reduce((n, d) => n + [...det[d]].filter((c) => !entries[d]?.[c]).length, 0);
  let h = header('Administrador de catálogos', 'Asocia cada código del Excel con su nombre real. El código es la clave fija; el Excel nunca se modifica.');
  h += note(`${missing ? `<b>${missing}</b> código(s) del Excel sin equivalencia: se muestran con su código.` : 'Todos los códigos del Excel tienen equivalencia.'}`
    + (S.catalogs.updatedAt ? ` Última modificación: ${esc(dateTime(S.catalogs.updatedAt))} por ${esc(S.catalogs.updatedBy || '—')}.` : ''), missing ? '' : 'ok');

  if (!admin) {
    h += card('Acceso de administrador', 'Para editar los catálogos inicie sesión con la contraseña de administrador',
      (S.status?.adminConfigured === false ? '<p class="err">La contraseña de administrador aún no está configurada en el servidor.</p>' : '')
      + '<form class="login" id="loginForm"><label>Contraseña<input type="password" id="adminPassword" autocomplete="current-password" required maxlength="256"></label>'
      + '<button class="btn" type="submit">Entrar</button></form>'
      + (ui.error ? `<p class="err">${esc(ui.error)}</p>` : ''), true);
  } else {
    h += '<div class="card wide" style="margin-bottom:14px"><div class="tbar" style="margin:0">'
      + `<label class="tog" style="margin:0 auto 0 0"><input type="checkbox" id="onlyMissing"${ui.onlyMissing ? ' checked' : ''}> Solo códigos sin equivalencia</label>`
      + '<button class="btn" type="button" data-action="save-catalogs">Guardar cambios</button>'
      + '<a class="btn sec sm" style="display:inline-flex;align-items:center;text-decoration:none" id="backupLink" href="#">Descargar respaldo</a>'
      + '<button class="btn sec sm" type="button" data-action="logout">Cerrar sesión</button></div>'
      + (ui.error ? `<p class="err">${esc(ui.error)}</p>` : '') + '</div>';
  }

  h += '<div class="grid">' + CATALOG_DIMS.map((d) => {
    const codes = [...new Set([...det[d], ...Object.keys(entries[d] || {})])].sort((a, b) => sortValues(d, a, b));
    const list = codes.filter((c) => !(admin && ui.onlyMissing) || !entries[d]?.[c]);
    const rows = list.map((c) => {
      const name = entries[d]?.[c] || '';
      const inData = det[d].has(c);
      const cell = admin
        ? `<input type="text" maxlength="120" data-cat="${esc(d)}" data-code="${esc(c)}" value="${esc(name)}" class="${name ? 'has' : ''}" placeholder="Sin equivalencia: se muestra ${esc(c)}" aria-label="Nombre real de ${esc(c)}">`
        : (name ? esc(name) : '<span class="cod">Sin equivalencia</span>');
      return `<tr class="${name ? '' : 'missing'}"><td>${esc(c)}${inData ? '' : ' <span class="cod">(no está en el Excel actual)</span>'}</td><td>${cell}</td></tr>`;
    }).join('');
    return card(DIM_LABELS[d], `${det[d].size} código(s) en el Excel`, `<div class="scroll"><table class="cat"><thead><tr><th>Código</th><th>Nombre real</th></tr></thead><tbody>${rows || '<tr><td colspan="2" class="cod">Sin códigos pendientes</td></tr>'}</tbody></table></div>`);
  }).join('') + '</div>';
  return h;
}

/** Lee los campos editados y arma el catálogo completo para guardar. */
export function collectEntries() {
  const entries = {};
  const base = ui.draft || S.catalogs.entries || {};
  for (const d of CATALOG_DIMS) entries[d] = { ...(base[d] || {}) };
  document.querySelectorAll('input[data-cat]').forEach((el) => {
    const d = el.dataset.cat;
    const v = el.value.trim();
    if (v) entries[d][el.dataset.code] = v;
    else delete entries[d][el.dataset.code];
  });
  return entries;
}
