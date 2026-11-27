# Home ( home.pixelated.io ) : project rules

Loaded every session. The global rules in `~/.claude/CLAUDE.md` still apply; these add to them for this project.
What the app is, how to run it and how it works: `README.md`. How it looks: `.claude/skills/home-design/SKILL.md`. How it moves: `.claude/skills/home-flow/SKILL.md`.

## Build everything SOLID and DRY, from the first draft

Not a clean-up pass later. A quick version that cuts a corner here gets the corner **named in the same message that delivers it**, with what the proper version is.
Before writing code: grep for an existing one. Before copying a block: extract it. Two copies of anything is a defect; three is a bug waiting.

### DRY: one source of truth

Every fact lives in one place. Where a copy is genuinely unavoidable ( a SQL enum, a PHP constant, a CSS class for the same list ), name **every** copy in a comment at each one, so a change finds them all.

| Fact | The one source | Other copies ( keep in step, each says so ) |
|---|---|---|
| Meal slots | `MealPlan::SLOTS` | `meal_plan.slot` and `absences.slot` ENUMs in `setup_db.sql`, `.meal` colours in SCSS |
| Diet tiers, their order, their labels | `Recipe::DIETS`, `Recipe::DIET_RANK`, `Recipe::FILTERS` | `recipes.diet` ENUM, `.pill.diet-*` in SCSS, the filters in the planner and the recipe list |
| Person hues | `Person::HUES` | `people.hue` ENUM, `[data-hue]` in SCSS. The layout and views read the PHP constant, never a literal list |
| Units, synonyms, rounding | `Units` | the unit dropdown reads `Units::CHOICES` |
| Shop aisles | `Ingredient::AISLES` | the shopping and ingredients pages read it |
| Colours, spacing, radii, type sizes | the tokens at the top of `dev/assets/scss/comp/_base.scss` | nowhere: no hex, no loose px in a partial or a view |
| Icons, badges, dish pictures | `core/Ui.php` | nowhere: a view calls `Ui::icon()`, `Ui::badge()`, `Ui::dish()` |
| Who is in the family / which rows a user may touch | `Family::id()` and the scoping helper ( below ) | nowhere |

Repeated **markup** becomes a partial in `views/shared/` or a `Ui` method. Repeated **controller steps** become a `HomeController` helper ( `owned()`, `ownedOrNew()`, `missing()`, `go()`, `guard()` ). Every POST form gets its token from `Ui::csrf()`. Repeated **SQL scoping** becomes the shared scoped query ( see "Known debt" ).
Repeated **CSS** becomes a token, a mixin or one rule with a list of selectors.

### SOLID, as it applies here

- **S, one reason to change.** A model is the data access for one table. A controller reads input, calls a model or service, and redirects or renders: no SQL, no image handling, no business rules. A view is presentation only: no queries. `comp/models/planning/*` is pure logic ( no database, no globals ). `PersonPhoto` is images and nothing else. If describing a class needs "and", split it.
- **O, extend by adding.** The look is Kitchen display in a dark and a light colour scheme; a colour scheme is a block of tokens in `_base.scss`, not edits to the components. A new diet tier is one entry in `Recipe::DIETS` / `DIET_RANK` and the enum. A new unit is a line in `Units`. A new route is a line in `routes.php`. If adding a feature means editing five unrelated files, the seam is in the wrong place.
- **L, a subclass honours its parent's contract.** Models extend `DbModel` and keep its method signatures. Do not define a static method that shadows an inherited instance method ( `Recipe::search()` clashed with `DbModel::search()` and was a fatal error; it is `Recipe::find()` ). Do not use a reserved SQL word for a column or alias ( `portion`, `lines` ).
- **I, small interfaces.** Pure logic takes plain arrays, not whole models ( `Eating::at(array $people, array $absences, ...)` ). A view receives only the variables it draws. No class reaches into another's internals or into a global when a parameter would do.
- **D, depend on what it needs, not on how it is made.** Random numbers and the clock are passed in ( `Roller` takes a `$rand` callable ), so logic is testable without luck. Controllers call model methods, never build SQL. Anything that varies per environment comes from `.env`.

## Rules that follow

1. **Controllers stay thin.** If a method is over ~25 lines or has an `if` ladder of business rules, the logic belongs in a model or a `planning/` class. Parsing a form into a model belongs on the model ( `Recipe::fromForm()` style ), not in the controller.
2. **Every query that touches family data is scoped to the family**, through the one shared mechanism, never by hand-writing `family_id = :family_id` again.
3. **Models return data, views format it.** A model does not return HTML. A view does not run a query or decide a rule.
4. **No logic in SQL strings you could have in the model**, no SQL in controllers or views.
5. **Name the copy.** If you must repeat a fact ( enum / constant / CSS ), put a comment at each copy: `// also: setup_db.sql recipes.diet, _base.scss .pill.diet-*`.
6. **Prefer deleting to adding.** Remove dead code and unused CSS when you touch the area. Do not leave a second way of doing the same thing.
7. **A new class gets one job and one name for it.** Keep files small and findable ( `comp/cont/`, `comp/models/`, `comp/models/planning/`, `comp/core/`, `comp/views/<area>/` ).
8. **Schema and code move together.** The moment `dev/SQL/setup_db.sql` changes, apply it ( `dev/bin/bring-up-dev.sh root` on the dev DB, and the throwaway copy ) in the *same step*, before any code that reads the new column or table is written or run. Running code ahead of the schema has shown the owner "Column not found" five times. A fresh-database check ( `sed s/home_pixelated_io/x/ setup_db.sql | mariadb` ) must also pass, so the file builds a new database as well as upgrading one.
9. **Check before done.** Lint ( `php -l` ), build ( `yarn build` ), load the page and look at the **content** ( this app returns HTTP 200 even on an error page, so a status code proves nothing ), and for schema changes run `dev/bin/bring-up-dev.sh root` ( a code change that adds a column fails with "Column not found" until you do ).

## Known debt ( fix as you touch it, in this order )

1. **Family scoping is repeated by hand** ~24 times across 7 models ( `WHERE ... AND family_id = :family_id` and the matching `bindValue` ). Fix: one shared scoped-query mechanism on the base model ( a trait or `FamilyModel`: `findOwned($id)`, `ownedList()`, `whereFamily()` ). All models then use it.
2. **`PeopleController::save` and `RecipesController::save`** do input parsing, validation, persistence and file handling together. Split: form to model on the model, files in their own class ( `PersonPhoto` already is ).
3. **Legacy framework code** copied from the Islington project that Home does not use ( `Dates`, parts of `Controller`, `Form`/`Field` helpers, `NotFoundException` ) : delete what is unused rather than carry it.

When you fix one, delete its line from this list.
