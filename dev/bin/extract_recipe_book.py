#!/usr/bin/env python3
"""Extract the recipes of an EPUB cookbook ( Prashad at Home ) into dev/SQL/data/recipes_4_prashad.json.

  python3 -I dev/bin/extract_recipe_book.py path/to/book.epub

Same JSON shape as the other dev/SQL/data/recipes_*.json files, plus `animal` and `source`. Quantities are for ONE adult
portion ( the book's quantity divided by what it serves ). Then run dev/bin/build_recipe_seed.py to make the SQL.

Only meals are taken: chapters 3 to 6 whole, and from the last two chapters the dishes in MAINS ( the rest is snacks, sweets,
breads, pickles and drinks, which the planner must not put on a plate as dinner ).
"""
import collections, glob, html, json, os, re, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DATA = os.path.join(ROOT, 'dev/SQL/data')
OUT = os.path.join(DATA, 'recipes_4_prashad.json')
SOURCE = 'Prashad at Home, Kaushy Patel'

# chapter file -> meal slot ( MealPlan::SLOTS + both ). None = only the dishes in MAINS
CHAPTERS = {'text00008.html': 'dinner', 'text00009.html': 'dinner', 'text00010.html': 'both', 'text00011.html': 'dinner',
            'text00012.html': None, 'text00013.html': None}
# the Gujarati titles of the dishes taken from the two "extras" chapters
MAINS = {'undhiyu', 'vegetable kofta', 'dhal bhati & churma', 'hyderabadi biryani', 'tuvar dhal kichdi', 'dhal', 'sambar',
         'tameta pilau', 'tuvar pilau'}

UNITS = {'g': 'g', 'gm': 'g', 'kg': 'kg', 'ml': 'ml', 'ltr': 'l', 'litre': 'l', 'l': 'l', 'tsp': 'tsp', 'tbsp': 'tbsp', 'handful': 'handful',
         'handfuls': 'handful', 'pinch': 'pinch', 'pinches': 'pinch', 'sprig': 'sprig', 'sprigs': 'sprig', 'bunch': 'bunch', 'tin': 'tin',
         'tins': 'tin', 'clove': 'clove', 'cloves': 'clove', 'slice': 'slice', 'slices': 'slice', 'stick': 'stick', 'sticks': 'stick',
         'cm': 'cm', 'bunches': 'bunch', 'sheet': 'sheet', 'sheets': 'sheet', 'jar': 'jar', 'jars': 'jar', 'nest': 'nest', 'nests': 'nest', 'packet': 'packet', 'packets': 'packet', 'cup': 'cup', 'cups': 'cup', 'piece': 'piece', 'pieces': 'piece', 'leaf': 'leaf', 'leaves': 'leaf'}
FRACTIONS = {'½': .5, '¼': .25, '¾': .75, '⅓': 1 / 3, '⅔': 2 / 3, '⅛': .125}
SIZE_WORDS = r'(?:vine|large|medium|small|big|ripe|heaped|level|generous|good|tiny|thick|thin|young|firm)'
DAIRY = re.compile(r'\b(butter|ghee|milk|yoghurt|yogurt|paneer|cheese|cream|honey|egg|buttermilk|curd|mozzarella|cheddar)\b', re.I)

# aisle by a word in the name, first match wins ( an ingredient already in the other data files keeps the aisle it has there )
AISLE_WORDS = [
    ('Frozen', r'^frozen\b'),
    ('Fruit & veg', r'^fresh\b'),
    ('Spices & oils', r'\b(oil|ghee|salt|chilli powder|powder|turmeric|cumin|coriander|garam masala|masala|asafetida|mustard seed|fenugreek|carom|ajmo|'
                      r'cardamom|cinnamon|clove|fennel|nigella|paprika|saffron|citric acid|vinegar|tamarind|sesame seed|bay leaf|curry leaf|star anise|poppy|'
                      r'sugar|jaggery|syrup|essence|extract|food colouring|sauce|paste|ketchup|bicarbonate|baking powder|eno|fruit salt|spice|rosemary|sage|'
                      r'seasoning|thyme|chilli flake|dried red chill(?:i|ies)|(?:black|white|ground) pepper|peppercorn)(?:s|es)?\b|^pepper$'),
    ('Tins & dry', r'\b(dhal|dal|lentil|chickpea|gram|moong|mung|urad|tuvar|toor|chana|nut|cashew|peanut|almond|pistachio|walnut|raisin|sultana|tinned|'
                   r'dried|soya|agar|chutney|pickle|desiccated|sesame|cornflour)(?:s|es)?\b'),
    ('Fruit & veg', r'\b(aubergine|potato|tomato|onion|garlic|ginger|chilli|pepper|carrot|cabbage|cauliflower|spinach|pea|bean|marrow|gourd|okra|courgette|'
                    r'cucumber|lemon|lime|coriander|mint|methi|leek|broccoli|asparagus|sweetcorn|corn|mushroom|apple|banana|mango|coconut|pomegranate|lettuce|'
                    r'salad|beetroot|radish|turnip|squash|pumpkin|plantain|yam|parsley|dill|celery|capsicum|sprout|herb|grape|orange|pineapple|papaya|avocado|'
                    r'brinjal|cress|drumstick|ratalu|tindora|parval|karela|turai|melon|vegetable|veg)(?:s|es)?\b'),
    ('Chilled', r'\b(yoghurt|yogurt|milk|cream|paneer|cheese|butter|curd|egg|tofu|margarine|buttermilk|cheddar|mozzarella|pastry)(?:s|es)?\b'),
    ('Bakery', r'\b(bread|bun|roll|pitta|pita|tortilla|wrap|naan|chapatti|toast|loaf|bap|puri|roti|rotli|poppadom)(?:s|es)?\b'),
    ('Grains & pasta', r'\b(rice|noodle|pasta|semolina|flour|oats|bulgur|couscous|vermicelli|poha|pauwa|tapioca|sabudana|atta|cornmeal|lapsi|wheat|sev|momra|yeast|'
                       r'lasagne|macaroni|cannelloni)(?:s|es)?\b'),
]
STAPLES = re.compile(r'^(salt|black pepper|pepper|sunflower oil|vegetable oil|oil|water|ghee)$', re.I)
SKIP_NAMES = re.compile(r'^(water|boiling water|warm water|lukewarm water|cold water|hot water|ice|ice water|cooking water)$', re.I)


def text(fragment):
    """An html fragment as plain text: tags gone, entities decoded, spaces tidy"""
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', fragment))).strip()


def number(token):
    """'1½', '½', '1.5', '2-3', '1/2' as a float ( a range is its middle ), or None"""
    token = token.strip()
    m = re.fullmatch(r'(\d+)?\s*([½¼¾⅓⅔⅛])', token)
    if m:
        return int(m.group(1) or 0) + FRACTIONS[m.group(2)]
    m = re.fullmatch(r'(\d+(?:\.\d+)?)\s*[–-]\s*(\d+(?:\.\d+)?)', token)
    if m:
        return (float(m.group(1)) + float(m.group(2))) / 2
    m = re.fullmatch(r'(\d+)\s+(\d+)/(\d+)', token)
    if m:
        return int(m.group(1)) + int(m.group(2)) / int(m.group(3))
    m = re.fullmatch(r'(\d+)/(\d+)', token)
    if m:
        return int(m.group(1)) / int(m.group(2))
    try:
        return float(token)
    except ValueError:
        return None


QTY = r'(\d+\s*[½¼¾⅓⅔⅛]|[½¼¾⅓⅔⅛]|\d+\s+\d+/\d+|\d+/\d+|\d+(?:\.\d+)?(?:\s*[–-]\s*\d+(?:\.\d+)?)?)'


def parse_line(line):
    """'2 large aubergines, sliced' -> (2.0, '', 'aubergines'); None for a sub-heading or an unreadable line"""
    line = text(line).replace('’', "'")
    line = re.sub(r'\([^)]*\)?', '', line).strip()  # ( optional ... ), and one cut off before its closing bracket
    line = re.sub(r'^juice of\s+', '', line, flags=re.I)  # 'juice of 1½ limes' is 1½ limes
    line = re.sub(r'^(\d+)\s*x\s*\d+\s*(?:g|ml)\s+(?:tin|can)s?\b', r'\1 tin', line, flags=re.I)  # '2 x 400g tins'
    line = re.sub(r'^(\d+)\s*x\s*[\d.]+\s*(?:g|ml|cm|mm)\s+', r'\1 ', line, flags=re.I)  # '1 x 25cm piece'
    m = re.match(QTY + r'\s*([a-zA-Z]+)?\b\s*(.*)$', line)
    qty, unit, rest = None, '', line
    if m and number(m.group(1)) is not None:
        qty, word, rest = number(m.group(1)), (m.group(2) or '').lower(), m.group(3)
        if word in UNITS:
            unit = UNITS[word]
        else:  # the word is the start of the name ( '2 large aubergines' )
            rest = ((m.group(2) or '') + ' ' + m.group(3)).strip()
    else:
        m = re.match(r'(?:a |an |1 )?(pinch|handful|sprig|bunch|dash)(?:es)? (?:of )?(.*)$', line, re.I)
        if m:
            qty, unit, rest = 1.0, UNITS.get(m.group(1).lower(), m.group(1).lower()), m.group(2)
        elif re.search(r'\b(salt|pepper|oil|ghee|sugar|butter)\b|to taste', line, re.I) and len(line) < 60:
            qty, unit, rest = 1.0, 'pinch', line  # 'salt to taste'; any other line without a quantity is a sub-heading
    if qty is None:
        return None
    rest = re.sub(r'^(?:of|enough)\s+', '', rest)
    first, _, after = rest.partition(' ')
    if not unit and first.lower() in UNITS and after:
        unit, rest = UNITS[first.lower()], re.sub(r'^of\s+', '', after)
    rest = re.sub(r'^([\w-]+) or (?:[\w-]+ )?(.*)$', lambda m: m.group(1) + ' ' + m.group(2) if re.match(r'(red|green|yellow|orange|white|brown|sunflower|vegetable|olive|fresh)$', m.group(1), re.I) is None else m.group(2), rest)
    rest = re.split(r',|;| – | - |\bto taste\b|\s+to\s+(?!taste)\w+|\bfor (?:frying|deep|serving|garnish|dusting|greasing|sprinkling|drizzling|brushing|the|cooking|rolling|coating|shallow|topping|decorating)|\bplus\b|\bor\b|\bsuch as\b|\bapprox', rest, maxsplit=1)[0]
    rest = re.sub(r'\b' + SIZE_WORDS + r'\s+', '', rest.strip(), flags=re.I)
    rest = re.sub(r'^(?:pinch|[-\s])+', '', re.sub(r'\s+', ' ', rest).strip(' .:'), flags=re.I)
    if not rest or len(rest) > 70 or re.match(r'(about|batch)\b', rest, re.I):  # 'batch sambar' is another recipe, not a shop item
        return None
    return qty, unit, rest


def singular(name):
    """A key that is the same for 'tomato' and 'tomatoes', used only to match names, never shown"""
    n = name.lower()
    for a, b in (('ies', 'y'), ('oes', 'o'), ('ches', 'ch'), ('shes', 'sh'), ('ses', 's')):
        if n.endswith(a):
            return n[:-len(a)] + b
    return n[:-1] if n.endswith('s') and not n.endswith(('ss', 'us', 'is')) else n


def known_ingredients():
    """name -> (aisle, staple) from the recipes already in the data files, the fixed wording to reuse"""
    seen = {}
    for path in sorted(glob.glob(os.path.join(DATA, 'recipes_[123]_*.json'))):
        for r in json.load(open(path)):
            for ing in r['ingredients']:
                seen[singular(ing['name'])] = (ing['name'], ing['aisle'], bool(ing['staple']))
    return seen


# the few the word lists get wrong
AISLE_OVERRIDES = {'fresh cream': 'Chilled', 'fresh noodles': 'Chilled', 'indian bay leaves': 'Spices & oils', 'peeled plum tomatoes': 'Tins & dry',
                   'soft cornflour tortillas': 'Bakery'}


def aisle_for(name, unit):
    if name.lower() in AISLE_OVERRIDES:
        return AISLE_OVERRIDES[name.lower()]
    if unit == 'tin':
        return 'Tins & dry'
    for aisle, pattern in AISLE_WORDS:
        if re.search(pattern, name, re.I):
            return aisle
    return 'Other'


def serves_of(block):
    m = re.search(r'<p class="serves">(.*?)</p>', block, re.S)
    t = text(m.group(1)).lower() if m else ''
    m = re.search(r'serves\s+(\d+)(?:\s*[–-]\s*(\d+))?', t)
    if m:
        return (int(m.group(1)) + int(m.group(2) or m.group(1))) / 2
    m = re.search(r'makes\s+(\d+)', t)  # 'makes 8 burgers'
    return float(m.group(1)) / 2 if m else 4.0


def tags_of(block):
    m = re.search(r'class="small">\(([^)]*)\)?', block)
    raw = [t.strip().upper() for t in (m.group(1).split(',') if m else [])]
    tags = set()
    for t in raw:
        tags.add({'GO': 'OG', 'WE': 'WF'}.get(t, t))
    if 'W' in tags and 'F' in tags:  # the book prints "W, F" for "WF" once
        tags |= {'WF'}
    return tags


def recipes_in(path, slot, book_names):
    chapter = open(path, encoding='utf-8', errors='ignore').read()
    out = []
    for block in re.split(r'(?=<table class="table_head">)', chapter)[1:]:
        title = text(re.search(r'indian-recipe-title-blue">(.*?)</span>\s*</span>', block, re.S).group(1))
        sub = re.search(r'englind-recipe-contents1">(.*?)</span>\s*(?:<br\s*/?>)?\s*<span class="SabonLTStd', block, re.S)
        sub = text(sub.group(1)) if sub else ''
        if (slot is None and title.lower() not in MAINS) or 'panna cotta' in (title + sub).lower():
            continue  # a sweet, a snack or a side
        tags = tags_of(block)
        serves = serves_of(block)
        lines = []
        for m in re.finditer(r'<p class="(ingrediants[^"]*)">(.*?)</p>', block, re.S):
            if m.group(1) in ('ingrediants1', 'ingrediants-sa1'):
                continue  # a sub-heading ( Masala, Curry ... )
            parsed = parse_line(m.group(2))
            if parsed and not SKIP_NAMES.match(parsed[2]):
                lines.append(parsed)
        method = '\n'.join(text(m.group(1)) for m in re.finditer(r'<p class="methods[^"]*">(.*?)</p>', block, re.S))
        method = re.sub(r'\s*\(?(?:see|on) (?:here|page \d+)\)?', '', method)
        out.append({'title': title, 'sub': sub, 'tags': tags, 'serves': serves, 'lines': lines, 'method': method,
                    'slot': slot or 'dinner'})
    return out


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    work = os.path.join(os.environ.get('TMPDIR', '/tmp'), 'recipe_book_epub')
    zipfile.ZipFile(sys.argv[1]).extractall(work)
    base = os.path.join(work, 'OEBPS')
    known = known_ingredients()
    raw = [r for name, slot in CHAPTERS.items() for r in recipes_in(os.path.join(base, name), slot, set())]

    # one wording per ingredient: the one in the other data files, else the commonest in this book
    wording = collections.defaultdict(collections.Counter)
    for r in raw:
        for _, _, name in r['lines']:
            wording[singular(name)][name[:1].upper() + name[1:]] += 1

    taken = {n.lower() for path in glob.glob(os.path.join(DATA, 'recipes_[123]_*.json')) for n in (x['name'] for x in json.load(open(path)))}
    recipes, problems = [], []
    for r in raw:
        merged = collections.OrderedDict()
        for qty, unit, name in r['lines']:
            key = singular(name)
            display = known[key][0] if key in known else wording[key].most_common(1)[0][0]
            if display in merged and merged[display]['unit'] == unit:
                merged[display]['qty'] += qty / r['serves']
            elif display not in merged:
                aisle, staple = (known[key][1], known[key][2]) if key in known else (aisle_for(display, unit), bool(STAPLES.match(display)))
                merged[display] = {'name': display, 'qty': qty / r['serves'], 'unit': unit, 'aisle': aisle, 'staple': staple}
        for ing in merged.values():
            ing['qty'] = round(ing['qty'], 3)
        names = ' '.join(merged)
        vegan = 'V' in r['tags'] and not DAIRY.search(names)
        if 'V' in r['tags'] and not vegan:
            problems.append(f'{r["title"]}: tagged V but has {DAIRY.search(names).group(1)}, saved as vegetarian')
        name = (r['sub'][:1].upper() + r['sub'][1:] if r['sub'] else r['title']) + ' (' + r['title'][:1].lower() + r['title'][1:] + ')' if r['sub'] else r['title']
        if name.lower() in taken:
            name += ', Prashad'
        taken.add(name.lower())
        if not merged or not r['method']:
            problems.append(f'{name}: {len(merged)} ingredients, method {len(r["method"])} chars')
        recipes.append({'name': name, 'meal': r['slot'], 'diet': 'vegan_gf' if 'WF' in r['tags'] else 'vegan',
                        'animal': 'vegan' if vegan else 'vegetarian', 'source': SOURCE, 'method': r['method'],
                        'ingredients': list(merged.values()), 'prep': None, 'cook': None, 'tip': None})
    json.dump(recipes, open(OUT, 'w'), indent=1, ensure_ascii=False)
    open(OUT, 'a').write('\n')
    print(f'{len(recipes)} recipes, {sum(len(r["ingredients"]) for r in recipes)} lines -> {os.path.relpath(OUT, ROOT)}')
    print('\n'.join(problems))


main()
