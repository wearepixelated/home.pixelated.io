#!/usr/bin/env python3
"""Find a photo for each recipe on Wikimedia Commons and save it, with its credit.

  python3 dev/bin/fetch_recipe_images.py            # every recipe without one
  python3 dev/bin/fetch_recipe_images.py --redo     # start again
  python3 dev/bin/fetch_recipe_images.py --retry-missing   # look again for the recipes that found nothing
  python3 dev/bin/fetch_recipe_images.py --more             # top every recipe up to MAX_PHOTOS photos ( add --source openverse for the second source )
  python3 dev/bin/fetch_recipe_images.py --source openverse # a second pass over the recipes still without a photo, on Openverse
                                                            # ( openly licensed photos, mostly Flickr ), same rules and the same reject list

Only files under CC0, public domain, CC BY or CC BY-SA are used ( the credit is stored and shown beside the photo, as those
licences require ). A photo is only kept when its file name really matches the dish and does not name meat, fish, egg or dairy.
Writes dev/SQL/data/images.json ( name -> a list of up to MAX_PHOTOS: file, credit, source ) and the resized JPEGs in public/assets/media/recipes/.
Be gentle with the API: one request at a time, a pause between them, a plain client name ( no personal details ).
"""
import glob, html, json, os, re, subprocess, sys, time, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DATA = os.path.join(ROOT, 'dev/SQL/data')
OUT_DIR = os.path.join(ROOT, 'public/assets/media/recipes')
INDEX = os.path.join(DATA, 'images.json')
# Commons files a person looked at and turned down ( wrong dish, not vegan ... ): never offered again
REJECTED = os.path.join(DATA, 'images_rejected.json')
API = 'https://commons.wikimedia.org/w/api.php'
OPENVERSE = 'https://api.openverse.org/v1/images/'
# also: credit() and main() read this to say where a photo came from
VIA = {'commons': 'Wikimedia Commons', 'openverse': 'Openverse'}
OPENVERSE_LICENCES = {'by': 'CC BY', 'by-sa': 'CC BY-SA', 'cc0': 'CC0', 'pdm': 'Public domain'}
# the most photos kept for one recipe ( also: RecipeImage::MAX is the most a recipe may hold, this is only how many are fetched )
MAX_PHOTOS = 3
UA = 'HomeRecipePlanner/1.0 (self-hosted family meal planner, personal use)'

STOP = set('with and the of in on a an style gluten free vegan low fodmap bowl plate salad soup stew curry roast roasted spiced crispy creamy sticky smoky quick easy simple'.split())
# words that mean the photo is of something that is not vegan, unless the recipe's own name has the word
NOT_VEGAN = set('chicken beef pork lamb mutton goat meat fish salmon tuna cod prawn prawns shrimp bacon sausage sausages ham duck turkey seafood crab egg eggs omelette omelet cheese cheddar brie mozzarella parmesan feta halloumi gouda stilton camembert ricotta mascarpone paneer butter cream milk yoghurt yogurt honey gelatin anchovy anchovies mince minced'.split())
# words that mean it is not a photo of a dish
NOT_FOOD = set('logo map flag diagram menu restaurant stamp painting drawing illustration poster cover book person people market shop store street chef cook kitchen farm field plant seed seeds flower tree packet package label sign'.split())
GOOD_LICENCE = re.compile(r'^(cc0|public domain|pd|cc[ -]by(-sa)?\b)', re.I)
BAD_LICENCE = re.compile(r'\b(nc|nd)\b', re.I)


def get(url, binary=False):
    request = urllib.request.Request(url, headers={'User-Agent': UA})
    for attempt in range(5):
        try:
            with urllib.request.urlopen(request, timeout=30) as response:
                data = response.read()
            return data if binary else json.loads(data)
        except urllib.error.HTTPError as error:
            # 429 = slow down. Wait longer each time, then give up on this one ( it is retried on the next run, not recorded as a miss )
            if error.code != 429 or attempt == 4:
                raise
            time.sleep(8 * (attempt + 1))


def tokens(text):
    return [w for w in re.findall(r'[a-z]+', text.lower())]


def queries(name):
    """From the specific to the plain: the whole dish, the part before 'with', the last two words"""
    base = re.sub(r',\s*(gluten free|low fodmap)$', '', name, flags=re.I)
    base = re.sub(r'gluten[- ]free', '', base, flags=re.I)
    out = [base]
    head = re.split(r'\s+(with|on|in)\s+', base)[0]
    if head != base:
        out.append(head)
    words = [w for w in tokens(head) if w not in {'and', 'the', 'style'}]
    if len(words) > 2:
        out.append(' '.join(words[-2:]))
    seen = []
    for q in out:
        q = re.sub(r'\s+', ' ', q).strip()
        if q and q.lower() not in [s.lower() for s in seen]:
            seen.append(q)
    return seen


def search(query):
    params = {'action': 'query', 'format': 'json', 'generator': 'search', 'gsrsearch': query + ' filetype:bitmap', 'gsrnamespace': 6, 'gsrlimit': 10,
              'prop': 'imageinfo', 'iiprop': 'url|size|mime|extmetadata', 'iiurlwidth': 900}
    data = get(API + '?' + urllib.parse.urlencode(params))
    return list((data.get('query') or {}).get('pages', {}).values())


def search_openverse(query):
    """Openverse results ( CC0, public domain, CC BY, CC BY-SA only ) in the shape judge() reads from Commons"""
    params = {'q': query, 'license': 'cc0,pdm,by,by-sa', 'page_size': 10, 'extension': 'jpg'}
    pages = []
    for hit in get(OPENVERSE + '?' + urllib.parse.urlencode(params)).get('results', []):
        licence = (OPENVERSE_LICENCES.get(hit.get('license'), '') + ' ' + (hit.get('license_version') or '')).strip()
        tags = ' '.join(t.get('name', '') for t in hit.get('tags') or [])
        pages.append({'title': 'File:' + (hit.get('title') or ''), 'imageinfo': [{
            'mime': 'image/jpeg', 'width': hit.get('width') or 0, 'height': hit.get('height') or 0,
            'thumburl': hit.get('url'), 'descriptionurl': hit.get('foreign_landing_url') or '',
            'extmetadata': {'LicenseShortName': {'value': licence}, 'ImageDescription': {'value': tags}, 'Artist': {'value': hit.get('creator') or ''}},
            'via': hit.get('source') or 'openverse'}]})
    return pages


def judge(page, query, name, rejected=frozenset()):
    """A candidate's score, or None when it must not be used"""
    info = (page.get('imageinfo') or [None])[0]
    if not info or info.get('mime') not in ('image/jpeg', 'image/png') or info.get('width', 0) < 700 or info.get('height', 0) < 450:
        return None
    meta = info.get('extmetadata') or {}
    licence = (meta.get('LicenseShortName') or {}).get('value', '')
    if not GOOD_LICENCE.search(licence) or BAD_LICENCE.search(licence):
        return None
    if re.sub(r'^File:', '', page['title']) in rejected:
        return None
    title = re.sub(r'^File:|\.[a-z]+$', '', page['title'], flags=re.I)
    words = set(tokens(title))
    if words & NOT_FOOD:
        return None
    description = ' '.join(tokens(re.sub('<[^>]+>', ' ', (meta.get('ImageDescription') or {}).get('value', ''))))
    own = set(tokens(name))
    if ((words | set(description.split())) & NOT_VEGAN) - own:
        return None
    want = [w for w in tokens(query) if w not in STOP]
    if not want:
        return None
    hit = [w for w in want if w in words or (w.endswith('s') and w[:-1] in words) or (w + 's') in words]
    score = len(hit) / len(want)
    # a one word search ( "tofu" ) is too loose to trust, so it needs a short, plain file name
    if len(want) < 2 and len(words) > 4:
        return None
    return score if score >= 0.99 or (len(want) >= 3 and score >= 0.67) else None


def credit(info, via='commons'):
    meta = info.get('extmetadata') or {}
    artist = html.unescape(re.sub('<[^>]+>', '', (meta.get('Artist') or {}).get('value', ''))).strip()
    artist = re.sub(r'\s+', ' ', artist)[:90] or 'Unknown'
    licence = (meta.get('LicenseShortName') or {}).get('value', '')
    return f'{artist}, {licence}, via {VIA[via]}'


def slug(name):
    return re.sub(r'[^a-z0-9]+', '-', name.lower()).strip('-')[:70]


def photos_of(value):
    """An index entry as a list of photos: older runs stored one photo as a dict, none as null"""
    return [] if not value else value if isinstance(value, list) else [value]


def candidates(name, find, rejected, want):
    """The best matching photos for a recipe, best first: (score, page, query). Stops asking once there are enough good ones."""
    found = {}
    failed = False
    for query in queries(name):
        try:
            pages = find(query)
        except Exception as error:
            print(f'  ! {name}: {error}')
            failed = True
            time.sleep(3)
            continue
        time.sleep(1.2)
        for page in pages:
            score = judge(page, query, name, rejected)
            if score is not None and (page['title'] not in found or score > found[page['title']][0]):
                found[page['title']] = (score, page, query)
        if sum(1 for c in found.values() if c[0] >= 0.99) >= want:
            break
    ranked = sorted(found.values(), key=lambda c: (-c[0], -c[1]['imageinfo'][0]['width']))
    return ranked, failed


def download(info, target):
    raw = get(info['thumburl'], binary=True)
    tmp = target + '.tmp'
    open(tmp, 'wb').write(raw)
    # one size for all: 900px wide at most, JPEG, no metadata
    subprocess.run(['magick', tmp, '-auto-orient', '-strip', '-resize', '900x>', '-quality', '80', target], check=True)
    os.remove(tmp)


def main():
    redo = '--redo' in sys.argv
    # a second source only looks at what the first found nothing for
    source = sys.argv[sys.argv.index('--source') + 1] if '--source' in sys.argv else 'commons'
    if source not in VIA:
        sys.exit('--source is commons or openverse')
    retry = '--retry-missing' in sys.argv or source != 'commons'
    more = '--more' in sys.argv
    find = search_openverse if source == 'openverse' else search
    rejected = set(json.load(open(REJECTED))) if os.path.exists(REJECTED) else set()
    index = {} if redo or not os.path.exists(INDEX) else {k: photos_of(v) or None for k, v in json.load(open(INDEX)).items()}
    names = [r['name'] for f in sorted(glob.glob(os.path.join(DATA, 'recipes_*.json'))) for r in json.load(open(f))]
    os.makedirs(OUT_DIR, exist_ok=True)
    found = 0
    for n, name in enumerate(names, 1):
        have = index.get(name) or []
        # new recipes always; with --retry-missing ( or a second source ) the ones with no photo; with --more the ones with fewer than MAX_PHOTOS
        if name in index and not ((retry and not have) or (more and 0 < len(have) < MAX_PHOTOS)):
            continue
        ranked, failed = candidates(name, find, rejected, MAX_PHOTOS - len(have))
        # a photo another recipe already uses is never given to a second one ( the same dish's other versions share by hand, not here )
        taken = {p['matched'] for p in have} | {p['matched'] for other, v in index.items() if other != name for p in (v or [])}
        added = 0
        for score, page, query in ranked:
            matched = re.sub(r'^File:', '', page['title'])
            if len(have) + added >= MAX_PHOTOS:
                break
            if matched in taken:
                continue
            info = page['imageinfo'][0]
            file = slug(name) + ('' if not have and not added else f'-{len(have) + added + 1}') + '.jpg'
            try:
                download(info, os.path.join(OUT_DIR, file))
            except Exception as error:
                print(f'  ! download {name}: {error}')
                continue
            have.append({'file': file, 'credit': credit(info, source), 'via': source, 'source': info.get('descriptionurl', ''), 'matched': matched, 'query': query})
            taken.add(matched)
            added += 1
            found += 1
            print(f'[{n}/{len(names)}] PHOTO {len(have)}    {name}  <-  {matched}')
            time.sleep(1.2)
        if have:
            index[name] = have
        elif failed:
            print(f'[{n}/{len(names)}] rate limited, will retry next run  {name}')
            index.pop(name, None)
        else:
            index[name] = None
            print(f'[{n}/{len(names)}] no photo  {name}')
        json.dump(index, open(INDEX, 'w'), indent=1, ensure_ascii=False)
    json.dump(index, open(INDEX, 'w'), indent=1, ensure_ascii=False)
    print(f'done: {sum(1 for v in index.values() if v)} of {len(names)} recipes have a photo, {sum(len(v) for v in index.values() if v)} photos in all ({found} new)')


main()
