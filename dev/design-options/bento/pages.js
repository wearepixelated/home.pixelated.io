'use strict';
/* One function per page. Each draws into #view and keeps its own small bits of view state. */

const GF_POOL = (meal) => allRecipes().filter((r) => (r.meal === meal || r.meal === 'both') && r.diet !== 'vegan');
const params = () => new URLSearchParams(location.search);
const flashEls = (els) => els.forEach((el) => { el.classList.remove('flash'); void el.offsetWidth; el.classList.add('flash'); });
const fmtQty = (q) => {
  if (q >= 20) return String(Math.round(q / 5) * 5);
  const w = Math.floor(q), f = Math.round((q - w) * 4) / 4 % 1;
  const frac = { 0: '', .25: '¼', .5: '½', .75: '¾' }[f] ?? '';
  return (w || !frac ? w : '') + frac;
};

/* ---------- away form: used by the Today sheet and the Away page ---------- */
const MEAL_CHOICES = [['lunch', 'Lunch'], ['dinner', 'Dinner'], ['both', 'Both']];
const mealsText = (m) => (m === 'both' ? 'lunch and dinner' : m);
function awayForm({ people = [], meals = 'both', from = TODAY, to = TODAY } = {}) {
  return `<form class="away-form" style="display:flex;flex-direction:column;gap:var(--s4)">
    <div class="field" role="group" aria-label="Who is away"><span>Who is away</span>
      <div class="chips">${D.people.map((p) => `<label class="chip"><input type="checkbox" name="who" value="${p.name}" ${people.includes(p.name) ? 'checked' : ''}>${peg({ ...p, away: false }, 'peg--dot')}${p.name}</label>`).join('')}</div></div>
    <div class="field" role="radiogroup" aria-label="Meals"><span>Which meals</span>
      <div class="seg">${MEAL_CHOICES.map(([v, l]) => `<label class="chip"><input type="radio" name="meals" value="${v}" ${v === meals ? 'checked' : ''}>${l}</label>`).join('')}</div></div>
    <div class="form-grid">
      <label class="field"><span>From</span><input class="input" type="date" name="from" value="${from}"></label>
      <label class="field"><span>To</span><input class="input" type="date" name="to" value="${to}"></label>
      <label class="field full"><span>Note</span><input class="input" name="note" list="notes" placeholder="Fast, work trip, eating out"><datalist id="notes"><option>Fast<option>Work trip<option>Eating out</datalist></label>
    </div>
    <button class="btn btn--full" type="submit">Mark away</button>
  </form>`;
}
function bindAwayForm(form, redraw, after = () => {}) {
  form.from.addEventListener('change', () => { if (form.to.value < form.from.value) form.to.value = form.from.value; });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const f = new FormData(form), who = f.getAll('who');
    if (!who.length) { toast('Pick who is away first.'); return; }
    const meals = f.get('meals'), from = f.get('from'), to = f.get('to') < f.get('from') ? f.get('from') : f.get('to');
    after();
    act(() => `${who.join(' and ')} away for ${mealsText(meals)}, ${from === to ? shortDate(from) : shortDate(from) + ' to ' + shortDate(to)}`,
      () => who.forEach((person) => S.away.push({ id: crypto.randomUUID(), person, from, to, meals, note: f.get('note') })), redraw);
  });
}

/* ---------- today ---------- */
Pages.today = (root) => {
  const nextMeal = params().get('next') || (new Date().getHours() < 14 ? 'lunch' : 'dinner');
  const mealCard = (meal) => {
    const isNext = meal === nextMeal, r = R[dayPlan(TODAY)[meal]], e = eatersFor(TODAY, meal);
    const tone = isNext ? 'cell--pine' : meal === 'lunch' ? 'cell--matcha' : 'cell--mist';
    const head = `<div class="meal-tag">${icon(MEALS[meal].icon)}${MEALS[meal].label}${isNext ? '<span class="next-flag">Next up</span>' : ''}</div>`;
    if (!r) return `<a class="cell meal-card ${tone}" style="--span:${isNext ? 7 : 5}" href="planner.html">${head}<p>Nothing planned yet. Plan this meal.</p></a>`;
    return `<a class="cell meal-card ${tone} ${isNext ? 'is-next' : ''}" style="--span:${isNext ? 7 : 5}" href="recipe.html?id=${r.id}">
      ${head}<figure>${media(r)}${credit(r)}</figure>
      <h2>${esc(r.name)}</h2>${dietTag(r)}
      <div class="eaters">${pegsRow(e)}<span>${eatersText(e)}</span></div></a>`;
  };
  const who = () => `<div class="who"><span></span>${Object.values(MEALS).map((m) => `<span class="who__h">${icon(m.icon)}<span class="sr">${m.label}</span></span>`).join('')}
    ${D.people.map((p) => `<span class="who__name">${peg(p)}${p.name}</span>${Object.keys(MEALS).map((m) => {
      const away = isAway(p.name, TODAY, m);
      return `<button class="who__cell ${away ? 'is-away' : ''}" data-act="away" data-person="${p.name}" data-meal="${m}" aria-label="${p.name}, ${MEALS[m].label}: ${away ? 'away' : 'eating'}">${away ? 'Away' : icon('check')}</button>`;
    }).join('')}`).join('')}</div>`;
  const shopCounts = () => { const items = shoppingItems(); return { left: items.filter((i) => !S.ticked[i.name]).length, total: items.length }; };
  const draw = () => {
    const tom = addDays(TODAY, 1), tp = dayPlan(tom), { left, total } = shopCounts();
    const nm = R[dayPlan(TODAY)[nextMeal]];
    root.innerHTML = `
      <section class="today-hero"><h1>${esc(D.today)}</h1>
        <p>${nm ? `${MEALS[nextMeal].label} is ${esc(nm.name)}. ${eatersText(eatersFor(TODAY, nextMeal))}.` : 'Nothing planned for today yet.'}</p></section>
      <div class="tray">
        ${mealCard('lunch')}${mealCard('dinner')}
        <section class="cell cell--matcha" style="--span:5"><h2>Who is eating</h2>${who()}
          <button class="btn btn--soft" data-act="away-open">${icon('away')}Mark away for more days</button></section>
        <section class="cell cell--mist" style="--span:4"><h2>Shopping</h2>
          <p><span class="big-n">${left}</span> <span class="muted">of ${total} still to buy</span></p>
          <div class="grains" aria-hidden="true">${Array.from({ length: total }, (_, i) => `<i class="${i < total - left ? 'on' : ''}"></i>`).join('')}</div>
          <a class="btn" href="shopping.html" style="margin-top:auto">Open the list</a></section>
        <section class="cell next-day" style="--span:3"><h2>Tomorrow</h2>
          <ul style="display:flex;flex-direction:column;gap:var(--s3)">${Object.keys(MEALS).map((m) => `<li>${icon(MEALS[m].icon)}${R[tp[m]] ? `<a href="recipe.html?id=${tp[m]}">${esc(R[tp[m]].name)}</a>` : '<a href="planner.html">Plan this meal</a>'}</li>`).join('')}</ul>
          <a class="muted" href="planner.html" style="margin-top:auto">See the week</a></section>
      </div>`;
  };
  const openAway = (opts) => {
    const ov = overlay({ anchor: null, label: 'Mark away', html: sheetTitle('Mark away') + awayForm(opts) });
    bindAwayForm($('form', ov), draw, closeOverlay);
  };
  delegate(root, {
    'away-open': () => openAway({ people: [] }),
    away: (el) => {
      const { person, meal } = el.dataset, hit = S.away.find((a) => a.person === person && a.from <= TODAY && TODAY <= a.to && (a.meals === 'both' || a.meals === meal));
      if (!hit) return openAway({ people: [person], meals: meal });
      if (hit.from === hit.to && hit.meals === meal) return act(`${person} is back for ${meal}`, () => { S.away = S.away.filter((a) => a.id !== hit.id); }, draw);
      toast(`${person} is away until ${shortDate(hit.to)}. Change it on the Away page.`);
    },
  });
  draw();
};
function shoppingItems() {
  const base = D.shopping.flatMap((a) => a.items.map((i) => ({ ...i, aisle: a.aisle })));
  return [...base, ...S.extras.map((i) => ({ ...i, aisle: 'Extras' }))];
}

/* ---------- planner ---------- */
Pages.planner = (root) => {
  let week = mondayOf(TODAY), focusKey = null, flashKeys = [];
  const weekTitle = () => ({ [mondayOf(TODAY)]: 'This week', [addDays(mondayOf(TODAY), 7)]: 'Next week', [addDays(mondayOf(TODAY), -7)]: 'Last week' }[week] || `Week of ${shortDate(week)}`);
  const cell = (date, meal) => {
    const r = R[dayPlan(date)[meal]], key = `${date}-${meal}`, m = MEALS[meal], e = eatersFor(date, meal);
    const away = e.filter((p) => p.away).map((p) => p.name);
    return `<button class="meal meal--${meal} ${r ? '' : 'is-empty'}" data-act="pick" data-date="${date}" data-meal="${meal}" data-key="${key}" aria-label="${m.label} on ${dayLabel(date)}: ${r ? esc(r.name) : 'empty'}. Change.${away.length ? ' ' + away.join(' and ') + ' away.' : ''}">
      ${r ? `<span class="meal__top">${icon(m.icon, 'i--s')}${dayPlan(date).locked ? icon('lock', 'i--s') : ''}</span><span class="meal__name">${esc(r.name)}</span>${pegsRow(e, 'peg--dot')}`
          : `${icon('plus')}<span class="meal__name">${m.label}</span>`}</button>`;
  };
  const draw = () => {
    const days = Array.from({ length: 7 }, (_, i) => addDays(week, i));
    const planned = days.reduce((n, d) => n + Object.keys(MEALS).filter((m) => dayPlan(d)[m]).length, 0);
    root.innerHTML = `
      <div class="head"><div><h1>Planner</h1><p class="muted">${weekTitle()}, ${shortDate(week)} to ${shortDate(addDays(week, 6))}. Tap a meal to change it.</p></div>
        <div class="head__actions">
          <span class="stepnav" role="group" aria-label="Week"><button class="iconbtn" data-act="prev" aria-label="Previous week">${icon('chevL')}</button><button class="iconbtn" data-act="next" aria-label="Next week">${icon('chevR')}</button></span>
          <button class="btn btn--soft" data-act="roll">${icon('dice')}Roll the week</button>
          <button class="btn" data-act="shop">${icon('shopping')}Shop for this week</button></div></div>
      <div class="tray" style="display:block">
        ${planned ? '' : `<div class="cell empty-note" style="margin-bottom:var(--gutter)"><h2>No meals this week</h2><p class="muted">Fill every unlocked meal in one tap.</p><button class="btn" data-act="roll">${icon('dice')}Roll the week</button></div>`}
        <div class="week" style="--cols:${days.map((d) => (d === TODAY ? '1.5fr' : '1fr')).join(' ')}">${days.map((d) => {
          const dp = dayPlan(d);
          return `<div class="day ${d === TODAY ? 'is-today' : ''} ${d < TODAY ? 'is-past' : ''}" role="group" aria-label="${dayLabel(d)}">
            <div class="day__head"><span><b>${dayName(d)}</b> ${asDate(d).getUTCDate()}</span>
              <button class="iconbtn" data-act="lock" data-date="${d}" data-key="lock-${d}" aria-pressed="${dp.locked}" aria-label="${dp.locked ? 'Unlock' : 'Lock'} ${dayLabel(d)}">${icon(dp.locked ? 'lock' : 'unlock')}</button></div>
            ${cell(d, 'lunch')}${cell(d, 'dinner')}</div>`;
        }).join('')}</div>
      </div>`;
    flashEls(flashKeys.map((k) => $(`[data-key="${k}"]`, root)).filter(Boolean)); flashKeys = [];
    if (focusKey) $(`[data-key="${focusKey}"]`, root)?.focus();
  };
  const weekDays = () => Array.from({ length: 7 }, (_, i) => addDays(week, i));

  const roll = () => {
    let filled = 0;
    const used = new Set(weekDays().flatMap((d) => Object.keys(MEALS).map((m) => dayPlan(d)[m])));
    act(() => `Filled ${filled} meals`, () => {
      weekDays().filter((d) => d >= TODAY && !dayPlan(d).locked).forEach((d) => Object.keys(MEALS).forEach((m) => {
        const pool = GF_POOL(m).filter((r) => !used.has(r.id));
        const pick = pool[Math.floor(Math.random() * pool.length)];
        if (pick) { used.add(pick.id); setMeal(d, m, pick.id); flashKeys.push(`${d}-${m}`); filled++; }
      }));
    }, draw);
  };

  const picker = (btn) => {
    const { date, meal } = btn.dataset, cur = dayPlan(date)[meal];
    const rows = (q) => {
      const list = GF_POOL(meal).filter((r) => !q || r.name.toLowerCase().includes(q))
        .sort((a, b) => (S.favs[b.id] ? 1 : 0) - (S.favs[a.id] ? 1 : 0) || (b.photo ? 1 : 0) - (a.photo ? 1 : 0) || a.name.localeCompare(b.name)).slice(0, q ? 30 : 8);
      return list.map((r) => `<button class="pick__row" data-act="set" data-id="${r.id}" ${r.id === cur ? 'aria-current="true"' : ''}>
        <span class="pick__thumb">${media(r, '')}</span><span class="grow"><b>${esc(r.name)}</b><span class="cap muted">${esc(dietLabel(r))}</span></span>${r.id === cur ? icon('check') : S.favs[r.id] ? icon('heart', 'i--s') : ''}</button>`).join('') || '<p class="muted" style="padding:var(--s3)">No match. Try a shorter word.</p>';
    };
    const ov = overlay({ anchor: btn, label: `Change ${meal}`, html: `${sheetTitle(`${MEALS[meal].label}, ${dayLabel(date)}`)}
      <label class="search"><span class="sr">Search recipes</span>${icon('search')}<input class="input" type="search" placeholder="Search ${meal} recipes" autocomplete="off"></label>
      <div class="pick__list"><button class="pick__row" data-act="surprise">${icon('dice')}<b>Surprise me</b></button><span class="list">${rows('')}</span></div>
      ${cur ? `<div class="row"><a class="btn btn--soft grow" href="recipe.html?id=${cur}">View recipe</a><button class="btn btn--line" data-act="clear">Clear meal</button></div>` : ''}` });
    $('input', ov).addEventListener('input', (e) => { $('.list', ov).innerHTML = rows(e.target.value.trim().toLowerCase()); });
    const apply = (message, id) => { closeOverlay(); focusKey = `${date}-${meal}`; flashKeys = id ? [focusKey] : []; act(message, () => setMeal(date, meal, id), draw); };
    delegate(ov, {
      set: (el) => apply(`${MEALS[meal].label} on ${dayLabel(date)} is now ${R[el.dataset.id].name}`, Number(el.dataset.id)),
      surprise: () => { const p = GF_POOL(meal).filter((r) => r.id !== cur); const r = p[Math.floor(Math.random() * p.length)]; apply(`${MEALS[meal].label} on ${dayLabel(date)} is now ${r.name}`, r.id); },
      clear: () => apply(`Cleared ${meal} on ${dayLabel(date)}`, null),
    });
  };

  delegate(root, {
    pick: picker, roll,
    prev: () => { week = addDays(week, -7); draw(); }, next: () => { week = addDays(week, 7); draw(); },
    lock: (el) => { const d = el.dataset.date; focusKey = `lock-${d}`; act(() => (dayPlan(d).locked ? `Locked ${dayLabel(d)}. Roll will skip it.` : `Unlocked ${dayLabel(d)}`), () => { S.plan[d] = { ...dayPlan(d), locked: !dayPlan(d).locked }; }, draw); },
    shop: () => {
      const n = weekDays().reduce((c, d) => c + Object.keys(MEALS).filter((m) => dayPlan(d)[m]).length, 0);
      flashNext(n ? `Built the list from ${n} meals` : 'Nothing planned yet, so the list is as it was');
      location.href = 'shopping.html';
    },
  });
  draw();
};

/* ---------- shopping ---------- */
Pages.shopping = (root) => {
  const aisles = () => {
    const items = shoppingItems(), order = [...new Set(items.map((i) => i.aisle))];
    return order.map((a) => ({ aisle: a, items: items.filter((i) => i.aisle === a) }));
  };
  const row = (i) => `<li><button class="item ${S.ticked[i.name] ? 'is-in' : ''}" data-act="tick" data-name="${esc(i.name)}" aria-pressed="${!!S.ticked[i.name]}">
    <span class="item__box">${icon('check')}</span><span class="item__name">${esc(i.name)}</span><span class="item__qty">${esc(i.qty)}${i.unit ? ' ' + esc(i.unit) : ''}</span></button></li>`;
  const draw = () => {
    const groups = aisles(), all = groups.flatMap((g) => g.items), inCart = all.filter((i) => S.ticked[i.name]);
    const tints = ['', 'cell--matcha', 'cell--mist'];
    root.innerHTML = `
      <div class="head"><div><h1>Shopping</h1><p class="muted" id="count"><b>${all.length - inCart.length}</b> left to buy, ${inCart.length} in the trolley. Tap an item to move it.</p></div>
        <form class="search" data-add><span class="sr">Add an item</span>${icon('plus')}<input class="input" name="name" placeholder="Add an item" autocomplete="off"></form></div>
      <div class="tray">
        ${groups.map((g, n) => {
          const left = g.items.filter((i) => !S.ticked[i.name]);
          return `<section class="cell aisle ${tints[n % 3]}" style="--span:${g.items.length >= 6 ? 5 : g.items.length >= 4 ? 4 : 3};--span-m:12"><h2>${esc(g.aisle)}<span>${left.length} left</span></h2>
            <ul>${left.map(row).join('') || `<li class="aisle__done">${icon('check')}All in the trolley</li>`}</ul></section>`;
        }).join('')}
        <section class="cell cell--pine" style="--span:12" aria-live="polite"><h2>In the trolley <span class="muted cap" id="n-in">${inCart.length}</span></h2>
          ${inCart.length ? `<ul class="trolley-list">${inCart.map(row).join('')}</ul>` : '<p class="muted">Tick things off and they land here. Tap one to put it back.</p>'}</section>
      </div>`;
  };
  delegate(root, {
    tick: (el) => {
      const name = el.dataset.name, y = scrollY;
      el.classList.add('is-leaving');
      setTimeout(() => { S.ticked[name] = !S.ticked[name]; persist(); draw(); scrollTo(0, y); $('#n-in')?.classList.add('pulse'); }, 170);
    },
  });
  root.addEventListener('submit', (e) => {
    if (!e.target.matches('[data-add]')) return;
    e.preventDefault();
    const name = new FormData(e.target).get('name').trim();
    if (name) act(`Added ${name} to Extras`, () => S.extras.push({ name, qty: '1', unit: '' }), draw);
    else $('input', e.target).focus();
    $('input', root)?.focus();
  });
  draw();
};

/* ---------- recipes ---------- */
Pages.recipes = (root) => {
  const st = { q: '', f: 'all', gf: true, limit: 36 };
  const FILTERS = [['all', 'All'], ['lunch', 'Lunch'], ['dinner', 'Dinner'], ['hearted', 'Hearted'], ['photo', 'With photo']];
  const match = (r) => (!st.gf || r.diet !== 'vegan') && (!st.q || r.name.toLowerCase().includes(st.q))
    && ({ all: true, lunch: r.meal !== 'dinner', dinner: r.meal !== 'lunch', hearted: !!S.favs[r.id], photo: !!r.photo }[st.f]);
  const tile = (r) => `<article class="rc ${r.photo ? 'rc--photo' : ''}">
    <a class="rc__link" href="recipe.html?id=${r.id}">${media(r)}<h3>${esc(r.name)}</h3>${dietTag(r)}</a>${credit(r)}
    <button class="iconbtn heart" data-act="heart" data-id="${r.id}" aria-pressed="${!!S.favs[r.id]}" aria-label="Heart ${esc(r.name)}">${icon('heart')}</button></article>`;
  const list = () => {
    const all = allRecipes().filter(match), shown = all.slice(0, st.limit);
    $('#list').innerHTML = shown.length
      ? `<div class="rgrid">${shown.map(tile).join('')}</div>${all.length > shown.length ? `<div class="more"><button class="btn btn--soft" data-act="more">Show 36 more (${all.length - shown.length} left)</button></div>` : ''}`
      : '<div class="tray"><div class="cell empty-note"><h2>No recipes match</h2><p class="muted">Clear the search or switch off gluten free only.</p><button class="btn" data-act="reset">Clear filters</button></div></div>';
    $('#total').textContent = `${all.length} recipes`;
  };
  root.innerHTML = `
    <div class="head"><div><h1>Recipes</h1><p class="muted"><span id="total"></span>, all vegan and garlic free. Photos are from Wikimedia Commons.</p></div>
      <div class="head__actions"><button class="btn" data-act="add">${icon('plus')}Add a recipe</button></div></div>
    <div class="row" style="margin-bottom:var(--s4)">
      <label class="search"><span class="sr">Search recipes</span>${icon('search')}<input class="input" id="q" type="search" placeholder="Search recipes" autocomplete="off"></label>
      <div class="chips" id="chips"></div></div>
    <div id="list"></div>`;
  const chips = () => { $('#chips').innerHTML = FILTERS.map(([v, l]) => `<button class="chip" data-act="filter" data-v="${v}" aria-pressed="${st.f === v}">${l}</button>`).join('') + `<button class="chip" data-act="gf" aria-pressed="${st.gf}">${icon('check', 'i--s')}Gluten free only</button>`; };
  $('#q').addEventListener('input', (e) => { st.q = e.target.value.trim().toLowerCase(); st.limit = 36; list(); });

  const addSheet = () => {
    const ov = overlay({ anchor: null, label: 'Add a recipe', html: '' });
    const step1 = (text = '') => { $('.sheet__in', ov).innerHTML = `${sheetTitle('Add a recipe')}<label class="field"><span>Paste the recipe or a link</span><textarea class="input" name="t" placeholder="Name on the first line, then ingredients and method">${esc(text)}</textarea></label><button class="btn" data-act="check">Check recipe</button>`; $('textarea', ov).focus(); };
    const RULES = [[/garlic/i, 'Contains garlic. Home is garlic free.'], [/\b(flour|wheat|pasta|bread|couscous|soy sauce)\b/i, 'May contain gluten. Look for a gluten free version.'], [/\b(milk|butter|cheese|egg|honey|yoghurt|cream)\b/i, 'Contains an animal product. Home is vegan.']];
    delegate(ov, {
      check: () => {
        const text = $('textarea', ov).value.trim(); if (!text) return $('textarea', ov).focus();
        const warns = RULES.filter(([re]) => re.test(text)).map(([, m]) => m), name = text.split('\n')[0].slice(0, 60);
        $('.sheet__in', ov).innerHTML = `${sheetTitle(name)}${warns.length ? warns.map((w) => `<div class="warn">${icon('x')}<p>${w}</p></div>`).join('') : `<div class="warn ok">${icon('check')}<p>No garlic, gluten or animal products found.</p></div>`}
          <p class="muted">${warns.length ? 'You can still save it and fix the ingredients later.' : 'Ready to save.'}</p>
          <div class="row"><button class="btn grow" data-act="save" data-name="${esc(name)}" data-lines="${text.split('\n').length - 1}">Save recipe</button><button class="btn btn--line" data-act="back">Edit text</button></div>`;
        ov._text = text;
      },
      back: () => step1(ov._text),
      save: (el) => { closeOverlay(); act(`Saved ${el.dataset.name}`, () => S.added.unshift({ id: 1000 + S.added.length, name: el.dataset.name, meal: 'dinner', diet: 'vegan_gf', ingredients: Number(el.dataset.lines), photo: null, credit: null, favourite: false }), () => { st.q = ''; $('#q').value = ''; list(); }); },
    });
    step1();
  };
  delegate(root, {
    filter: (el) => { st.f = el.dataset.v; st.limit = 36; chips(); list(); },
    gf: () => { st.gf = !st.gf; chips(); list(); },
    more: () => { st.limit += 36; list(); },
    reset: () => { Object.assign(st, { q: '', f: 'all', gf: false }); $('#q').value = ''; chips(); list(); },
    heart: (el) => { const id = el.dataset.id; S.favs[id] = !S.favs[id]; persist(); el.setAttribute('aria-pressed', !!S.favs[id]); },
    add: addSheet,
  });
  chips(); list();
};

/* ---------- one recipe ---------- */
Pages.recipe = (root) => {
  const id = Number(params().get('id')) || 97, d = (D.details && D.details[id]) || D.recipe_detail, r = id === d.id ? { ...R[id], ...d } : R[id] || allRecipes().find((x) => x.id === id);
  const full = id === d.id, portions = Object.values(S.serving).reduce((a, b) => a + b, 0);
  const steps = full ? d.method.split(/\.\s+/).map((s) => s.replace(/\.$/, '')) : [];
  const draw = () => {
    root.innerHTML = `
      <div class="head"><div><a class="muted" href="recipes.html">${icon('chevL', 'i--s')}Recipes</a></div></div>
      <div class="tray">
        <section class="cell cell--matcha" style="--span:7">${media(r, 'recipe-media')}${credit(r) || (r.photo ? '' : '<p class="credit muted">No photo yet.</p>')}</section>
        <section class="cell" style="--span:5"><h1 style="font-size:var(--t-xl)">${esc(r.name)}</h1>${dietTag(r)}<p class="muted">${r.meal === 'both' ? 'Lunch or dinner' : r.meal[0].toUpperCase() + r.meal.slice(1)}</p>
          ${full ? (r.has_garlic ? `<div class="warn">${icon('x')}<p><b>Contains garlic.</b> Home is garlic free. Leave it out and finish with the green tops of a spring onion.</p></div>` : `<div class="warn ok">${icon('check')}<p>No garlic found.</p></div>`) : ''}
          <div class="row" style="margin-top:auto"><button class="btn" data-act="plan">${icon('planner')}Add to the plan</button>
            <button class="btn btn--soft heart" data-act="heart" aria-pressed="${!!S.favs[r.id]}">${icon('heart')}<span class="hide-s">${S.favs[r.id] ? 'Hearted' : 'Heart'}</span></button></div></section>
        ${full ? `<section class="cell cell--mist" style="--span:5"><h2>Ingredients</h2><p class="muted cap">For ${portions} portions: Scott, Holly and Bonnie.</p>
          <ul class="ing">${d.ingredients.map((i) => { const g = /garlic/i.test(i.name); return `<li class="${g ? 'has-garlic' : ''}"><b style="font-weight:600">${esc(i.name)}${g ? ' <span class="muted">(leave out)</span>' : ''}</b><span class="muted">${fmtQty(i.quantity * portions)} ${esc(i.unit)}</span></li>`; }).join('')}</ul></section>
        <section class="cell" style="--span:7"><h2>Method</h2><ol class="steps">${steps.map((s) => `<li><span>${esc(s)}.</span></li>`).join('')}</ol></section>`
        : `<section class="cell empty-note" style="--span:12"><h2>No ingredients yet</h2><p class="muted">Add them to put this recipe on the shopping list.</p><button class="btn" data-act="todo">Add ingredients</button></section>`}
      </div>`;
  };
  const planSheet = () => {
    const days = Array.from({ length: 7 }, (_, i) => addDays(TODAY, i));
    const ov = overlay({ anchor: null, label: 'Add to the plan', html: `${sheetTitle('Add to the plan')}<div class="pick__list" style="max-height:none">${days.map((day) => `<div class="slotrow"><b>${dayLabel(day)}</b>${Object.keys(MEALS).map((m) => `<button class="slot slot--${m}" data-act="put" data-date="${day}" data-meal="${m}">${icon(MEALS[m].icon, 'i--s')}<span>${R[dayPlan(day)[m]] ? esc(R[dayPlan(day)[m]].name) : 'Free'}</span></button>`).join('')}</div>`).join('')}</div>` });
    delegate(ov, { put: (el) => { const { date, meal } = el.dataset; closeOverlay(); act(`${r.name} is now ${meal} on ${dayLabel(date)}`, () => setMeal(date, meal, r.id), draw); } });
  };
  delegate(root, {
    plan: planSheet,
    heart: () => { S.favs[r.id] = !S.favs[r.id]; persist(); draw(); $('.heart', root).focus(); },
    todo: () => toast('Ingredient editing is not built in this mockup.'),
  });
  draw();
};

/* ---------- away ---------- */
Pages.away = (root) => {
  const meals = (a) => (a.meals === 'both' ? 2 : 1) * (Math.round((asDate(a.to) - asDate(a.from)) / 864e5) + 1);
  const p = (name) => D.people.find((x) => x.name === name);
  const draw = () => {
    const list = [...S.away].sort((a, b) => a.from.localeCompare(b.from));
    root.innerHTML = `
      <div class="head"><div><h1>Away</h1><p class="muted">Someone fasting or travelling? They come off the meal and the shopping list.</p></div></div>
      <div class="tray">
        <section class="cell cell--matcha" style="--span:5"><h2>Mark someone away</h2>${awayForm({ people: [] })}</section>
        <section class="cell" style="--span:7"><h2>Away now and coming up</h2>
          ${list.length ? list.map((a) => `<div class="abs">${peg({ ...p(a.person), away: false }, 'peg--l')}<p class="grow"><b>${a.person}</b>${a.note ? ', ' + esc(a.note.toLowerCase()) : ''}<br><span class="muted">${a.from === a.to ? shortDate(a.from) : shortDate(a.from) + ' to ' + shortDate(a.to)}, ${mealsText(a.meals)}. Skips ${meals(a)} ${meals(a) === 1 ? 'meal' : 'meals'}.</span></p>
            <button class="iconbtn" data-act="remove" data-id="${a.id}" aria-label="Remove ${a.person}, ${shortDate(a.from)}">${icon('x')}</button></div>`).join('')
            : `<p class="muted">Nobody is away. Everyone is eating.</p>`}</section>
      </div>`;
    bindAwayForm($('form', root), draw);
  };
  delegate(root, { remove: (el) => act('Removed the absence', () => { S.away = S.away.filter((a) => a.id !== el.dataset.id); }, draw) });
  draw();
};

/* ---------- people ---------- */
Pages.people = (root) => {
  const RULES = [['Vegan', true, true], ['Gluten free', true, true], ['Garlic free', true, true], ['Prefer low FODMAP', false, false]];
  const draw = () => {
    root.innerHTML = `
      <div class="head"><div><h1>People</h1><p class="muted">Portions set how much goes on the shopping list.</p></div></div>
      <div class="tray">
        ${D.people.map((pe, n) => `<section class="cell ${['cell--matcha', '', 'cell--mist'][n]}" style="--span:4">
          <div class="row">${peg({ ...pe, away: false }, 'peg--l')}<div><h2>${pe.name}</h2><p class="muted">${pe.kind === 'child' ? 'Child' : 'Adult'}</p></div></div>
          <div class="row" style="margin-top:auto;justify-content:space-between"><span>Portions</span>
            <span class="stepper"><button class="iconbtn" data-act="dec" data-name="${pe.name}" aria-label="Fewer portions for ${pe.name}">${icon('minus')}</button><output>${fmtQty(S.serving[pe.name]) || 0}</output><button class="iconbtn" data-act="inc" data-name="${pe.name}" aria-label="More portions for ${pe.name}">${icon('plus')}</button></span></div></section>`).join('')}
        <section class="cell cell--matcha" style="--span:5"><h2>House rules</h2>
          ${RULES.map(([l, on, fixed]) => `<button class="switch" role="switch" aria-checked="${on}" ${fixed ? 'data-act="fixed"' : 'data-act="flip"'}><span>${l}</span><span class="switch__track"></span></button>`).join('')}</section>
        <section class="cell" style="--span:7"><h2>Who can sign in</h2>
          ${D.users.map((u) => `<div class="abs"><span class="peg" data-hue="${u.name.startsWith('Scott') ? 'teal' : 'rose'}">${u.name[0]}</span><p class="grow"><b>${esc(u.name)}</b><br><span class="muted">${esc(u.email)}</span></p><span class="muted">${u.role}, seen ${u.last.toLowerCase()}</span></div>`).join('')}</section>
      </div>`;
  };
  const step = (el, by) => { const n = el.dataset.name; S.serving[n] = Math.min(2, Math.max(0.25, S.serving[n] + by)); persist(); draw(); $(`[data-act="${by > 0 ? 'inc' : 'dec'}"][data-name="${n}"]`, root).focus(); };
  delegate(root, {
    inc: (el) => step(el, 0.25), dec: (el) => step(el, -0.25),
    fixed: () => toast('The household is always vegan, gluten free and garlic free.'),
    flip: (el) => el.setAttribute('aria-checked', el.getAttribute('aria-checked') !== 'true'),
  });
  draw();
};

/* ---------- login ---------- */
Pages.login = (root) => {
  root.innerHTML = `<div class="login"><div class="tray">
    <section class="cell cell--pine" style="--span:7;min-height:340px;justify-content:space-between">
      <a class="brand" href="today.html"><span class="mark" aria-hidden="true"><i></i><i></i><i></i></span>Home</a>
      <div><h1 style="font-size:var(--t-xl)">Lunch and dinner for three.</h1><p class="muted" style="margin-top:var(--s2)">Vegan, gluten free and garlic free.</p></div>
      <div class="pegs">${pegsRow(D.people.map((p) => ({ ...p, away: false })), 'peg--l')}</div></section>
    <form class="cell cell--matcha" style="--span:5;justify-content:center" onsubmit="location.href='today.html';return false">
      <h2>Sign in</h2>
      <label class="field"><span>Email</span><input class="input" type="email" value="scott@pixelated.io" autocomplete="username"></label>
      <label class="field"><span>Password</span><input class="input" type="password" value="password" autocomplete="current-password"></label>
      <button class="btn" type="submit">Sign in</button></form></div>
    <p class="foot cap muted" style="text-align:center"><a href="/index.html">All options</a></p></div>`;
};
