#!/usr/bin/env python3
"""
Reiskenet v3 tasarım paketini (statik HTML) Laravel'e aktarır.

    python3 tools/import_design.py "/yol/reiskenet-v3"

1. Tasarımın assets/ klasörünü public/site/ altına kopyalar (CSS ve JS içindeki /assets/ adresleri /site/ olur;
   panelin kendi /assets/ klasörüyle çakışmasın diye).
2. Sayfaları, ürünleri, kategorileri, blog yazılarını, menüleri, ayarları ve dil metinlerini
   database/seeders/data/reiskenet/*.json dosyalarına yazar; ReisSeeder bunları veritabanına yükler.

Kaynak: tasarım paketindeki kaynak/laravel/database/seed/*.json (statik sitenin TR/EN/DE sayfalarının <main> içeriği,
SEO alanları, blog yazıları, galeri ve videolar) ve kaynak/i18n çeviri tabloları. Panel devreye girdikten sonra
veritabanı esas kaynaktır; bu betik yalnızca ilk kurulum içindir.
"""

import ast
import hashlib
import json
import os
import re
import shutil
import sys
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / 'database' / 'seeders' / 'data' / 'reiskenet'
PUBLIC = ROOT / 'public' / 'site'
LANGS = ['tr', 'en', 'de']
PREFIX = {'tr': '', 'en': 'en', 'de': 'ger'}


def site_paths(text):
    """Tasarımdaki /assets/ adreslerini Laravel'deki /site/ klasörüne çevirir."""
    return text.replace('"/assets/', '"/site/').replace("'/assets/", "'/site/").replace('(/assets/', '(/site/') \
        .replace(' /assets/', ' /site/').replace('=/assets/', '=/site/').replace('https://reiskenet.com.tr/assets/', 'https://reiskenet.com.tr/site/')


def copy_assets(design):
    src = design / 'assets'
    if PUBLIC.exists():
        shutil.rmtree(PUBLIC)
    for sub in ['css', 'js', 'img', 'logo', 'video', 'dokuman']:
        if not (src / sub).exists():
            continue
        for path in (src / sub).rglob('*'):
            if path.is_symlink() or not path.is_file() or path.name == '.DS_Store':
                continue
            target = PUBLIC / sub / path.relative_to(src / sub)
            target.parent.mkdir(parents=True, exist_ok=True)
            if path.suffix in ('.css', '.js'):
                target.write_text(site_paths(path.read_text(encoding='utf-8')), encoding='utf-8')
            else:
                shutil.copyfile(path, target)


# ---------------------------------------------------------------- yardımcılar

def soup(html):
    return BeautifulSoup(html or '', 'html.parser')


def text(el):
    return el.get_text(' ', strip=True) if el else ''


def inner(el):
    return ''.join(str(c) for c in el.contents) if el else ''


def clean_html(html):
    html = site_paths(str(html))
    return re.sub(r'\n{3,}', '\n\n', html).strip()


def lang_of(path):
    first = path.split('/')[0]
    return {'en': 'en', 'ger': 'de'}.get(first, 'tr')


def strip_prefix(path):
    parts = path.split('/')
    if parts and parts[0] in ('en', 'ger'):
        parts = parts[1:]
    return '/'.join(parts)


def norm(url):
    return '/' + str(url or '').strip('/')


# ---------------------------------------------------------------- bloklar

def block(type_, **data):
    return {'type': type_, 'data': data}


def contact_block(sec):
    txt = sec.find(class_='qf__txt')
    form = sec.find('form')
    service = bool(form and form.find('input', attrs={'type': 'file'}))
    h2 = txt.find('h2') if txt else None
    p_text = ''
    if h2:
        nxt = h2.find_next_sibling('p')
        p_text = text(nxt)
    extra = []
    for a in (txt.select('.qf__list a') if txt else []):
        href = a.get('href', '')
        if href.startswith(('tel:', 'mailto:', 'https://wa.me')):
            continue
        extra.append({'label': text(a), 'url': href, 'icon': 'telegram' if 't.me' in href else 'arrow'})
    link = txt.find('a', class_='link') if txt else None
    wa = ''
    for a in (txt.select('.qf__list a') if txt else []):
        if a.get('href', '').startswith('https://wa.me'):
            m = re.search(r'text=([^&]+)', a['href'])
            if m:
                from urllib.parse import unquote
                wa = unquote(m.group(1))
    select = form.find('select') if form else None
    other = ''
    if select:
        opts = [o for o in select.find_all('option', recursive=False) if o.get('value') != '']
        if opts:
            other = text(opts[-1])
    status = form.find(id='formStatus') if form else None
    note = form.find(class_='qf__note') if form else None
    msg = form.find('textarea') if form else None
    return block(
        'contact-form',
        variant='service' if service else ('full' if form and form.find(id='f-sehir') else 'contact'),
        anchor=sec.get('id') or 'iletisim',
        eyebrow=text(txt.find(class_='eyebrow')) if txt else '',
        title=text(h2),
        text=p_text,
        whatsapp_text=wa,
        extra_links=extra,
        link_label=text(link) if link else '',
        link_url=link.get('href', '') if link else '',
        message_placeholder=msg.get('placeholder', '') if msg else '',
        other_option=other,
        note=text(note),
        success=re.sub(r'\s*\(Demo:.*?\)\s*$', '', text(status)),
    )


def product_section_block(sec, lang, cat_by_url):
    cont = sec.find(class_='container')
    head = cont.find(class_=re.compile(r'^sec-head'))
    grid = cont.find(class_='products')
    first = [a.get('href') for a in grid.find_all('a', class_='pc')][:1]
    category = ''
    if first:
        category = cat_by_url.get('/'.join(norm(first[0]).split('/')[:-1]), '')
        if not category:
            # EN/DE ürün adresleri kategorisizdir (/en/product/x): ürün → kategori eşlemesi seeder'da yapılır
            category = '@product:' + norm(first[0])
    row = 'sec-head--row' in (head.get('class') or [])
    link = head.find('a', class_='link') if head else None
    hd = head.find('div') if row else head
    cols = [c for c in grid.get('class') if c.startswith('products--')]
    style = 'card' if grid.select_one('a.product.card') else 'tile'
    cta = grid.select_one('a.product--cta')
    return block(
        'product-cards',
        style=style,
        cta_eyebrow=text(cta.find(class_='row__count')) if cta else '',
        cta_title=text(cta.find('h3')) if cta else '',
        cta_text=text(cta.find('p')) if cta else '',
        cta_link_label=text(cta.find(class_='link')) if cta else '',
        cta_url=cta.get('href', '') if cta else '',
        eyebrow=text(hd.find(class_='eyebrow')) if hd else '',
        title=text(hd.find('h2')) if hd else '',
        text=text(hd.find('p', class_=False)) if hd else '',
        link_label=text(link) if link else '',
        link_url=link.get('href', '') if link else '',
        category=category,
        columns=cols[0].replace('products--', '') if cols else '3',
        background='white' if 'is-white' in (sec.get('class') or []) else 'light',
        anchor=sec.get('id') or '',
        heading_id=(hd.find('h2').get('id') if hd and hd.find('h2') else '') or '',
    )


def blog_latest_block(sec):
    head = sec.find(class_='shead')
    a = head.find('a') if head else None
    # Seçili yazılar: adresin son bölümü (seeder yazı kimliğine çevirir).
    slugs = []
    for link in sec.select('.blog h3 a[href]'):
        slug = norm(link['href']).split('/')[-1]
        if slug not in slugs:
            slugs.append(slug)
    return block('blog-latest', eyebrow=text(head.find(class_='eyebrow')), title=text(head.find('h2')),
                 link_label=text(a), link_url=a.get('href', '') if a else '', count=3, post_slugs=slugs)


def to_blocks(main_html, lang, cat_by_url, after_main=''):
    m = soup(main_html)
    main = m.find('main') or m
    blocks = []
    for el in main.find_all(recursive=False):
        cls = el.get('class') or []
        if el.name == 'section' and 'qf' in cls:
            blocks.append(contact_block(el))
        elif el.find(id='bgrid'):
            blocks.append(block('blog-list', per_page=10, featured=True))
        elif el.find(id='gal'):
            blocks.append(block('gallery', source='gallery'))
        elif el.find(class_='vgrid'):
            blocks.append(block('videos', source='videos'))
        elif el.name == 'section' and el.find(class_='blog') and el.find(class_='shead'):
            blocks.append(blog_latest_block(el))
        elif el.name == 'section' and el.find(class_='products') and el.find(class_='container') \
                and len(el.find(class_='container').find_all(recursive=False)) == 2:
            blocks.append(product_section_block(el, lang, cat_by_url))
        else:
            blocks.append(block('html', html=clean_html(el)))
    return blocks


# ---------------------------------------------------------------- ürünler

def parse_pdp(main_html):
    m = soup(main_html)
    pdp = m.find('section', class_='pdp')
    info = pdp.find(class_='pdp__info')
    gallery, video, video_image, video_title = [], '', '', ''
    for btn in pdp.select('.gallery__thumb'):
        if btn.get('data-video'):
            video = btn['data-video']
            vimg = btn.find('img')
            video_image = site_paths('"' + vimg['src'])[1:] if vimg else ''
            vbtn = pdp.select_one('.gallery__vbtn')
            label = (vbtn.get('aria-label') or '') if vbtn else ''
            video_title = label.split(':', 1)[1].strip() if ':' in label else label
            continue
        img = btn.find('img')
        gallery.append({'image': site_paths('"' + img['src'])[1:], 'alt': img.get('alt', ''),
                        'width': int(img.get('width') or 0), 'height': int(img.get('height') or 0),
                        'photo': btn.has_attr('data-photo')})
    if not gallery:
        img = pdp.find(id='galleryMain')
        if img:
            gallery.append({'image': site_paths('"' + img['src'])[1:], 'alt': img.get('alt', ''),
                            'width': int(img.get('width') or 0), 'height': int(img.get('height') or 0)})
    specs = []
    for div in info.select('.pdp__specs > div'):
        dd = div.find('dd')
        small = dd.find('small')
        unit = text(small)
        if small:
            small.extract()
        specs.append({'label': text(div.find('dt')), 'value': text(dd), 'unit': unit})
    badges = []
    for li in info.select('.badges li'):
        use = li.find('use')
        icon = (use.get('href') or '').replace('#i-', '') if use else 'check'
        badges.append({'icon': icon, 'label': text(li)})
    brochure = ''
    brochure_label = ''
    for a in info.select('.pdp__cta a'):
        if (a.get('href') or '').endswith('.pdf'):
            brochure = site_paths('"' + a['href'])[1:]
            brochure_label = text(a)
    crumbs = [text(li) for li in pdp.select('.breadcrumb li')]
    return {
        'eyebrow': text(info.find(class_='eyebrow')),
        'title': text(info.find('h1')),
        'summary': text(info.find(class_='pdp__lead')),
        'gallery': gallery,
        'video_id': video,
        'video_image': video_image,
        'video_title': video_title,
        'specs': specs,
        'badges': badges,
        'brochure': brochure,
        'brochure_label': brochure_label,
        'note': text(info.find(class_='pdp__note')),
        'short_title': crumbs[-1] if crumbs else '',
    }


def related_urls(main_html):
    """Ürün sayfasındaki "Benzer ürünler" kartlarının adresleri (ürünün related alanı; seeder kimliğe çevirir)."""
    m = soup(main_html)
    urls = []
    for grid in m.select('.products'):
        for a in grid.select('a.product[href]:not(.product--cta), a.pc[href]'):
            href = norm(a['href'])
            if href not in urls:
                urls.append(href)
    return urls


def rest_after_pdp(main_html):
    m = soup(main_html)
    main = m.find('main') or m
    pdp = main.find('section', class_='pdp')
    pdp.extract()
    return str(main)


# ---------------------------------------------------------------- çeviri sözlüğü

def load_dictionary(design):
    i18n = design / 'kaynak' / 'i18n'
    keys = json.loads((i18n / 'keys.json').read_text(encoding='utf-8'))
    en, de = {}, {}
    for f in sorted(i18n.glob('c*.py')):
        tree = ast.parse(f.read_text(encoding='utf-8'))
        for node in tree.body:
            if isinstance(node, ast.Assign) and isinstance(node.value, ast.Dict):
                name = node.targets[0].id
                d = ast.literal_eval(node.value)
                (en if name == 'E' else de).update(d)
    out = {}
    for i, tr in enumerate(keys):
        if i in en or i in de:
            out[tr] = {'en': en.get(i, ''), 'de': de.get(i, '')}
    ui = i18n / 'blog_ui.py'
    if ui.exists():
        tree = ast.parse(ui.read_text(encoding='utf-8'))
        for node in tree.body:
            if isinstance(node, ast.Assign) and isinstance(node.value, ast.Dict):
                for k, (e, d) in ast.literal_eval(node.value).items():
                    out.setdefault(k, {'en': e, 'de': d})
    return out


# ---------------------------------------------------------------- ana akış

def main():
    if len(sys.argv) < 2:
        sys.exit('Kullanım: python3 tools/import_design.py <reiskenet-v3 klasörü>')
    design = Path(sys.argv[1]).resolve()
    seed = design / 'kaynak' / 'laravel' / 'database' / 'seed'
    OUT.mkdir(parents=True, exist_ok=True)

    copy_assets(design)

    pages = json.loads((seed / 'pages.json').read_text(encoding='utf-8'))
    by_path = {p['path']: p for p in pages}

    # --- ürün kategorileri ve ürünler (TR adreslerinden; EN/DE karşılıkları "switch" alanından)
    tr_cats = [p for p in pages if p['lang'] == 'tr' and re.fullmatch(r'urunler/[^/]+', p['path'])]
    tr_prods = [p for p in pages if p['lang'] == 'tr' and re.fullmatch(r'urunler/[^/]+/[^/]+', p['path'])]

    def counterpart(page, lang):
        sw = page.get('switch') or {}
        if isinstance(sw, str):
            sw = ast.literal_eval(sw)
        target = (sw.get(lang) or '').strip('/')
        return by_path.get(target)

    cat_by_url = {}
    for c in tr_cats:
        cat_by_url[norm(c['path'])] = c['path'].split('/')[-1]
        for lang in ('en', 'de'):
            cp = counterpart(c, lang)
            if cp:
                cat_by_url[norm(cp['path'])] = c['path'].split('/')[-1]

    # menüdeki kısa adlar, kart açıklamaları, menü notları ve kart görselleri (TR/EN/DE ana sayfalarından)
    nav = {}
    for lang, home in (('tr', ''), ('en', 'en'), ('de', 'ger')):
        h = soup(by_path[home]['content'])
    menu_info = {}  # url -> {menu_note, image}
    card_info = {}  # url -> {card_text, image, alt}
    for p in pages:
        s = soup(p['content'])
        for a in s.select('a.pc'):
            img = a.find('img')
            more = a.select_one('.pc__more > span')
            card_info.setdefault(norm(a.get('href')), {
                'card_text': text(more), 'image': site_paths('"' + img['src'])[1:] if img else '', 'alt': img.get('alt', '') if img else '',
                'photo': 'pc--photo' in (a.get('class') or [])})
    # ürün sırası: TR kategori sayfalarındaki kart sırası
    listing = []
    for c in tr_cats:
        for a in soup(c['content']).select('.products a.pc[href]'):
            if norm(a['href']) not in listing:
                listing.append(norm(a['href']))
    tr_prods.sort(key=lambda p: listing.index(norm(p['path'])) if norm(p['path']) in listing else 99)

    homes = {'tr': by_path[''], 'en': by_path['en'], 'de': by_path['ger']}
    header_html = {}
    design_index = {'tr': design / 'index.html', 'en': design / 'en' / 'index.html', 'de': design / 'ger' / 'index.html'}
    for lang, f in design_index.items():
        full = soup(f.read_text(encoding='utf-8'))
        header_html[lang] = full
        for a in full.select('a.mp'):
            if 'mp--cat' in (a.get('class') or []):
                continue
            img = a.find('img')
            small = a.select_one('.mp__t small')
            menu_info[norm(a.get('href'))] = {'menu_note': text(small), 'image': site_paths('"' + img['src'])[1:] if img else ''}

    categories, products = [], []
    for order, c in enumerate(sorted(tr_cats, key=lambda p: ['cati-kenet-makineleri', 'rulo-acicilar', 'kenet-cati-el-aletleri'].index(p['path'].split('/')[-1]) if p['path'].split('/')[-1] in ['cati-kenet-makineleri', 'rulo-acicilar', 'kenet-cati-el-aletleri'] else 9)):
        group = c['path'].split('/')[-1]
        for lang in LANGS:
            page = c if lang == 'tr' else counterpart(c, lang)
            if not page:
                continue
            s = soup(page['content'])
            h1 = s.find('h1')
            # menüdeki ad (mnav__sub)
            menu_title = ''
            for a in header_html[lang].select('.mnav__sub a'):
                if norm(a.get('href')) == norm(page['path']):
                    menu_title = text(a)
            cover = ''
            ph = s.find(class_=re.compile('page-head'))
            if ph and ph.find('img'):
                cover = site_paths('"' + ph.find('img')['src'])[1:]
            categories.append({
                'group': group, 'lang': lang, 'order': order + 1,
                'slug': page['path'].split('/')[-1],
                'title': menu_title or text(h1),
                'menu_title': menu_title,
                'summary': page.get('description', ''),
                'cover_image': cover,
                'meta_title': page['title'], 'meta_description': page['description'],
                'schema': page.get('json_ld') or '',
                'blocks': to_blocks(page['content'], lang, cat_by_url),
            })

    for order, pr in enumerate(tr_prods):
        group = pr['path'].split('/')[-1]
        cat_group = pr['path'].split('/')[1]
        for lang in LANGS:
            page = pr if lang == 'tr' else counterpart(pr, lang)
            if not page:
                continue
            url = norm(page['path'])
            d = parse_pdp(page['content'])
            mi = menu_info.get(url, {})
            ci = card_info.get(url, {})
            products.append({
                'group': group, 'lang': lang, 'category': cat_group, 'order': order + 1,
                'slug': page['path'].split('/')[-1],
                'title': d['title'], 'short_title': d['short_title'], 'eyebrow': d['eyebrow'],
                'summary': d['summary'], 'card_text': ci.get('card_text', ''), 'menu_note': mi.get('menu_note', ''),
                'cover_image': ci.get('image') or mi.get('image') or (d['gallery'][0]['image'] if d['gallery'] else ''),
                'cover_alt': ci.get('alt', ''),
                'card_photo': bool(card_info.get(norm(pr['path']), {}).get('photo')),
                'gallery': d['gallery'], 'video_id': d['video_id'],
                'video_image': d['video_image'], 'video_title': d['video_title'], 'brochure_label': d['brochure_label'], 'specs': d['specs'], 'badges': d['badges'],
                'brochure': d['brochure'], 'note': d['note'],
                'meta_title': page['title'], 'meta_description': page['description'],
                'schema': page.get('json_ld') or '',
                'related_urls': related_urls(page['content']),
                'blocks': to_blocks(rest_after_pdp(page['content']), lang, cat_by_url),
            })

    # --- içerik sayfaları
    skip = {p['path'] for p in tr_cats + tr_prods}
    for group_pages in (tr_cats, tr_prods):
        for p in group_pages:
            for lang in ('en', 'de'):
                cp = counterpart(p, lang)
                if cp:
                    skip.add(cp['path'])
    out_pages = []
    tr_pages = [p for p in pages if p['lang'] == 'tr' and p['path'] not in skip]
    seen = set()
    for p in tr_pages:
        for lang in LANGS:
            page = p if lang == 'tr' else counterpart(p, lang)
            if not page or page['path'] in seen or page['path'] in skip:
                continue
            if lang != 'tr' and p['path'] == '__404':
                continue
            seen.add(page['path'])
            rel = strip_prefix(page['path'])
            type_ = 'home' if rel == '' else ('not_found' if p['path'] == '__404' else ('post_list' if page['type'] == 'blog_index' else 'standard'))
            s = soup(page['content'])
            h1 = s.find('h1')
            out_pages.append({
                'group': p['path'] or 'home', 'lang': lang, 'type': type_,
                'slug': rel.split('/')[-1] if rel else '',
                'title': text(h1) or page['title'].split('|')[0].strip(),
                'meta_title': page['title'], 'meta_description': page['description'],
                'schema': page.get('json_ld') or '',
                'og_image': site_paths('"' + (page.get('og_image') or '').replace('https://reiskenet.com.tr', ''))[1:],
                'blocks': to_blocks(page['content'], lang, cat_by_url),
            })
    # EN/DE'de TR karşılığı olmayan sayfalar
    for page in pages:
        if page['path'] in seen or page['path'] in skip or page['lang'] == 'tr':
            continue
        rel = strip_prefix(page['path'])
        s = soup(page['content'])
        out_pages.append({
            'group': page['path'], 'lang': page['lang'], 'type': 'post_list' if page['type'] == 'blog_index' else 'standard',
            'slug': rel.split('/')[-1], 'title': text(s.find('h1')) or page['title'],
            'meta_title': page['title'], 'meta_description': page['description'], 'schema': page.get('json_ld') or '',
            'og_image': '', 'blocks': to_blocks(page['content'], page['lang'], cat_by_url),
        })
        seen.add(page['path'])

    # --- blog yazıları
    # Sitenin dilinden farklı dilde yazılmış yazılar (etiketi dil adı olanlar) blog listesine girmez, adresiyle açılır.
    tag_langs = {'English': 'en', 'Deutsch': 'de', 'Français': 'fr', 'Русский': 'ru', 'Hrvatski': 'hr'}
    posts = []
    old_images = ROOT / 'public' / 'site' / 'img' / 'canli'

    def local_images(html):
        # Eski sitedeki görsel: tasarımda dosya adının sonu, adresin md5'inin ilk 5 karakteridir. Biri tasarımda yoktur, yerine kullanılan görsel konur.
        def swap(m):
            found = sorted(old_images.glob('*-' + hashlib.md5(m[0].encode()).hexdigest()[:5] + '.webp'))
            name = found[0].name if found else 'cati-kenet-makineleri-a3cdc.webp' if '/151515.png-' in m[0] else None
            return '/site/img/canli/' + name if name else m[0]
        return re.sub(r'https://(?:www\.)?reiskenet\.com\.tr/images/product/[^"\s]+', swap, html)

    for q in json.loads((seed / 'posts.json').read_text(encoding='utf-8')):
        tag = q.get('card_tag') or q.get('tag') or ''
        body_lang = q.get('body_lang') or tag_langs.get(tag, '')
        if body_lang == q['lang']:
            body_lang = ''
        posts.append({
            'lang': q['lang'], 'slug': q['slug'], 'title': q['title'], 'tag': tag,
            'summary': q.get('excerpt') or '', 'cover_image': site_paths('"' + (q.get('img') or ''))[1:],
            'hero_image': site_paths('"' + (q.get('hero_img') or ''))[1:],
            'body_lang': body_lang,
            'html': local_images(clean_html(q.get('html') or '')),
            'meta_title': q.get('meta_title') or q['title'], 'meta_description': q.get('description') or '',
            'order': int(q.get('sort') or 0), 'in_list': bool(q.get('in_list', True)) and not body_lang,
        })

    # --- galeri ve videolar
    gallery = [{'image': site_paths('"' + g['path'])[1:], 'width': g['width'], 'height': g['height']}
               for g in json.loads((seed / 'gallery.json').read_text(encoding='utf-8'))]
    videos = [{'lang': v['lang'], 'youtube_id': v['youtube_id'], 'title': v['title'], 'is_short': bool(v['is_short']),
               'image': site_paths('"' + v['img'])[1:], 'width': v['img_w'], 'height': v['img_h']}
              for v in json.loads((seed / 'videos.json').read_text(encoding='utf-8'))]

    # --- menüler (mobil/üst menü, footer "Kurumsal", yasal bağlantılar)
    menus = []
    for lang, full in header_html.items():
        for i, a in enumerate(full.select('.mnav__main > li > a')):
            span = a.find('span')
            if span:
                span.extract()
            menus.append({'lang': lang, 'location': 'primary', 'title': text(a), 'url': norm(a.get('href')), 'position': i + 1})
        navs = full.select('footer nav')
        if len(navs) > 1:
            for i, a in enumerate(navs[1].select('a')):
                menus.append({'lang': lang, 'location': 'footer', 'title': text(a), 'url': norm(a.get('href')), 'position': i + 1})
        for i, a in enumerate(full.select('.footer__bar span a')):
            menus.append({'lang': lang, 'location': 'legal', 'title': text(a), 'url': norm(a.get('href')), 'position': i + 1})

    # --- 301 yönlendirmeleri (eski canlı adresler)
    redirects = []
    red_php = design / 'kaynak' / 'laravel' / 'routes' / 'redirects.php'
    if red_php.exists():
        for frm, to in re.findall(r'"([^"]+)"\s*=>\s*"([^"]+)"', red_php.read_text(encoding='utf-8')):
            redirects.append({'from': frm, 'to': to})

    # --- dil metinleri: TR → EN/DE sözlüğü (şablonlarda kullanılan anahtarlar seeder'da süzülür)
    dictionary = load_dictionary(design)
    strings = json.loads((seed / 'strings.json').read_text(encoding='utf-8'))['t']
    for key in strings['tr']:
        tr = strings['tr'][key]
        if isinstance(tr, str) and '<' not in tr:
            dictionary.setdefault(tr, {'en': strings['en'].get(key, ''), 'de': strings['de'].get(key, '')})

    # Tasarımda yönlendirmesi olmayan eski adres (R-Pro Run)
    run = 'r-pro-run-cati-kenet-makinesi'
    for prefix in ('/urun/', '/', '/cati-kenet-makineleri/'):
        if not any(r['from'] == prefix + run for r in redirects):
            redirects.append({'from': prefix + run, 'to': '/urunler/cati-kenet-makineleri/' + run})

    def dump(name, data):
        (OUT / f'{name}.json').write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding='utf-8')

    # Tasarımın EN / DE sayfaları Türkçe R-Pro broşürüne bağlıdır; yerine eski sitedeki İngilizce / Almanca katalog konur.
    def own_catalogue(rows):
        for row in rows:
            new = {'en': ('r-pro-catalogue-2026-en.pdf', 'PDF · 2.7 MB'), 'de': ('r-pro-katalog-2026-de.pdf', 'PDF · 2,1 MB')}.get(row['lang'])
            if new:
                raw = json.dumps(row, ensure_ascii=False).replace('/site/dokuman/r-pro-brosur.pdf', '/site/dokuman/' + new[0])
                row.update(json.loads(re.sub(r'PDF · 4[.,]7 MB', new[1], raw)))

    own_catalogue(out_pages)
    own_catalogue(products)
    dump('pages', out_pages)
    dump('product_categories', categories)
    dump('products', products)
    dump('posts', posts)
    dump('gallery', gallery)
    dump('videos', videos)
    dump('menus', menus)
    dump('redirects', redirects)
    dump('dictionary', dictionary)
    print(f'{len(out_pages)} sayfa, {len(categories)} kategori, {len(products)} ürün, {len(posts)} yazı, '
          f'{len(menus)} menü öğesi, {len(redirects)} yönlendirme, {len(dictionary)} sözlük girdisi → {OUT.relative_to(ROOT)}')


if __name__ == '__main__':
    main()
