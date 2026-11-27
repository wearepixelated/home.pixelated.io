#!/usr/bin/env python3
"""Find a photo for each recipe on Wikimedia Commons and save it, with its credit.

  python3 dev/bin/fetch_recipe_images.py            # every recipe without one
  python3 dev/bin/fetch_recipe_images.py --redo     # start again
  python3 dev/bin/fetch_recipe_images.py --retry-missing   # look again for the recipes that found nothing

Only files under CC0, public domain, CC BY or CC BY-SA are used ( the credit is stored and shown beside the photo, as those
licences require ). A photo is only kept when its file name really matches the dish and does not name meat, fish, egg or dairy.
Writes dev/SQL/data/images.json ( name -> file, credit, source ) and the resized JPEGs in public/assets/media/recipes/.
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


def credit(info):
    meta = info.get('extmetadata') or {}
    artist = html.unescape(re.sub('<[^>]+>', '', (meta.get('Artist') or {}).get('value', ''))).strip()
    artist = re.sub(r'\s+', ' ', artist)[:90] or 'Unknown'
    licence = (meta.get('LicenseShortName') or {}).get('value', '')
    return f'{artist}, {licence}, via Wikimedia Commons'


def slug(name):
    return re.sub(r'[^a-z0-9]+', '-', name.lower()).strip('-')[:70]


def main():
    redo = '--redo' in sys.argv
    retry = '--retry-missing' in sys.argv
    rejected = set(json.load(open(REJECTED))) if os.path.exists(REJECTED) else set()
    index = {} if redo or not os.path.exists(INDEX) else json.load(open(INDEX))
    names = [r['name'] for f in sorted(glob.glob(os.path.join(DATA, 'recipes_*.json'))) for r in json.load(open(f))]
    os.makedirs(OUT_DIR, exist_ok=True)
    found = 0
    for n, name in enumerate(names, 1):
        if name in index and not (retry and index[name] is None):
            continue
        best = None
        failed = False
        for query in queries(name):
            try:
                pages = search(query)
            except Exception as error:
                print(f'  ! {name}: {error}')
                failed = True
                time.sleep(3)
                continue
            time.sleep(1.2)
            for page in pages:
                score = judge(page, query, name, rejected)
                if score is not None and (best is None or score > best[0] or (score == best[0] and page['imageinfo'][0]['width'] > best[1]['imageinfo'][0]['width'])):
                    best = (score, page, query)
            if best and best[0] >= 0.99:
                break
        if not best:
            if failed:
                print(f'[{n}/{len(names)}] rate limited, will retry next run  {name}')
                index.pop(name, None)
            else:
                index[name] = None
                print(f'[{n}/{len(names)}] no photo  {name}')
            continue
        info = best[1]['imageinfo'][0]
        file = slug(name) + '.jpg'
        target = os.path.join(OUT_DIR, file)
        try:
            raw = get(info['thumburl'], binary=True)
            tmp = target + '.tmp'
            open(tmp, 'wb').write(raw)
            # one size for all: 900px wide at most, JPEG, no metadata
            subprocess.run(['magick', tmp, '-auto-orient', '-strip', '-resize', '900x>', '-quality', '80', target], check=True)
            os.remove(tmp)
        except Exception as error:
            print(f'  ! download {name}: {error}')
            index[name] = None
            continue
        index[name] = {'file': file, 'credit': credit(info), 'source': info.get('descriptionurl', ''), 'matched': re.sub(r'^File:', '', best[1]['title']), 'query': best[2]}
        found += 1
        print(f'[{n}/{len(names)}] PHOTO      {name}  <-  {index[name]["matched"]}')
        json.dump(index, open(INDEX, 'w'), indent=1, ensure_ascii=False)
        time.sleep(1.2)
    json.dump(index, open(INDEX, 'w'), indent=1, ensure_ascii=False)
    have = sum(1 for v in index.values() if v)
    print(f'done: {have} of {len(names)} recipes have a photo ({found} new)')


main()
