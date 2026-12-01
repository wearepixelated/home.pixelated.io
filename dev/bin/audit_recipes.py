#!/usr/bin/env python3
"""
Audit the recipes against the ingredient flags ( dev/SQL/data/ingredient_flags.json ) and the default fixes ( ingredient_fixes.json ).
Read only: it prints a report and changes nothing. Run it after changing either file, or the recipes.

  python3 dev/bin/audit_recipes.py            the summary
  python3 dev/bin/audit_recipes.py --full     also every ( recipe, flagged ingredient ) pair

A preset is what a person's button on the People page would select. For each preset a recipe is
  clean      no ingredient the preset selects
  fixable    has some, and each one has a swap or a skip for that diet ( the planner would say "fine with a swap" )
  blocked    has at least one with no fix: it does not suit
"""
import collections
import glob
import json
import os
import re
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
DATA = os.path.join(ROOT, 'dev/SQL/data')

# preset -> ( the fix flag it uses, a test on an ingredient's flags )
PRESETS = {
    'gluten free': ('gluten', lambda f: f['gluten'] == 1),
    'no garlic': ('garlic', lambda f: f['allium'] == 'garlic'),
    'no alliums': ('allium', lambda f: f['allium'] != 'none'),
    'low FODMAP, high': ('fodmap', lambda f: f['fodmap'] == 'high'),
    'low FODMAP, high + moderate': ('fodmap', lambda f: f['fodmap'] in ('high', 'moderate')),
}

# amounts that can be compared: grams, millilitres and spoons ( teaspoons ); anything else ( tin, each, bunch ) can not, and then the level flag decides
BASE = {'g': ('mass', 1), 'kg': ('mass', 1000), 'ml': ('volume', 1), 'l': ('volume', 1000), 'tsp': ('spoon', 1), 'tbsp': ('spoon', 3)}


WEIGHTS = json.load(open(os.path.join(DATA, 'ingredient_weights.json')))


def within_limit(item, flag, name=''):
    """Is this recipe line within the ingredient's low FODMAP limit ( per adult portion ). A tin, an each or a spoon is turned into grams with the ingredient's own weight for it."""
    limit = flag.get('fodmap_limit')
    if limit is None:
        return False
    a, b = BASE.get(item['unit']), BASE.get(flag.get('fodmap_unit', ''))
    if a and b and a[0] == b[0]:
        return item['qty'] * a[1] <= limit * b[1]
    grams = WEIGHTS.get(name, {}).get(item['unit'])
    return bool(grams and b and b[0] == 'mass' and item['qty'] * grams <= limit * b[1])


def hits(recipe, flags, flag_name, selects):
    """The ingredient names in a recipe that a preset selects, after the dose rule"""
    out = []
    for i in recipe['ingredients']:
        f = flags.get(i['name'])
        if f and selects(f) and not (flag_name == 'fodmap' and within_limit(i, f, i['name'])):
            out.append(i['name'])
    return out


def main():
    full = '--full' in sys.argv
    recipes = [r for path in sorted(glob.glob(os.path.join(DATA, 'recipes_*.json'))) for r in json.load(open(path))]
    flags = json.load(open(os.path.join(DATA, 'ingredient_flags.json')))
    fixes = collections.defaultdict(dict)
    for row in json.load(open(os.path.join(DATA, 'ingredient_fixes.json'))):
        fixes[row['ingredient']][row['flag']] = row

    names = {i['name'] for r in recipes for i in r['ingredients']}
    print(f'{len(recipes)} recipes, {len(names)} ingredients, {len(flags)} classified, {sum(1 for f in flags.values() if f["check"])} marked "check"')
    missing = sorted(names - set(flags))
    print(f'unclassified ingredients: {len(missing)}' + (' -> ' + ', '.join(missing) if missing else ''))

    # a swap that does not cure what it is for is a bug in the fixes file
    for ingredient, by_flag in sorted(fixes.items()):
        for flag, row in by_flag.items():
            target = row.get('swap')
            if target and target in flags:
                t = flags[target]
                bad = (flag == 'gluten' and t['gluten']) or (flag == 'fodmap' and t['fodmap'] != 'low' and t.get('fodmap_limit') is None) or (flag == 'garlic' and t['allium'] == 'garlic') or (flag == 'allium' and t['allium'] != 'none')
                if bad:
                    print(f'  ! fix {ingredient} / {flag}: the swap {target} has the same problem')

    for preset, (flag, selects) in PRESETS.items():
        counts = collections.Counter()
        blockers = collections.Counter()
        fixables = collections.Counter()
        for r in recipes:
            hit = hits(r, flags, flag, selects)
            if not hit:
                counts['clean'] += 1
                continue
            stuck = [n for n in hit if flag not in fixes.get(n, {})]
            counts['blocked' if stuck else 'fixable'] += 1
            blockers.update(stuck)
            fixables.update(n for n in hit if n not in stuck)
            if full:
                print(f'    [{preset}] {r["name"]}: ' + ', '.join(n + (' (fix)' if n not in stuck else ' (BLOCKS)') for n in hit))
        print(f'\n{preset}: clean {counts["clean"]}, fixable {counts["fixable"]}, blocked {counts["blocked"]}')
        print('   blocked by:', ', '.join(f'{n} ({c})' for n, c in blockers.most_common(12)) or 'nothing')
        print('   fixable via:', ', '.join(f'{n} ({c})' for n, c in fixables.most_common(8)) or 'nothing')

    # the tier label is what is written on a recipe today; the ingredients say what is really in it
    print('\nTier label against ingredients:')
    for tier, preset in (('vegan_gf', 'gluten free'), ('vegan_gf_fodmap', 'gluten free'), ('vegan_gf_fodmap', 'low FODMAP, high')):
        flag, selects = PRESETS[preset]
        odd = [(r['name'], hits(r, flags, flag, selects)) for r in recipes if r['diet'] == tier]
        odd = [(n, h) for n, h in odd if h]
        print(f'  written "{tier}" but has {preset} ingredients: {len(odd)}')
        for n, h in odd[:6]:
            print(f'      {n}: {", ".join(h)}')

    # a dish named after the ingredient is probably one that cannot do without it ( the "can not skip" line )
    print('\nProbably essential ( the dish is named after a fixable ingredient ):')
    essential = []
    for r in recipes:
        title = re.sub(r',\s*(gluten free|low FODMAP)$', '', r['name']).lower()
        for i in r['ingredients']:
            n = i['name']
            if n in fixes and any(row['kind'] == 'skip' for row in fixes[n].values()) and len(n) > 3 and n.lower().split(' (')[0] in title:
                essential.append((r['name'], n))
    for name, n in essential:
        print(f'  {name}: {n}')
    print(f'  ({len(essential)} lines)')


main()
