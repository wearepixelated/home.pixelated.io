/* Kitchen display: shell, state and the eight pages. Vanilla, no build step.
   State lives in localStorage (key kd-home-v1) so ticks, plans and absences survive navigation. */
(() => {
  'use strict';

  /* ---------- tiny helpers ---------- */
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const el = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };
  const pick = (o, keys) => JSON.parse(JSON.stringify(Object.fromEntries(keys.map((k) => [k, o[k]]))));

  const DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  const DOW_LONG = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const D = (s) => new Date(s + 'T00:00:00Z');
  const addDays = (s, n) => { const d = D(s); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
  const dow = (s) => DOW[D(s).getUTCDay()];
  const dom = (s) => D(s).getUTCDate();
  const mon = (s) => MON[D(s).getUTCMonth()];
  const nice = (s) => `${dow(s)} ${dom(s)} ${mon(s)}`;
  const parseShort = (s) => { const [d, m] = s.split(' '); return `2026-${String(MON.indexOf(m) + 1).padStart(2, '0')}-${d.padStart(2, '0')}`; };
  const MEALS = ['lunch', 'dinner'];
  const cap = (s) => s[0].toUpperCase() + s.slice(1);
  const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;

  const ICONS = {
    today: '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3.5"/>',
    planner: '<rect x="3" y="4.5" width="18" height="16" rx="3"/><path d="M3 10h18M8 2.5v4M16 2.5v4"/>',
    shopping: '<path d="M3.5 9h17l-1.7 9.6a2 2 0 0 1-2 1.7H7.2a2 2 0 0 1-2-1.7L3.5 9zM8 9l3-5.5M16 9l-3-5.5"/>',
    recipes: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15zM4 20.5A2.5 2.5 0 0 0 6.5 23H20"/>',
    away: '<rect x="3" y="7.5" width="18" height="13" rx="3"/><path d="M9 7.5V4h6v3.5"/>',
    people: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .6 3.2 2.2 3.5 5.2"/>',
    lockShut: '<rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    lockOpen: '<rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 7.5-2"/>',
    heart: '<path d="M12 20.5s-8-4.9-8-11A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.5c0 6.1-8 11-8 11z"/>',
    close: '<path d="M6 6l12 12M18 6L6 18"/>',
    check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    theme: '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
    alert: '<path d="M12 3.5l9.5 16.5h-19L12 3.5zM12 10v4.5M12 17.5v.01"/>',
  };
  const icon = (n) => `<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${ICONS[n]}</svg>`;

  /* ---------- state ---------- */
  const KEY = 'kd-home-v1';
  let DATA, R, S, TODAY, WEEK_DATES, HOUSE;
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) { /* storage blocked: still works for this page */ } };

  function initState() {
    try { S = JSON.parse(localStorage.getItem(KEY)); } catch (e) { S = null; }
    if (S) return;
    S = {
      plan: {},
      locked: Object.fromEntries(DATA.week.filter((w) => w.locked).map((w) => [w.date, true])),
      ticked: Object.fromEntries(DATA.shopping.flatMap((a) => a.items.map((i) => [a.aisle + '|' + i.name, i.ticked]))),
      extras: [],
      hearts: Object.fromEntries(DATA.recipes.filter((r) => r.favourite).map((r) => [r.id, true])),
      noGarlic: {},
      serving: Object.fromEntries(DATA.people.map((p) => [p.name, p.serving])),
      away: DATA.away.map((a, i) => ({
        id: i + 1, person: a.person, from: parseShort(a.from), to: parseShort(a.to),
        meals: a.meals.startsWith('Dinner') ? 'dinner' : a.meals.startsWith('Lunch and') ? 'both' : 'lunch', note: a.note,
      })),
      nextId: 10,
    };
    save();
  }

  const person = (name) => DATA.people.find((p) => p.name === name);
  const isAway = (name, date, meal) => S.away.some((a) => a.person === name && a.from <= date && date <= a.to && (a.meals === 'both' || a.meals === meal));
  const mealAt = (date, meal) => {
    const w = DATA.week.find((x) => x.date === date);
    const id = S.plan[date + ':' + meal];
    return (id && R[id]) || (w && { ...w[meal], ...(R[w[meal].id] || {}) });
  };
  const eating = (date, meal) => DATA.people.filter((p) => !isAway(p.name, date, meal));

  /* ---------- toast, sheet ---------- */
  let toastTimer;
  function toast(msg, undo) {
    let t = $('.toast');
    if (!t) { t = el('<div class="toast" role="status" aria-live="polite"></div>'); document.body.append(t); }
    t.innerHTML = `<span>${esc(msg)}</span>${undo ? '<button type="button">Undo</button>' : ''}`;
    if (undo) $('button', t).onclick = () => { undo(); t.classList.remove('show'); };
    requestAnimationFrame(() => t.classList.add('show'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 8000);
  }

  /* Do a reversible thing now, then offer Undo. Only the named state keys are restored. */
  function act(msg, keys, fn) {
    const snap = pick(S, keys);
    fn(); save(); PAGE.render();
    toast(msg, () => { Object.assign(S, snap); save(); PAGE.render(); });
  }

  function openSheet(title, body, foot) {
    const opener = document.activeElement;
    const root = el(`<div class="sheet-root">
      <div class="backdrop"></div>
      <section class="sheet" role="dialog" aria-modal="true" aria-label="${esc(title)}">
        <header class="sheet-head"><h2>${esc(title)}</h2><button class="round" type="button" aria-label="Close">${icon('close')}</button></header>
        <div class="sheet-body"></div>${foot ? '<footer class="sheet-foot"></footer>' : ''}
      </section></div>`);
    $('.sheet-body', root).append(...[].concat(body));
    if (foot) $('.sheet-foot', root).append(foot);
    const close = () => { root.remove(); document.removeEventListener('keydown', onKey); opener && opener.focus && opener.focus(); };
    const onKey = (e) => { if (e.key === 'Escape') close(); };
    $('.backdrop', root).onclick = close;
    $('.round', root).onclick = close;
    document.addEventListener('keydown', onKey);
    document.body.append(root);
    ($('input,textarea,.opt,.chip', root) || $('.round', root)).focus();
    return close;
  }

  /* ---------- shared bits ---------- */
  const HUES = [18, 38, 92, 150, 335, 275];
  const plateInner = (r) => `<b>${esc(r.name[0])}</b>`;
  function thumb(r, cls = '', lazy = false) {
    const h = `--h:${HUES[r.id % HUES.length]}`;
    if (r.photo) return `<span class="thumb ${cls}" style="${h}" data-letter="${esc(r.name[0])}"><img src="../${esc(r.photo)}" alt="" ${lazy ? 'loading="lazy" ' : ''}decoding="async" onerror="kdNoPhoto(this)"></span>`;
    return `<span class="thumb plate ${cls}" style="${h}">${plateInner(r)}</span>`;
  }
  /* A listed photo can be missing on disk: fall back to the plate and drop its credit. */
  window.kdNoPhoto = (img) => {
    const t = img.parentNode, root = t.closest('.hero, .recipe > div');
    t.classList.add('plate'); t.innerHTML = `<b>${t.dataset.letter}</b>`;
    if (root) { root.classList.add('plain'); const c = $('.credit', root); if (c) c.textContent = 'No photo yet.'; }
  };
  const dietName = (d) => DATA.diets[d];
  const badge = (p, away) => `<span class="badge${away ? ' away' : ''}" data-hue="${p.hue}">${p.initial}</span>`;
  const pips = (date, meal) => `<span class="pips" aria-label="Eating: ${eating(date, meal).map((p) => p.name).join(', ') || 'nobody'}">${DATA.people.map((p) => `<i class="pip${isAway(p.name, date, meal) ? ' away' : ''}" data-hue="${p.hue}"></i>`).join('')}</span>`;
  const shopCounts = () => {
    const all = [...DATA.shopping.flatMap((a) => a.items.map((i) => a.aisle + '|' + i.name)), ...S.extras.map((e) => 'Added|' + e.name)];
    return { total: all.length, left: all.filter((k) => !S.ticked[k]).length };
  };

  /* ---------- shell ---------- */
  const NAV = [['today', 'Today', 'Today'], ['planner', 'Planner', 'Week'], ['recipes', 'Recipes', 'Recipes'], ['shopping', 'Shopping', 'Shop'], ['away', 'Away', 'Away'], ['people', 'People', 'People']];
  const TABS = ['today', 'planner', 'shopping', 'recipes', 'away'];
  const PAGE = { render() {} };
  const page = document.body.dataset.page;

  function buildShell() {
    if (page === 'login') return;
    const cur = (p) => (p === page || (p === 'recipes' && page === 'recipe') ? ' aria-current="page"' : '');
    const bar = el(`<header class="topbar">
      <a class="logo" href="today.html" aria-label="Home, today"><i>${DATA.people.map((p) => `<b data-hue="${p.hue}"></b>`).join('')}</i>Home</a>
      <nav class="nav" aria-label="Main">${NAV.map(([p, l]) => `<a href="${p}.html"${cur(p)}>${l}</a>`).join('')}</nav>
      <div class="top-right">
        <span class="clock" id="clock" aria-hidden="true"></span>
        <button class="round" type="button" id="theme" aria-label="Switch between dark and light">${icon('theme')}</button>
        <a class="trio" href="people.html" aria-label="People">${DATA.people.map((p) => badge(p)).join('')}</a>
      </div></header>`);
    const tabs = el(`<nav class="tabbar" aria-label="Main">${TABS.map((p) => {
      const [, , short] = NAV.find((n) => n[0] === p);
      return `<a href="${p}.html"${cur(p)}><span class="ic">${icon(p)}</span>${short}</a>`;
    }).join('')}</nav>`);
    const foot = el('<footer class="foot"><a href="/index.html">All options</a></footer>');
    document.body.prepend(bar);
    document.body.append(tabs, foot);
    $('#theme').onclick = () => {
      const next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
      document.documentElement.dataset.theme = next;
      try { localStorage.setItem('kd-theme', next); } catch (e) { /* ignore */ }
      if (PAGE.onTheme) PAGE.onTheme();
    };
    const tick = () => { const c = $('#clock'); if (c) c.textContent = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }); };
    tick(); setInterval(tick, 20000);
  }

  /* keep scroll and focus when a whole page region re-renders */
  function rerender(fn, container) {
    const y = window.scrollY, key = document.activeElement && document.activeElement.dataset && document.activeElement.dataset.key;
    container.innerHTML = fn();
    window.scrollTo(0, y);
    if (key) { const n = $(`[data-key="${key}"]`, container); n && n.focus({ preventScroll: true }); }
  }

  /* ================= TODAY ================= */
  function heroMeal(meal, small) {
    const r = mealAt(TODAY, meal);
    const eat = DATA.people.map((p) => {
      const away = isAway(p.name, TODAY, meal);
      return `<button type="button" class="eater${away ? ' away' : ''}" data-act="away" data-person="${p.name}" data-meal="${meal}" aria-label="${p.name} is ${away ? 'away' : 'eating'} for ${meal}. Change">
        ${badge(p, away)}<span class="who">${p.name}</span><small>${away ? 'Away' : 'Eating'}</small></button>`;
    }).join('');
    return `<article class="hero on-photo${small ? ' small' : ''}${r.photo ? '' : ' plain'}">
      ${thumb(r)}<div class="scrim"></div>
      ${r.photo && r.credit ? `<p class="credit">Photo: ${esc(r.credit)}</p>` : ''}
      <div class="hero-body">
        <p class="meal-label">${cap(meal)}</p>
        <a class="meal-name" href="recipe.html?id=${r.id}">${esc(r.name)}</a>
        <span class="pill">${dietName(r.diet)}</span>
        <div class="eaters">${eat}</div>
      </div></article>`;
  }

  function renderToday() {
    const t = DATA.week.find((w) => w.date === TODAY), tomorrow = addDays(TODAY, 1);
    const nL = eating(TODAY, 'lunch').length, nD = eating(TODAY, 'dinner').length;
    const { left } = shopCounts();
    const next = S.away.filter((a) => a.to >= TODAY).sort((a, b) => a.from.localeCompare(b.from));
    const upcoming = next.find((a) => a.from > TODAY) || next[0];
    const range = (a) => (a.from === a.to ? nice(a.from) : `${dom(a.from)} to ${dom(a.to)} ${mon(a.to)}`);
    $('#app').innerHTML = `
      <div class="page-head"><div><h1>${DOW_LONG[D(TODAY).getUTCDay()]} ${dom(TODAY)} ${['January','February','March','April','May','June','July','August','September','October','November','December'][D(TODAY).getUTCMonth()]}</h1>
        <p>${nL} eating lunch, ${nD} eating dinner. Tap anyone to change.</p></div>
        <div class="actions"><button class="btn" type="button" data-act="away">${icon('away')}Mark someone away</button></div></div>
      <div class="today-grid">${heroMeal('dinner')}${heroMeal('lunch', true)}</div>
      <div class="glance">
        <a class="tile" href="shopping.html"><span class="big">${left}</span><span class="stack"><span class="t-title">${left === 1 ? 'thing' : 'things'} left to get</span><span class="t-sub">Open the shopping list</span></span></a>
        <a class="tile" href="planner.html#day-${tomorrow}"><span class="stack"><span class="t-title">Tomorrow, ${dow(tomorrow)}</span><span class="t-sub">${esc(mealAt(tomorrow, 'lunch').name)}</span><span class="t-sub">${esc(mealAt(tomorrow, 'dinner').name)}</span></span></a>
        <a class="tile" href="away.html">${upcoming ? `${badge(person(upcoming.person))}<span class="stack"><span class="t-title">${upcoming.person} away</span><span class="t-sub">${range(upcoming)}, ${upcoming.meals === 'both' ? 'lunch and dinner' : upcoming.meals + ' only'}</span></span>` : '<span class="stack"><span class="t-title">Everyone is home</span><span class="t-sub">No trips planned</span></span>'}</a>
      </div>`;
  }

  /* away sheet: who, which meals, how long. Starts from where you tapped. */
  function openAway(pre = {}) {
    const existing = pre.person && pre.meal && S.away.find((a) => a.person === pre.person && a.from <= TODAY && TODAY <= a.to && (a.meals === 'both' || a.meals === pre.meal));
    if (existing) {
      const body = el(`<p style="font-size:var(--t-lead)">${existing.person} is away ${existing.from === existing.to ? nice(existing.from) : nice(existing.from) + ' to ' + nice(existing.to)}, ${existing.meals === 'both' ? 'lunch and dinner' : existing.meals + ' only'}.</p>`);
      const btn = el('<button class="btn btn-primary btn-wide" type="button">Back at the table</button>');
      const close = openSheet(`${existing.person} is away`, body, btn);
      btn.onclick = () => { close(); act(`${existing.person} is back at the table`, ['away'], () => { S.away = S.away.filter((a) => a.id !== existing.id); }); };
      return;
    }
    const st = { who: pre.person || 'Scott', meals: pre.meal || 'both', days: 1 };
    const body = el(`<div style="display:flex;flex-direction:column;gap:var(--s5)">
      <div><span class="lbl" style="display:block;font:600 var(--t-body)/1.2 var(--display);margin-bottom:var(--s2)">Who</span><div class="chips" data-grp="who">${DATA.people.map((p) => `<button type="button" class="chip" data-hue="${p.hue}" data-v="${p.name}">${p.name}</button>`).join('')}</div></div>
      <div><span class="lbl" style="display:block;font:600 var(--t-body)/1.2 var(--display);margin-bottom:var(--s2)">Which meals</span><div class="chips" data-grp="meals"><button type="button" class="chip" data-v="lunch">Lunch</button><button type="button" class="chip" data-v="dinner">Dinner</button><button type="button" class="chip" data-v="both">Both</button></div></div>
      <div><span class="lbl" style="display:block;font:600 var(--t-body)/1.2 var(--display);margin-bottom:var(--s2)">For how long</span><div class="chips" data-grp="days">${[[1, 'Today'], [2, '2 days'], [3, '3 days'], [7, 'A week']].map(([n, l]) => `<button type="button" class="chip" data-v="${n}">${l}</button>`).join('')}</div></div>
      <div><label class="lbl" for="away-note">Note, if you like</label><input id="away-note" class="field" placeholder="Fast, work trip"></div></div>`);
    const go = el('<button class="btn btn-primary btn-wide" type="button"></button>');
    const sync = () => {
      $$('[data-grp]', body).forEach((g) => $$('.chip', g).forEach((c) => c.setAttribute('aria-pressed', String(c.dataset.v === String(st[g.dataset.grp])))));
      go.textContent = `Mark ${st.who} away`;
    };
    body.addEventListener('click', (e) => { const c = e.target.closest('.chip'); if (!c) return; st[c.parentNode.dataset.grp] = c.parentNode.dataset.grp === 'days' ? +c.dataset.v : c.dataset.v; sync(); });
    sync();
    const close = openSheet('Mark someone away', body, go);
    go.onclick = () => {
      const note = $('#away-note', body).value.trim();
      close();
      act(`${st.who} is away${st.days > 1 ? ' for ' + st.days + ' days' : ' today'}${st.meals === 'both' ? '' : ', ' + st.meals + ' only'}`, ['away', 'nextId'], () => {
        S.away.push({ id: S.nextId++, person: st.who, from: TODAY, to: addDays(TODAY, st.days - 1), meals: st.meals, note });
      });
    };
  }

  /* ================= PLANNER ================= */
  function renderPlanner(flash = []) {
    const nLocked = WEEK_DATES.filter((d) => S.locked[d]).length;
    const html = () => `
      <div class="page-head"><div><h1>This week</h1><p>${dom(WEEK_DATES[0])} to ${dom(WEEK_DATES[6])} ${['January','February','March','April','May','June','July','August','September','October','November','December'][D(WEEK_DATES[6]).getUTCMonth()]}.${nLocked ? ` ${plural(nLocked, 'day')} locked, so Roll leaves ${nLocked === 1 ? 'it' : 'them'} alone.` : ''}</p></div>
        <div class="actions"><button class="btn" type="button" data-act="roll">Roll the week</button><button class="btn btn-primary" type="button" data-act="shop-week">Shop for this week</button></div></div>
      <div class="week" id="week">${WEEK_DATES.map((d) => `
        <section class="day${d === TODAY ? ' today' : ''}" id="day-${d}" aria-label="${nice(d)}">
          <div class="day-head"><span class="dow">${dow(d)}</span><span class="dom">${d === TODAY ? 'Today' : dom(d) + ' ' + mon(d)}</span></div>
          ${MEALS.map((m) => { const r = mealAt(d, m), k = d + ':' + m; return `<button type="button" class="meal${flash.includes(k) ? ' flash' : ''}" data-act="pick" data-date="${d}" data-meal="${m}" data-key="${k}" aria-label="${cap(m)} on ${nice(d)}: ${esc(r.name)}. Change">
            ${thumb(r)}<span class="m-text"><span class="m-label">${cap(m)}</span><span class="m-name">${esc(r.name)}</span>${pips(d, m)}</span></button>`; }).join('')}
          <button type="button" class="lock" data-act="lock" data-date="${d}" data-key="lock-${d}" aria-pressed="${!!S.locked[d]}" aria-label="Lock ${nice(d)}"><svg class="icon open" viewBox="0 0 24 24" aria-hidden="true">${ICONS.lockOpen}</svg><svg class="icon shut" viewBox="0 0 24 24" aria-hidden="true">${ICONS.lockShut}</svg></button>
        </section>`).join('')}</div>`;
    rerender(html, $('#app'));
    if (flash.length) setTimeout(() => $$('.meal.flash').forEach((n) => n.classList.remove('flash')), 1700);
  }

  function setMeal(date, meal, id) {
    const k = date + ':' + meal, before = mealAt(date, meal);
    S.plan[k] = id; save(); renderPlanner([k]);
    toast(`${cap(meal)} on ${dow(date)} is now ${R[id].name}`, () => { if (before && before.id) S.plan[k] = before.id; else delete S.plan[k]; save(); renderPlanner([k]); });
  }

  function openPicker(date, meal) {
    const cur = mealAt(date, meal);
    const pool = DATA.recipes.filter((r) => r.meal === meal || r.meal === 'both').sort((a, b) => (!!S.hearts[b.id] - !!S.hearts[a.id]) || a.name.localeCompare(b.name));
    const search = el('<input class="field" type="search" placeholder="Search recipes" aria-label="Search recipes">');
    const surprise = el(`<button class="btn" type="button">Re-roll this meal</button>`);
    const list = el('<ul class="opt-list"></ul>');
    let close;
    const draw = () => {
      const q = search.value.trim().toLowerCase();
      const rows = pool.filter((r) => r.name.toLowerCase().includes(q)).slice(0, 40);
      list.innerHTML = rows.length ? rows.map((r) => `<li><button type="button" class="opt" data-id="${r.id}"${r.id === cur.id ? ' aria-current="true"' : ''}>${thumb(r)}<span><span class="name">${esc(r.name)}</span><br><span class="sub">${S.hearts[r.id] ? 'Hearted, ' : ''}${dietName(r.diet)}</span></span></button></li>`).join('') : '<li class="empty">No recipe called that. Try a shorter word.</li>';
    };
    search.oninput = draw; draw();
    list.onclick = (e) => { const b = e.target.closest('.opt'); if (b) { close(); setMeal(date, meal, +b.dataset.id); } };
    surprise.onclick = () => { const p = pool.filter((r) => r.diet !== 'vegan' && r.id !== cur.id); close(); setMeal(date, meal, p[Math.floor(Math.random() * p.length)].id); };
    close = openSheet(`${cap(meal)} on ${DOW_LONG[D(date).getUTCDay()]}`, [el('<div style="display:flex;gap:var(--s3)"></div>'), list]);
    const row = $('.sheet-body > div'); row.append(search); search.style.flex = '1'; $('.sheet-body').insertBefore(surprise, list); surprise.classList.add('btn-wide');
    search.focus();
  }

  function rollWeek() {
    const open = WEEK_DATES.filter((d) => !S.locked[d]);
    if (!open.length) { toast('Every day is locked, so nothing to roll'); return; }
    const used = new Set(WEEK_DATES.flatMap((d) => MEALS.map((m) => S.locked[d] ? mealAt(d, m).id : 0)));
    const changed = [];
    const snap = pick(S, ['plan']);
    open.forEach((d) => MEALS.forEach((m) => {
      const pool = DATA.recipes.filter((r) => (r.meal === m || r.meal === 'both') && r.diet !== 'vegan' && !used.has(r.id));
      const r = pool[Math.floor(Math.random() * pool.length)]; used.add(r.id); S.plan[d + ':' + m] = r.id; changed.push(d + ':' + m);
    }));
    save(); renderPlanner(changed);
    toast(`Filled ${changed.length} meals`, () => { Object.assign(S, snap); save(); renderPlanner(changed); });
  }

  /* ================= RECIPES ================= */
  const FILTERS = [['all', 'All'], ['lunch', 'Lunch'], ['dinner', 'Dinner'], ['hearts', 'Hearted'], ['photo', 'With a photo']];
  const MEAL_WORD = { lunch: 'Lunch', dinner: 'Dinner', both: 'Lunch or dinner' };

  function renderRecipes() {
    const st = { q: '', f: 'all', n: 48 };
    $('#app').innerHTML = `
      <div class="page-head"><div><h1>Recipes</h1><p id="rcount"></p></div><div class="actions"><button class="btn btn-primary" type="button" data-act="add-recipe">${icon('plus')}Add a recipe</button></div></div>
      <div class="toolbar"><input class="field" id="rq" type="search" placeholder="Search ${DATA.recipe_count} recipes" aria-label="Search recipes">
        <div class="chips" id="rf">${FILTERS.map(([v, l]) => `<button type="button" class="chip" data-v="${v}">${l}</button>`).join('')}</div></div>
      <div class="grid" id="grid"></div><div class="more" id="more"></div>`;
    const draw = () => {
      const q = st.q.toLowerCase();
      const all = DATA.recipes.filter((r) => r.name.toLowerCase().includes(q) && (st.f === 'all' || (st.f === 'hearts' ? S.hearts[r.id] : st.f === 'photo' ? r.photo : r.meal === st.f || r.meal === 'both')));
      $('#rcount').textContent = `${all.length} of ${DATA.recipe_count}, all vegan.`;
      $$('#rf .chip').forEach((c) => c.setAttribute('aria-pressed', String(c.dataset.v === st.f)));
      $('#grid').innerHTML = all.slice(0, st.n).map((r) => `<article class="card"><a href="recipe.html?id=${r.id}">${thumb(r, '', true)}<span class="c-body"><span class="c-name">${esc(r.name)}</span><span class="pill">${dietName(r.diet)}</span><span class="muted">${MEAL_WORD[r.meal]}</span></span></a>
        <button type="button" class="heart" data-act="heart" data-id="${r.id}" aria-pressed="${!!S.hearts[r.id]}" aria-label="Heart ${esc(r.name)}">${icon('heart')}</button></article>`).join('') || `<p class="empty">No recipes match. <button class="btn" type="button" data-act="clear-filters">Show all</button></p>`;
      $('#more').innerHTML = all.length > st.n ? `<button class="btn" type="button" data-act="more">Show more (${all.length - st.n} left)</button>` : '';
    };
    PAGE.recipes = { st, draw };
    $('#rq').oninput = (e) => { st.q = e.target.value; st.n = 48; draw(); };
    $('#rf').onclick = (e) => { const c = e.target.closest('.chip'); if (c) { st.f = c.dataset.v; st.n = 48; draw(); } };
    draw();
  }

  const heartPath = (b, on) => { b.setAttribute('aria-pressed', String(on)); };
  const BAD = [
    ['not vegan', /\b(butter|milk|cheese|eggs?|honey|cream|yogh?urt|chicken|beef|pork|fish|bacon|gelatine)\b/, /\b(coconut|soy|soya|oat|almond|rice|plant)[- ](milk|yogh?urt|cream|butter)\b/g],
    ['gluten', /\b(wheat|flour|barley|rye|couscous|bulgur|semolina|soy sauce|bread|pasta)\b/, /\b(gluten[- ]free|rice|chickpea|buckwheat|corn|gram|oat)\s+(\w+\s+)?(flour|bread|pasta)\b/g],
    ['garlic', /\bgarlic\b/, /(?!)/g],
  ];
  function openAddRecipe() {
    const ta = el('<textarea class="field" placeholder="Paste the ingredients and method, or a web address" aria-label="Recipe text"></textarea>');
    const out = el('<div class="check-result" hidden></div>');
    const check = el('<button class="btn" type="button">Check this recipe</button>');
    const done = el('<button class="btn btn-primary btn-wide" type="button">Save recipe</button>');
    const close = openSheet('Add a recipe', [ta, check, out], done);
    check.onclick = () => {
      const t = ta.value.toLowerCase();
      const hits = BAD.filter(([, re, ok]) => re.test(t.replace(ok, ' '))).map(([n]) => n);
      out.hidden = false;
      out.innerHTML = t.trim().length < 8 ? 'Paste something first.' : hits.length ? `<strong>Check before saving:</strong> this may be ${hits.join(' and ')}. You can still save it and fix the ingredient.` : '<strong>Looks fine.</strong> No dairy, egg, gluten or garlic found.';
    };
    done.onclick = () => { close(); toast('Recipe saved (this mockup does not store it)'); };
  }

  /* ================= RECIPE ================= */
  const fmtQty = (q) => ({ 0.5: '½', 0.25: '¼', 1.5: '1½' }[q] || q);
  function renderRecipe() {
    const id = +(new URLSearchParams(location.search).get('id') || DATA.recipe_detail.id);
    const det = (DATA.details && DATA.details[id]) || (DATA.recipe_detail.id === id ? DATA.recipe_detail : null);
    const r = det ? { ...R[id], ...det } : R[id];
    if (!r) { $('#app').innerHTML = '<p class="empty">No such recipe. <a class="btn" href="recipes.html">Back to recipes</a></p>'; return; }
    const out = !!S.noGarlic[id];
    const garlic = det && det.has_garlic;
    $('#app').innerHTML = `<div class="recipe">
      <div>${thumb(r)}${r.photo && r.credit ? `<p class="credit">Photo: ${esc(r.credit)}</p>` : '<p class="credit">No photo yet.</p>'}</div>
      <div>
        <div class="r-title"><h1>${esc(r.name)}</h1><span class="pill">${dietName(r.diet)}</span>
          <div class="actions"><button class="btn btn-primary" type="button" data-act="plan-it">${icon('planner')}Add to the plan</button>
          <button type="button" class="heart inline" data-act="heart" data-id="${id}" aria-pressed="${!!S.hearts[id]}" aria-label="Heart this recipe">${icon('heart')}</button></div></div>
        ${garlic ? `<div class="warn" role="note">${icon('alert')}<div><p><strong>${out ? 'Garlic left out.' : 'This one has garlic.'}</strong> ${out ? 'Cook it without, and nothing else changes.' : 'Your household is garlic free.'}</p><button type="button" class="btn" data-act="garlic">${out ? 'Put garlic back' : 'Leave garlic out'}</button></div></div>` : ''}
        ${det ? `<div class="sec" style="margin-top:0"><h2>Ingredients</h2><ul class="ing">${det.ingredients.map((i) => `<li class="${out && /garlic/i.test(i.name) ? 'left-out' : ''}"><span class="n">${esc(i.name)}</span><span class="q">${fmtQty(i.quantity)} ${esc(i.unit)}</span></li>`).join('')}</ul><p class="muted" style="margin-top:var(--s3)">Amounts for one adult portion. Bonnie eats half.</p></div>
        <div class="sec"><h2>Method</h2><ol class="steps">${(det.steps || det.method.split(/(?<=\.)\s+/)).map((s) => `<li><span>${esc(s)}</span></li>`).join('')}</ol></div>`
          : `<div class="empty"><p>No ingredients or method yet for this one.</p><button class="btn" type="button" data-act="toast-todo">Add them</button></div>`}
      </div></div>`;
  }

  function openPlanIt() {
    const id = +(new URLSearchParams(location.search).get('id') || DATA.recipe_detail.id), r = R[id];
    const g = el(`<div class="day-grid">${WEEK_DATES.map((d) => `<span class="row-label">${d === TODAY ? 'Today, ' : ''}${nice(d)}</span>${MEALS.map((m) => `<button type="button" class="chip" data-date="${d}" data-meal="${m}">${cap(m)}</button>`).join('')}`).join('')}</div>`);
    const close = openSheet(`Put ${r.name} on`, g);
    g.onclick = (e) => {
      const c = e.target.closest('.chip'); if (!c) return;
      close();
      const k = c.dataset.date + ':' + c.dataset.meal;
      act(`${r.name} is on ${dow(c.dataset.date)} ${c.dataset.meal}`, ['plan'], () => { S.plan[k] = id; });
    };
  }

  /* ================= SHOPPING ================= */
  const itemHTML = (key, i, done) => `<li class="item${done ? ' done' : ''}" data-key="${esc(key)}" data-name="${esc(i.name.toLowerCase())}"><button type="button" data-act="tick" aria-pressed="${done}"><span class="box">${icon('check')}</span><span class="nm">${esc(i.name)}</span><span class="qty">${esc(i.qty)} ${esc(i.unit)}</span></button></li>`;

  function renderShopping() {
    const aisles = [...DATA.shopping.map((a) => ({ aisle: a.aisle, items: a.items })), ...(S.extras.length ? [{ aisle: 'Added', items: S.extras }] : [])];
    const keyOf = (a, i) => a.aisle + '|' + i.name;
    $('#app').innerHTML = `
      <div class="page-head"><div><h1>Shopping</h1><p id="sub"></p></div><div class="count" id="count" aria-live="polite"></div></div>
      <div class="progress" role="progressbar" aria-label="Ticked off"><i id="bar"></i></div>
      <form class="add" id="add"><input class="field" id="add-name" placeholder="Add something" aria-label="Add an item" autocomplete="off"><button class="btn btn-primary" type="submit">${icon('plus')}Add</button></form>
      <p class="all-done" id="alldone">Everything is in the trolley.</p>
      <div class="aisles">${aisles.map((a) => `<section class="aisle" data-aisle="${esc(a.aisle)}"><h2>${esc(a.aisle)}</h2><ul class="items">${a.items.filter((i) => !S.ticked[keyOf(a, i)]).map((i) => itemHTML(keyOf(a, i), i, false)).join('')}</ul></section>`).join('')}</div>
      <section class="trolley"><h2>In the trolley</h2><ul class="items" id="trolley">${aisles.flatMap((a) => a.items.filter((i) => S.ticked[keyOf(a, i)]).map((i) => itemHTML(keyOf(a, i), { ...i, aisle: a.aisle }, true))).join('')}</ul></section>`;
    const meta = new Map(aisles.flatMap((a) => a.items.map((i) => [keyOf(a, i), { aisle: a.aisle }])));
    const refresh = () => {
      const { total, left } = shopCounts();
      $('#count').textContent = `${left} left`;
      $('#sub').textContent = left ? `${total - left} of ${total} in the trolley` : 'All done';
      $('#bar').style.width = (total ? ((total - left) / total) * 100 : 0) + '%';
      $$('.aisle').forEach((s) => s.classList.toggle('none', !$('.item', s)));
      $('#alldone').classList.toggle('show', left === 0);
      $('.trolley').hidden = !$('#trolley .item');
    };
    PAGE.shop = { meta, refresh };
    refresh();
    $('#add').onsubmit = (e) => {
      e.preventDefault();
      const name = $('#add-name').value.trim(); if (!name) return;
      S.extras.push({ name, qty: '', unit: '', ticked: false, extra: true }); save(); renderShopping();
      toast(`Added ${name}`); $('#add-name').focus();
    };
  }

  function tick(li) {
    const key = li.dataset.key, done = !S.ticked[key];
    S.ticked[key] = done; save();
    li.classList.toggle('done', done);
    $('button', li).setAttribute('aria-pressed', String(done));
    const aisle = key.split('|')[0], name = li.dataset.name;
    const target = done ? $('#trolley') : $(`.aisle[data-aisle="${CSS.escape(aisle)}"] .items`);
    const before = [...target.children].find((n) => n.dataset.name > name);
    li.style.animation = 'none'; void li.offsetWidth; li.style.animation = '';
    target.insertBefore(li, before || null);
    PAGE.shop.refresh();
  }

  /* ================= AWAY ================= */
  function renderAway() {
    const days = Array.from({ length: 10 }, (_, i) => addDays(TODAY, i));
    const rows = DATA.people.map((p) => `${badge(p)}${days.map((d) => `<span class="cell" aria-label="${p.name} ${nice(d)}: lunch ${isAway(p.name, d, 'lunch') ? 'away' : 'eating'}, dinner ${isAway(p.name, d, 'dinner') ? 'away' : 'eating'}">${MEALS.map((m) => `<i class="pip${isAway(p.name, d, m) ? ' away' : ''}" data-hue="${p.hue}"></i>`).join('')}</span>`).join('')}`).join('');
    const list = [...S.away].filter((a) => a.to >= TODAY).sort((a, b) => a.from.localeCompare(b.from));
    $('#app').innerHTML = `
      <div class="page-head"><div><h1>Away</h1><p>Who is at the table over the next ten days.</p></div><div class="actions"><button class="btn btn-primary" type="button" data-act="away">${icon('plus')}Mark someone away</button></div></div>
      <div class="matrix"><span></span>${days.map((d) => `<span class="col-h${d === TODAY ? ' today' : ''}">${d === TODAY ? 'Today' : dow(d)}<b>${dom(d)}</b></span>`).join('')}${rows}</div>
      <p class="legend">Top dot is lunch, bottom dot is dinner. A dashed ring means away.</p>
      <div class="away-list">${list.length ? list.map((a) => `<article class="away-card">${badge(person(a.person), true)}<div class="a-main"><span class="a-when">${a.person}, ${a.from === a.to ? nice(a.from) : nice(a.from) + ' to ' + nice(a.to)}</span><span class="muted">${a.meals === 'both' ? 'Lunch and dinner' : cap(a.meals) + ' only'}${a.note ? '. ' + esc(a.note) : ''}</span></div><button type="button" class="btn" data-act="remove-away" data-id="${a.id}">Remove</button></article>`).join('') : '<p class="empty">Nobody is away. <button class="btn" type="button" data-act="away">Mark someone away</button></p>'}</div>`;
  }

  /* ================= PEOPLE ================= */
  function renderPeople() {
    const ings = DATA.recipe_detail.ingredients;
    $('#app').innerHTML = `
      <div class="page-head"><div><h1>People</h1><p>Portions decide how much the shopping list asks for.</p></div></div>
      <div class="people">${DATA.people.map((p) => `<article class="person" data-hue="${p.hue}">${badge(p)}<div><h2>${p.name}</h2><p>${p.kind === 'adult' ? 'Adult' : 'Child'}</p></div>
        <div class="stepper"><button type="button" data-act="serve" data-name="${p.name}" data-d="-0.5" aria-label="Fewer portions for ${p.name}">&minus;</button><output aria-live="polite">${S.serving[p.name]}</output><span>${S.serving[p.name] === 1 ? 'portion' : 'portions'}</span><button type="button" data-act="serve" data-name="${p.name}" data-d="0.5" aria-label="More portions for ${p.name}">+</button></div></article>`).join('')}</div>
      <section class="sec"><h2>Display</h2><div class="chips" id="disp"><button class="chip" type="button" data-v="dark">Dark</button><button class="chip" type="button" data-v="light">Light</button></div></section>
      <section class="sec"><h2>Users</h2><ul class="rows">${DATA.users.map((u) => `<li><span class="grow"><span class="name">${esc(u.name)}</span><br><span class="muted">${esc(u.email)}</span></span><span class="pill">${u.role}</span><span class="muted">Seen ${u.last.toLowerCase()}</span></li>`).join('')}</ul></section>
      <section class="sec"><h2>Ingredients</h2><input class="field" id="iq" type="search" placeholder="Search ingredients" aria-label="Search ingredients" style="margin-bottom:var(--s3)"><ul class="rows" id="ilist"></ul></section>`;
    const sync = () => $$('#disp .chip').forEach((c) => c.setAttribute('aria-pressed', String(c.dataset.v === document.documentElement.dataset.theme)));
    PAGE.onTheme = sync; sync();
    $('#disp').onclick = (e) => { const c = e.target.closest('.chip'); if (c && c.dataset.v !== document.documentElement.dataset.theme) $('#theme').click(); };
    const draw = () => { const q = $('#iq').value.toLowerCase(); $('#ilist').innerHTML = ings.filter((i) => i.name.toLowerCase().includes(q)).map((i) => `<li><span class="grow name">${esc(i.name)}</span><span class="muted">${esc(i.aisle)}</span>${/garlic/i.test(i.name) ? '<span class="pill">Contains garlic</span>' : ''}</li>`).join('') || '<li>No ingredient called that.</li>'; };
    $('#iq').oninput = draw; draw();
  }

  /* ================= LOGIN ================= */
  function renderLogin() {
    $('#app').className = 'login';
    $('#app').innerHTML = `<form class="login-card" id="login"><div class="trio-big">${DATA.people.map((p) => badge(p)).join('')}</div><h1>Home</h1><p class="muted" style="font-size:var(--t-lead)">What is for dinner, and who is eating.</p>
      <div><label class="lbl" for="em">Email</label><input class="field" id="em" type="email" value="scott@pixelated.io" autocomplete="username"></div>
      <div><label class="lbl" for="pw">Password</label><input class="field" id="pw" type="password" value="password" autocomplete="current-password"></div>
      <button class="btn btn-primary btn-wide" type="submit">Sign in</button><p class="foot" style="padding:0"><a href="/index.html">All options</a></p></form>`;
    $('#login').onsubmit = (e) => { e.preventDefault(); location.href = 'today.html'; };
  }

  /* ---------- actions ---------- */
  const ACTIONS = {
    away: (t) => openAway({ person: t.dataset.person, meal: t.dataset.meal }),
    pick: (t) => openPicker(t.dataset.date, t.dataset.meal),
    lock: (t) => { const d = t.dataset.date; S.locked[d] = !S.locked[d]; if (!S.locked[d]) delete S.locked[d]; save(); renderPlanner(); },
    roll: rollWeek,
    'shop-week': () => { toast('Building the list'); location.href = 'shopping.html?built=1'; },
    heart: (t) => {
      const id = +t.dataset.id; S.hearts[id] = !S.hearts[id]; save();
      $$(`[data-act="heart"][data-id="${id}"]`).forEach((b) => heartPath(b, !!S.hearts[id]));
      if (PAGE.recipes && PAGE.recipes.st.f === 'hearts' && !S.hearts[id]) { /* keep card until next filter so the tap is not lost */ }
    },
    more: () => { PAGE.recipes.st.n += 48; PAGE.recipes.draw(); },
    'clear-filters': () => { Object.assign(PAGE.recipes.st, { q: '', f: 'all' }); $('#rq').value = ''; PAGE.recipes.draw(); },
    'add-recipe': openAddRecipe,
    'plan-it': openPlanIt,
    garlic: () => { const id = +(new URLSearchParams(location.search).get('id') || DATA.recipe_detail.id); S.noGarlic[id] = !S.noGarlic[id]; save(); renderRecipe(); },
    'toast-todo': () => toast('The recipe form would open here'),
    tick: (t) => tick(t.closest('.item')),
    'remove-away': (t) => act('Absence removed', ['away'], () => { S.away = S.away.filter((a) => a.id !== +t.dataset.id); }),
    serve: (t) => { const n = t.dataset.name; S.serving[n] = Math.min(2, Math.max(0.5, S.serving[n] + +t.dataset.d)); save(); renderPeople(); },
  };

  /* ---------- boot ---------- */
  async function boot() {
    DATA = await (await fetch('../data.json')).json();
    R = Object.fromEntries(DATA.recipes.map((r) => [r.id, r]));
    TODAY = DATA.week.find((w) => w.today).date;
    WEEK_DATES = DATA.week.map((w) => w.date);
    initState();
    buildShell();
    const app = $('#app');
    app.addEventListener('click', (e) => { const t = e.target.closest('[data-act]'); if (t && ACTIONS[t.dataset.act]) ACTIONS[t.dataset.act](t); });
    const pages = { today: [renderToday], planner: [renderPlanner], recipes: [renderRecipes], recipe: [renderRecipe], shopping: [renderShopping], away: [renderAway], people: [renderPeople], login: [renderLogin] };
    const [fn] = pages[page];
    PAGE.render = () => (page === 'planner' ? renderPlanner() : fn());
    fn();
    if (page === 'shopping' && /built=1/.test(location.search)) {
      history.replaceState(null, '', 'shopping.html');
      toast(`Built from this week: ${plural(shopCounts().total, 'item')}`);
    }
    if (page === 'planner' && location.hash) { const n = document.getElementById(location.hash.slice(1)); n && n.scrollIntoView(); }
  }
  boot().catch((err) => { $('#app').innerHTML = `<p class="empty">Could not load the data. ${esc(err.message)}</p>`; });
})();
