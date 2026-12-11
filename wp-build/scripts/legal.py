"""Builds the legal pages (Privacy Policy, Website Terms of Use, Trading Terms & Conditions,
Returns Policy, Security Policy) in the look of the guide pages, from Elementor's own widgets:
containers, Heading, Text Editor and Button. Every section heading and paragraph is its own
widget, so the client can edit any of it in Elementor. The wording is the old site's
(legal_data.py); the look comes from mt-guides.css (mtg-* shared with the guides, mtl-* for the
legal text).

    python3 legal.py   ->  sections/legal.json  {page key: {title, slug, page_id, elements}}
"""

import json, os
from guides import Ids, con, w, heading, text, cta
from legal_data import PRIVACY, TERMS_OF_USE, TRADING, RETURNS, SECURITY

# key: (title, slug, existing page id or None, hero intro, data)
PAGES = {
    'privacy': ('Privacy Policy', 'privacy-policy', 3,
                'How Microtec Engineering uses and protects any information that you give us when you use this website.',
                PRIVACY),
    'terms-of-use': ('Website Terms of Use', 'terms-of-use', None,
                     'The terms and conditions that apply when you browse and use this website.',
                     TERMS_OF_USE),
    'trading-terms': ('Trading Terms & Conditions', 'trading-terms-conditions', None,
                      'The terms and conditions of trade for goods and services supplied by Emton Pty Ltd T/As Microtec Engineering.',
                      TRADING),
    'returns': ('Returns Policy', 'returns-policy', 12,
                'How returns work for parts supplied by Microtec Engineering.',
                RETURNS),
    'security': ('Security Policy', 'security-policy', None,
                 'How we keep the information we hold about you secure.',
                 SECURITY),
}


def block_html(b):
    kind = b[0]
    if kind == 'p':
        return f'<p>{b[1]}</p>'
    if kind == 'ul':
        return '<ul>' + ''.join(f'<li>{li}</li>' for li in b[1]) + '</ul>'
    if kind == 'cl':
        return f'<p class="mtl-cl"><span class="mtl-n">{b[1]}</span> {b[2]}</p>'
    if kind == 'sub':
        return f'<p class="mtl-sub"><span class="mtl-n">{b[1]}</span> {b[2]}</p>'
    if kind == 'cont':
        return f'<p class="mtl-cont">{b[1]}</p>'
    raise ValueError(kind)


def section(ids, title, blocks):
    parts = [heading(ids, 'mtl-h', title, 'h2')] if title else []
    parts.append(text(ids, 'mtl-text', ''.join(block_html(b) for b in blocks)))
    return con(ids, 'mtl-sec', parts)


def hero(ids, title, intro):
    left = con(ids, 'mtg-hero-text', [
        text(ids, 'mtg-crumbs', f'<p><a href="/">Home</a><span>/</span><strong>{title}</strong></p>'),
        heading(ids, 'mtg-title', title, 'h1'),
        text(ids, 'mtg-intro', f'<p>{intro}</p>'),
    ])
    inner = con(ids, 'mtg-hero-inner', [left], direction='row')
    return con(ids, 'mtg-hero mtp-hero mtl-hero', [inner], _title='Hero')


def build():
    out = {}
    for key, (title, slug, page_id, intro, data) in PAGES.items():
        ids = Ids('legal-' + key)
        card = con(ids, 'mtg-card mtl-card', [con(ids, 'mtg-card-body mtl-body', [section(ids, t, b) for t, b in data])])
        out[key] = {
            'title': title, 'slug': slug, 'page_id': page_id,
            'elements': [
                hero(ids, title, intro),
                con(ids, 'mtg-body', [con(ids, 'mtg-wrap mtl-wrap', [card])], _title='Policy text'),
                cta(ids, 'Questions about this page?'),
            ],
        }
    return out


if __name__ == '__main__':
    here = os.path.dirname(os.path.abspath(__file__))
    data = build()
    path = os.path.join(here, '..', 'sections', 'legal.json')
    json.dump(data, open(path, 'w'), ensure_ascii=False, indent=1)
    for k, v in data.items():
        print(k, v['slug'], v['page_id'], len(json.dumps(v['elements'])))
