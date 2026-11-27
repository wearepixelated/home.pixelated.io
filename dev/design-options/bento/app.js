'use strict';
/* Core: data, state, icons, chrome, overlay, toast. Page code lives in pages.js. */

const TODAY = '2026-11-27';
const STORE_KEY = 'bento.v1';
const FLASH_KEY = 'bento.flash';

const ICONS = {
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
  moon: '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
  today: '<path d="M3 11l9-7 9 7M5 10v10h14V10M10 20v-6h4v6"/>',
  planner: '<rect x="3" y="3" width="8" height="11" rx="2.5"/><rect x="13" y="3" width="8" height="6" rx="2.5"/><rect x="13" y="11" width="8" height="10" rx="2.5"/><rect x="3" y="16" width="8" height="5" rx="2.5"/>',
  recipes: '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11"/>',
  shopping: '<path d="M4 9h16l-1.5 10a2 2 0 0 1-2 1.7h-9a2 2 0 0 1-2-1.7zM8 9l3-5M16 9l-3-5"/>',
  away: '<rect x="4" y="7" width="16" height="13" rx="3"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M4 13h16"/>',
  people: '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.300 2.700-6 6-6s6 2.700 6 6"/><circle cx="17" cy="9" r="2.200"/><path d="M16.500 14.200c2.600.3 4.500 2.400 4.500 5.300"/>',
  heart: '<path d="M12 20s-7-4.600-7-10a4 4 0 0 1 7-2.500A4 4 0 0 1 19 10c0 5.400-7 10-7 10z"/>',
  lock: '<rect x="5" y="11" width="14" height="9" rx="2.500"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
  unlock: '<rect x="5" y="11" width="14" height="9" rx="2.500"/><path d="M8 11V8a4 4 0 0 1 7.500-2"/>',
  dice: '<rect x="4" y="4" width="16" height="16" rx="4.500"/><path d="M9 9h.01M15 9h.01M9 15h.01M15 15h.01M12 12h.01" stroke-width="2.600"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  minus: '<path d="M5 12h14"/>',
  check: '<path d="M5 12.500l4.500 4.500L19 7.500"/>',
  x: '<path d="M6 6l12 12M18 6L6 18"/>',
  bowl: '<path d="M3 12h18a9 8 0 0 1-18 0zM9 21h6M9 8.500c-1-1.200 1-2.200 0-3.500M13 8.500c-1-1.200 1-2.200 0-3.500M17 8.500c-1-1.200 1-2.200 0-3.500"/>',
  search: '<circle cx="11" cy="11" r="6.500"/><path d="M20 20l-4.200-4.200"/>',
  chevL: '<path d="M15 5l-7 7 7 7"/>',
  chevR: '<path d="M9 5l7 7-7 7"/>',
  more: '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="2.600"/>',
  leaf: '<path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15M5 19l8-8"/>',
  camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13.500" r="3.500"/>',
  swap: '<path d="M7 4L3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/>',
};
const icon = (name, cls = '') => `<svg class="i ${cls}" viewBox="0 0 24 24" aria-hidden="true">${ICONS[name]}</svg>`;
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* ---------- dates ---------- */
const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const asDate = (iso) => new Date(iso + 'T00:00:00Z');
const addDays = (iso, n) => new Date(asDate(iso).getTime() + n * 864e5).toISOString().slice(0, 10);
const dayName = (iso) => DOW[asDate(iso).getUTCDay()];
const shortDate = (iso) => `${asDate(iso).getUTCDate()} ${MON[asDate(iso).getUTCMonth()]}`;
const dayLabel = (iso) => `${dayName(iso)} ${shortDate(iso)}`;
const parseShort = (s) => { const [d, m] = s.split(' '); return `2026-${String(MON.indexOf(m) + 1).padStart(2, '0')}-${d.padStart(2, '0')}`; };
const mondayOf = (iso) => addDays(iso, -((asDate(iso).getUTCDay() + 6) % 7));
const MEALS = { lunch: { label: 'Lunch', icon: 'sun' }, dinner: { label: 'Dinner', icon: 'moon' } };

/* ---------- data + state (state is saved so pages agree; Undo restores a snapshot) ---------- */
let D, R, S;
const load = () => { try { return JSON.parse(localStorage.getItem(STORE_KEY)) || {}; } catch { return {}; } };
const persist = () => { try { localStorage.setItem(STORE_KEY, JSON.stringify(S)); } catch { /* private mode: state lives for this page only */ } };

async function boot() {
  D = await (await fetch('../data.json')).json();
  R = Object.fromEntries(D.recipes.map((r) => [r.id, r]));
  S = load();
  S.plan ??= Object.fromEntries(D.week.map((w) => [w.date, { lunch: w.lunch.id, dinner: w.dinner.id, locked: w.locked }]));
  D.week.forEach((w) => { R[w.lunch.id] ??= w.lunch; R[w.dinner.id] ??= w.dinner; });
  S.away ??= D.away.map((a) => ({ id: crypto.randomUUID(), person: a.person, from: parseShort(a.from), to: parseShort(a.to), meals: /only/.test(a.meals) ? a.meals.split(' ')[0].toLowerCase() : 'both', note: a.note }));
  S.ticked ??= Object.fromEntries(D.shopping.flatMap((a) => a.items.filter((i) => i.ticked).map((i) => [i.name, true])));
  S.extras ??= [];
  S.favs ??= Object.fromEntries(D.recipes.filter((r) => r.favourite).map((r) => [r.id, true]));
  S.favs[97] ??= D.recipe_detail.favourite;
  S.added ??= [];
  S.serving ??= Object.fromEntries(D.people.map((p) => [p.name, p.serving]));
  persist();
}
const allRecipes = () => [...S.added, ...D.recipes];
const dayPlan = (date) => S.plan[date] || { lunch: null, dinner: null, locked: false };
const setMeal = (date, meal, id) => { S.plan[date] = { ...dayPlan(date), [meal]: id }; };
const isAway = (name, date, meal) => S.away.some((a) => a.person === name && a.from <= date && date <= a.to && (a.meals === 'both' || a.meals === meal));
const eatersFor = (date, meal) => D.people.map((p) => ({ ...p, away: isAway(p.name, date, meal) }));
const dietLabel = (r) => D.diets[r.diet];
const hash = (n) => Math.abs(Number(n) * 2654435761) >> 3;

/* An action that can be undone: change state now, save, redraw, offer Undo. No dialogs. */
function act(message, change, redraw, opts = {}) {
  const before = JSON.stringify(S);
  change();
  persist();
  redraw();
  toast(typeof message === 'function' ? message() : message, () => { S = JSON.parse(before); persist(); redraw(); }, opts);
}

/* ---------- shared fragments ---------- */
const peg = (p, cls = '') => `<span class="peg ${cls} ${p.away ? 'is-away' : ''}" data-hue="${p.hue}" title="${esc(p.name)}${p.away ? ' (away)' : ''}">${p.initial}${p.away ? '<span class="sr"> (away)</span>' : ''}</span>`;
const pegsRow = (list, cls) => `<span class="pegs">${list.map((p) => peg(p, cls)).join('')}</span>`;
const eatersText = (list) => {
  const away = list.filter((p) => p.away).map((p) => p.name), here = list.filter((p) => !p.away).map((p) => p.name);
  if (!away.length) return 'All three eating';
  return `${here.join(' and ') || 'Nobody'} eating, ${away.join(' and ')} away`;
};
const media = (r, extra = '') => `<div class="media ${extra}">${r.photo
  ? `<img src="../${esc(r.photo)}" alt="" loading="lazy">`
  : `<div class="tile tile--${hash(r.id) % 3}"><span class="tile__plate">${icon('bowl')}</span></div>`}</div>`;
const credit = (r) => (r.photo && r.credit ? `<p class="credit">${icon('camera')}Photo: ${esc(r.credit)}</p>` : '');
const dietTag = (r) => `<span class="diet">${icon('leaf')}${esc(dietLabel(r))}</span>`;

/* ---------- click delegation: <button data-act="name"> -> handlers.name(el, event) ---------- */
function delegate(root, handlers) {
  root.addEventListener('click', (e) => {
    const el = e.target.closest('[data-act]');
    if (el && root.contains(el) && handlers[el.dataset.act]) handlers[el.dataset.act](el, e);
  });
}

/* ---------- toast ---------- */
let toastTimer;
function toast(message, onUndo, { ms = 8000 } = {}) {
  let t = $('.toast');
  if (!t) { t = document.createElement('div'); t.className = 'toast'; t.setAttribute('role', 'status'); document.body.append(t); }
  t.innerHTML = `<span>${esc(message)}</span>${onUndo ? '<button type="button">Undo</button>' : ''}`;
  if (onUndo) $('button', t).onclick = () => { onUndo(); hideToast(); };
  requestAnimationFrame(() => t.classList.add('is-on'));
  clearTimeout(toastTimer);
  toastTimer = setTimeout(hideToast, ms);
}
const hideToast = () => $('.toast')?.classList.remove('is-on');
const flashNext = (message) => { try { sessionStorage.setItem(FLASH_KEY, message); } catch { /* ignore */ } };

/* ---------- overlay: popover next to its trigger on desktop, bottom sheet on a phone ---------- */
let opener = null;
function closeOverlay() { $('.ov')?.remove(); opener?.focus?.(); opener = null; }
function overlay({ html, anchor, label }) {
  closeOverlay();
  opener = anchor || document.activeElement;
  const ov = document.createElement('div');
  const pop = anchor && innerWidth > 720;
  ov.className = 'ov' + (pop ? ' ov--pop' : '');
  ov.innerHTML = `<div class="sheet" role="dialog" aria-modal="true" aria-label="${esc(label)}"><div class="sheet__in">${html}</div></div>`;
  if (pop) {
    const r = anchor.getBoundingClientRect();
    const x = Math.min(Math.max(8, r.left), innerWidth - 388);
    const y = Math.min(r.bottom + 8, Math.max(8, innerHeight - 560));
    ov.style.setProperty('--x', x + 'px'); ov.style.setProperty('--y', y + 'px');
  }
  ov.addEventListener('mousedown', (e) => { if (e.target === ov) closeOverlay(); });
  ov.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeOverlay(); });
  ov.addEventListener('click', (e) => { if (e.target.closest('[data-close]')) closeOverlay(); });
  document.body.append(ov);
  ($('input[type=search], textarea, button:not([data-close]), a', ov) || $('[data-close]', ov))?.focus();
  return ov;
}
const sheetTitle = (text) => `<div class="sheet__title"><h2>${esc(text)}</h2><button class="iconbtn" data-close aria-label="Close">${icon('x')}</button></div>`;

/* ---------- chrome: one nav list feeds the desktop capsule and the phone tab bar ---------- */
const NAV = [
  { id: 'today', href: 'today.html', label: 'Today' },
  { id: 'planner', href: 'planner.html', label: 'Planner', short: 'Plan' },
  { id: 'recipes', href: 'recipes.html', label: 'Recipes' },
  { id: 'shopping', href: 'shopping.html', label: 'Shopping', short: 'Shop' },
  { id: 'away', href: 'away.html', label: 'Away' },
  { id: 'people', href: 'people.html', label: 'People' },
];
const PHONE_TABS = ['today', 'planner', 'shopping', 'recipes'];

function chrome(page) {
  const link = (n, short) => `<a href="${n.href}" ${n.id === page ? 'aria-current="page"' : ''}>${icon(n.id)}<span>${short ? n.short || n.label : n.label}</span></a>`;
  const more = NAV.filter((n) => !PHONE_TABS.includes(n.id));
  const moreActive = more.some((n) => n.id === page);
  document.body.insertAdjacentHTML('afterbegin', `
    <header class="wrap top">
      <a class="brand" href="today.html"><span class="mark" aria-hidden="true"><i></i><i></i><i></i></span>Home</a>
      <nav class="nav" aria-label="Main">${NAV.map((n) => link(n)).join('')}</nav>
    </header>
    <nav class="bar" aria-label="Main">
      ${PHONE_TABS.map((id) => link(NAV.find((n) => n.id === id), true)).join('')}
      <button type="button" id="more" ${moreActive ? 'aria-current="page"' : ''}>${icon('more')}<span>More</span></button>
    </nav>`);
  $('#more').onclick = (e) => {
    const ov = overlay({ anchor: null, label: 'More', html: `${sheetTitle('More')}<div class="pick__list">${more.map((n) => `<a class="pick__row" href="${n.href}">${icon(n.id)}<b>${n.label}</b></a>`).join('')}<a class="pick__row" href="login.html">${icon('lock')}<b>Sign out</b></a></div>` });
    opener = e.currentTarget; return ov;
  };
  document.querySelector('main').insertAdjacentHTML('beforeend', '<p class="foot cap muted"><a href="/index.html">All options</a></p>');
}

window.Pages = {};
document.addEventListener('DOMContentLoaded', async () => {
  const page = document.body.dataset.page;
  await boot();
  if (page !== 'login') chrome(page);
  Pages[page]?.($('#view'));
  let msg; try { msg = sessionStorage.getItem(FLASH_KEY); sessionStorage.removeItem(FLASH_KEY); } catch { /* ignore */ }
  if (msg) setTimeout(() => toast(msg), 250);
});
