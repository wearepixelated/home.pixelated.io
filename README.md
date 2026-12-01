# Home

A family meal planner for **home.io.pixelated.io**. A household of people ( two adults and a child ) with recipes,
a two-meals-a-day plan that can be rolled, and a shopping list built from the plan and scaled by who is actually eating.

Plain PHP ( a small framework in `comp/`, namespace `homeadmin\` ), plain SCSS, almost no JavaScript, no front end framework, no CDN.
It started as a copy of the `admin.islington.works` framework with the Crouch End Studios code, teams and groups removed.

## Contents

1. [What it does](#what-it-does)
2. [First time setup](#first-time-setup)
3. [Building the CSS and JS ( `yarn watch` )](#building-the-css-and-js)
4. [Users and sign in](#users-and-sign-in)
5. [How the planner works](#how-the-planner-works)
6. [Recipes, diets and photos](#recipes-diets-and-photos)
7. [Design](#design)
8. [Hosting and deploy](#hosting-and-deploy)
9. [Engineering rules](#engineering-rules)
10. [File map](#file-map)
11. [Things that have bitten us](#things-that-have-bitten-us)
12. [Known gaps](#known-gaps)

## What it does

| Page | URL | Who | What |
|---|---|---|---|
| Today | `/` | everyone | today's and tomorrow's lunch and dinner, who is eating each, who is away |
| Planner | `/planner` | everyone | a week at a time, two meals a day. Roll, set, change, lock, re-roll, clear |
| Recipes | `/recipes` `/recipe` | everyone | search, filter by diet or favourites, heart a favourite, edit ingredients |
| Shopping | `/shopping` | everyone | build from the plan for a date range, add extras, tick off, clear |
| Away | `/absences` | everyone | a person not eating for a while ( a fast, a trip ): date range and which meals |
| Ingredients | `/ingredients` | everyone | each ingredient's shop aisle, and whether it is a **staple** ( always in, never listed ) |
| People | `/people` | admin | the family, its repeat gap, and the people who eat ( colour, adult or child, serving size ) |
| Users | `/users` | admin | the logins: name, email, role, on or off, password |
| Profile | `/profile` | everyone | change your own password |

Two roles only: **admin** ( everything, including People and Users ) and **user** ( everything else ).
A *person* is someone who eats; a *user* is someone who signs in. They are separate: the child has no login. The last active admin can never be demoted, switched off or deleted.

## First time setup

You need PHP 8.2+ with PDO MySQL, MariaDB, nginx with PHP-FPM, Node 20+ and yarn.

```bash
# 1. PHP dependencies. comp/vendor is not in git. Copy it from a sibling project or run:
composer install --no-dev --optimize-autoloader
composer dump-autoload --optimize --no-dev     # again whenever you add a class

# 2. Settings
cp .env.example .env                            # then see step 3, it fills in the DB part

# 3. The database, its limited app user, and .env
dev/bin/bring-up-dev.sh root                    # asks for your DB admin password, shows nothing secret

# 4. Recipes ( 200 ) and their photos
python3 dev/bin/build_recipe_seed.py            # only if the data files changed
mariadb -u <app user> -p home_pixelated_io < dev/SQL/seed_recipes.sql   # or use the admin login

# 5. Scott's password ( the seed has none )
php dev/set_password.php scott@pixelated.io     # prints an UPDATE, you run it

# 6. CSS and JS
yarn && yarn build
```

**After pulling or changing code, run `dev/bin/bring-up-dev.sh root` again.** It is safe to re-run: the schema file only creates what is missing
and adds new columns ( `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, Part 4 of `dev/SQL/setup_db.sql` ), and it rotates the app user's password and rewrites `.env`.
Skipping it is how you get `SQLSTATE[42S22] Column not found`.

`public/index.php` shows a holding page ( HTTP 503, `comp/holding.php` ) until `.env` has `DB_USER` and `DB_DSN`, so a half set up copy is never exposed.

### `.env`

| Key | Meaning |
|---|---|
| `ENV` | `DEV`, `TEST` or `LIVE`. Changes error reporting and which favicon set loads ( `public/assets/media/favicons/dev` has a blue dot, `test` an amber one ) |
| `DB_DSN` `DB_USER` `DB_PASSWORD` | the database. The user should only have `SELECT, INSERT, UPDATE, DELETE` on `home_pixelated_io` |
| `SESSION_COOKIE_DOM` | blank on dev, the live domain on the server |
| `SESSION_EN_ROLLING` | `1` = rolling cookie, which is `Secure` + `SameSite=None`, so serve over HTTPS |
| `SESSION_TIMEOUT` | seconds, default 86400 |

`.env` is git ignored. Never commit it. The live copy is `dev/deploy/env/env-live-home`, also git ignored.

## Building the CSS and JS

No gulp. Two small packages ( `sass` and `terser` ) and a six line Node script, all driven by `package.json` scripts:

| Command | What it does |
|---|---|
| `yarn` | install the two packages ( once ) |
| `yarn build` | build CSS then JS, once |
| `yarn build:css` | `dev/assets/scss/main.scss` to `public/assets/css/main.css` ( minified ) |
| `yarn build:js` | `dev/assets/scripts/*.script.js` to `public/assets/scripts/site.min.js` ( files joined in name order, then minified ) |
| **`yarn watch`** | **rebuilds the CSS and the JS every time you save a source file. Leave it running in one terminal while you work** |
| `yarn watch:css` | just the CSS watcher ( `sass --watch` ) |
| `yarn watch:js` | just the JS watcher ( Node's own `--watch-path`, no extra package ) |

`yarn watch` simply starts `watch:css` and `watch:js` together ( `yarn watch:css & yarn watch:js` ). I tested it: saving a `.scss` file rebuilt `main.css`, and saving a `.script.js` file rebuilt `site.min.js`, both within a few seconds.

- Stop it with **Ctrl-C** in that terminal. Both watchers share the terminal, so both stop. If you ever start it in the background or kill only the parent, a watcher can be left running: `pkill -f 'node --watch-path'` ( and `pkill -f 'sass --silence'` for the other ).
- The watcher needs the whole tree to compile. A missing `@import` shows as `Error: Can't find stylesheet to import`: every partial named in `main.scss` must exist in `dev/assets/scss/comp/`.
- `main.scss` uses `@import`, which Dart Sass has deprecated. It still works, and the scripts pass `--silence-deprecation=import,if-function,global-builtin` to keep the output readable. Moving to `@use` is a later, mechanical job.
- Terser has no watch mode of its own, which is why `yarn watch:js` goes through `dev/bin/build-js.mjs` and Node restarts it when a script changes.
- After a build, hard refresh. `Tools::asset()` adds the file's modified time to the URL, so a normal reload picks a new build up too.

Source layout:

```
dev/assets/scss/main.scss          imports, in order: fonts tokens base shell ui forms home responsive
dev/assets/scss/comp/_tokens.scss  colours ( light and dark ), the spacing scale, radii
dev/assets/scripts/97_home.script.js   auto-submit selects, close the More menu on an outside click
dev/assets/scripts/98_layout.script.js theme button, dialogs, tabs ( from the framework )
dev/assets/scripts/99_main.script.js   flash messages, live search, toggles ( from the framework )
```

Fonts are self hosted in `public/assets/fonts/`: **Gabarito** ( headings ), **Figtree** ( text ), and two small Roboto files for the "Powered by PIXEL/\TED" credit. All SIL OFL or Apache 2.0, latin subset only.

## Users and sign in

- Seeded by `dev/SQL/setup_db.sql`: Scott ( `scott@pixelated.io` ) and Holly ( `holly@hollyp.co.uk` ), both admin. Scott's seeded password is `!`, which can never match, so set it with `php dev/set_password.php scott@pixelated.io` and run the `UPDATE` it prints.
- Holly's row holds a bcrypt hash only. **Change it from her Profile page.** The file is committed, so treat that hash as known.
- Sign in is `POST /login`. A switched off or deleted user is signed out on their next request.
- **Form input is read raw from `$_POST`, not through `Request::getBody()`**, because `getBody()` HTML-encodes `& < > ' "` and would silently change a password. Output is escaped with `Tools::e()`.
- Every POST except `/login` carries a CSRF token ( `Controller::csrfField()` / `checkCsrf()` ).

## How the planner works

**Serving size.** Each person has a *serving*: a share of one adult ( adult `1.00`, child `0.50` ). Recipe quantities are stored **for one adult**.
A meal's factor is the sum of the servings of the people eating it. Dropping an adult for a fast takes `1.0` off, so the shopping list shrinks by exactly that.

**Away.** An absence is a person, a date range ( inclusive ) and `lunch`, `dinner` or `both`. `Eating::at()` removes anyone whose absence covers that date and meal.

**The roll** ( `Roller`, `Plan::roll()` ). It fills empty, unlocked slots in a range:

- only recipes that suit the slot ( a lunch recipe never lands at dinner; "lunch or dinner" goes in either );
- the same recipe is kept at least **repeat gap** days apart ( default 7, set on People ) counting meals already planned either side of the range. If there are too few recipes it relaxes the gap rather than leave holes;
- a **favourite** is about three times as likely to be picked, but the gap still wins, so a favourite never comes round two days running;
- a **locked** meal is never touched. A meal you choose yourself is locked automatically;
- the roll can be limited to a diet: *gluten free or stricter*, *gluten free no garlic*, *low FODMAP only*;
- "fill the empty meals" keeps what is there, "deal everything again" clears the unlocked meals first;
- one roll covers at most 4 weeks ( `Plan::MAX_DAYS` is 31 ).

**Shopping** ( `Shopping::build()`, `Plan::buildShopping()` ). For a date range it takes every planned meal, multiplies each ingredient by that meal's factor, and adds them up:

- `g` and `kg` merge ( kept as grams ), `ml` and `l` merge ( millilitres ). Any other unit ( each, tin, bunch ... ) only adds to itself, so "cucumber 1.25" and "cucumber 400 g" stay two lines;
- **staples** are left off, and a meal nobody is eating adds nothing;
- the list **rounds up what you buy whole** ( 3.75 avocados is 4, 1.25 tins is 2 ). The stored amount stays exact, only the display rounds ( `Units::display()` );
- rebuilding replaces the lines that came from the plan but **keeps a tick** on a line that comes back the same, so rebuilding half way round the shop loses nothing. Your own extras are never touched;
- the list shows what is left to buy first, then what is in the trolley.

The maths ( `comp/models/planning/Units`, `Eating`, `Roller`, `Shopping` ) is pure PHP with no database, so it is easy to test on its own.

## Recipes, diets and photos

200 recipes are seeded from `dev/SQL/data/recipes_*.json` by `dev/bin/build_recipe_seed.py`:

| Tier ( `diet` ) | Count | Meaning |
|---|---|---|
| `vegan` | 67 | no animal products. Gluten, garlic and onion allowed |
| `vegan_gf` | 67 | vegan and gluten free ( tamari, gluten-free pasta and bread, and so on ) |
| `vegan_gf_fodmap` | 66 | vegan, gluten free, low FODMAP, **no garlic and no onion** ( garlic-infused oil and spring-onion greens are used for flavour ) |

Each tier also meets the ones before it, so a diet filter means "this or stricter". The *gluten free, no garlic* filter is gluten free or stricter **and** no ingredient with garlic in its name.
A recipe that has garlic shows a swap note on its page: garlic-infused olive oil, about 1 teaspoon a clove.

**How accurate is it?** The recipes were written by an AI and checked by a strict ingredient-word validator ( no meat, dairy, egg, wheat, soy sauce, garlic, onion, and the usual high FODMAP foods in the right tiers ). It is a good starting point, **not dietitian checked**. In particular, stock cubes often contain onion or garlic, so read the label. Fresh herbs sit under *Fruit & veg*.

- The builder cleans wording, writes names in sentence case, and when the same dish exists in two tiers labels the stricter one ", gluten free" or ", low FODMAP". The recipe's name is stored with that label; **the app hides it** ( `Recipe::title()` ) because the diet chip already says it.
- The seed is **re-runnable**: a recipe whose name already exists is skipped.
- Ingredient aisle and staple flag come from the most common value the recipes gave them. Staples: salt, black pepper, olive oil, vegetable oil, water.

**One dish, several versions.** A gluten free or low FODMAP way to make a dish is a full recipe of its own ( its own ingredients, so scaling and the shopping list need nothing special ) whose `variant_of` points at the plain recipe. One level only. The recipes list shows one card per dish with "Also gluten free" chips ( `Recipe::dishes()`; with a filter on, the plainest version that matches stands for the dish ), a recipe page shows "Made as" links between the versions ( `Recipe::versions()` ), and the edit form has "A version of". Deleting the plain recipe leaves the others standing alone. The planner and the roll are unchanged: they still pick by diet tier. In the seed data a recipe says `"version_of": "<plain recipe's name>"`.

**Ingredient names.** Each ingredient is one row, and the other names it goes by are in `ingredient_aliases` ( lower case alias, ingredient ). `Ingredient::findOrCreate()` looks at the name, then the aliases, and only then makes a new ingredient, so a recipe typed or imported as "Fresh ginger" uses "Ginger". The mapping lives in `dev/SQL/data/ingredient_aliases.json` ( canonical name to its aliases ); `build_recipe_seed.py` renames the recipe data to the canonical names and writes SQL that merges anything already stored under an alias ( recipe lines, avoided ingredients and shopping items move across ) and records the alias. Keep a name apart when the word matters: "Spring onion ( green tops )" is the low FODMAP part, "Dried fenugreek leaves" are not the fresh ones.

**Photos.** A recipe has up to 12, in the `recipe_images` table; position 1 is the main photo and is also copied onto the recipe ( `image`, `image_credit`, `image_source` ) so the lists need no join. `dev/bin/fetch_recipe_images.py` finds up to 3 per recipe from **Wikimedia Commons** and **Openverse** ( `--more`, `--source openverse` to add more; it is resumable and backs off when Wikimedia says 429 ). Only CC0, public domain, CC BY and CC BY-SA files are used, a file name must match the dish and must not name meat, fish, egg or dairy, and the credit is **shown under the photo**, which those licences require. Fetched files are 900px wide JPEGs in `public/assets/media/recipes/` ( committed ). In the app, the recipe's edit page ( `#photos` ) can upload a picture or paste an https link ( the credit is required for a link ), make a photo main, move it earlier or later, and remove it. Uploads are decoded and re-saved as WebP in `public/assets/media/images/recipes/` ( git ignored, kept by the deploy ); the link fetch refuses private addresses and redirects ( `SafeDownload` ).
Photos are not reviewed by the fetch, so look at them and remove the wrong ones in the app. Re-run `build_recipe_seed.py` after a fetch, then load `seed_recipes.sql` ( it adds each fetched photo that is not already on the recipe, so one you removed in the app comes back ).

Recipes from cookbooks you own ( Meera Sodha, Kaushy Patel ) are **not** included. Their text is copyrighted. Add your own favourites on the Recipes page.

## Design

The look is **the fridge door**: cool enamel, a framed whiteboard for the planner, paper lists held up with magnets, and a round colour magnet for each person ( Holly rose, Scott teal, Bonnie sun ).
The full rules, including the spacing scale and what not to do, are in **`.claude/skills/home-design/SKILL.md`**. Read it before changing a view or a stylesheet. The short version:

- every gap is one of `--s1` to `--s7`; the page column sets the rhythm once; sheets are grids with a gap;
- no handwriting font, no cream-and-serif look, no single brand accent;
- Gabarito for headings, Figtree for text; sentence case; plain verbs;
- check it in a browser, light and dark.

## Hosting and deploy

**nginx.** `dev/nginx/home.io.pixelated.io.conf` is the vhost ( copied to `/etc/nginx/sites-available/` and symlinked into `sites-enabled/` ). It serves `public/`, sends everything else to `public/index.php`, and passes `.php` to PHP-FPM. It reuses the `*.io.pixelated.io` mkcert wildcard certificate, which already covers `home.io.pixelated.io`. After editing: `sudo nginx -t && sudo systemctl reload nginx`. Reloading nginx is **not** how you bring the site up: that is `.env`.

**Deploy.** `dev/deploy/deploy-local-live-home.sh` is a `dialog` menu over `rsync`: a dry run first, then the real run only if you type `yes`. It deploys the site ( minus `dev/`, `.env`, `node_modules`, `storage/`, uploaded images, see `dev/deploy/excludelist` ) and, separately, the live env file.
**Set `REMOTE` at the top before first use**: it refuses to run while it is the placeholder, and refuses if `comp/vendor` or the built CSS and JS are missing.

## Engineering rules

Everything here is built **SOLID and DRY from the first draft**, not tidied later. The rules, with this project's own examples and the list of known debt, are in **`CLAUDE.md`** ( loaded automatically in every Claude Code session ). In short:

- **One source of truth** for every fact ( slots, diets, hues, units, aisles, colours, spacing ). Where a copy is unavoidable ( a SQL enum, a PHP constant, a CSS class ), each copy names the others in a comment.
- **One job per class.** Controllers read input and call models; models are one table's data access; `comp/models/planning/*` is pure logic with no database; views only present; `Ui` draws the repeated pieces.
- **Extend by adding** ( a colour scheme is a token block, a diet is one entry, a unit is one line ), subclasses keep their parent's contract, small interfaces ( plain arrays into pure logic ), and the clock and randomness are passed in so logic is testable.
- **Check the content, not the status.** The app answers HTTP 200 even on an error page.

## File map

```
public/index.php              front controller ( holding page until .env is filled in )
comp/core/                    the framework: Application, Router, Request, Session, Model, DbModel, Controller, middlewares
comp/routes/routes.php        every route
comp/cont/                    controllers. HomeController is the base ( family scope, raw input, CSRF, flash and redirect )
comp/models/                  User Family Person Absence Recipe Ingredient MealPlan ShoppingItem SideBar
comp/models/planning/         Units Eating Roller Shopping ( pure ), Plan ( ties them to the database )
comp/views/                   pages, layouts, shared partials ( pagehead, eaters )
dev/SQL/setup_db.sql          schema, upgrades ( Part 4 ) and seed. Safe to re-run
dev/SQL/seed_recipes.sql      GENERATED by dev/bin/build_recipe_seed.py, do not edit by hand
dev/SQL/data/                 recipes_*.json ( the source ) and images.json ( found photos )
dev/bin/                      bring-up-dev.sh, build_recipe_seed.py, fetch_recipe_images.py, build-js.mjs
dev/set_password.php          prints an UPDATE to set a user's password ( never touches a database )
dev/deploy/                   deploy script, excludelist, env files
dev/nginx/                    the vhost
.claude/skills/home-design/   the design skill
```

## Things that have bitten us

- **Reserved words.** `portion` and `lines` are reserved in current MariaDB. The serving column is `serving`; the ingredient count is `ingredient_count`. Check a new column or alias against the keyword list.
- **A model method that shadows a framework one.** `DbModel::search()` is non-static; a static `Recipe::search()` is a fatal error. It is `Recipe::find()`.
- **`array + array` keeps the left side.** `Plan::view()` returns an `absences` key, so adding a different `absences` on the right was silently dropped. The dashboard's list is `away`.
- **`backdrop-filter` traps `position: fixed`.** A fixed child of an element with `backdrop-filter` is fixed to that element, not the screen. The phone tab bar broke on it ( `_responsive.scss` removes the blur on phones ).
- **Hidden inputs are siblings.** "Margin between siblings" spacing pushed the first heading down in every form because of the CSRF input. Panels are `display: grid; gap` instead.
- **Spacing rules that match too much.** A rule for "things stacked in an aside" also matched an aside that was itself a card, so every gap inside it doubled; a negative margin on the breadcrumb replaced the page gap and pulled it over the title. See the spacing section of the design skill.
- **Schema and code out of step** gives `Column not found`. Run `dev/bin/bring-up-dev.sh root`.

## Known gaps

- **Sign in has no rate limiting or login CSRF** ( inherited from the framework ). Add it before the site is reachable from outside.
- **One dish, several versions** is built ( `recipes.variant_of`, see above ). Still open: the roll does not know two versions are the same dish, so it can put both in one week, and the planner's "change this meal" picker lists every version as its own row.
- **Child meals** ( decided, not built ). A person can use **plates**: a plate is a set meal made of **parts** ( fish fingers, beetroot slices, cheese, blueberries ). Decisions ( Scott, 2026-12-02 ):
  - *Part*: an ingredient with an amount and a role ( main, side, veg, fruit, afters ). Dessert is an "afters" part, so there is no third slot.
  - *Set meal*: a named, saved list of parts. Favourite combinations are marked and the roll prefers them.
  - *The child line*: under the family meal in each slot, on Today and the planner. A person set to use plates gets a plate by default; the **roll picks it**, and it can be overridden by hand.
  - *Overrides*: edit a plate for one day ( swap blueberries for banana ) without changing the saved set; or switch the slot to **the family meal**, allowed only on a recipe marked **children can share**.
  - *Not child-only*: any person can use plates ( a per-person setting, no adult or child rule ).
  - *Diet and shopping*: the avoid list is checked against the plate's parts and a shared meal alike; shopping adds both, scaled by the person's serving.
  - *In the planner*: a slot shows the family recipe and, beside it, the plate, so both can be seen and opened from the planner, with a way to flip a slot between **plate and family meal** ( the override above ) and see what each person gets. To be designed with the home-design and home-flow skills when the child line is built ( Phase 2 ).
  - *Starter plates* ( in the dev DB, made in the app, not in the seed ): Fish finger plate, Pizza night, Beans and chips, Cheese and crackers, all for children. The four new items they needed ( Fish fingers, Oven chips, Pizza, Crackers ) are in `ingredient_flags.json` as `extra` with their flags, all "needs checking".
  - *Status*: **Phase 1 done** ( schema, `Plate` model, `/plates` list and `/plate/edit` form, "Given plates" on a person, "Most times a plate is served in a week" on the family ). Not yet: the roll, the child line in the planner and Today, the recipe "children can share" flag, shopping.
  - *Parts are shop-bought items, not just raw ingredients* ( Scott's question, 2026-12-02: pizza, baked beans and chips ). Proposed, to confirm: keep one table. `ingredients` already holds bought products ( Bread, Baked beans, Ready-made tomato sauce, Hummus ), so a part such as Fish fingers, Oven chips or Pizza is added there with its gluten, FODMAP and allium flags, an aisle ( Frozen, Chilled, Tins & dry ) and a unit ( 1 pizza, 150 g chips ). That way the diet checks, the avoid list and the shopping list work on plates with no second system. A second "items" table would copy all of that. The cost: the ingredient lists get longer and mix raw and ready-made, so give the ready-made ones their own group in the selector ( `IngredientGroups` ) and flag them honestly ( composite foods are `unsure` until checked ). Still open: **the plate has no eating level** ( fish fingers are fish, so not for a vegan; recipes carry `animal`, plates do not yet ), so Phase 2 must derive or set it, or Bonnie's pescatarian plate could be given to a vegan.
  - *Build order*: parts, set meals and the person setting; the child line with the plate / family toggle; the recipe's "children can share" flag; shopping totals; starter parts and plates written with Scott.
- **Ingredients are standardised** ( done ): names that are the same thing ( "Fresh ginger", "Root ginger", "Ginger" ) resolve to one through `ingredient_aliases`. Still to do: an in-app way to merge two ingredients.
- **Review whether FODMAP ( and gluten ) should be a property of the recipe at all.** Today `low_fodmap` and `gluten_free` are *statements about a recipe*, copied from the tier its author chose ( `refresh_flags.sql` ); only `garlic_free` and `allium_free` are worked out from the ingredients. Nothing checks that a "low FODMAP" recipe really is. With standard ingredients it can be the other way round, the way garlic already is:
  - *Ingredients carry the facts*: each ingredient has its gluten, allium and FODMAP status ( FODMAP as high, moderate or low, since it depends on serving size and form ). A recipe's flags are **derived** from its ingredients, never typed.
  - *A person picks a diet and keeps exceptions*: "low FODMAP" means avoid the ingredients flagged FODMAP, **except** the ones that person can have ( a `person_allows` list, the mirror of `person_avoids` ). Example: someone who is mainly low FODMAP but can eat some red onion. A recipe suits a person when none of its ingredients is flagged for their diet, or each flagged one is in their allowed list. Possible later refinement: an allowed ingredient with a limit on the amount.
  - *Where the data comes from*: there is no open FODMAP database ( Monash's terms forbid extracting theirs ), so it would be our own curated table from the published research, marked as guidance and not medical advice, and edited in the Ingredients page.
  - *What it replaces or changes*: the recipe `diet` tier, and probably the separate gluten free and low FODMAP *versions* of a dish ( a version still exists when the method differs, but not just to carry a flag ); the diet chips on recipes and the planner's "Doesn't suit" line would come from the ingredient check, and could name the ingredient that is the problem.
  - *Status*: **P0, P1a, P2 and P3 done.** The data is in `dev/SQL/data/ingredient_flags.json` ( gluten, FODMAP level and **limit**, allium kind; drafted from general guidance and **unverified**, 135 marked "needs checking" ) and `ingredient_fixes.json` ( 100 default swaps and skips ), loaded by `build_recipe_seed.py` and edited on **Ingredients > Diet facts** ( `/ingredients/diet` ). `python3 dev/bin/audit_recipes.py` is a read-only report per diet ( clean, fixable, blocked ).
  - *Research and the UK pantry*: `ingredient_flags.json` also holds **164 common UK pantry ingredients no recipe uses yet** ( `"extra": true`: shallots, apples, honey, Marmite, Worcestershire sauce, gravy granules, garlic and onion powder, granary bread, crumpets, mozzarella ... ), created by the seed so the diet buttons cover them and a new recipe starts flagged. The 48 most used ingredients were looked up on the web ( `flag_status`: **sourced** = a researched limit with its sources in `flag_note`; **unsure** = what the search found is in the note and the flags are unchanged because the sources conflict; **checked** = a person confirmed it, never overwritten ). **None of it was read from the Monash app** ( no public API, and its terms forbid extracting the data ): every figure is from secondary sites that quote Monash, several disagree ( frozen peas 15 g or 33 g ) and "the level above the limit" is often inferred. Treat every FODMAP figure as guidance, settle the ones that matter in the Monash app, then mark them Checked on `/ingredients/diet`.
  - *A third-party Monash-derived sheet was used for 39 more ingredients* ( decided by Scott, against advice ). A spreadsheet that says its data is "taken from the Monash University Low FODMAP APP" ( v2.4, an old snapshot ) was used **only for ingredients we already have**, matched by hand, one value each: red = high with no safe amount, yellow = moderate up to the stated grams, green = low. The spreadsheet itself and its tables are **not** in the repo and must never be added ( Monash's terms forbid extracting their database, and it carries no licence ); only our own per-ingredient value and a note saying where it came from are stored. It never overrode a researched ( sourced ) value, and it was not allowed to make an ingredient *looser* ( two foods it called free use, celeriac and cottage cheese, were held back ). Because it is old, treat these as the weakest of the sourced values and settle the ones that matter in the current app.
  - *A person's diet is their avoid list.* The People page has diet buttons ( gluten free, no garlic, no alliums, low FODMAP, and the moderate ones ). A button puts every ingredient it covers into `person_avoids` with its own **reason** ( `person_avoids.reasons`, `DietPresets` ), shows "selected of total", and pressing it again clears only its own reason. Take any ingredient off the list and the person can have all of it ( Holly and red onion ). FODMAP is dose based: each ingredient has a limit ( `fodmap_limit`, per serving ) and a person can type their own amount ( "Amounts Holly can have" ), compared with a recipe's amount when the units can be compared ( g, ml, spoons; a tin against grams takes the cautious side ). Gluten, garlic, alliums and hand-picked ones count at any amount.
  - *Block or swap.* A recipe line that breaks a reason is **blocking** unless every reason it breaks has a fix in `ingredient_fixes` ( a swap or leaving it out ), nothing was hand-picked and the line is not marked `essential`: then the planner card says "Swap or leave out: garlic" in amber instead of red, and the roll still uses it. One rule, in `Diet` ( PHP for cards, SQL for the roll and the lists; checked to agree for every person and recipe ). The old diet switches were migrated into avoid rows by `dev/SQL/migrate_diets.sql` ( run it once after the seed; the columns `people.need_*` are now 0 and unused ). The week's "This week also" chips and the recipe filters still use the recipe flags.
  - *The recipe page is adapted for who is eating* ( P3 ): `RecipeAdapter` ( pure, in `comp/models/planning/` ) turns the lines into what is cooked for the people eating that meal: a swap names what it replaces and scales the amount ( garlic -> garlic-infused oil ), a skip is struck through, a line nothing can cure is red; the banner names only the people something had to change for, and only the applied fix's note is shown. The method text is not rewritten. Each recipe line has **Can swap or skip / Must keep** in the edit form ( `recipe_ingredients.essential`; set for the 10 dishes named after an ingredient, in the data files as `"essential": true` ). The shopping list still buys the original ingredients.
  - *Next*: **P1b** derive the recipe flags from the ingredients ( instead of the tier ), then **P4** cleanup ( drop `people.need_*`, decide the fate of `recipes.diet` and the separate gluten free / low FODMAP versions ). Not built: the "N new FODMAP ingredients since" prompt, and a grams-per-unit conversion so a tin of chickpeas can be compared with a limit in grams.
  - *Decide first*: is the extra upkeep ( flagging 280-odd ingredients, per-person exceptions ) worth it, or is the tier label enough? That is the review.
- **A page for each person** ( first version built; the visual polish and phone layout still to do ). `/people` is a short list of summary cards; `/person?id=&tab=profile|diet|away` is a person's own page: a large header and chip-style tabs, each tab its own address. **Diet** has the diet buttons and the **ingredient selector** ( `DietPicker`, `IngredientGroups`, the partial `shared/ingredient.picker.view.php`, `97_home.script.js` ): every ingredient a diet cares about, in groups, each with Avoid / Some ( up to an amount, FODMAP only ) / OK. A tap changes the row at once and is sent in the background ( `X-Enhance`, answered 204 ), with an **Undo that restores the exact row** ( its reasons and its own amount ); without JavaScript the same buttons are plain form posts. Search, the state filter and the per-group Avoid all / All OK work without a reload. **Every ingredient is listed, flagged or not** ( a person may avoid one for an allergy or a dislike, whatever its FODMAP ): `IngredientGroups` puts each in a real group ( alliums, wheat and gluten, beans and pulses, dairy and plant milks, nuts and seeds, fruit, vegetables, grains and bread, herbs spices and oils, sauces and sweeteners ), so peanuts are under Nuts and seeds. The page is about 450 rows, so it is heavy ( a lazy per-group load is the fix if it is slow ). **Away** lists that person's absences and marks them away ( the same `/absence` actions, sent back to the tab ); Away is still its own top-level page too. Not built yet: the Meals tab ( child recipes ), a grams-per-unit conversion, the "N new FODMAP ingredients since" prompt. Mockups of this design were in `public/mockups/` ( temporary ).
  - Known: the selector's Undo and Avoid all send one request per ingredient for a group, which is fine for a group but not for hundreds; and "Some" is only offered for an ingredient with a FODMAP level, because an amount only matters for FODMAP.
- **A help section** ( asked for, not built ). Every part of the app explained in plain language, with pictures where they help. Direction: a `/help` page in the main navigation, one section per area ( Today, Planner and the roll, Recipes and photos, Shopping, Away, People and diets, the ingredient selector, Ingredients and diet facts ), each short, task-first ( "Mark someone away", "Make a recipe gluten free", "Say red onion is fine" ) and written to the app's writing rules ( plain verbs, sentence case, what to do next ), plus a small "?" link on each page that jumps to its section. The pictures are screenshots, so they go stale: make them from a small **demo family** ( not the real names and photos, which are private ) with a repeatable script ( browser automation, dark and light ), keep them in `public/assets/help/`, and name the page each belongs to so a UI change finds them. Build it after the person page and the diet work settle, or the screenshots are redone. Needs: the section list agreed with Scott, and how much he wants in pictures versus words.
- **Breakfast** is not a slot. The planner is two meals a day ( lunch, dinner ). A third slot touches the planner, absences, the roll and the shopping maths, and needs breakfast recipes.
- The **phone layout** ( bottom tab bar, stacked planner ) is built but has not been checked on a real phone since the last changes.
- A recipe has no source field for cookbook recipes ( `source` is free text ).
- Tests: none are committed. The planning maths is pure and easy to cover.
