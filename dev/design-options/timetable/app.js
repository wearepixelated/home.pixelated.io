/* Timetable: small vanilla app. Data from ../data.json, state kept in localStorage so
   the flows carry across pages (plan, away, ticks, hearts). Everything edits in place. */
(() => {
  'use strict';

  /* ---------- helpers ---------- */
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const MEALS = [{ key: 'lunch', label: 'Lunch', time: '12:30' }, { key: 'dinner', label: 'Dinner', time: '18:30' }];
  const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  const dt = (iso) => new Date(iso + 'T12:00:00');
  const dayLong = (iso) => DAYS[dt(iso).getDay()];
  const dayShort = (iso) => dayLong(iso).slice(0, 3);
  const dnum = (iso) => dt(iso).getDate();
  const short = (iso) => `${dnum(iso)} ${MONTHS[dt(iso).getMonth()].slice(0, 3)}`;
  const addDays = (iso, n) => { const d = dt(iso); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };
  const toIso = (label) => { const [d, m] = label.split(' '); return `2026-${String(MONTHS.findIndex((x) => x.startsWith(m)) + 1).padStart(2, '0')}-${d.padStart(2, '0')}`; };
  const list = (a) => (a.length < 2 ? a.join('') : `${a.slice(0, -1).join(', ')} and ${a.at(-1)}`);
  const mealWord = (m) => (m === 'both' ? 'lunch and dinner' : m);
  const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
  const rangeText = (a) => (a.from === a.to ? short(a.from) : dt(a.from).getMonth() === dt(a.to).getMonth() ? `${dnum(a.from)} to ${short(a.to)}` : `${short(a.from)} to ${short(a.to)}`);
  const qtyText = (i) => `${i.qty}${i.unit ? ' ' + i.unit : ''}`;
  const fmtNum = (n) => { const r = Math.round(n * 100) / 100; return String(r).replace(/\.0+$/, ''); };

  const ICON = {
    heart: '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
    lock: '<rect x="5" y="11" width="14" height="9" rx="1"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    unlock: '<rect x="5" y="11" width="14" height="9" rx="1"/><path d="M8 11V8a4 4 0 0 1 7.5-2"/>',
    x: '<path d="M6 6l12 12M18 6L6 18"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    minus: '<path d="M5 12h14"/>',
    search: '<circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/>',
    dice: '<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1" fill="currentColor"/><circle cx="15" cy="15" r="1" fill="currentColor"/><circle cx="12" cy="12" r="1" fill="currentColor"/>',
    check: '<path d="M5 12.5l4.5 4.5L19 7"/>',
    cart: '<path d="M3 4h3l2.5 11h9L20 8H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
  };
  const icon = (n) => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">${ICON[n]}</svg>`;

  /* ---------- state ---------- */
  const KEY = 'timetable-state-v1';
  let D; let S; let TODAY; let RMAP; let flash = new Set();

  const initState = () => ({
    week: D.week.map((w) => ({ date: w.date, lunch: w.lunch?.id ?? null, dinner: w.dinner?.id ?? null, locked: w.locked })),
    away: D.away.map((a, i) => ({ id: i + 1, person: a.person, from: toIso(a.from), to: toIso(a.to), meals: a.meals.startsWith('Dinner') ? 'dinner' : a.meals.startsWith('Lunch only') ? 'lunch' : 'both', note: a.note })),
    shop: D.shopping.flatMap((g) => g.items.map((i) => ({ aisle: g.aisle, name: i.name, qty: i.qty, unit: i.unit, ticked: i.ticked }))),
    fav: Object.fromEntries(D.recipes.filter((r) => r.favourite).map((r) => [r.id, true])),
    added: [],
    serving: Object.fromEntries(D.people.map((p) => [p.name, p.serving])),
    nextId: 100,
  });
  const loadState = () => { try { return JSON.parse(localStorage.getItem(KEY)); } catch { return null; } };
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch { /* private window: state lasts for this page only */ } };
  const buildRecipeMap = () => {
    RMAP = new Map();
    D.week.forEach((w) => MEALS.forEach((m) => w[m.key] && RMAP.set(w[m.key].id, { ...w[m.key], meal: 'both' })));
    [...D.recipes, ...S.added].forEach((r) => RMAP.set(r.id, r));
  };
  const allRecipes = () => [...S.added, ...D.recipes];
  const recipe = (id) => (id == null ? null : RMAP.get(id) || null);

  /* ---------- domain ---------- */
  const away = (person, date, meal) => S.away.some((a) => a.person === person && a.from <= date && date <= a.to && (a.meals === 'both' || a.meals === meal));
  const eating = (date, meal) => D.people.filter((p) => !away(p.name, date, meal));
  const dayEntry = (date) => S.week.find((d) => d.date === date);
  const dietName = (r) => D.diets[r.diet] || '';
  const credit = (r) => (r && r.credit) || null;

  /* ---------- pieces ---------- */
  const picture = (r, lazy = false) => (r.photo
    ? `<img src="../${esc(r.photo)}" alt=""${lazy ? ' loading="lazy"' : ''} decoding="async">`
    : `<span class="sign" data-meal="${r.meal || 'dinner'}" style="--a:${(r.id * 37) % 180}deg" aria-hidden="true"><b>${esc(r.name[0].toUpperCase())}</b><small>No photo yet</small></span>`);
  const media = (r, cls = '') => `<span class="media ${cls}">${r ? picture(r) : ''}</span>`;
  const pips = (date, meal) => `<span class="pips" role="img" aria-label="${esc(list(eating(date, meal).map((p) => p.name)) || 'Nobody')} eating">${D.people.map((p) => `<span class="pip${away(p.name, date, meal) ? ' is-away' : ''}" data-hue="${p.hue}">${p.initial}</span>`).join('')}</span>`;
  const heart = (r) => `<button class="heart${S.fav[r.id] ? ' is-on' : ''}" data-act="heart" data-id="${r.id}" aria-pressed="${!!S.fav[r.id]}" aria-label="Favourite ${esc(r.name)}">${icon('heart')}</button>`;
  const pill = (p, date, meal) => {
    const off = away(p.name, date, meal);
    return `<button class="line-pill${off ? ' is-away' : ''}" data-hue="${p.hue}" data-act="away-open" data-person="${p.name}" data-meal="${meal}" aria-label="${p.name}, ${off ? 'away' : 'eating'}. Change"><b>${p.name}</b><span></span></button>`;
  };

  /* ---------- chrome ---------- */
  const NAV = [
    ['today', 'Today', 'today.html'], ['planner', 'Plan', 'planner.html'], ['recipes', 'Recipes', 'recipes.html'],
    ['shopping', 'Shopping', 'shopping.html'], ['away', 'Away', 'away.html', 'admin'], ['people', 'People', 'people.html', 'admin'],
  ];
  const page = document.body.dataset.page;
  const setNavHeight = () => {
    const nav = $('.rail');
    const h = nav && getComputedStyle(nav).position === 'fixed' ? nav.offsetHeight : 0;
    document.documentElement.style.setProperty('--nav-h', h + 'px');
  };
  const chrome = () => {
    if (page === 'login') return;
    const cur = page === 'recipe' ? 'recipes' : page;
    $('#chrome-top').innerHTML = `<header class="top wrap"><a class="brand" href="today.html" aria-label="Home, today"><span class="tri"><i></i><i></i><i></i></span>Home</a>
      <nav class="rail" aria-label="Main"><ul>${NAV.map(([k, l, h, c]) => `<li class="${c || ''}"><a href="${h}"${k === cur ? ' aria-current="page"' : ''}>${l}</a></li>`).join('')}
      <li class="more"><button data-act="more" aria-haspopup="dialog">More</button></li></ul></nav></header>`;
    $('#chrome-bottom').innerHTML = `<footer class="foot wrap"><a href="/index.html">All options</a></footer><div class="toast" id="toast" role="status" aria-live="polite"><p></p></div>`;
    setNavHeight();
    addEventListener('resize', setNavHeight);
  };

  /* ---------- toast ---------- */
  let toastTimer;
  const toast = (msg, { undo } = {}) => {
    const t = $('#toast'); if (!t) return;
    t.innerHTML = `<p></p>${undo ? '<button class="btn" data-act="undo">Undo</button>' : ''}`;
    t.firstChild.textContent = msg;
    t.classList.add('is-on');
    t._undo = undo;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('is-on'), 8000);
  };
  const hideToast = () => $('#toast')?.classList.remove('is-on');
  /* One undoable change: snapshot, mutate, redraw, say what happened. */
  const change = (fn) => {
    const before = JSON.stringify(S);
    const msg = fn();
    save(); render();
    toast(msg, { undo: () => { S = JSON.parse(before); save(); render(); } });
  };

  /* ---------- sheets and popovers ---------- */
  let sheetStack = null;
  const closeSheet = () => {
    if (!sheetStack) return;
    const { el, scrim, opener } = sheetStack; sheetStack = null;
    el.remove(); scrim.remove(); document.body.classList.remove('is-locked');
    if (opener && document.contains(opener)) opener.focus({ preventScroll: true });
  };
  const openSheet = ({ title, body, anchor, wide }) => {
    closeSheet();
    const opener = document.activeElement;
    const scrim = document.createElement('div'); scrim.className = 'scrim';
    const el = document.createElement('div'); el.className = 'sheet'; el.setAttribute('role', 'dialog'); el.setAttribute('aria-modal', 'true'); el.setAttribute('aria-label', title);
    el.innerHTML = `<div class="sheet-head"><h2>${esc(title)}</h2><button class="icon-btn" data-act="close" aria-label="Close">${icon('x')}</button></div><div class="sheet-body"></div>`;
    $('.sheet-body', el).append(body);
    scrim.addEventListener('click', closeSheet);
    document.body.append(scrim, el);
    document.body.classList.add('is-locked');
    if (anchor && innerWidth >= 720) {
      const r = anchor.getBoundingClientRect();
      const below = innerHeight - r.bottom - 16;
      const above = r.top - 16;
      scrim.classList.add('is-pop'); el.classList.add('is-pop');
      el.style.setProperty('--x', Math.max(16, Math.min(r.left, innerWidth - 480 - 16)) + 'px');
      if (below >= 360 || below >= above) { el.style.setProperty('--y', r.bottom + 8 + 'px'); el.style.setProperty('--maxh', below - 8 + 'px'); }
      else { el.classList.add('up'); el.style.setProperty('--yb', innerHeight - r.top + 8 + 'px'); el.style.setProperty('--maxh', above - 8 + 'px'); }
    }
    sheetStack = { el, scrim, opener };
    (el.querySelector('[autofocus], input, button.chip, .btn') || el).focus({ preventScroll: true });
    return el;
  };
  const h = (html) => { const d = document.createElement('div'); d.className = 'sheet-inner'; d.style.display = 'contents'; d.innerHTML = html; return d; };

  /* ---------- AWAY sheet (reachable from Today, Away and More) ---------- */
  const openAway = ({ person, meal, entry, anchor } = {}) => {
    const f = entry
      ? { people: new Set([entry.person]), days: entry.from === entry.to && entry.from === TODAY ? 'today' : 'range', from: entry.from, to: entry.to, meals: entry.meals, note: entry.note || '', id: entry.id }
      : { people: new Set([person || 'Scott']), days: 'today', from: TODAY, to: addDays(TODAY, 1), meals: meal || 'both', note: '', id: null };
    const root = h('');
    const affected = () => {
      let n = 0;
      f.people.forEach((p) => S.week.forEach((d) => {
        const to = f.days === 'today' ? TODAY : f.to; const from = f.days === 'today' ? TODAY : f.from;
        if (d.date < from || d.date > to) return;
        MEALS.forEach((m) => { if ((f.meals === 'both' || f.meals === m.key) && !away(p, d.date, m.key)) n += 1; });
      }));
      return n;
    };
    const draw = () => {
      const n = affected();
      root.innerHTML = `
        <div class="field-group"><span class="lab">Who</span><div class="seg">${D.people.map((p) => `<button class="line-pill" data-hue="${p.hue}" data-p="${p.name}" aria-pressed="${f.people.has(p.name)}">${p.name}</button>`).join('')}</div></div>
        <div class="field-group"><span class="lab">Days</span><div class="seg">
          <button class="chip" data-days="today" aria-pressed="${f.days === 'today'}">Today</button>
          <button class="chip" data-days="range" aria-pressed="${f.days === 'range'}">Several days</button></div>
          ${f.days === 'range' ? `<div class="dates"><div><label for="af-from" class="steel">From</label><input class="field" id="af-from" type="date" value="${f.from}"></div><div><label for="af-to" class="steel">To</label><input class="field" id="af-to" type="date" value="${f.to}" min="${f.from}"></div></div>` : ''}</div>
        <div class="field-group"><span class="lab">Meals</span><div class="seg">${[['lunch', 'Lunch'], ['dinner', 'Dinner'], ['both', 'Lunch and dinner']].map(([k, l]) => `<button class="chip" data-meals="${k}" aria-pressed="${f.meals === k}">${l}</button>`).join('')}</div></div>
        <div class="field-group"><label for="af-note">Note</label><input class="field" id="af-note" placeholder="Fast, work trip, sleepover" value="${esc(f.note)}"></div>
        <div class="sheet-foot"><p>${n ? `Takes ${esc(list([...f.people]))} off ${n} meal${n > 1 ? 's' : ''} this week.` : 'No meals this week change.'}</p>
          <button class="btn btn--solid" data-save ${f.people.size ? '' : 'disabled'}>${f.id ? 'Save changes' : 'Mark away'}</button></div>`;
    };
    root.addEventListener('click', (e) => {
      const p = e.target.closest('[data-p]'); const d = e.target.closest('[data-days]'); const m = e.target.closest('[data-meals]');
      if (p) { f.people.has(p.dataset.p) ? f.people.delete(p.dataset.p) : f.people.add(p.dataset.p); draw(); root.querySelector(`[data-p="${p.dataset.p}"]`).focus(); }
      else if (d) { f.days = d.dataset.days; draw(); root.querySelector(`[data-days="${f.days}"]`).focus(); }
      else if (m) { f.meals = m.dataset.meals; draw(); root.querySelector(`[data-meals="${f.meals}"]`).focus(); }
      else if (e.target.closest('[data-save]')) commit();
    });
    root.addEventListener('input', (e) => { if (e.target.id === 'af-note') f.note = e.target.value; });
    root.addEventListener('change', (e) => {
      if (e.target.id === 'af-from') { f.from = e.target.value; if (f.to < f.from) f.to = f.from; draw(); }
      if (e.target.id === 'af-to') { f.to = e.target.value; draw(); }
    });
    root.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.id === 'af-note') { e.preventDefault(); commit(); } });
    const commit = () => {
      if (!f.people.size) return;
      const from = f.days === 'today' ? TODAY : f.from; const to = f.days === 'today' ? TODAY : f.to;
      const names = [...f.people];
      closeSheet();
      change(() => {
        if (f.id) S.away = S.away.filter((a) => a.id !== f.id);
        names.forEach((p) => {
          S.away.push({ id: S.nextId++, person: p, from, to, meals: f.meals, note: f.note });
          S.week.forEach((d) => MEALS.forEach((m) => { if (d.date >= from && d.date <= to && (f.meals === 'both' || f.meals === m.key)) flash.add(`${d.date}:${m.key}`); }));
        });
        return `${list(names)} ${names.length > 1 ? 'are' : 'is'} away for ${mealWord(f.meals)}, ${rangeText({ from, to })}`;
      });
    };
    draw();
    openSheet({ title: f.id ? 'Change away' : 'Mark away', body: root, anchor });
  };

  /* ---------- MEAL PICKER (planner popover / phone sheet) ---------- */
  const openPicker = (date, meal, anchor) => {
    const m = MEALS.find((x) => x.key === meal);
    let q = ''; let onlyFav = false;
    const cur = dayEntry(date)[meal];
    const root = h(`<div class="actions"><div class="search" style="flex:1 1 200px"><span aria-hidden="true">${icon('search')}</span><input class="field" id="pk-q" type="search" placeholder="Search recipes" aria-label="Search recipes" autocomplete="off"></div>
      <button class="btn" data-surprise>${icon('dice')}Surprise me</button></div>
      <div class="seg"><button class="chip" data-fav aria-pressed="false">Favourites</button>${cur ? '<button class="btn btn--quiet" data-empty>Leave empty</button>' : ''}</div><div class="picker-list" id="pk-list"></div>`);
    const set = (id) => {
      closeSheet();
      change(() => { dayEntry(date)[meal] = id; flash.add(`${date}:${meal}`); return id == null ? `${m.label} on ${dayShort(date)} is empty` : `${m.label} on ${dayShort(date)} is now ${recipe(id).name}`; });
    };
    const draw = () => {
      const rs = allRecipes().filter((r) => (r.meal === meal || r.meal === 'both') && (!onlyFav || S.fav[r.id]) && r.name.toLowerCase().includes(q))
        .sort((a, b) => (S.fav[b.id] ? 1 : 0) - (S.fav[a.id] ? 1 : 0) || (b.photo ? 1 : 0) - (a.photo ? 1 : 0));
      $('#pk-list', root).innerHTML = (rs.length ? rs.slice(0, 40).map((r) => `<button class="pick" data-id="${r.id}">${media(r, 'media--sq')}<span><span class="pick-name">${esc(r.name)}</span><br><span class="pick-diet">${esc(dietName(r))}</span></span>${r.id === cur ? icon('check') : '<span></span>'}</button>`).join('') + (rs.length > 40 ? `<p class="pick-ct" style="padding-inline:var(--s5)">${rs.length - 40} more. Type to narrow.</p>` : '')
        : '<p class="pick-ct" style="padding-inline:var(--s5)">No match. Try fewer letters.</p>');
    };
    root.addEventListener('input', (e) => { if (e.target.id === 'pk-q') { q = e.target.value.toLowerCase(); draw(); } });
    root.addEventListener('click', (e) => {
      const pk = e.target.closest('.pick'); const fav = e.target.closest('[data-fav]');
      if (pk) set(+pk.dataset.id);
      else if (fav) { onlyFav = !onlyFav; fav.setAttribute('aria-pressed', onlyFav); draw(); }
      else if (e.target.closest('[data-empty]')) set(null);
      else if (e.target.closest('[data-surprise]')) { const pool = allRecipes().filter((r) => (r.meal === meal || r.meal === 'both') && r.id !== cur); set(pool[Math.floor(Math.random() * pool.length)].id); }
    });
    draw();
    openSheet({ title: `${m.label}, ${dayShort(date)} ${dnum(date)}`, body: root, anchor });
    $('#pk-q').focus();
  };

  /* ---------- add to plan (from a recipe) ---------- */
  const openAddToPlan = (r) => {
    const root = h(`<p class="steel">Pick a day and meal. ${esc(r.name)} replaces what is there.</p><div class="day-grid">${S.week.map((d) => `<b>${dayShort(d.date)} ${dnum(d.date)}</b>${MEALS.map((m) => `<button class="chip" data-date="${d.date}" data-meal="${m.key}" aria-pressed="${d[m.key] === r.id}">${m.label}</button>`).join('')}`).join('')}</div>`);
    root.addEventListener('click', (e) => {
      const b = e.target.closest('[data-date]'); if (!b) return;
      closeSheet();
      change(() => { dayEntry(b.dataset.date)[b.dataset.meal] = r.id; return `${r.name} added to ${b.dataset.meal} on ${dayLong(b.dataset.date)}`; });
    });
    openSheet({ title: 'Add to the plan', body: root });
  };

  /* ---------- add or import a recipe ---------- */
  const FLAGS = [
    [/\b(milk|butter|cheese|egg|eggs|honey|cream|yogh?urt|ghee|mayonnaise)\b/i, 'Not vegan', (m) => `Contains ${m.toLowerCase()}. Swap for a plant-based version.`],
    [/\b(wheat|plain flour|self-raising|bread|couscous|soy sauce|barley|rye|semolina)\b/i, 'Gluten', (m) => `Contains ${m.toLowerCase()}. Needs a gluten-free swap.`],
    [/\b(garlic|garlic powder|shallot)\b/i, 'Garlic', (m) => `Contains ${m.toLowerCase()}. Home is garlic-free: leave it out.`],
  ];
  const openImport = () => {
    const root = h('');
    let text = ''; let name = '';
    const stepOne = () => {
      root.innerHTML = `<div class="field-group"><label for="im-name">Name</label><input class="field" id="im-name" value="${esc(name)}" placeholder="Leave blank to use the first line"></div>
        <div class="field-group"><label for="im-text">Paste the recipe or a link</label><textarea class="field" id="im-text" placeholder="Ingredients and method">${esc(text)}</textarea></div>
        <div class="sheet-foot"><button class="btn btn--solid" data-check>Check recipe</button></div>`;
    };
    const stepTwo = () => {
      const found = FLAGS.map(([re, label, say]) => { const m = text.match(re); return m ? { label, msg: say(m[0]) } : null; }).filter(Boolean);
      const lines = text.split('\n').filter((l) => l.trim()).length;
      root.innerHTML = `<div><h3 class="display" style="font-size:var(--t-2xl)">${esc(name || text.split('\n')[0].slice(0, 60) || 'Untitled recipe')}</h3><p class="steel">${lines} line${lines === 1 ? '' : 's'} read from your paste. The source stays with the recipe.</p></div>
        ${found.length ? `<ul class="warn-list">${found.map((w) => `<li><strong>${w.label}.</strong> ${esc(w.msg)}</li>`).join('')}</ul>` : '<ul class="ok-list"><li>Vegan, gluten free and garlic free as far as we can tell.</li></ul>'}
        <div class="sheet-foot"><button class="btn" data-back>Edit</button><button class="btn btn--solid" data-save>${found.length ? 'Save anyway' : 'Save recipe'}</button></div>`;
    };
    root.addEventListener('click', (e) => {
      if (e.target.closest('[data-check]')) {
        text = $('#im-text', root).value.trim(); name = $('#im-name', root).value.trim();
        if (!text && !name) { $('#im-text', root).focus(); return; }
        stepTwo(); root.querySelector('[data-save]').focus();
      } else if (e.target.closest('[data-back]')) { stepOne(); $('#im-text', root).focus(); }
      else if (e.target.closest('[data-save]')) {
        const nm = name || text.split('\n')[0].slice(0, 60);
        closeSheet();
        change(() => { S.added.unshift({ id: S.nextId++, name: nm, meal: 'dinner', diet: 'vegan_gf', ingredients: Math.max(1, text.split('\n').length - 1), photo: null, credit: null, favourite: false }); buildRecipeMap(); return `Saved ${nm}`; });
      }
    });
    stepOne();
    openSheet({ title: 'Add a recipe', body: root });
  };

  /* ---------- irreversible confirm in the page's own sheet ---------- */
  const confirmSheet = ({ title, text, verb, onYes }) => {
    const root = h(`<p>${esc(text)}</p><div class="sheet-foot"><button class="btn" data-no>Keep</button><button class="btn btn--solid" data-yes>${esc(verb)}</button></div>`);
    root.addEventListener('click', (e) => { if (e.target.closest('[data-no]')) closeSheet(); if (e.target.closest('[data-yes]')) { closeSheet(); onYes(); } });
    openSheet({ title, body: root });
  };

  /* ---------- PAGES ---------- */
  const PAGES = {};

  PAGES.today = () => {
    const day = dayEntry(TODAY);
    const sentences = MEALS.map((m) => ({ m, off: D.people.filter((p) => away(p.name, TODAY, m.key)).map((p) => p.name) })).filter((x) => x.off.length)
      .map((x) => `${list(x.off)} ${x.off.length > 1 ? 'are' : 'is'} away for ${x.m.key}.`);
    const lede = sentences.length ? sentences.join(' ') : 'Everyone is home for lunch and dinner.';
    const rows = MEALS.map((m, i) => {
      const r = recipe(day[m.key]);
      const body = r ? `<h2 class="dep-name"><a href="recipe.html?id=${r.id}">${esc(r.name)}</a></h2><p class="dep-diet">${esc(dietName(r))}</p>` : `<h2 class="dep-name">Nothing planned</h2><p class="dep-diet"><a href="planner.html#d-${TODAY}">Choose a ${m.key} in the plan</a></p>`;
      return `<article class="dep${flash.has(`${TODAY}:${m.key}`) ? ' is-new' : ''}">
        <div class="dep-when"><span class="dep-time">${m.time}</span><span class="dep-meal">${m.label}</span><span class="dep-status${i ? ' dep-status--later' : ''}">${i ? 'Later today' : 'Next up'}</span></div>
        <div class="dep-main">${body}<ul class="dep-who" aria-label="Who is eating ${m.key}">${D.people.map((p) => `<li>${pill(p, TODAY, m.key)}</li>`).join('')}</ul></div>
        ${r ? `<figure class="dep-media"><a href="recipe.html?id=${r.id}" aria-label="${esc(r.name)}">${media(r)}</a>${credit(r) ? `<figcaption class="credit">Photo: ${esc(credit(r))}</figcaption>` : ''}</figure>` : '<span></span>'}</article>`;
    }).join('');
    const next = S.week.filter((d) => d.date > TODAY).slice(0, 2);
    const left = S.shop.filter((i) => !i.ticked).length;
    const trips = [...S.away].filter((a) => a.to >= TODAY && !(a.from <= TODAY)).sort((a, b) => a.from.localeCompare(b.from));
    return `<div class="page-head"><h1 class="page-title">${dayLong(TODAY)}<small>${dnum(TODAY)} ${MONTHS[dt(TODAY).getMonth()]}</small></h1>
      <div style="display:grid;gap:var(--s4);justify-items:start"><p class="lede">${esc(lede)}</p><button class="btn" data-act="away-open">Mark someone away</button></div></div>
      <section class="board" aria-label="Today's meals">${rows}</section>
      <div class="today-foot">
        <section><h2>Coming up</h2><div class="next-day">${next.map((d) => MEALS.map((m) => { const r = recipe(d[m.key]); return r ? `<a href="recipe.html?id=${r.id}"><small>${dayShort(d.date)} ${m.label.toLowerCase()}</small><span class="nd-name">${esc(r.name)}</span>${pips(d.date, m.key)}</a>` : ''; }).join('')).join('')}</div></section>
        <section><h2>Shopping</h2><p>${left} to buy, ${S.shop.length - left} in the trolley.</p><div class="meter"><i style="width:${Math.round((S.shop.length - left) / S.shop.length * 100)}%"></i></div><a class="btn" href="shopping.html">Open the list</a></section>
        <section><h2>Away soon</h2>${trips.length ? trips.map((a) => `<p><strong>${a.person}</strong>, ${rangeText(a)}${a.note ? ` (${esc(a.note.toLowerCase())})` : ''}</p>`).join('') : '<p class="steel">Nobody is away. Use Mark someone away above.</p>'}</section></div>`;
  };

  PAGES.planner = () => {
    const first = S.week[0].date; const last = S.week.at(-1).date;
    const filled = S.week.reduce((n, d) => n + MEALS.filter((m) => d[m.key] != null).length, 0);
    const days = S.week.map((d) => `<li class="day${d.date === TODAY ? ' is-today' : ''}" id="d-${d.date}">
      <div class="day-mark"><h2>${dayShort(d.date)}</h2><span>${dnum(d.date)}</span>${d.date === TODAY ? '<span class="tag">Today</span>' : ''}
        <button class="lock" data-act="lock" data-date="${d.date}" aria-pressed="${d.locked}">${icon(d.locked ? 'lock' : 'unlock')}${d.locked ? 'Locked' : 'Lock'}</button></div>
      <div class="slots">${MEALS.map((m) => {
        const r = recipe(d[m.key]);
        const lab = `<span class="slot-label">${m.label} ${m.time}</span>`;
        return r ? `<button class="slot${flash.has(`${d.date}:${m.key}`) ? ' is-new' : ''}" data-act="pick" data-date="${d.date}" data-meal="${m.key}" aria-label="${m.label} on ${dayLong(d.date)}: ${esc(r.name)}. Change">${media(r, 'media--sq')}<span class="slot-body">${lab}<span class="slot-name">${esc(r.name)}</span>${pips(d.date, m.key)}</span></button>`
          : `<button class="slot slot--empty${flash.has(`${d.date}:${m.key}`) ? ' is-new' : ''}" data-act="pick" data-date="${d.date}" data-meal="${m.key}"><span class="media media--sq">${icon('plus')}</span><span class="slot-body">${lab}<span class="slot-name">Add a ${m.key}</span></span></button>`;
      }).join('')}</div></li>`).join('');
    return `<div class="page-head"><h1 class="page-title">Plan<small>${dnum(first)} to ${short(last)}, this week</small></h1>
      <div class="plan-actions"><button class="btn" data-act="roll">${icon('dice')}Roll the week</button><button class="btn btn--solid" data-act="shop-week">${icon('cart')}Shop for this week</button><button class="btn btn--quiet" data-act="clear" ${filled ? '' : 'disabled'}>Clear week</button></div></div>
      <div class="board-head" aria-hidden="true"><span></span>${MEALS.map((m) => `<span>${m.label}<small>${m.time}</small></span>`).join('')}</div>
      <ol class="days">${days}</ol>`;
  };

  let RF = { q: '', filter: 'all', limit: 48 };
  PAGES.recipes = () => {
    const withPhoto = allRecipes().filter((r) => r.photo).length;
    return `<div class="page-head"><h1 class="page-title">Recipes<small>${allRecipes().length} recipes, ${withPhoto} with photos</small></h1><button class="btn btn--solid" data-act="import">${icon('plus')}Add a recipe</button></div>
      <div class="search"><span aria-hidden="true">${icon('search')}</span><input class="field" id="rq" type="search" placeholder="Search by name" aria-label="Search recipes" value="${esc(RF.q)}" autocomplete="off"></div>
      <div class="filters" role="group" aria-label="Filter">${[['all', 'All'], ['lunch', 'Lunch'], ['dinner', 'Dinner'], ['fav', 'Favourites'], ['photo', 'With photos']].map(([k, l]) => `<button class="chip" data-act="filter" data-k="${k}" aria-pressed="${RF.filter === k}">${l}</button>`).join('')}</div>
      <div id="rgrid"></div>`;
  };
  const filteredRecipes = () => allRecipes().filter((r) => r.name.toLowerCase().includes(RF.q.toLowerCase())
    && (RF.filter === 'all' || (RF.filter === 'fav' ? S.fav[r.id] : RF.filter === 'photo' ? r.photo : r.meal === RF.filter || r.meal === 'both')));
  const drawGrid = () => {
    const rs = filteredRecipes();
    $('#rgrid').innerHTML = rs.length ? `<div class="grid">${rs.slice(0, RF.limit).map((r) => `<article class="tile"><div class="media">${picture(r, true)}${heart(r)}</div>
        <a class="tile-link" href="recipe.html?id=${r.id}"><h3>${esc(r.name)}</h3></a><p class="meta">${esc(dietName(r))}</p></article>`).join('')}</div>
      ${rs.length > RF.limit ? `<div class="more-row"><button class="btn" data-act="more-recipes">Show ${Math.min(48, rs.length - RF.limit)} more of ${rs.length - RF.limit}</button></div>` : ''}`
      : `<p class="lede">No recipes match. <button class="btn btn--quiet" data-act="filter" data-k="all">Show all</button></p>`;
  };

  PAGES.recipe = () => {
    const id = +new URLSearchParams(location.search).get('id') || 97;
    const base = recipe(id) || recipe(97);
    const det = (D.details && D.details[id]) || null;
    const r = det ? { ...base, ...det } : (id === 97 || !recipe(id) ? { ...base, ...D.recipe_detail } : base);
    const portions = D.people.reduce((n, p) => n + S.serving[p.name], 0);
    document.title = `${r.name} - Home`;
    const ing = r.ingredients && r.ingredients.length;
    return `<div class="recipe"><div class="recipe-media"><div class="media">${picture(r)}${heart(r)}</div>${credit(r) ? `<p class="credit">Photo: ${esc(credit(r))}</p>` : ''}</div>
      <div><h1>${esc(r.name)}</h1><p class="diet">${esc(dietName(r))}</p>
        <div class="actions" style="margin-top:var(--s5)"><button class="btn btn--solid" data-act="add-plan" data-id="${r.id}">${icon('plus')}Add to the plan</button></div>
        ${r.has_garlic ? `<div class="notice">${icon('info')}<p><strong>Contains garlic.</strong> Home is garlic-free, so leave the garlic out. It is flagged below.</p></div>` : ''}
        ${ing ? `<section class="sec"><h2>Ingredients<small>for ${fmtNum(portions)} portions: ${D.people.map((p) => `${p.name} ${fmtNum(S.serving[p.name])}`).join(', ')}</small></h2><ul class="ing">${r.ingredients.map((i) => `<li><b>${fmtNum(i.quantity * portions)}${i.unit ? ' ' + esc(i.unit) : ''}</b><span>${esc(i.name)}${/garlic/i.test(i.name) ? '<span class="flag">Leave out</span>' : ''}</span></li>`).join('')}</ul></section>
        <section class="sec"><h2>Method</h2><ol class="steps">${(r.steps || r.method.split(/(?<=\.)\s+/)).map((s) => `<li><span>${esc(s)}</span></li>`).join('')}</ol></section>`
        : `<section class="sec"><h2>No method yet</h2><p class="lede">Only Chana masala has full details in this mockup. Add the ingredients and method when you import this recipe.</p></section>`}</div></div>`;
  };

  /* shopping is drawn in two parts so a tick never re-lays the page */
  let editing = false;
  const shopSummary = () => {
    const n = S.shop.length; const t = S.shop.filter((i) => i.ticked).length;
    return `<div class="count"><span>${t} of ${n} in the trolley</span><span>${n - t} to go</span></div><div class="meter"><i style="width:${n ? Math.round(t / n * 100) : 0}%"></i></div>`;
  };
  const shopList = () => {
    const aisles = [...new Set(S.shop.map((i) => i.aisle))];
    const row = (i) => `<li class="item" data-i="${S.shop.indexOf(i)}"><label class="check"><input type="checkbox" data-act="tick" ${i.ticked ? 'checked' : ''}><span class="box">${icon('check')}</span><span class="item-name">${esc(i.name)}</span><span class="item-qty">${esc(qtyText(i))}</span></label><button class="x" data-act="remove" aria-label="Remove ${esc(i.name)}">${icon('x')}</button></li>`;
    const open = aisles.map((a) => ({ a, items: S.shop.filter((i) => i.aisle === a && !i.ticked) })).filter((g) => g.items.length);
    const trolley = S.shop.filter((i) => i.ticked);
    return `<div class="stations">${open.map((g) => `<section class="station"><h2>${esc(g.a)}<small>${g.items.length} to get</small></h2><ul>${g.items.map(row).join('')}</ul></section>`).join('')}
      ${open.length ? '' : '<section class="station"><h2>All done</h2><p class="done-note">Everything is in the trolley.</p></section>'}
      <section class="station station--trolley"><h2>In the trolley<small>${trolley.length}</small></h2>${trolley.length ? `<ul>${trolley.map(row).join('')}</ul>` : '<p class="done-note">Tick things off as you go. They land here.</p>'}</section></div>`;
  };
  PAGES.shopping = () => `<div class="page-head"><h1 class="page-title">Shopping</h1><div class="actions"><button class="btn" data-act="edit-list" aria-pressed="${editing}">${editing ? 'Done editing' : 'Edit list'}</button></div></div>
    <div class="shop-bar col" id="shop-sum">${shopSummary()}</div>
    <form class="add col" data-act-submit="add-item"><input class="field" name="n" placeholder="Add something else" aria-label="Add an item" autocomplete="off"><button class="btn btn--solid" type="submit">Add</button></form>
    <div id="shop-list" class="col ${editing ? 'is-editing' : ''}">${shopList()}</div>`;

  PAGES.away = () => {
    const days = Array.from({ length: 14 }, (_, i) => addDays(TODAY, i));
    const trips = [...S.away].sort((a, b) => a.from.localeCompare(b.from));
    return `<div class="page-head"><h1 class="page-title">Away<small>Who is missing which meals</small></h1><button class="btn btn--solid" data-act="away-open">${icon('plus')}Mark away</button></div>
      <section aria-label="Next 14 days" class="map">${D.people.map((p) => `<div class="map-row" data-hue="${p.hue}"><span class="line-pill" data-hue="${p.hue}">${p.name}</span><div class="map-days">${days.map((d) => `<div class="map-day${d === TODAY ? ' is-today' : ''}"><small>${dnum(d)}</small>${MEALS.map((m) => `<i class="${away(p.name, d, m.key) ? 'is-off' : ''}" title="${p.name}, ${dayShort(d)} ${dnum(d)}, ${m.key}: ${away(p.name, d, m.key) ? 'away' : 'eating'}"></i>`).join('')}</div>`).join('')}</div></div>`).join('')}
      <p class="map-key">Top bar is lunch, bottom bar is dinner. A dashed bar means that line is suspended for that meal. The 14 days start today.</p></section>
      <h2 class="display" style="font-size:var(--t-2xl);margin-bottom:var(--s3)">Booked</h2>
      ${trips.length ? `<ul class="trips">${trips.map((a) => { const p = D.people.find((x) => x.name === a.person); return `<li><span class="trip-when">${rangeText(a)}</span><span><span class="line-pill is-away" data-hue="${p.hue}"><b>${p.name}</b><span></span></span></span><span><strong>${cap(mealWord(a.meals))}</strong><br><span class="trip-note">${esc(a.note || 'No note')}</span></span><span class="trip-actions"><button class="btn btn--quiet" data-act="away-edit" data-id="${a.id}">Change</button><button class="btn btn--quiet" data-act="away-remove" data-id="${a.id}">Remove</button></span></li>`; }).join('')}</ul>`
      : '<p class="lede">Nobody is away. <button class="btn" data-act="away-open">Mark someone away</button></p>'}`;
  };

  PAGES.people = () => {
    const aisles = [...new Set(S.shop.map((i) => i.aisle))];
    return `<div class="page-head"><h1 class="page-title">People<small>Lines, users and ingredients</small></h1></div>
      <ul class="people">${D.people.map((p) => `<li><span class="line-pill" data-hue="${p.hue}">${p.name}</span><span class="steel">${p.kind === 'child' ? 'Child' : 'Adult'}. Portions per meal</span><span class="stepper"><button data-act="serving" data-p="${p.name}" data-d="-0.5" aria-label="Fewer portions for ${p.name}">${icon('minus')}</button><output aria-live="polite" id="sv-${p.name}">${fmtNum(S.serving[p.name])}</output><button data-act="serving" data-p="${p.name}" data-d="0.5" aria-label="More portions for ${p.name}">${icon('plus')}</button></span></li>`).join('')}</ul>
      <section class="sec"><h2>Users</h2><ul class="table-list" id="users">${D.users.map((u, i) => `<li><b>${esc(u.name)}</b><span>${esc(u.email)}</span><span>${esc(u.role)}</span><span class="steel">Seen ${esc(u.last.toLowerCase())}</span><button class="btn btn--quiet" data-act="del-user" data-i="${i}">Delete</button></li>`).join('')}</ul></section>
      <section class="sec"><h2>Ingredients<small>Which aisle they live in</small></h2><ul class="table-list ings">${D.recipe_detail.ingredients.map((i) => `<li><b>${esc(i.name)}</b><select class="select" aria-label="Aisle for ${esc(i.name)}">${[...new Set([...aisles, i.aisle])].map((a) => `<option${a === i.aisle ? ' selected' : ''}>${esc(a)}</option>`).join('')}</select></li>`).join('')}</ul></section>`;
  };

  /* ---------- actions ---------- */
  const ACT = {
    close: () => closeSheet(),
    undo: (el) => { const u = el.closest('#toast')._undo; hideToast(); u && u(); },
    more: (el) => {
      const root = h(`<ul class="table-list" style="margin-inline:calc(var(--s5)*-1)"><li><a class="pick-name" href="away.html">Away</a></li><li><a class="pick-name" href="people.html">People and users</a></li><li><a class="pick-name" href="/index.html">All options</a></li></ul>`);
      openSheet({ title: 'More', body: root });
    },
    'away-open': (el) => openAway({ person: el.dataset.person, meal: el.dataset.meal, }),
    'away-edit': (el) => openAway({ entry: S.away.find((a) => a.id === +el.dataset.id) }),
    'away-remove': (el) => {
      const a = S.away.find((x) => x.id === +el.dataset.id);
      change(() => { S.away = S.away.filter((x) => x.id !== a.id); return `Removed ${a.person}'s time away, ${rangeText(a)}`; });
    },
    heart: (el) => {
      const id = +el.dataset.id; S.fav[id] = !S.fav[id]; save();
      el.classList.toggle('is-on', S.fav[id]); el.setAttribute('aria-pressed', !!S.fav[id]);
      toast(S.fav[id] ? 'Added to favourites' : 'Removed from favourites', { undo: () => ACT.heart(el) });
    },
    pick: (el) => openPicker(el.dataset.date, el.dataset.meal, el),
    lock: (el) => { const d = dayEntry(el.dataset.date); d.locked = !d.locked; save(); render(); $(`[data-act="lock"][data-date="${d.date}"]`).focus(); },
    roll: () => change(() => {
      const used = new Set(); let n = 0;
      S.week.forEach((d) => { if (d.locked) return; MEALS.forEach((m) => {
        const pool = allRecipes().filter((r) => (r.meal === m.key || r.meal === 'both') && !used.has(r.id) && r.id !== d[m.key]);
        const photos = pool.filter((r) => r.photo);
        const from = photos.length && Math.random() < 0.6 ? photos : pool;
        const pick = from[Math.floor(Math.random() * from.length)];
        d[m.key] = pick.id; used.add(pick.id); flash.add(`${d.date}:${m.key}`); n += 1;
      }); });
      return `Filled ${n} meals. Locked days kept.`;
    }),
    clear: () => change(() => { let n = 0; S.week.forEach((d) => { if (!d.locked) MEALS.forEach((m) => { if (d[m.key] != null) { d[m.key] = null; n += 1; } }); }); return `Cleared ${n} meals. Locked days kept.`; }),
    'shop-week': () => {
      const n = S.week.reduce((c, d) => c + MEALS.filter((m) => d[m.key] != null).length, 0);
      const t = S.shop.filter((i) => i.ticked).length;
      try { sessionStorage.setItem('timetable-toast', `Built from ${n} meals. ${S.shop.length} items, ${t} already in the trolley.`); } catch { /* ignore */ }
      location.href = 'shopping.html';
    },
    import: () => openImport(),
    'add-plan': (el) => openAddToPlan(recipe(+el.dataset.id)),
    filter: (el) => { RF.filter = el.dataset.k; RF.limit = 48; $$('[data-act="filter"]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.k === RF.filter)); drawGrid(); },
    'more-recipes': () => { RF.limit += 48; drawGrid(); },
    'edit-list': (el) => { editing = !editing; el.setAttribute('aria-pressed', editing); el.textContent = editing ? 'Done editing' : 'Edit list'; $('#shop-list').classList.toggle('is-editing', editing); },
    remove: (el) => {
      const i = +el.closest('.item').dataset.i; const it = S.shop[i];
      change(() => { S.shop.splice(i, 1); return `Removed ${it.name}`; });
    },
    serving: (el) => {
      const p = el.dataset.p; S.serving[p] = Math.max(0, Math.min(4, S.serving[p] + +el.dataset.d)); save();
      $(`#sv-${p}`).textContent = fmtNum(S.serving[p]);
    },
    'del-user': (el) => {
      const u = D.users[+el.dataset.i];
      confirmSheet({ title: `Delete ${u.name}?`, text: `${u.name} will no longer be able to sign in. This cannot be undone. Their plans and lists stay.`, verb: 'Delete user', onYes: () => { el.closest('li').remove(); toast(`${u.name} deleted`); } });
    },
  };
  const tick = (input) => {
    const li = input.closest('.item'); const it = S.shop[+li.dataset.i];
    it.ticked = input.checked; save();
    $('#shop-sum').innerHTML = shopSummary();
    li.classList.add('is-leaving');
    const name = it.name;
    setTimeout(() => {
      $('#shop-list').innerHTML = shopList();
      const moved = $$('.item').find((x) => S.shop[+x.dataset.i] === it);
      if (moved) { moved.classList.add('is-new'); }
    }, 230);
    return name;
  };

  /* ---------- wiring ---------- */
  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-act]'); if (!el || el.tagName === 'INPUT' || el.tagName === 'FORM') return;
    ACT[el.dataset.act]?.(el, e);
  });
  document.addEventListener('change', (e) => { if (e.target.matches('[data-act="tick"]')) tick(e.target); });
  document.addEventListener('submit', (e) => {
    if (e.target.dataset.actSubmit !== 'add-item') return;
    e.preventDefault();
    const v = e.target.n.value.trim(); if (!v) return;
    S.shop.push({ aisle: 'Added by hand', name: v, qty: '', unit: '', ticked: false }); save();
    e.target.reset(); $('#shop-sum').innerHTML = shopSummary(); $('#shop-list').innerHTML = shopList();
    const row = $$('.item').find((x) => S.shop[+x.dataset.i].name === v); row?.classList.add('is-new');
    toast(`Added ${v}`);
  });
  document.addEventListener('input', (e) => { if (e.target.id === 'rq') { RF.q = e.target.value; RF.limit = 48; drawGrid(); } });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && sheetStack) { e.preventDefault(); closeSheet(); } });

  const render = () => {
    const main = $('#main');
    main.innerHTML = PAGES[page]();
    if (page === 'recipes') drawGrid();
    setTimeout(() => flash.clear(), 100);
  };

  /* ---------- boot ---------- */
  const boot = async () => {
    chrome();
    if (page === 'login') { $('#login-form').addEventListener('submit', (e) => { e.preventDefault(); location.href = 'today.html'; }); return; }
    try { D = await (await fetch('../data.json')).json(); } catch { $('#main').innerHTML = '<p class="lede wrap">Could not load ../data.json. Serve this folder over http.</p>'; return; }
    TODAY = D.week.find((w) => w.today).date;
    S = loadState() || initState();
    buildRecipeMap();
    render();
    if (location.hash) $(location.hash)?.scrollIntoView();
    try { const m = sessionStorage.getItem('timetable-toast'); if (m) { sessionStorage.removeItem('timetable-toast'); toast(m); } } catch { /* ignore */ }
  };
  boot();
})();
