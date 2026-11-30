"""Builds the About Us page from Elementor's own widgets (containers, Heading, Text Editor, Image,
Button, Google Maps), so every title, paragraph, photo, icon and link can be edited in Elementor.
It replaces the four HTML widgets the page was first built with (one per design section) and keeps
the same look: the styles live at the end of theme/assets/css/mt-pages.css, keyed on the mta-*
classes set here. Icons are small transparent PNGs in the media library (SVG uploads are blocked
on the site), so they can be swapped from the media library too.

    python3 about.py   ->  sections/about.native.json  (the elements array for set-content)
"""

import json, os
from guides import Ids, con, w, heading, text

U = 'https://microteceng.wsdfy.com/wp-content/uploads/'
HERO_IMG = {'id': 98, 'url': U + '2026/10/pexels-photo-38190066.jpeg', 'alt': 'Microtec workshop or team photo'}
ASSIST_IMG = {'id': 99, 'url': U + '2026/10/pexels-photo-14319099.jpeg', 'alt': 'Technician working on machine electronics'}


def icon(media_id, name):
    return {'id': media_id, 'url': f'{U}2026/11/about-{name}.png', 'alt': ''}


SERVICES = [  # number, title, icon
    ('01', 'Breakdown services', icon(1239, 'breakdown')),
    ('02', 'Maintenance contracts', icon(1240, 'maintenance')),
    ('03', 'Retrofitting of safety systems', icon(1241, 'safety')),
    ('04', 'Insurance work', icon(1242, 'insurance')),
    ('05', 'Load systems', icon(1243, 'load')),
    ('06', 'Radio control systems', icon(1244, 'radio')),
    ('07', 'Customised full machine control electronics.', icon(1245, 'control')),
]

INTL = 'International: <a href="tel:+61397922243" style="white-space:nowrap">+61 3 9792 2243</a>'
DETAILS = [  # label, text editor html, icon
    ('Physical Address', '<p>16-18 Maxwell St<br>Dandenong South, Victoria, 3175</p>', icon(1246, 'address')),
    ('Phone', f'<p><a class="mta-strong" href="tel:0397922243">03 9792 2243</a></p><p>{INTL}</p>', icon(1247, 'phone')),
    ('Mailing Address', '<p>PO Box 4413<br>Dandenong Sth B.C., Victoria, Australia, 3164</p>', icon(1248, 'mail')),
    ('Email', '<p>Please fill in the form on the <a href="/contact/">contact us page</a><br>or<br>'
              '<a href="mailto:enquiries@microteceng.com.au">enquiries@microteceng.com.au</a></p>', icon(1248, 'mail')),
    ('Accounts', f'<p><a class="mta-strong" href="tel:0397922243">03 9792 2243</a></p><p>{INTL}</p>', icon(1249, 'accounts')),
    ('Company', '<p>ACN: 103 309 253<br>ABN: 26 103 309 253</p>', icon(1250, 'company')),
]


def link(url, external=False):
    return {'url': url, 'is_external': 'on' if external else '', 'nofollow': ''}


def image(ids, cls, img):
    return w(ids, 'image', cls, image=img, image_size='full')


def hero(ids):
    bars = con(ids, 'mta-hero-bars', [con(ids, 'mta-hero-bar', []) for _ in range(3)], direction='row')
    words = con(ids, 'mta-hero-text', [
        text(ids, 'mta-crumbs', '<p><a href="/">Home</a><span>/</span><strong>About Us</strong></p>'),
        heading(ids, 'mta-title', 'About our Company', 'h1'),
        text(ids, 'mta-intro', '<p>Since February 2000 Microtec Engineering has been assisting customers with plant and '
                               'equipment by providing specialist electronic services and repairs to their machinery.</p>'),
    ])
    inner = con(ids, 'mta-hero-inner', [words, image(ids, 'mta-hero-img', HERO_IMG)], direction='row')
    return con(ids, 'mta mta-hero mtp-hero', [bars, inner], _title='01 About Hero')


def story(ids):
    def year(cls, num, body):
        return con(ids, cls, [heading(ids, 'mta-year-num', num, 'div'), text(ids, 'mta-year-text', f'<p>{body}</p>')])
    head = con(ids, 'mta-head', [
        heading(ids, 'mta-kicker', 'Our story', 'div'),
        heading(ids, 'mta-h2', 'Over two decades of specialist electronics', 'h2'),
    ])
    years = con(ids, 'mta-years', [
        year('mta-year', '2000', 'Since February 2000 Microtec Engineering has been assisting customers with plant and '
                                 'equipment by providing specialist electronic services and repairs to their machinery.'),
        year('mta-year', '2007', 'In 2007 our company started designing custom electronic products and systems to '
                                 'assist customers with meeting changing safety standards.'),
        year('mta-year mta-today', 'Today', 'Today we provide a full range of services for plant and equipment.'),
    ], direction='row')
    inner = con(ids, 'mta-inner mta-story-inner', [head, years])
    return con(ids, 'mta mta-story', [inner], _title='02 Our Story')


def assist(ids):
    head = con(ids, 'mta-headrow', [
        con(ids, 'mta-head-col', [
            heading(ids, 'mta-kicker mta-kicker-light', 'What we do', 'div'),
            heading(ids, 'mta-h2 mta-h2-light', 'We can assist you with:', 'h2'),
        ]),
        text(ids, 'mta-lead', '<p>Today we provide a full range of services for plant and equipment.</p>'),
    ], direction='row')
    feature = con(ids, 'mta-feature', [
        image(ids, 'mta-feature-img', ASSIST_IMG),
        con(ids, 'mta-feature-shade', []),
        con(ids, 'mta-feature-text', [
            heading(ids, 'mta-feature-big', 'Since 2000', 'div'),
            heading(ids, 'mta-feature-sub', 'Plant & equipment', 'div'),
        ]),
    ])
    cards = [feature] + [
        con(ids, 'mta-service', [
            con(ids, 'mta-service-top', [
                image(ids, 'mta-service-icon', ico),
                heading(ids, 'mta-service-num', num, 'div'),
            ], direction='row'),
            heading(ids, 'mta-service-title', title, 'div'),
        ])
        for num, title, ico in SERVICES
    ]
    cards.append(con(ids, 'mta-help', [
        heading(ids, 'mta-help-kicker', 'Need help?', 'div'),
        con(ids, 'mta-help-row', [
            heading(ids, 'mta-help-title', 'View Our Services', 'div'),
            heading(ids, 'mta-help-arrow', '→', 'div'),
        ], direction='row'),
    ], html_tag='a', link=link('/#services')))
    grid = con(ids, 'mta-cards', cards, direction='row')
    inner = con(ids, 'mta-inner mta-assist-inner', [head, grid])
    return con(ids, 'mta mta-assist', [con(ids, 'mta-assist-grid', []), inner], _title='03 We can assist')


def details(ids):
    head = con(ids, 'mta-headrow', [
        con(ids, 'mta-head-col', [
            heading(ids, 'mta-kicker', 'Get in touch', 'div'),
            heading(ids, 'mta-h2', 'Company contact details', 'h2'),
        ]),
        w(ids, 'button', 'mta-btn', text='Contact Us →', link=link('/contact/')),
    ], direction='row')
    rows = con(ids, 'mta-rows', [
        con(ids, 'mta-row', [
            image(ids, 'mta-row-icon', ico),
            con(ids, 'mta-row-text', [heading(ids, 'mta-row-label', label, 'div'), text(ids, 'mta-row-value', html)]),
        ], direction='row')
        for label, html, ico in DETAILS
    ], direction='row')
    card = con(ids, 'mta-map-card', [
        con(ids, 'mta-map-dot', []),
        con(ids, 'mta-map-text', [
            heading(ids, 'mta-map-title', '16 Maxwell St', 'div'),
            heading(ids, 'mta-map-sub', 'Dandenong South VIC 3175, Australia', 'div'),
        ]),
    ], direction='row', html_tag='a',
        link=link('https://www.google.com/maps/search/?api=1&query=16+Maxwell+St+Dandenong+South+VIC+3175', True))
    mapbox = con(ids, 'mta-map', [
        w(ids, 'google_maps', 'mta-map-embed', address='16 Maxwell St, Dandenong South VIC 3175, Australia',
          zoom={'unit': 'px', 'size': 16, 'sizes': []}, height={'unit': 'px', 'size': 420, 'sizes': []}),
        card,
    ])
    grid = con(ids, 'mta-details-grid', [rows, mapbox], direction='row')
    inner = con(ids, 'mta-inner mta-details-inner', [head, grid])
    return con(ids, 'mta mta-details', [inner], _title='04 Contact details', _element_id='contact-details')


def build():
    ids = Ids('about-native')
    return [hero(ids), story(ids), assist(ids), details(ids)]


if __name__ == '__main__':
    here = os.path.dirname(os.path.abspath(__file__))
    els = build()
    json.dump(els, open(os.path.join(here, '..', 'sections', 'about.native.json'), 'w'), ensure_ascii=False, indent=1)

    def count(items, c):
        for e in items:
            k = e.get('widgetType', e['elType'])
            c[k] = c.get(k, 0) + 1
            count(e['elements'], c)
        return c
    print(count(els, {}), len(json.dumps(els, ensure_ascii=False, separators=(',', ':'))))
