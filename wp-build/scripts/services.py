"""Builds the service pages from Elementor's own widgets (containers, Heading, Text Editor, Image,
Button), so every title, paragraph, photo, icon, button and link can be edited in Elementor. No HTML
or Shortcode widgets. It replaces the HTML widgets each page was first built with (one per design
section) and keeps the same look: the styles are in theme/assets/css/mt-services.css, keyed on the
mts-* classes set here, loaded on every page by one line in Appearance > Customize > Additional CSS:
    @import url("/wp-content/themes/microtec-child/assets/css/mt-services.css?v=1");
(bump ?v= after changing the file). Icons are transparent PNGs in the media library (SVG uploads are blocked).

    python3 services.py design   ->  sections/design.native.json  (the elements array for set-content)
"""

import json, os, sys
from guides import Ids, con, w, heading, text

U = 'https://microteceng.wsdfy.com/wp-content/uploads/'
SHIELD = {'id': 1257, 'url': U + '2026/12/service-shield.png', 'alt': ''}
PHONE, TEL = '03 9792 2243', 'tel:0397922243'


def link(url, external=False):
    return {'url': url, 'is_external': 'on' if external else '', 'nofollow': ''}


def hero(ids, title, intro, img, crumbs):
    trail = ''.join(f'<a href="{u}">{t}</a><span>/</span>' for t, u in crumbs)
    bars = con(ids, 'mts-hero-bars', [con(ids, 'mts-hero-bar', []) for _ in range(3)], direction='row')
    words = con(ids, 'mts-hero-text', [
        text(ids, 'mts-crumbs', f'<p>{trail}<strong>{title}</strong></p>'),
        heading(ids, 'mts-title', title, 'h1'),
        text(ids, 'mts-intro', f'<p>{intro}</p>'),
    ])
    photo = w(ids, 'image', 'mts-hero-img', image=img, image_size='full')
    inner = con(ids, 'mts-hero-inner', [words, photo], direction='row')
    return con(ids, 'mts mts-hero mtp-hero', [bars, inner], _title='01 Services Hero')


def features(ids, kicker, title, lead, note, items, section_title):
    head = con(ids, 'mts-features-head', [
        heading(ids, 'mts-kicker', kicker, 'div'),
        heading(ids, 'mts-h2', title, 'h2'),
        text(ids, 'mts-lead', f'<p>{lead}</p>'),
        con(ids, 'mts-note', [
            w(ids, 'image', 'mts-note-icon', image=SHIELD, image_size='full'),
            text(ids, 'mts-note-text', f'<p>{note}</p>'),
        ]),
    ])
    rows = []
    for n, (name, desc) in enumerate(items, 1):
        words = [heading(ids, 'mts-item-title', name, 'h3')]
        if desc:
            words.append(text(ids, 'mts-item-desc', f'<p>{desc}</p>'))
        rows.append(con(ids, 'mts-item', [
            heading(ids, 'mts-num', f'{n:02d}', 'div'),
            con(ids, 'mts-item-text', words),
        ], direction='row'))
    inner = con(ids, 'mts-features-inner', [head, con(ids, 'mts-list', rows)], direction='row')
    return con(ids, 'mts mts-features', [inner], _title=section_title)


def cta(ids, title, sub):
    card = con(ids, 'mts-cta-card', [
        con(ids, 'mts-cta-bars', [con(ids, 'mts-cta-bar', []) for _ in range(3)], direction='row'),
        con(ids, 'mts-cta-text', [
            heading(ids, 'mts-cta-title', title, 'div'),
            heading(ids, 'mts-cta-sub', sub, 'div'),
        ]),
        con(ids, 'mts-cta-actions', [
            w(ids, 'button', 'mts-cta-btn', text='Contact Us →', link=link('/contact/')),
            heading(ids, 'mts-cta-or', 'or call', 'div'),
            heading(ids, 'mts-cta-phone', PHONE, 'div', TEL),
        ], direction='row'),
    ], direction='row')
    return con(ids, 'mts mts-cta', [con(ids, 'mts-cta-wrap', [card])], _title='CTA')


def design(ids):
    return [
        hero(ids, 'Design Services',
             "Since 2007 Microtec's engineers have been designing and manufacturing customised solutions for customer's machinery.",
             {'id': 1034, 'url': U + '2026/10/design-services-hero-pcb.jpg',
              'alt': 'Technician working on a circuit board with a fine-tip probe'},
             [('Home', '/'), ('Our Services', '/#services')]),
        features(ids, 'Design and manufacture',
                 'Some of the products we have designed and manufactured include:',
                 'Our clients have ranged from small one man operations to large multinationals.  Designs are often '
                 'requested to solve specific site requirements or safety issues.',
                 'Our experience in working with electronics used in plant and equipment has given our engineers the '
                 'expertise to ensure that all designs are robust, reliable and made to withstand harsh conditions.',
                 [
                     ('GPS based geofence system', 'to prevent cranes from hitting power lines and other obstacles on a railway '
                      'station construction site for McConnell Dowell.  The same system was also used in Sydney during '
                      'construction works for their desalination plant.'),
                     ('Light control modules', 'to allow customers to easily interface the crane safety computer to external '
                      'warning lights to alert personnel on site when the crane is operating near capacity or in alarm '
                      'situations.  These modules have been installed on thousands of machines to meet crane safe requirements.'),
                     ('Jib stow detection systems', 'to alert operators of faults in storing a jib to the side of a crane to '
                      "prevent jibs from accidentally falling off.  This was in response to a request from one of Boom Logistics' "
                      'branches to solve a problem they had on a mining site.'),
                     ('External LED warning lights', 'for cranes to satisfy crane safe requirements.  Designed to be long lasting '
                      'and maintenance free in our harsh Australian conditions.'),
                     ('Height limiting systems', 'to prevent collision with overhead powerlines.'),
                     ('Crane alarm latching systems', 'designed for Thiess to comply with their OH &amp; S requirements.'),
                     ('Hi rail operating system', "designed for a client to allow operators to correctly set up and pack up a "
                      "vehicle's railway track guidance system by automating the operations and monitoring pressures on the "
                      'hi rail tracks.'),
                     ('Design and fit Radio Remote Control Systems', ''),
                 ], '02 Design projects'),
        cta(ids, 'Have a site requirement or safety issue to solve?',
            'Feel free to contact our office for further information.'),
    ]


PAGES = {'design': design}

if __name__ == '__main__':
    key = sys.argv[1] if len(sys.argv) > 1 else 'design'
    els = PAGES[key](Ids(f'{key}-native'))
    here = os.path.dirname(os.path.abspath(__file__))
    json.dump(els, open(os.path.join(here, '..', 'sections', f'{key}.native.json'), 'w'), ensure_ascii=False, indent=1)

    def count(items, c):
        for e in items:
            k = e.get('widgetType', e['elType'])
            c[k] = c.get(k, 0) + 1
            count(e['elements'], c)
        return c
    c = count(els, {})
    assert not ({'html', 'shortcode'} & set(c)), 'HTML or Shortcode widget in the tree'
    print(c, len(json.dumps(els, ensure_ascii=False, separators=(',', ':'))))
