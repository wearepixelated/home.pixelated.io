#!/usr/bin/env python3
"""Build dev/SQL/seed_recipes.sql from dev/SQL/data/recipes_*.json.

  python3 dev/bin/build_recipe_seed.py

Cleans the wording, makes names Sentence case, and writes a re-runnable seed: ingredients are INSERT IGNOREd
( one row per name per family ), a recipe is only added if its name is not there already, and its ingredient
lines are only added for a recipe this run made. The aisle and staple flag of an ingredient are the most common
ones the recipes gave it.
"""
import collections, glob, json, os, re, sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DATA = os.path.join(ROOT, 'dev/SQL/data')
OUT = os.path.join(ROOT, 'dev/SQL/seed_recipes.sql')
FAMILY = 1

# words that keep their capital in the middle of a name
PROPER = {'Jamaican', 'Thai', 'Greek', 'Indian', 'Mexican', 'Italian', 'Moroccan', 'Japanese', 'Chinese', 'Vietnamese', 'Ethiopian', 'Korean',
          'Turkish', 'Lebanese', 'Spanish', 'French', 'British', 'Caribbean', 'Szechuan', 'Sichuan', 'Mapo', 'Pad', 'Caesar', 'Buddha', 'Cajun',
          'Tuscan', 'Persian', 'Nigerian', 'Ghanaian', 'Senegalese', 'Malaysian', 'Indonesian', 'Sri', 'Lankan', 'Irish', 'Scottish', 'Welsh',
          'Waldorf', 'Provencal', 'Provençal', 'Cuban', 'Peruvian', 'Brazilian', 'Georgian', 'Tex-Mex', 'Hawaiian', 'Singapore', 'Bengali',
          'Punjabi', 'Goan', 'Kerala', 'Madras', 'Bombay', 'Mediterranean', 'Asian', 'American', 'Dutch', 'Swedish', 'Middle', 'Eastern',
          'African', 'West', 'Latin', 'Katsu', 'Tikka', 'Teriyaki', 'Shepherd', 'Yorkshire', 'Sunday', 'Christmas', 'Easter'}
# ... but these are plain words in English
PLAIN = {'Tikka', 'Teriyaki', 'Shepherd', 'Yorkshire', 'Sunday', 'Christmas', 'Easter', 'Katsu', 'Middle', 'Eastern'}

VARIANT_SUFFIX = {'vegan_gf': ', gluten free', 'vegan_gf_fodmap': ', low FODMAP'}

# fixes for wording the generator got wrong: ( regex, replacement ), applied to names and methods
FIXES = [
    (r'rocket-style salad leaves', 'rocket'), (r'lettuce-style salad leaves', 'salad leaves'), (r'plantain-style sweet potato wedges', 'sweet potato wedges'),
    (r'tamarind-style maple syrup', 'maple syrup'), (r'yoghurt-free filling', 'filling'),
    (r'Hummus, falafel-style veg and pitta-free plate', 'Hummus and roast veg plate'),
    (r'Edamame egg-free fried rice', 'Edamame fried rice'), (r'\bpitta-free\b', ''),
]


def clean(text):
    for pattern, new in FIXES:
        text = re.sub(pattern, new, text, flags=re.I if pattern.islower() else 0)
    return re.sub(r'\s{2,}', ' ', text).strip()


def sentence_case(name):
    words = clean(name).split(' ')
    out = []
    for i, word in enumerate(words):
        core = word.strip(',.')
        if core.lower() == 'fodmap':
            out.append(word.lower().replace('fodmap', 'FODMAP'))
        elif i == 0:
            out.append(word[:1].upper() + word[1:].lower())
        elif core.title() in PROPER and core.title() not in PLAIN:
            out.append(word.title() if '-' not in word else '-'.join(w.title() if w.title() in PROPER else w.lower() for w in word.split('-')))
        else:
            out.append(word.lower())
    return ' '.join(out)


def q(value):
    return "'" + str(value).replace('\\', '\\\\').replace("'", "''") + "'"


def main():
    files = {path: json.load(open(path)) for path in sorted(glob.glob(os.path.join(DATA, 'recipes_*.json')))}
    recipes = [r for group in files.values() for r in group]
    if not recipes:
        sys.exit('no recipes in ' + DATA)

    # other names for an ingredient ( dev/SQL/data/ingredient_aliases.json: canonical name -> its aliases ): the data files hold only the canonical one
    aliases = json.load(open(os.path.join(DATA, 'ingredient_aliases.json')))
    canon = {alias.lower(): name for name, others in aliases.items() for alias in others}

    seen = set()
    for r in recipes:
        r['name'] = sentence_case(r['name'])
        r['method'] = clean(r['method'])
        # the same dish in a stricter tier is a different recipe: label it ( vegan comes first in the files, so it keeps the plain name )
        if r['name'].lower() in seen:
            r['name'] += VARIANT_SUFFIX.get(r['diet'], '')
        if r['name'].lower() in seen:
            sys.exit('duplicate name after cleaning: ' + r['name'])
        seen.add(r['name'].lower())
        for ing in r['ingredients']:
            ing['name'] = clean(ing['name'])
            ing['name'] = ing['name'][:1].upper() + ing['name'][1:]
            ing['name'] = canon.get(ing['name'].lower(), ing['name'])
        # two lines that are now the same ingredient become one ( the same unit adds up ); a recipe can only list an ingredient once
        merged = {}
        for ing in r['ingredients']:
            key = ing['name'].lower()
            if key not in merged:
                merged[key] = ing
            elif merged[key]['unit'] == ing['unit']:
                merged[key]['qty'] = round(merged[key]['qty'] + ing['qty'], 3)
            else:
                print(f'  ! {r["name"]}: {ing["name"]} is listed twice with different units, the second is dropped')
        r['ingredients'] = list(merged.values())

    # the data files hold the cleaned wording, so a re-run changes nothing
    for path, group in files.items():
        json.dump(group, open(path, 'w'), indent=1, ensure_ascii=False)
        open(path, 'a').write('\n')

    aisle = collections.defaultdict(collections.Counter)
    staple = collections.defaultdict(collections.Counter)
    for r in recipes:
        for ing in r['ingredients']:
            aisle[ing['name']][ing['aisle']] += 1
            staple[ing['name']][ing['staple']] += 1

    lines = ['-- Recipes: vegan, vegan gluten free, and vegan gluten free low FODMAP ( no garlic, no onion ). GENERATED by',
             '-- dev/bin/build_recipe_seed.py from dev/SQL/data/recipes_*.json, do not edit by hand. Safe to re-run:',
             '-- a recipe whose name is already there is skipped, and so are its ingredient lines.',
             '-- Needs the recipe_images, ingredient_aliases and ingredient_fixes tables and the recipes.diet, image, prep_minutes, cook_minutes, tip and variant_of columns ( setup_db.sql Part 4 ). Needs a signed in family 1, which setup_db.sql makes.',
             '', 'USE home_pixelated_io;', '']

    lines.append('-- Ingredients')
    for name in sorted(aisle):
        a = aisle[name].most_common(1)[0][0]
        s = int(staple[name].most_common(1)[0][0])
        lines.append(f'INSERT IGNORE INTO ingredients (family_id, name, aisle, staple) VALUES ({FAMILY}, {q(name)}, {q(a)}, {s});')

    lines += ['', '-- Recipes and their lines']
    for r in recipes:
        # animal and source are only in the book imports ( dev/bin/extract_recipe_book.py ), the others are vegan with no source
        lines.append(f'INSERT INTO recipes (family_id, name, meal, diet, animal, source, method)')
        lines.append(f'SELECT {FAMILY}, {q(r["name"])}, {q(r["meal"])}, {q(r["diet"])}, {q(r.get("animal", "vegan"))}, {q(r["source"]) if r.get("source") else "NULL"}, {q(r["method"])} FROM DUAL')
        lines.append(f'WHERE NOT EXISTS (SELECT 1 FROM recipes WHERE family_id = {FAMILY} AND name = {q(r["name"])});')
        # the method is the one thing that is always brought up to date ( steps, times, tip ), even for a recipe that already exists
        lines.append(f'UPDATE recipes SET method = {q(r["method"])}, prep_minutes = {r.get("prep") if r.get("prep") is not None else "NULL"}, cook_minutes = {r.get("cook") if r.get("cook") is not None else "NULL"}, tip = {q(r["tip"]) if r.get("tip") else "NULL"} WHERE family_id = {FAMILY} AND name = {q(r["name"])};')
        # only when the recipe was just made: it has no lines yet
        for ing in r['ingredients']:
            lines.append('INSERT IGNORE INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit)')
            lines.append(f'SELECT recipes.id, ingredients.id, {ing["qty"]}, {q(ing["unit"])} FROM recipes, ingredients')
            lines.append(f'WHERE recipes.family_id = {FAMILY} AND recipes.name = {q(r["name"])} AND ingredients.family_id = {FAMILY} AND ingredients.name = {q(ing["name"])};')
        lines.append('')

    # what one tin, each or spoon of an ingredient weighs ( ingredient_weights.json ), so an amount in tins can be compared with a limit in grams. Estimates; this file is the authority.
    weights = json.load(open(os.path.join(DATA, 'ingredient_weights.json')))
    lines += ['-- What a tin, an each or a spoon of an ingredient weighs, in grams ( typical supermarket sizes, estimates )']
    for name, by_unit in weights.items():
        for unit, grams in by_unit.items():
            lines.append(f'INSERT INTO ingredient_weights (ingredient_id, unit, grams) SELECT id, {q(unit)}, {grams} FROM ingredients WHERE family_id = {FAMILY} AND name = {q(name)} ON DUPLICATE KEY UPDATE grams = VALUES(grams);')
    lines.append('')

    # a line the recipe cannot do without ( the dish is named after it ): never skipped or swapped. Only ever set here, so a change made in the app stays.
    must = [(r['name'], ing['name']) for r in recipes for ing in r['ingredients'] if ing.get('essential')]
    lines += ['-- Lines a recipe cannot do without ( recipe_ingredients.essential )']
    for recipe_name, ingredient_name in must:
        lines.append(f'UPDATE recipe_ingredients ri JOIN recipes r ON r.id = ri.recipe_id JOIN ingredients i ON i.id = ri.ingredient_id SET ri.essential = 1 '
                     f'WHERE r.family_id = {FAMILY} AND r.name = {q(recipe_name)} AND i.name = {q(ingredient_name)};')
    lines.append('')

    # an ingredient stored under one of its other names becomes the canonical one: its recipe lines, avoids and shopping items move across, then it goes.
    # A recipe that already has the canonical line keeps it. Safe to re-run ( once merged there is nothing left to move ). Also: ingredient_aliases in setup_db.sql.
    lines += ['-- Other names for an ingredient: merge what is stored under them, and remember them ( Ingredient::findOrCreate reads ingredient_aliases )']
    for name, others in aliases.items():
        for alias in others:
            a, c = q(alias), q(name)
            on = f'a.family_id = {FAMILY} AND a.name = {a} AND c.family_id = a.family_id AND c.name = {c}'
            lines += [
                f'-- {alias} -> {name}',
                f'UPDATE ingredients SET name = {c} WHERE family_id = {FAMILY} AND name = {a} AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM ingredients WHERE family_id = {FAMILY} AND name = {c}) existing);',
                f'UPDATE IGNORE recipe_ingredients ri JOIN ingredients a ON a.id = ri.ingredient_id JOIN ingredients c ON TRUE SET ri.ingredient_id = c.id WHERE {on};',
                f'UPDATE IGNORE person_avoids pa JOIN ingredients a ON a.id = pa.ingredient_id JOIN ingredients c ON TRUE SET pa.ingredient_id = c.id WHERE {on};',
                f'UPDATE shopping_items si JOIN ingredients a ON a.id = si.ingredient_id JOIN ingredients c ON TRUE SET si.ingredient_id = c.id WHERE {on};',
                f'DELETE ri FROM recipe_ingredients ri JOIN ingredients a ON a.id = ri.ingredient_id WHERE a.family_id = {FAMILY} AND a.name = {a};',
                f'DELETE FROM ingredients WHERE family_id = {FAMILY} AND name = {a};',
                f'INSERT IGNORE INTO ingredient_aliases (family_id, alias, ingredient_id) SELECT family_id, {q(alias.lower())}, id FROM ingredients WHERE family_id = {FAMILY} AND name = {c};',
            ]
    lines.append('')

    # the diet facts of each ingredient ( ingredient_flags.json ) and how each can be fixed ( ingredient_fixes.json ). A flag set a person has marked checked is never
    # overwritten, and a fix is only added, never replaced, so what was edited in the app stays. Also: ingredients and ingredient_fixes in setup_db.sql.
    flags = json.load(open(os.path.join(DATA, 'ingredient_flags.json')))
    fix_rows = json.load(open(os.path.join(DATA, 'ingredient_fixes.json')))
    # a UK pantry that no recipe uses yet ( "extra": true in ingredient_flags.json ): created here so the diet buttons cover it and a recipe that uses one later starts flagged
    extras = {name: f for name, f in flags.items() if name not in aisle and f.get('aisle')}
    lines += ['-- UK pantry ingredients no recipe uses yet ( so the diet buttons cover them, and a new recipe that uses one starts flagged )']
    for name, f in extras.items():
        lines.append(f'INSERT IGNORE INTO ingredients (family_id, name, aisle, staple) VALUES ({FAMILY}, {q(name)}, {q(f["aisle"])}, 0);')
    lines += ['', '-- Diet facts per ingredient: gluten, FODMAP level and limit, allium kind ( draft or unsure until someone checks it; checked ones are left alone )']
    for name, f in flags.items():
        limit = 'NULL' if f.get('fodmap_limit') is None else f['fodmap_limit']
        lines.append(f'UPDATE ingredients SET gluten = {int(f["gluten"])}, fodmap = {q(f["fodmap"])}, fodmap_limit = {limit}, fodmap_unit = {q(f.get("fodmap_unit", ""))}, allium = {q(f["allium"])}, '
                     f'flag_status = {q(f.get("status") or ("unsure" if f["check"] else "draft"))}, flag_note = {q(f["note"]) if f["note"] else "NULL"} '
                     f'WHERE family_id = {FAMILY} AND name = {q(name)} AND flag_status <> \'checked\';')
    lines += ['', '-- How an ingredient can be swapped or left out for a diet ( added only, never replaced )']
    for row in fix_rows:
        swap = f'(SELECT s.id FROM ingredients s WHERE s.family_id = {FAMILY} AND s.name = {q(row["swap"])})' if row['swap'] else 'NULL'
        lines.append(f'INSERT IGNORE INTO ingredient_fixes (family_id, ingredient_id, flag, kind, swap_ingredient_id, ratio, swap_unit, note) '
                     f'SELECT {FAMILY}, i.id, {q(row["flag"])}, {q(row["kind"])}, {swap}, {row["ratio"]}, {q(row["unit"]) if row["unit"] else "NULL"}, {q(row["note"]) if row["note"] else "NULL"} '
                     f'FROM ingredients i WHERE i.family_id = {FAMILY} AND i.name = {q(row["ingredient"])};')
    lines.append('')

    # one dish made in more than one way: a recipe with "version_of" ( the plain recipe's name ) points at it. Also: recipes.variant_of in setup_db.sql, Recipe::versions().
    versions = [r for r in recipes if r.get('version_of')]
    lines += ['-- Versions of one dish ( gluten free, low FODMAP ): each is a full recipe that points at the plain one', *[
        f'UPDATE recipes v JOIN recipes b ON b.family_id = v.family_id AND b.name = {q(r["version_of"])} SET v.variant_of = b.id WHERE v.family_id = {FAMILY} AND v.name = {q(r["name"])};'
        for r in versions], '']

    # photos found by fetch_recipe_images.py ( name -> a list of file, credit, source ), if it has been run
    images_path = os.path.join(DATA, 'images.json')
    photos = 0
    if os.path.exists(images_path):
        lines += ['-- Photos ( Wikimedia Commons and Openverse: CC0 / public domain / CC BY / CC BY-SA, the credit is shown with each ).',
                  '-- Added to the end of a recipe\'s photos, and a file a recipe already has is skipped, so this is safe to re-run.',
                  '-- A photo taken off a recipe in the app WILL come back if this is run again: run it to set up a database, not to refresh one.']
        for name, entries in json.load(open(images_path)).items():
            for info in ([] if not entries else entries if isinstance(entries, list) else [entries]):
                photos += 1
                lines.append('INSERT INTO recipe_images (family_id, recipe_id, file, credit, source, position)')
                lines.append(f'SELECT {FAMILY}, recipes.id, {q(info["file"])}, {q(info["credit"])}, {q(info["source"])}, 1 + (SELECT COUNT(*) FROM recipe_images ri WHERE ri.recipe_id = recipes.id)')
                lines.append(f'FROM recipes WHERE recipes.family_id = {FAMILY} AND recipes.name = {q(name)}')
                lines.append(f'AND NOT EXISTS (SELECT 1 FROM recipe_images ri WHERE ri.recipe_id = recipes.id AND ri.file = {q(info["file"])});')
        # the main photo is copied onto the recipe. Also: RecipeImage::syncCover(), the same rule for one recipe.
        lines += ['UPDATE recipes LEFT JOIN recipe_images ON recipe_images.id = (SELECT id FROM recipe_images WHERE recipe_id = recipes.id ORDER BY position ASC, id ASC LIMIT 1)',
                  f'SET recipes.image = recipe_images.file, recipes.image_credit = recipe_images.credit, recipes.image_source = recipe_images.source WHERE recipes.family_id = {FAMILY};', '']

    # the flags are derived from what is now in the database: one rule, in dev/SQL/refresh_flags.sql
    lines += ['-- Derived flags ( dev/SQL/refresh_flags.sql )', open(os.path.join(ROOT, 'dev/SQL/refresh_flags.sql')).read()]
    open(OUT, 'w').write('\n'.join(lines) + '\n')
    by = collections.Counter(r['diet'] for r in recipes)
    print(f'{len(recipes)} recipes {dict(by)}, {len(aisle)} ingredients, {len(versions)} versions, {len(flags)} ingredient flags ( {len(extras)} not in a recipe ), {len(fix_rows)} fixes, {len(must)} essential lines, {sum(len(v) for v in weights.values())} unit weights, {photos} photos -> {os.path.relpath(OUT, ROOT)}')


main()
