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


def flags(recipe):
    """gluten_free, garlic_free, low_fodmap. Also: Recipe::flagsFor() in PHP, the same rule."""
    garlic = any('garlic' in i['name'].lower() and 'infused' not in i['name'].lower() for i in recipe['ingredients'])
    return int(recipe['diet'] in ('vegan_gf', 'vegan_gf_fodmap')), int(not garlic), int(recipe['diet'] == 'vegan_gf_fodmap')


def q(value):
    return "'" + str(value).replace('\\', '\\\\').replace("'", "''") + "'"


def main():
    files = {path: json.load(open(path)) for path in sorted(glob.glob(os.path.join(DATA, 'recipes_*.json')))}
    recipes = [r for group in files.values() for r in group]
    if not recipes:
        sys.exit('no recipes in ' + DATA)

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
             '-- Needs the recipes.diet, image, prep_minutes, cook_minutes and tip columns ( setup_db.sql Part 4 ). Needs a signed in family 1, which setup_db.sql makes.',
             '', 'USE home_pixelated_io;', '']

    lines.append('-- Ingredients')
    for name in sorted(aisle):
        a = aisle[name].most_common(1)[0][0]
        s = int(staple[name].most_common(1)[0][0])
        lines.append(f'INSERT IGNORE INTO ingredients (family_id, name, aisle, staple) VALUES ({FAMILY}, {q(name)}, {q(a)}, {s});')

    lines += ['', '-- Recipes and their lines']
    for r in recipes:
        gf, nog, fod = flags(r)
        lines.append(f'INSERT INTO recipes (family_id, name, meal, diet, gluten_free, garlic_free, low_fodmap, method)')
        lines.append(f'SELECT {FAMILY}, {q(r["name"])}, {q(r["meal"])}, {q(r["diet"])}, {gf}, {nog}, {fod}, {q(r["method"])} FROM DUAL')
        lines.append(f'WHERE NOT EXISTS (SELECT 1 FROM recipes WHERE family_id = {FAMILY} AND name = {q(r["name"])});')
        # the method is the one thing that is always brought up to date ( steps, times, tip ), even for a recipe that already exists
        lines.append(f'UPDATE recipes SET gluten_free = {gf}, garlic_free = {nog}, low_fodmap = {fod}, method = {q(r["method"])}, prep_minutes = {r.get("prep") if r.get("prep") is not None else "NULL"}, cook_minutes = {r.get("cook") if r.get("cook") is not None else "NULL"}, tip = {q(r["tip"]) if r.get("tip") else "NULL"} WHERE family_id = {FAMILY} AND name = {q(r["name"])};')
        # only when the recipe was just made: it has no lines yet
        for ing in r['ingredients']:
            lines.append('INSERT IGNORE INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit)')
            lines.append(f'SELECT recipes.id, ingredients.id, {ing["qty"]}, {q(ing["unit"])} FROM recipes, ingredients')
            lines.append(f'WHERE recipes.family_id = {FAMILY} AND recipes.name = {q(r["name"])} AND ingredients.family_id = {FAMILY} AND ingredients.name = {q(ing["name"])};')
        lines.append('')

    # photos found by fetch_recipe_images.py ( name -> file, credit, source ), if it has been run
    images_path = os.path.join(DATA, 'images.json')
    photos = 0
    if os.path.exists(images_path):
        # only photos someone has looked at ( images_approved.json ): the fetcher is strict but a wrong photo is worse than none
        approved_path = os.path.join(DATA, 'images_approved.json')
        approved = set(json.load(open(approved_path))) if os.path.exists(approved_path) else set()
        lines += ['-- Photos ( Wikimedia Commons, CC0 / public domain / CC BY / CC BY-SA, the credit is shown with each ). Reviewed by eye only.']
        for name, info in json.load(open(images_path)).items():
            if info and name in approved:
                photos += 1
                lines.append(f'UPDATE recipes SET image = {q(info["file"])}, image_credit = {q(info["credit"])}, image_source = {q(info["source"])} WHERE family_id = {FAMILY} AND name = {q(name)};')
        lines.append('')

    open(OUT, 'w').write('\n'.join(lines) + '\n')
    by = collections.Counter(r['diet'] for r in recipes)
    print(f'{len(recipes)} recipes {dict(by)}, {len(aisle)} ingredients, {photos} photos -> {os.path.relpath(OUT, ROOT)}')


main()
