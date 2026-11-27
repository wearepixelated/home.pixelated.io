/* Spice market: small vanilla app. Data from ../data.json, changes kept in localStorage so the pages stay in step. */
(() => {
'use strict';

const TODAY = '2026-11-27';
const MONDAY = '2026-11-23';
const STORE = 'spice-market-v1';
const PERSIST = ['weeks', 'shopping', 'away', 'favs', 'added', 'blocked', 'serving', 'built', 'nextAway'];
const SLOTS = ['lunch', 'dinner'];
const PAGE = document.body.dataset.page;
const NAV = [
  ['today', 'Today', 'today.html'], ['planner', 'Plan', 'planner.html'], ['shopping', 'Shopping', 'shopping.html'],
  ['recipes', 'Recipes', 'recipes.html'], ['away', 'Away', 'away.html'], ['people', 'People', 'people.html'],
];
const ICONS = {
  today: '<circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
  planner: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
  shopping: '<path d="M3 9h18l-2 11H5L3 9zM8 9l3-5M16 9l-3-5"/>',
  recipes: '<path d="M3 11h18a9 9 0 0 1-18 0zM8 3c0 2 2 2 2 5M14 3c0 2 2 2 2 5"/>',
  away: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3M3 13h18"/>',
  people: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
  heart: '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
  lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
  unlock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 7.5-2"/>',
  close: '<path d="M6 6l12 12M18 6L6 18"/>',
  check: '<path d="M5 12.5l4.5 4.5L19 7"/>',
  search: '<circle cx="11" cy="11" r="6"/><path d="M16 16l5 5"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  dice: '<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1"/><circle cx="15" cy="15" r="1"/><circle cx="15" cy="9" r="1"/><circle cx="9" cy="15" r="1"/>',
  left: '<path d="M15 5l-7 7 7 7"/>', right: '<path d="M9 5l7 7-7 7"/>',
  basket: '<path d="M3 9h18l-2 11H5L3 9zM8 9l3-5M16 9l-3-5"/>',
};
const icon = (n) => `<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${ICONS[n]}</svg>`;
const AISLE_COLOUR = {
  'Fruit & veg': ['cardamom', '#fff'], 'Tins & dry': ['tamarind', '#fff'], 'Grains & pasta': ['turmeric', 'var(--ink)'],
  'Chilled': ['teal', '#fff'], 'Spices & oils': ['chilli', '#fff'], 'Household': ['aubergine', '#fff'], 'Extras': ['pomegranate', '#fff'],
};
const aisleStyle = (name) => { const [c, ink] = AISLE_COLOUR[name] || ['aubergine', '#fff']; return `--ac:var(--${c});--ac-ink:${ink}`; };
const DIET_N = { vegan: 1, vegan_gf: 2, vegan_gf_fodmap: 3 };
const DIET_SHORT = { vegan: 'Vegan', vegan_gf: 'Gluten free', vegan_gf_fodmap: 'Low FODMAP' };
const RULE_COLOUR = { Vegan: 'var(--cardamom)', 'Gluten free': 'var(--tamarind)', 'Garlic free': 'var(--pomegranate)' };

/* ---------- helpers ---------- */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const addDays = (iso, n) => { const d = new Date(iso + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
const dt = (iso) => new Date(iso + 'T00:00:00Z');
const fmt = (iso, o) => dt(iso).toLocaleDateString('en-GB', { timeZone: 'UTC', ...o });
const short = (iso) => fmt(iso, { day: 'numeric', month: 'short' });
const dayName = (iso) => fmt(iso, { weekday: 'long' });
const meals = (m) => (m === 'both' ? 'Lunch and dinner' : m === 'lunch' ? 'Lunch only' : 'Dinner only');
const cap = (s) => s[0].toUpperCase() + s.slice(1);
const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;
const qty = (i) => [i.qty, i.unit].filter(Boolean).join(' ');

/* ---------- state ---------- */
let S;
const view = { offset: 0, fresh: new Set(), q: '', meal: 'all', gf: false, fodmap: false, hearted: false, limit: 24 };

async function boot() {
  const data = await (await fetch('../data.json')).json();
  const rmap = new Map(data.recipes.map((r) => [r.id, r]));
  data.week.forEach((d) => SLOTS.forEach((s) => { if (d[s] && !rmap.has(d[s].id)) rmap.set(d[s].id, { meal: s, ingredients: 0, credit: null, favourite: false, ...d[s] }); }));
  if (!rmap.has(data.recipe_detail.id)) { const d = data.recipe_detail; rmap.set(d.id, { id: d.id, name: d.name, meal: d.meal, diet: d.diet, ingredients: d.ingredients.length, photo: d.photo, credit: d.credit, favourite: d.favourite }); }
  const photoCredit = new Map(data.recipes.filter((r) => r.credit).map((r) => [r.id, r.credit]));
  S = {
    people: data.people, diets: data.diets, users: data.users, detail: data.recipe_detail, details: data.details, rmap, recipes: [...rmap.values()].sort((a, b) => a.name.localeCompare(b.name)),
    weeks: { 0: data.week.map((d) => ({ date: d.date, locked: d.locked, lunch: d.lunch?.id ?? null, dinner: d.dinner?.id ?? null })) },
    shopping: data.shopping, away: data.away.map((a, i) => ({ id: i + 1, person: a.person, from: fromLabel(a.from), to: fromLabel(a.to), meals: a.meals.startsWith('Dinner') ? 'dinner' : 'both', note: a.note })),
    favs: data.recipes.filter((r) => r.favourite).map((r) => r.id), added: [], blocked: ['Garlic'], serving: Object.fromEntries(data.people.map((p) => [p.name, p.serving])), built: false, nextAway: 10,
  };
  S.detailIngredients = data.recipe_detail.ingredients;
  try { Object.assign(S, JSON.parse(localStorage.getItem(STORE) || '{}')); } catch (e) { /* storage blocked: run from memory */ }
  S.added.forEach((r) => { S.rmap.set(r.id, r); });
  S.recipes = [...S.rmap.values()].sort((a, b) => a.name.localeCompare(b.name));
  S.credit = photoCredit;
  S.total = data.recipes.length + S.added.length;
  if (data.recipe_detail.credit) S.credit.set(data.recipe_detail.id, data.recipe_detail.credit);
}
function fromLabel(label) { const [d, m] = label.split(' '); return `2026-${String(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'].indexOf(m) + 1).padStart(2, '0')}-${d.padStart(2, '0')}`; }
const snapshot = () => structuredClone(Object.fromEntries(PERSIST.map((k) => [k, S[k]])));
function save() { try { localStorage.setItem(STORE, JSON.stringify(Object.fromEntries(PERSIST.map((k) => [k, S[k]])))); } catch (e) { /* ignore */ } }
const R = (id) => S.rmap.get(id);
const isFav = (id) => S.favs.includes(id);
const photoOf = (r) => r.photo || null;
const shortCredit = (c) => c.replace(/,? via Wikimedia Commons$/, '');
const creditLine = (r) => (photoOf(r) && creditOf(r) ? `<p class="credit" title="${esc(creditOf(r))}">Photo: ${esc(shortCredit(creditOf(r)))}</p>` : '');
const creditOf = (r) => r.credit || S.credit.get(r.id) || '';

/* one write path: change, save, redraw, offer Undo */
function act(message, change, { undo = true } = {}) {
  const before = snapshot();
  change();
  save(); render();
  toast(typeof message === 'function' ? message() : message, undo ? () => { Object.assign(S, before); S.added.forEach((r) => S.rmap.set(r.id, r)); save(); render(); } : null);
}

/* weeks: only the current week has data; others start empty with a clear next step */
function getWeek(offset) {
  if (!S.weeks[offset]) S.weeks[offset] = Array.from({ length: 7 }, (_, i) => ({ date: addDays(MONDAY, offset * 7 + i), locked: false, lunch: null, dinner: null }));
  return S.weeks[offset];
}
const allDays = () => Object.values(S.weeks).flat();
const dayOf = (iso) => allDays().find((d) => d.date === iso);
const mealOn = (iso, slot) => { const d = dayOf(iso); return d && d[slot] ? R(d[slot]) : null; };

/* ---------- away ---------- */
const awayHit = (a, person, date, slot) => a.person === person && a.from <= date && date <= a.to && (a.meals === 'both' || a.meals === slot);
const isAway = (person, date, slot) => S.away.some((a) => awayHit(a, person, date, slot));
function removeAway(person, date, slot) { // takes just that day and meal out of any entry, splitting it
  const out = [];
  S.away.forEach((a) => {
    if (!awayHit(a, person, date, slot)) { out.push(a); return; }
    if (a.from < date) out.push({ ...a, id: S.nextAway++, to: addDays(date, -1) });
    if (a.meals === 'both') out.push({ ...a, id: S.nextAway++, from: date, to: date, meals: slot === 'lunch' ? 'dinner' : 'lunch' });
    if (a.to > date) out.push({ ...a, id: S.nextAway++, from: addDays(date, 1) });
  });
  S.away = out;
}
function mealsAffected(a) {
  let n = 0;
  allDays().forEach((d) => SLOTS.forEach((s) => { if (d[s] && a.from <= d.date && d.date <= a.to && (a.meals === 'both' || a.meals === s)) n++; }));
  return n;
}

/* ---------- components ---------- */
function media(r, { hero = false } = {}) {
  if (photoOf(r)) return `<div class="media"><img src="../${esc(photoOf(r))}" alt="${hero ? esc(r.name) : ''}" loading="lazy"></div>`;
  return `<div class="media swatch" style="--sw:var(--sw${r.id % 6})" aria-hidden="true"><span>${esc(r.name[0])}</span></div>`;
}
const chipFull = (d) => `<span class="chip"><span class="dots" aria-hidden="true">${[1, 2, 3].map((i) => `<b class="${i <= DIET_N[d] ? 'on' : ''}"></b>`).join('')}</span>${esc(S.diets[d])}</span>`;
const chipShort = (d) => `<span class="chip" title="${esc(S.diets[d])}"><span class="dots" aria-hidden="true">${[1, 2, 3].map((i) => `<b class="${i <= DIET_N[d] ? 'on' : ''}"></b>`).join('')}</span>${DIET_SHORT[d]}<span class="sr">, ${esc(S.diets[d])}</span></span>`;
const person = (name) => S.people.find((p) => p.name === name);
const disc = (p, extra = '') => `<span class="disc" data-hue="${p.hue}" ${extra}>${p.initial}</span>`;
function eaters(date, slot) {
  return `<div class="eaters">${S.people.map((p) => {
    const away = isAway(p.name, date, slot);
    return `<button class="eater ${away ? 'is-away' : ''}" data-act="${away ? 'back' : 'away'}" data-person="${p.name}" data-date="${date}" data-meal="${slot}" data-key="eat-${p.name}-${slot}"
      aria-label="${away ? `${p.name} is away for ${slot}. Mark ${p.name} eating` : `${p.name} is eating ${slot}. Mark ${p.name} away`}">${disc(p)}<span class="eater-name">${p.name}${away ? ' away' : ''}</span></button>`;
  }).join('')}</div>`;
}

/* ---------- toast ---------- */
let toastTimer;
function toast(message, undo) {
  const box = $('#toasts'); clearTimeout(toastTimer);
  box.innerHTML = `<div class="toast" role="status"><span>${esc(message)}</span>${undo ? '<button type="button" data-undo>Undo</button>' : ''}</div>`;
  const dismiss = () => { box.innerHTML = ''; };
  if (undo) $('[data-undo]', box).onclick = () => { undo(); dismiss(); toast('Undone'); };
  toastTimer = setTimeout(dismiss, undo ? 8000 : 3500);
}

/* ---------- sheet ---------- */
let sheetOpener = null;
function openSheet({ title, body, foot = '', onMount }) {
  closeSheet(false);
  sheetOpener = document.activeElement;
  const el = document.createElement('div');
  el.className = 'scrim'; el.id = 'sheet';
  el.innerHTML = `<div class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-title"><div class="sheet-head"><h2 id="sheet-title">${esc(title)}</h2><button class="iconbtn" data-act="close" aria-label="Close">${icon('close')}</button></div><div class="sheet-body">${body}</div>${foot ? `<div class="sheet-foot">${foot}</div>` : ''}</div>`;
  el.addEventListener('mousedown', (e) => { if (e.target === el) closeSheet(); });
  document.body.append(el);
  const first = $('[data-autofocus]', el) || $('input:not([type=hidden]), textarea', el) || $('.sheet-body button, .sheet-foot button', el);
  (first || $('.iconbtn', el)).focus({ preventScroll: true });
  onMount?.(el);
}
function closeSheet(restore = true) {
  $('#sheet')?.remove();
  if (restore && sheetOpener?.isConnected) sheetOpener.focus({ preventScroll: true });
}

/* ---------- chrome ---------- */
function chrome() {
  const bar = document.createElement('header');
  bar.className = 'bar';
  bar.innerHTML = `<div class="wrap"><a class="brand" href="today.html"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>Home</a>
    <nav class="nav" aria-label="Main">${NAV.map(([k, label, href]) => `<a href="${href}" class="nav-${k}" ${k === PAGE ? 'aria-current="page"' : ''}><svg viewBox="0 0 24 24" aria-hidden="true">${ICONS[k]}</svg>${label}</a>`).join('')}</nav>
    <div class="bar-side"><a class="all" href="/index.html">All options</a><a class="disc" data-hue="teal" href="people.html" aria-label="Signed in as Scott">S</a></div></div>`;
  document.body.prepend(bar);
  document.body.insertAdjacentHTML('beforeend', '<div class="toasts" id="toasts" aria-live="polite"></div>');
}

/* ---------- pages ---------- */
const PAGES = {};

PAGES.today = () => {
  const date = TODAY, tomorrow = addDays(TODAY, 1);
  const awayNow = SLOTS.map((s) => [S.people.filter((p) => isAway(p.name, date, s)).map((p) => p.name), s]).filter(([n]) => n.length).map(([n, s]) => `${n.join(' and ')} ${n.length > 1 ? 'are' : 'is'} away for ${s}`);
  const ticked = S.shopping.flatMap((a) => a.items).filter((i) => i.ticked).length, total = S.shopping.flatMap((a) => a.items).length;
  const block = (slot) => {
    const r = mealOn(date, slot);
    if (!r) return `<article class="meal" data-meal="${slot}"><div class="meal-band"><div class="meal-kind">${cap(slot)}</div><h2 class="meal-name">Nothing planned</h2><a class="btn" style="background:var(--mc-ink);color:var(--mc)" href="planner.html">Plan the week</a></div></article>`;
    const credit = creditOf(r);
    return `<article class="meal" data-meal="${slot}">
      <a class="meal-media" href="recipe.html?id=${r.id}" tabindex="-1" aria-hidden="true">${media(r, { hero: true })}</a>
      <div class="meal-band"><div class="meal-kind">${cap(slot)}</div>
        <h2 class="meal-name"><a href="recipe.html?id=${r.id}">${esc(r.name)}</a></h2>
        <div class="meal-foot">${chipFull(r.diet)}${eaters(date, slot)}${photoOf(r) && credit ? `<p class="credit">Photo: ${esc(credit)}</p>` : ''}</div></div></article>`;
  };
  const next = (slot) => { const r = mealOn(tomorrow, slot); return r ? `<a class="next" data-meal="${slot}" href="recipe.html?id=${r.id}">${media(r)}<div><b>Tomorrow ${slot}</b><span>${esc(r.name)}</span></div></a>` : ''; };
  return `<div class="wrap">
    <div class="page-head"><div class="grow"><h1>${fmt(date, { weekday: 'long', day: 'numeric', month: 'long' })}</h1>
      <p>${awayNow.length ? `${esc(awayNow.join('. '))}. Tap a name to change it.` : 'Everyone is eating. Tap a name to mark them away.'}</p></div>
      <div class="actions"><button class="btn" data-act="away" data-key="away-open">${icon('away')}Mark someone away</button></div></div>
    <div class="meal-pair">${block('lunch')}${block('dinner')}</div>
    <div class="glance">${next('lunch')}${next('dinner')}
      <a class="cart-block" href="shopping.html"><span class="display">${ticked} of ${total}</span><span>in the trolley. Open the list.</span></a></div></div>`;
};

function tile(day, slot) {
  const r = day[slot] ? R(day[slot]) : null;
  const key = `${day.date}-${slot}`;
  if (!r) return `<div class="tile empty" data-meal="${slot}" style="min-height:148px"><div style="padding:var(--s4);display:flex;flex-direction:column;gap:var(--s3);align-items:flex-start"><span class="tile-kind">${cap(slot)} is empty</span><button class="btn small" data-act="change" data-date="${day.date}" data-meal="${slot}" data-key="chg-${key}">${icon('plus')}Pick a meal</button></div></div>`;
  const away = S.people.filter((p) => isAway(p.name, day.date, slot));
  return `<div class="tile ${view.fresh.has(key) ? 'fresh' : ''}" data-meal="${slot}">${media(r)}
    <div class="tile-body"><div class="tile-top"><span class="tile-kind">${cap(slot)}</span><div class="tile-name"><a href="recipe.html?id=${r.id}">${esc(r.name)}</a></div>${creditLine(r)}</div>
      <div class="tile-foot"><button class="btn small" data-act="change" data-date="${day.date}" data-meal="${slot}" data-key="chg-${key}">Change<span class="sr">&nbsp;${slot} on ${dayName(day.date)}</span></button>
      ${away.length ? `<span class="tile-away" role="img" aria-label="${esc(away.map((p) => p.name).join(' and '))} away">${away.map((p) => `<span class="disc">${p.initial}</span>`).join('')}</span>` : ''}</div></div></div>`;
}

PAGES.planner = () => {
  const wk = getWeek(view.offset), n = wk.reduce((c, d) => c + SLOTS.filter((s) => d[s]).length, 0);
  const from = wk[0].date, to = wk[6].date;
  const html = `<div class="wrap">
    <div class="page-head"><div class="grow"><h1>The week</h1></div>
      <div class="weeknav"><button class="btn quiet small" data-act="week" data-d="-1" aria-label="Previous week">${icon('left')}</button><div class="week-title">${short(from)} to ${short(to)}</div><button class="btn quiet small" data-act="week" data-d="1" aria-label="Next week">${icon('right')}</button></div></div>
    <div class="actions" style="margin-bottom:var(--s5)"><button class="btn" data-act="roll" data-key="roll">${icon('dice')}Roll the week</button><button class="btn dark" data-act="shop" ${n ? '' : 'disabled'}>${icon('basket')}Shop for this week</button></div>
    ${n ? '' : `<div class="empty-week"><h2>No meals this week</h2><p>Roll the week to fill every lunch and dinner. You can change any meal afterwards.</p></div>`}
    ${wk.map((d) => `<section class="day ${d.date === TODAY ? 'today' : ''}" id="day-${d.date}" aria-label="${dayName(d.date)}"><div class="daycell"><div class="when"><div class="display">${fmt(d.date, { weekday: 'short' })}</div><div>${short(d.date)}${d.date === TODAY ? ' today' : ''}</div></div>
      <button class="lock" data-act="lock" data-date="${d.date}" aria-pressed="${d.locked}" data-key="lock-${d.date}">${icon(d.locked ? 'lock' : 'unlock')}${d.locked ? 'Locked' : 'Lock'}</button></div>${tile(d, 'lunch')}${tile(d, 'dinner')}</section>`).join('')}
    <div class="week-foot"><p class="muted">Locked days stay put when you roll.</p><button class="linkbtn" data-act="clear" ${n ? '' : 'disabled'}>Clear week</button></div></div>`;
  view.fresh = new Set();
  return html;
};

function recipeCard(r) {
  return `<article class="rcard" data-meal="${r.meal}"><a class="rcard-media" href="recipe.html?id=${r.id}" tabindex="-1" aria-hidden="true">${media(r)}</a>
    <button class="heart" data-act="heart" data-id="${r.id}" aria-pressed="${isFav(r.id)}" aria-label="Heart ${esc(r.name)}">${icon('heart')}</button>
    <div class="rcard-body"><h3><a href="recipe.html?id=${r.id}">${esc(r.name)}</a></h3>${creditLine(r)}
      <div class="rcard-meta">${chipShort(r.diet)}<span class="muted">${r.meal === 'both' ? 'Any meal' : cap(r.meal)}</span></div></div></article>`;
}
const filtered = () => S.recipes.filter((r) => (view.meal === 'all' || r.meal === view.meal || r.meal === 'both') && (!view.gf || r.diet !== 'vegan') && (!view.fodmap || r.diet === 'vegan_gf_fodmap') && (!view.hearted || isFav(r.id)) && r.name.toLowerCase().includes(view.q.toLowerCase()));
function recipeGrid() {
  const list = filtered(), shown = list.slice(0, view.limit);
  const hearts = S.favs.length;
  return `${shown.length ? `<div class="rgrid">${shown.map(recipeCard).join('')}</div>` : `<div class="empty-week"><h2>No matches</h2><p>${view.hearted ? 'Heart a recipe and it shows up here.' : 'Try fewer filters, or add this recipe.'}</p><button class="btn" data-act="addrecipe">Add a recipe</button></div>`}
    ${list.length > shown.length ? `<div class="more"><button class="btn quiet" data-act="more">Show more (${list.length - shown.length} left)</button></div>` : ''}<span id="heart-count" hidden>${hearts}</span>`;
}
PAGES.recipes = () => `<div class="wrap"><div class="page-head"><div class="grow"><h1>Recipes</h1><p>${S.total} recipes. Everything is vegan.</p></div>
  <div class="actions"><button class="btn" data-act="addrecipe">${icon('plus')}Add a recipe</button></div></div>
  <div class="actions" style="margin-bottom:var(--s4)"><div class="search">${icon('search')}<input class="input" id="q" type="search" placeholder="Search recipes" value="${esc(view.q)}" aria-label="Search recipes" autocomplete="off"></div></div>
  <div class="filters" role="group" aria-label="Filters">${['all', 'lunch', 'dinner'].map((m) => `<button class="toggle" data-act="meal" data-v="${m}" aria-pressed="${view.meal === m}">${cap(m)}</button>`).join('')}<span class="sep"></span>
    <button class="toggle" data-act="flag" data-v="gf" aria-pressed="${view.gf}">Gluten free</button><button class="toggle" data-act="flag" data-v="fodmap" aria-pressed="${view.fodmap}">Low FODMAP</button><button class="toggle" data-act="flag" data-v="hearted" aria-pressed="${view.hearted}">Hearted</button></div>
  <div id="grid">${recipeGrid()}</div></div>`;

PAGES.recipe = () => {
  const id = Number(new URLSearchParams(location.search).get('id')) || S.detail.id;
  const r = R(id) || R(S.detail.id), full = (S.details && S.details[id]) || (r.name === S.detail.name ? S.detail : null), credit = creditOf(r);
  const swapped = S.blocked.length && full && full.has_garlic && S.swap;
  const per = S.portion === 1 ? 1 : S.people.reduce((t, p) => t + (S.serving[p.name] || 0), 0);
  const FRAC = { 0.25: '\u00bc', 0.5: '\u00bd', 0.75: '\u00be' };
  const num = (q, unit) => { const x = q * per, v = unit === 'g' ? Math.round(x) : unit === 'tin' ? Math.round(x * 4) / 4 : Math.round(x * 2) / 2; const w = Math.floor(v), f = FRAC[v - w]; return f ? `${w || ''}${f}` : String(v); };
  const ings = full ? full.ingredients.map((i) => (i.name === 'Garlic' && S.swap ? { name: 'Garlic-infused olive oil', quantity: 1, unit: 'tsp', swapped: true } : { ...i })) : [];
  const steps = full ? (full.steps || full.method.split(/(?<=\.)\s+/)) : [];
  return `<div class="wrap"><div class="recipe-top"><div class="recipe-media">${media(r, { hero: true })}${photoOf(r) && credit ? `<p class="credit muted">Photo: ${esc(credit)}</p>` : ''}</div>
    <div class="recipe-info" data-meal="${r.meal}"><div class="chips">${chipFull(r.diet)}<span class="chip">${r.meal === 'both' ? 'Lunch or dinner' : cap(r.meal)}</span></div><h1>${esc(r.name)}</h1>
      <div class="actions"><button class="btn" data-act="plan" data-id="${r.id}" data-key="plan-open">${icon('planner')}Add to the plan</button>
        <button class="btn quiet" data-act="heart" data-id="${r.id}" aria-pressed="${isFav(r.id)}">${icon('heart')}${isFav(r.id) ? 'Hearted' : 'Heart'}</button></div></div></div>
    ${full && full.has_garlic && !S.swap ? `<div class="warn" style="margin-top:var(--s5)"><strong>This recipe uses garlic</strong><span>Your household is garlic free. Swap it for garlic-infused olive oil, which has the flavour without the fructans.</span><button class="btn" data-act="swap">Swap the garlic</button></div>` : ''}
    ${full && S.swap ? `<div class="warn ok" style="margin-top:var(--s5)"><strong>Garlic swapped for garlic-infused oil</strong><button class="btn" style="color:var(--cardamom)" data-act="swap">Put the garlic back</button></div>` : ''}
    ${full ? `<div class="recipe-cols"><div><h2>Ingredients</h2><div class="seg" role="group" aria-label="Amounts" style="margin-bottom:var(--s4)"><button data-act="portion" data-v="1" aria-pressed="${S.portion === 1}">1 portion</button><button data-act="portion" data-v="h" aria-pressed="${S.portion !== 1}">Household</button></div>
      <ul class="ings">${ings.map((i) => `<li class="${i.swapped ? 'swapped' : ''}"><b>${esc(i.name)}</b><span class="q">${num(i.quantity, i.unit)} ${esc(i.unit)}</span></li>`).join('')}</ul>
      <div class="actions" style="margin-top:var(--s4)"><button class="btn dark" data-act="addings" data-id="${r.id}">${icon('basket')}Add to shopping list</button></div></div>
      <div><h2>Method</h2><ol class="steps">${steps.map((s) => `<li><span>${esc(s)}</span></li>`).join('')}</ol></div></div>`
      : `<div class="empty-week" style="margin-top:var(--s6)"><h2>No method yet</h2><p>This recipe has ${r.ingredients || 'no'} ingredients listed and no steps. Add the steps when you cook it next.</p></div>`}</div>`;
};

PAGES.shopping = () => {
  const all = S.shopping.flatMap((a) => a.items.map((i) => ({ ...i, aisle: a.aisle })));
  const done = all.filter((i) => i.ticked), total = all.length, p = total ? Math.round((done.length / total) * 100) : 0;
  const row = (i, ticked) => `<label class="item ${view.arrive === i.name && ticked ? 'arrive' : ''}" style="${aisleStyle(i.aisle)}"><input type="checkbox" data-act="tick" data-name="${esc(i.name)}" ${ticked ? 'checked' : ''} data-key="tick-${esc(i.name)}"><span class="box">${icon('check')}</span><span class="item-name">${esc(i.name)}</span><span class="item-qty">${esc(qty(i))}</span>
    <button class="x" type="button" data-act="remove" data-name="${esc(i.name)}" aria-label="Remove ${esc(i.name)}">${icon('close')}</button></label>`;
  const open = S.shopping.map((a) => ({ ...a, items: a.items.filter((i) => !i.ticked) })).filter((a) => a.items.length);
  const html = `<div class="wrap"><div class="page-head"><div class="grow"><h1>Shopping</h1></div></div>
    <div class="progress"><div class="display">${done.length} of ${total} in the trolley</div><div class="meter" role="progressbar" aria-valuenow="${done.length}" aria-valuemin="0" aria-valuemax="${total}" aria-label="Items in the trolley"><i style="--p:${p}%"></i></div></div>
    <form class="addrow" data-act="additem"><input class="input" name="item" placeholder="Add an item" aria-label="Add an item" autocomplete="off" required><button class="btn" type="submit">${icon('plus')}Add</button></form>
    ${open.length ? `<div class="aisles">${open.map((a) => `<section class="aisle" style="${aisleStyle(a.aisle)}"><div class="aisle-head">${esc(a.aisle)}<span>${a.items.length} to get</span></div>${a.items.map((i) => row({ ...i, aisle: a.aisle }, false)).join('')}</section>`).join('')}</div>` : `<div class="warn ok"><strong>Everything is in the trolley</strong><span>Time to head home.</span></div>`}
    ${done.length ? `<section class="trolley"><h2>In the trolley</h2><div class="aisle">${done.map((i) => row(i, true)).join('')}</div></section>` : ''}</div>`;
  view.arrive = null;
  return html;
};

PAGES.away = () => {
  const days = Array.from({ length: 9 }, (_, i) => addDays(TODAY, i));
  const list = [...S.away].sort((a, b) => a.from.localeCompare(b.from));
  return `<div class="wrap"><div class="page-head"><div class="grow"><h1>Who is away</h1><p>Away meals drop out of the shopping amounts.</p></div><div class="actions"><button class="btn" data-act="away" data-key="away-open">${icon('plus')}Mark someone away</button></div></div>
    <div class="away-cols"><div>${list.length ? list.map((a) => { const p = person(a.person); return `<div class="away-card" data-hue="${p.hue}">${disc(p)}<div><div class="display">${a.person}</div><div class="meta">${a.from === a.to ? short(a.from) : `${short(a.from)} to ${short(a.to)}`}, ${meals(a.meals).toLowerCase()}${a.note ? `, ${esc(a.note.toLowerCase())}` : ''}</div></div><button class="btn small" data-act="delaway" data-id="${a.id}">Remove</button></div>`; }).join('') : `<div class="empty-week"><h2>Everyone is home</h2><p>Mark someone away and their meals leave the plan and the list.</p></div>`}</div>
    <div class="timeline" aria-label="Who is eating, next nine days"><div class="tl-grid"><span></span>${days.map((d) => `<div class="tl-day ${d === TODAY ? 'today' : ''}">${fmt(d, { weekday: 'narrow' })}<small>${fmt(d, { day: 'numeric' })}</small></div>`).join('')}
      ${S.people.map((p) => `<span data-hue="${p.hue}">${disc(p)}</span>${days.map((d) => `<div class="tl-cell" data-hue="${p.hue}">${SLOTS.map((s) => `<i class="${isAway(p.name, d, s) ? 'off' : ''}"></i>`).join('')}</div>`).join('')}`).join('')}</div>
      <p class="legend"><span>Top row lunch, bottom row dinner.</span><span>Striped means away.</span></p></div></div></div>`;
};

PAGES.people = () => `<div class="wrap"><div class="page-head"><div class="grow"><h1>People</h1><p>Portions set how much of each ingredient the list asks for.</p></div></div>
  <div class="people">${S.people.map((p) => `<article class="person" data-hue="${p.hue}"><h2 class="display">${p.name}</h2><div>${p.kind === 'child' ? 'Child' : 'Adult'}</div>
    <div class="stepper"><button data-act="serving" data-person="${p.name}" data-d="-0.25" aria-label="Fewer portions for ${p.name}">&minus;</button><span>${S.serving[p.name]} portion${S.serving[p.name] === 1 ? '' : 's'}</span><button data-act="serving" data-person="${p.name}" data-d="0.25" aria-label="More portions for ${p.name}">+</button></div><div class="big" aria-hidden="true">${p.initial}</div></article>`).join('')}</div>
  <div class="section"><h2>The house rules</h2><div class="rules">${['Vegan', 'Gluten free', 'Garlic free'].map((r) => `<span class="rule" style="--rc:${RULE_COLOUR[r]}">${icon('check')}${r}</span>`).join('')}</div></div>
  <div class="section"><h2>Ingredients</h2><div class="ing-list">${[...new Set([...S.detailIngredients.map((i) => i.name), 'Garlic-infused olive oil'])].map((n) => { const b = S.blocked.includes(n); return `<div class="ing ${b ? 'blocked' : ''}"><span>${esc(n)}</span><button class="btn small ${b ? '' : 'quiet'}" data-act="block" data-name="${esc(n)}" aria-pressed="${b}">${b ? 'Blocked' : 'Allowed'}</button></div>`; }).join('')}</div></div>
  <div class="section"><h2>Users</h2><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last seen</th></tr></thead><tbody>${S.users.map((u) => `<tr><td><b>${esc(u.name)}</b></td><td>${esc(u.email)}</td><td>${esc(u.role)}</td><td>${esc(u.last)}</td></tr>`).join('')}</tbody></table>
    <div class="actions" style="margin-top:var(--s4)"><button class="linkbtn" data-act="reset">Reset the demo data</button></div></div></div>`;

PAGES.login = () => {
  const ids = [113, 119, 85, 125];
  return `<div class="login"><div class="login-art" aria-hidden="true">${ids.map((id) => `<div>${media(R(id))}</div>`).join('')}</div>
    <form class="login-form" action="today.html"><a class="brand" href="today.html"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>Home</a><h1>What is for dinner?</h1>
      <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" value="scott@pixelated.io" autocomplete="username"></div>
      <div class="field"><label for="pw">Password</label><input class="input" id="pw" type="password" value="vegan-gf-nogarlic" autocomplete="current-password"></div>
      <button class="btn" type="submit">Sign in</button><a class="all muted" href="/index.html">All options</a></form></div>`;
};

/* ---------- planner logic ---------- */
const pool = (slot) => S.recipes.filter((r) => r.diet !== 'vegan' && (r.meal === slot || r.meal === 'both'));
const pick = (list) => list[Math.floor(Math.random() * list.length)];
function setMeal(date, slot, id) { dayOf(date)[slot] = id; view.fresh.add(`${date}-${slot}`); }
function roll() {
  const wk = getWeek(view.offset), used = new Set(wk.filter((d) => d.locked).flatMap((d) => SLOTS.map((s) => d[s])));
  let n = 0;
  wk.filter((d) => !d.locked).forEach((d) => SLOTS.forEach((s) => {
    const choices = pool(s).filter((r) => !used.has(r.id)); const r = pick(choices.length ? choices : pool(s));
    setMeal(d.date, s, r.id); used.add(r.id); n++;
  }));
  const locked = wk.filter((d) => d.locked).length;
  return `Filled ${n} meals${locked ? `, kept ${plural(locked, 'locked day')}` : ''}`;
}
function pickerRows(date, slot, q) {
  const cur = dayOf(date)[slot];
  const list = pool(slot).filter((r) => r.name.toLowerCase().includes(q.toLowerCase())).sort((a, b) => isFav(b.id) - isFav(a.id) || a.name.localeCompare(b.name));
  return `${list.slice(0, 30).map((r) => `<button class="opt" data-pick="${r.id}" ${r.id === cur ? 'aria-current="true"' : ''}>${media(r)}<span><span class="opt-name">${esc(r.name)}</span><br><span class="opt-meta">${DIET_SHORT[r.diet]}${isFav(r.id) ? ', hearted' : ''}${r.id === cur ? ', current' : ''}</span></span></button>`).join('')}${list.length > 30 ? `<p class="muted">${list.length - 30} more. Keep typing to narrow it.</p>` : ''}${list.length ? '' : '<p class="muted">Nothing matches. Try another word.</p>'}`;
}
function openPicker(date, slot) {
  const label = `${cap(slot)} on ${fmt(date, { weekday: 'long' })}`;
  openSheet({ title: label, body: `<div class="actions"><button class="btn" data-reroll>${icon('dice')}Pick for me</button></div><div class="search">${icon('search')}<input class="input" type="search" placeholder="Search ${slot} recipes" aria-label="Search recipes" autocomplete="off"></div><div class="opt-list"></div>`,
    onMount(el) {
      const list = $('.opt-list', el), input = $('input', el);
      const draw = () => { list.innerHTML = pickerRows(date, slot, input.value); };
      const apply = (id) => { closeSheet(); act(`${label} is now ${R(id).name}`, () => setMeal(date, slot, id)); };
      input.oninput = draw; draw();
      el.addEventListener('click', (e) => {
        const o = e.target.closest('[data-pick]'); if (o) apply(Number(o.dataset.pick));
        if (e.target.closest('[data-reroll]')) apply(pick(pool(slot).filter((r) => r.id !== dayOf(date)[slot])).id);
      });
    } });
}

/* ---------- away sheet ---------- */
function openAway({ person: who = 'Scott', date = TODAY, meal = 'both' } = {}) {
  const st = { who, from: date, to: date, meal };
  const body = `<fieldset class="field"><legend class="label">Who</legend><div class="row">${S.people.map((p) => `<button type="button" class="pick" data-who="${p.name}" aria-pressed="${p.name === st.who}" ${p.name === st.who ? 'data-autofocus' : ''}>${disc(p)}${p.name}</button>`).join('')}</div></fieldset>
    <fieldset class="field"><legend class="label">Which meals</legend><div class="row">${[['both', 'Lunch and dinner'], ['lunch', 'Lunch'], ['dinner', 'Dinner']].map(([v, l]) => `<button type="button" class="pick text" data-meal="${v}" aria-pressed="${v === st.meal}">${l}</button>`).join('')}</div></fieldset>
    <fieldset class="field"><legend class="label">For how long</legend><div class="row">${[['Today', 0], ['Tomorrow', 1], ['3 days', 2], ['A week', 6]].map(([l, n]) => `<button type="button" class="pick text" data-len="${n}" aria-pressed="${n === 0 && st.from === date}">${l}</button>`).join('')}</div>
      <div class="dates"><div class="field"><label for="af">From</label><input class="input" id="af" type="date" value="${st.from}"></div><div class="field"><label for="at">To</label><input class="input" id="at" type="date" value="${st.to}"></div></div></fieldset>`;
  openSheet({ title: 'Mark someone away', body, foot: '<button class="btn" data-save>Save</button><button class="btn quiet" data-act="close">Cancel</button>',
    onMount(el) {
      const af = $('#af', el), at = $('#at', el);
      const group = (attr, key) => el.addEventListener('click', (e) => { const b = e.target.closest(`[data-${attr}]`); if (!b || b.dataset.len) return; $$(`[data-${attr}]`, el).forEach((x) => x.setAttribute('aria-pressed', x === b)); st[key] = b.dataset[attr]; });
      group('who', 'who'); group('meal', 'meal');
      const setDates = (from, to) => { af.value = from; at.value = to; };
      el.addEventListener('click', (e) => { const b = e.target.closest('[data-len]'); if (!b) return; $$('[data-len]', el).forEach((x) => x.setAttribute('aria-pressed', x === b)); const s = addDays(TODAY, b.dataset.len === '1' ? 1 : 0); setDates(s, addDays(TODAY, Number(b.dataset.len))); });
      af.onchange = () => { if (at.value < af.value) at.value = af.value; $$('[data-len]', el).forEach((x) => x.setAttribute('aria-pressed', false)); };
      $('[data-save]', el).onclick = () => {
        const entry = { id: S.nextAway, person: st.who, from: af.value || TODAY, to: at.value >= af.value ? at.value : af.value, meals: st.meal, note: '' };
        closeSheet();
        const n = mealsAffected(entry);
        act(`${entry.person} is away ${entry.from === entry.to ? short(entry.from) : `${short(entry.from)} to ${short(entry.to)}`}. ${plural(n, 'planned meal')} updated.`, () => { S.nextAway++; S.away.push(entry); });
      };
    } });
}

/* ---------- add to plan sheet ---------- */
function openPlanSheet(id) {
  const wk = getWeek(0), r = R(id);
  openSheet({ title: 'Add to the plan', body: `<p>Pick a day and meal for ${esc(r.name)}.</p><div class="slots">${wk.map((d) => `<div class="slot-day"><b>${fmt(d.date, { weekday: 'short' })}</b>${SLOTS.map((s) => { const cur = d[s] ? R(d[s]) : null; return `<button class="slot ${cur?.id === id ? 'is-this' : ''}" data-meal="${s}" data-date="${d.date}" data-slot="${s}">${cap(s)}<small>${cur ? esc(cur.name) : 'Empty'}</small></button>`; }).join('')}</div>`).join('')}</div>`,
    onMount(el) { el.addEventListener('click', (e) => { const b = e.target.closest('[data-slot]'); if (!b) return; closeSheet(); act(`${r.name} is on ${b.dataset.slot} for ${fmt(b.dataset.date, { weekday: 'long' })}`, () => setMeal(b.dataset.date, b.dataset.slot, id)); }); } });
}

/* ---------- add recipe sheet: paste, check, save ---------- */
const CHECKS = [[/\b(garlic)\b/i, 'Garlic. This household is garlic free: use garlic-infused oil.'], [/\b(flour|wheat|bread|couscous|soy sauce|barley|pasta)\b(?!.*gluten.free)/i, 'Gluten. Check for gluten-free flour, bread, pasta or tamari.'], [/\b(milk|butter|cheese|cream|egg|honey|chicken|beef|pork|fish|bacon)\b/i, 'Not vegan. Swap the animal ingredient.']];
function openAddRecipe() {
  openSheet({ title: 'Add a recipe', body: `<div class="field"><label for="rn">Name</label><input class="input" id="rn" placeholder="Lentil dal"></div><div class="field"><label for="rt">Paste the ingredients and method</label><textarea class="input" id="rt" placeholder="Paste from a website or type it"></textarea></div><div id="rc" aria-live="polite" class="field"></div>`,
    foot: '<button class="btn" data-check>Check recipe</button><button class="btn quiet" data-act="close">Cancel</button>',
    onMount(el) {
      const btn = $('[data-check]', el), out = $('#rc', el); let checked = false;
      btn.onclick = () => {
        const name = $('#rn', el).value.trim(), text = $('#rt', el).value;
        if (!name) { out.innerHTML = '<div class="warn"><strong>Add a name first</strong></div>'; $('#rn', el).focus(); return; }
        if (!checked) {
          const hits = CHECKS.filter(([re]) => re.test(text)).map(([, m]) => m);
          out.innerHTML = hits.length ? `<div class="warn"><strong>Check before saving</strong>${hits.map((h) => `<span>${esc(h)}</span>`).join('')}</div>` : '<div class="warn ok"><strong>Vegan, gluten free and garlic free</strong><span>Nothing to fix.</span></div>';
          btn.textContent = hits.length ? 'Save anyway' : 'Save recipe'; checked = true; return;
        }
        const r = { id: 1000 + S.added.length, name, meal: 'dinner', diet: 'vegan', ingredients: 0, photo: null, credit: null, favourite: false };
        closeSheet();
        act(`Saved ${name}`, () => { S.added.push(r); S.rmap.set(r.id, r); S.recipes = [...S.rmap.values()].sort((a, b) => a.name.localeCompare(b.name)); });
      };
    } });
}

/* ---------- actions (one delegated handler: data-act) ---------- */
const ACTIONS = {
  close: () => closeSheet(),
  away: (el) => openAway({ person: el.dataset.person || 'Scott', date: el.dataset.date || TODAY, meal: el.dataset.meal || 'both' }),
  back: (el) => { const { person: p, date, meal } = el.dataset; act(`${p} is eating ${meal} again`, () => removeAway(p, date, meal)); },
  delaway: (el) => { const a = S.away.find((x) => x.id === Number(el.dataset.id)); act(`Removed ${a.person}'s time away`, () => { S.away = S.away.filter((x) => x !== a); }); },
  change: (el) => openPicker(el.dataset.date, el.dataset.meal),
  lock: (el) => { const d = dayOf(el.dataset.date); act(`${fmt(d.date, { weekday: 'long' })} ${d.locked ? 'unlocked' : 'locked'}`, () => { d.locked = !d.locked; }); },
  roll: () => { let msg; act(() => msg, () => { msg = roll(); }); },
  clear: () => act('Cleared the week', () => getWeek(view.offset).forEach((d) => { if (!d.locked) { d.lunch = null; d.dinner = null; } })),
  week: (el) => { view.offset += Number(el.dataset.d); render(); },
  shop: () => { const n = getWeek(view.offset).reduce((c, d) => c + SLOTS.filter((s) => d[s]).length, 0); S.built = true; save(); try { sessionStorage.setItem('spice-flash', `Built the list from ${n} meals`); } catch (e) { /* ignore */ } location.href = 'shopping.html'; },
  heart: (el) => { const id = Number(el.dataset.id); S.favs = isFav(id) ? S.favs.filter((x) => x !== id) : [...S.favs, id]; save(); const on = isFav(id); $$(`[data-act="heart"][data-id="${id}"]`).forEach((b) => { b.setAttribute('aria-pressed', on); const t = b.lastChild; if (t?.nodeType === 3) t.textContent = on ? 'Hearted' : 'Heart'; }); },
  meal: (el) => { view.meal = el.dataset.v; view.limit = 24; render(); },
  flag: (el) => { view[el.dataset.v] = !view[el.dataset.v]; view.limit = 24; render(); },
  more: () => { view.limit += 24; $('#grid').innerHTML = recipeGrid(); },
  addrecipe: () => openAddRecipe(),
  plan: (el) => openPlanSheet(Number(el.dataset.id)),
  swap: () => { S.swap = !S.swap; render(); toast(S.swap ? 'Garlic swapped for garlic-infused oil' : 'Garlic put back', () => { S.swap = !S.swap; render(); }); },
  portion: (el) => { S.portion = el.dataset.v === '1' ? 1 : 0; render(); },
  addings: () => toast('Added 9 ingredients to the shopping list', () => {}),
  tick: (el) => {
    const item = S.shopping.flatMap((a) => a.items).find((i) => i.name === el.dataset.name), row = el.closest('.item');
    row.classList.add('leaving');
    setTimeout(() => { item.ticked = el.checked; view.arrive = item.name; save(); render(); }, 170);
  },
  remove: (el) => { const name = el.dataset.name; act(`Removed ${name}`, () => { S.shopping.forEach((a) => { a.items = a.items.filter((i) => i.name !== name); }); }); },
  serving: (el) => { const p = el.dataset.person; S.serving[p] = Math.min(2, Math.max(0.25, S.serving[p] + Number(el.dataset.d))); save(); render(); },
  block: (el) => { const n = el.dataset.name; act(`${n} is now ${S.blocked.includes(n) ? 'allowed' : 'blocked'}`, () => { S.blocked = S.blocked.includes(n) ? S.blocked.filter((x) => x !== n) : [...S.blocked, n]; }); },
  reset: () => { try { localStorage.removeItem(STORE); } catch (e) { /* ignore */ } location.reload(); },
};
function render() {
  const keep = document.activeElement?.dataset?.key, y = scrollY;
  $('#main').innerHTML = PAGES[PAGE]();
  scrollTo(0, y);
  if (keep) $(`[data-key="${CSS.escape(keep)}"]`)?.focus({ preventScroll: true });
}

document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-act]'); if (!el || el.tagName === 'FORM') return;
  if (el.type === 'checkbox') return; // handled on change
  ACTIONS[el.dataset.act]?.(el, e);
});
document.addEventListener('change', (e) => { if (e.target.dataset?.act === 'tick') ACTIONS.tick(e.target); });
document.addEventListener('input', (e) => { if (e.target.id === 'q') { view.q = e.target.value; view.limit = 24; $('#grid').innerHTML = recipeGrid(); } });
document.addEventListener('submit', (e) => {
  if (e.target.dataset?.act !== 'additem') return;
  e.preventDefault(); const name = new FormData(e.target).get('item').trim(); if (!name) return;
  act(`Added ${name}`, () => { let a = S.shopping.find((x) => x.aisle === 'Extras'); if (!a) { a = { aisle: 'Extras', items: [] }; S.shopping.unshift(a); } a.items.push({ name, qty: '1', unit: '', ticked: false, extra: true }); });
  $('input[name=item]')?.focus();
});
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && $('#sheet')) closeSheet(); });

/* ---------- go ---------- */
(async () => {
  await boot();
  if (PAGE !== 'login') chrome(); else document.body.insertAdjacentHTML('beforeend', '<div class="toasts" id="toasts" aria-live="polite"></div>');
  const main = document.createElement('main'); main.id = 'main'; document.body.insertBefore(main, $('#toasts'));
  if (PAGE === 'login') main.style.padding = '0';
  render();
  try { const f = sessionStorage.getItem('spice-flash'); if (f) { sessionStorage.removeItem('spice-flash'); const n = S.shopping.flatMap((a) => a.items).length; toast(`${f}. ${n} items to get.`); } } catch (e) { /* ignore */ }
})();
})();
