"""Builds the service pages from Elementor's own widgets (containers, Heading, Text Editor, Image,
Button), so every title, paragraph, photo, icon, button and link can be edited in Elementor. No HTML
or Shortcode widgets. It replaces the HTML widgets each page was first built with (one per design
section) and keeps the same look: the styles are in theme/assets/css/mt-services.css and
mt-services-2.css (the load, crane, EWP, integration and radio pages), keyed on the
mts-* classes set here, loaded on every page by Appearance > Customize > Additional CSS, which holds:
    @import url("/wp-content/themes/microtec-child/assets/css/mt-services.css?v=3");
    @import url("/wp-content/themes/microtec-child/assets/css/mt-services-2.css?v=1");
    /* Services pages: keep the tile-section intro beside its heading (Elementor sets max-width:100% on widgets) */
    .elementor .mts .e-con > .elementor-widget.mts-tiles-intro { max-width: 440px; }
(bump ?v= after changing a file; move that last rule into mt-services-2.css the next time it is replaced). Icons are transparent PNGs in the media library (SVG uploads are blocked).

    python3 services.py design   ->  sections/design.native.json  (the elements array for set-content)
"""

import json, os, sys
from guides import Ids, con, w, heading, text

U = 'https://microteceng.wsdfy.com/wp-content/uploads/'
SHIELD = {'id': 1257, 'url': U + '2026/12/service-shield.png', 'alt': ''}
DOWNLOAD = {'id': 1262, 'url': U + '2026/12/service-download.png', 'alt': ''}
PIN = {'id': 1263, 'url': U + '2026/12/service-pin.png', 'alt': ''}
PHONE, TEL = '03 9792 2243', 'tel:0397922243'


def link(url, external=False):
    return {'url': url, 'is_external': 'on' if external else '', 'nofollow': ''}


def hero(ids, title, intro, img, crumbs, photo='photo', stack=False):
    """photo: 'photo' (cropped 4:3 frame), 'card' (whole diagram on a white card) or 'wide' (card, image up to
    1100px, under the text). stack puts the photo under the text instead of beside it."""
    trail = ''.join(f'<a href="{u}">{t}</a><span>/</span>' for t, u in crumbs)
    bars = con(ids, 'mts-hero-bars', [con(ids, 'mts-hero-bar', []) for _ in range(3)], direction='row')
    words = con(ids, 'mts-hero-text', [
        text(ids, 'mts-crumbs', f'<p>{trail}<strong>{title}</strong></p>'),
        heading(ids, 'mts-title', title, 'h1'),
        text(ids, 'mts-intro', f'<p>{intro}</p>'),
    ])
    cls = {'photo': 'mts-hero-img', 'card': 'mts-hero-card', 'wide': 'mts-hero-card mts-hero-card-wide'}[photo]
    pic = w(ids, 'image', cls, image=img, image_size='full')
    inner = con(ids, 'mts-hero-inner' + (' mts-hero-stack' if stack else ''), [words, pic],
                direction='column' if stack else 'row')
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


def head(ids, kicker, title):
    return con(ids, 'mts-head', [heading(ids, 'mts-kicker', kicker, 'div'), heading(ids, 'mts-h2', title, 'h2')])


def photo_cards(ids, kicker, title, cards, tags_label, tags, section_title):
    grid = con(ids, 'mts-cards', [
        con(ids, 'mts-card', [
            w(ids, 'image', 'mts-card-img', image=img, image_size='large'),
            con(ids, 'mts-card-text', [
                heading(ids, 'mts-card-num', f'{n:02d}', 'div'),
                heading(ids, 'mts-card-title', name, 'h3'),
            ], direction='row'),
        ])
        for n, (name, img) in enumerate(cards, 1)
    ], direction='row')
    box = con(ids, 'mts-tags-box', [
        heading(ids, 'mts-label', tags_label, 'div'),
        con(ids, 'mts-tags', [heading(ids, 'mts-tag', t, 'div') for t in tags], direction='row'),
    ])
    inner = con(ids, 'mts-section-inner', [head(ids, kicker, title), grid, box])
    return con(ids, 'mts mts-photos', [inner], _title=section_title)


def panel(ids, kicker, title, body, button, button_url, label, address, section_title):
    text_col = con(ids, 'mts-panel-text', [
        heading(ids, 'mts-kicker', kicker, 'div'),
        heading(ids, 'mts-h2', title, 'h2'),
        text(ids, 'mts-lead', f'<p>{body}</p>'),
        con(ids, 'mts-btn-row', [
            con(ids, 'mts-dl-btn', [
                w(ids, 'image', 'mts-dl-icon', image=DOWNLOAD, image_size='full'),
                heading(ids, 'mts-dl-label', button, 'div'),
            ], direction='row', html_tag='a', link=link(button_url)),
        ], direction='row'),
    ])
    card = con(ids, 'mts-sendto', [
        w(ids, 'image', 'mts-sendto-icon', image=PIN, image_size='full'),
        con(ids, 'mts-sendto-text', [
            heading(ids, 'mts-label', label, 'div'),
            heading(ids, 'mts-sendto-addr', address, 'div'),
        ]),
    ], direction='row')
    inner = con(ids, 'mts-panel-inner', [text_col, card], direction='row')
    return con(ids, 'mts mts-panel', [inner], _title=section_title)


def repairs(ids):
    return [
        hero(ids, 'Electronic Repair Services',
             'Microtec Engineering has been providing professional electronic repair services for plant and equipment '
             'since 2000.  We regularly repair electronic parts in mobile cranes, forestry machinery, excavators, load '
             'systems and control systems.  We provide component level repairs to all types of electronic systems with '
             'through hole and surface mount repair capabilities.',
             {'id': 105, 'url': U + '2026/10/repairs-board-hd.jpg', 'alt': 'Electronic Repairs photo'},
             [('Home', '/'), ('Our Services', '/#services')]),
        photo_cards(ids, 'What we repair', 'Some of the electronic services we provide include:', [
            ('Component level board repairs', {'id': 101, 'url': U + '2026/10/pexels-photo-2136243.jpeg', 'alt': 'Component level board repairs'}),
            ('On site troubleshooting', {'id': 99, 'url': U + '2026/10/pexels-photo-14319099.jpeg', 'alt': 'On site troubleshooting'}),
            ('Load system sales and calibrations', {'id': 102, 'url': U + '2026/10/pexels-photo-33488902.jpeg', 'alt': 'Load system sales and calibrations'}),
        ], 'We regularly repair electronic parts in',
            ['Mobile cranes', 'Forestry machinery', 'Excavators', 'Load systems', 'Control systems'], '02 Repair services'),
        panel(ids, 'Sending a repair', 'Job Information Sheet',
              'When sending us a component for repair please print off and fill in the following Job Information Sheet '
              'to send with your unit.', 'Job Information Sheet', '/contact/',
              'Send to:', '16-18 Maxwell St, Dandenong South VIC 3175', '03 Job sheet'),
        cta(ids, 'Need a component repaired or troubleshooting on site?',
            'Feel free to contact our office for further information.'),
    ]


ICON_FILE = {'radio': 'svc-radio2', 'shield': 'svc-shield2', 'truck': 'svc-truck2', 'wrench': 'svc-wrench2'}
ICON_ID = {'bars': 1268, 'beacon': 1269, 'bell': 1270, 'canbus': 1271, 'chip': 1272, 'conveyor': 1273, 'crane': 1274,
           'height': 1275, 'jib': 1276, 'printer': 1277, 'pulse': 1278, 'bulb': 1279, 'radio': 1290, 'shield': 1291,
           'sliders': 1282, 'swap': 1283, 'tower': 1284, 'tree': 1285, 'truck': 1292, 'winch': 1287, 'wrench': 1289}


def icon(name):
    return {'id': ICON_ID[name], 'url': U + '2026/12/' + ICON_FILE.get(name, 'svc-' + name) + '.png', 'alt': ''}


def media(mid, path, alt):
    return {'id': mid, 'url': U + path, 'alt': alt}


def bars(ids):
    return con(ids, 'mts-bars', [con(ids, 'mts-bar', []) for _ in range(3)], direction='row')


def ico(ids, name, light):
    """Icon tile: white tile with a blue icon (light) or a blue gradient tile with the icon shown white."""
    return w(ids, 'image', 'mts-ico' + (' mts-ico-light' if light else ''), image=icon(name), image_size='full')


def link_cards(ids, kicker, cards, section_title):
    """Cards linking to sub pages: photo, number, title and a "View more" footer (Load Systems)."""
    grid = []
    for n, (name, url, img, white) in enumerate(cards, 1):
        grid.append(con(ids, 'mts-lc', [
            w(ids, 'image', 'mts-lc-img' + (' mts-lc-img-white' if white else ''), image=img, image_size='large'),
            con(ids, 'mts-lc-body', [
                heading(ids, 'mts-tile-num', f'{n:02d}', 'div'),
                heading(ids, 'mts-lc-title', name, 'h3'),
                con(ids, 'mts-lc-foot', [
                    heading(ids, 'mts-lc-more', 'View more', 'div'),
                    heading(ids, 'mts-lc-arrow', '→', 'div'),
                ], direction='row'),
            ]),
        ], html_tag='a', link=link(url)))
    inner = con(ids, 'mts-lc-inner', [heading(ids, 'mts-kicker', kicker, 'div'), con(ids, 'mts-lc-grid', grid, direction='row')])
    return con(ids, 'mts mts-white', [inner], _title=section_title)


def stat_split(ids, kicker, lead, body, label, number, caption, section_title):
    """Text beside a blue card with one big figure (loader: weighing accuracy 1%)."""
    words = con(ids, 'mts-stat-text', [
        heading(ids, 'mts-kicker', kicker, 'div'),
        text(ids, 'mts-stat-lead', f'<p>{lead}</p>'),
        text(ids, 'mts-stat-body', f'<p>{body}</p>'),
    ])
    card = con(ids, 'mts-stat-card', [
        bars(ids),
        heading(ids, 'mts-stat-label', label, 'div'),
        heading(ids, 'mts-stat-num', number, 'div'),
        heading(ids, 'mts-stat-caption', caption, 'div'),
    ])
    return con(ids, 'mts mts-white', [con(ids, 'mts-stat', [words, card], direction='row')], _title=section_title)


def icon_features(ids, kicker, items, section_title):
    """Grey section: tiles with an icon and one line of text; the first tile is blue."""
    tiles = [con(ids, 'mts-tile' + (' mts-tile-hl' if n == 0 else ''), [
        ico(ids, name, n == 0),
        text(ids, 'mts-feat-text', f'<p>{words}</p>'),
    ]) for n, (name, words) in enumerate(items)]
    inner = con(ids, 'mts-feat-inner', [heading(ids, 'mts-kicker', kicker, 'div'),
                                         con(ids, 'mts-feat-grid', tiles, direction='row')])
    return con(ids, 'mts mts-grey', [inner], _title=section_title)


def tile_grid(ids, kicker, title, intro, items, section_title):
    """Grey section: heading row, then numbered tiles with icon, title and text; the first tile is blue."""
    tiles = [con(ids, 'mts-tile mts-lift' + (' mts-tile-hl' if n == 1 else ''), [
        con(ids, 'mts-tile-top', [ico(ids, name, n == 1), heading(ids, 'mts-tile-num', f'{n:02d}', 'div')], direction='row'),
        heading(ids, 'mts-tile-title', t, 'h3'),
        text(ids, 'mts-tile-desc', f'<p>{d}</p>'),
    ]) for n, (name, t, d) in enumerate(items, 1)]
    top = con(ids, 'mts-tiles-head', [
        con(ids, 'mts-tiles-title', [heading(ids, 'mts-kicker', kicker, 'div'), heading(ids, 'mts-h2', title, 'h2')]),
        text(ids, 'mts-tiles-intro', f'<p>{intro}</p>'),
    ], direction='row')
    inner = con(ids, 'mts-tiles-inner', [top, con(ids, 'mts-tiles', tiles, direction='row')])
    return con(ids, 'mts mts-grey', [inner], _title=section_title)


def chip_split(ids, kicker, lead, chips, caption, section_title):
    """Statement beside a blue card with option chips; chips = [(label, highlighted, bordered)]."""
    words = con(ids, 'mts-chip-text', [heading(ids, 'mts-kicker', kicker, 'div'), text(ids, 'mts-chip-lead', f'<p>{lead}</p>')])
    card = con(ids, 'mts-chip-card', [
        bars(ids),
        con(ids, 'mts-chips', [heading(ids, 'mts-chip' + (' mts-chip-on' if on else '') + (' mts-chip-bd' if bd else ''), t, 'div')
                               for t, on, bd in chips], direction='row'),
        heading(ids, 'mts-chip-caption', caption, 'div'),
    ])
    return con(ids, 'mts mts-white', [con(ids, 'mts-chip-split', [words, card], direction='row')], _title=section_title)


def quote_band(ids, title, body, section_title):
    card = con(ids, 'mts-quote-card', [bars(ids), heading(ids, 'mts-quote-title', title, 'div'),
                                       text(ids, 'mts-quote-text', f'<p>{body}</p>')], direction='row')
    return con(ids, 'mts mts-white', [con(ids, 'mts-quote', [card])], _title=section_title)


def dark_list(ids, img, badge_icon, badge, kicker, title, items, section_title):
    """Dark section: photo with a badge beside a list that highlights one item at a time. The list keeps the
    mtp-ewp-list / mtp-ewp-item classes that mt-pages.js cycles (adds is-active every 3 seconds)."""
    media_col = con(ids, 'mts-dark-media', [
        con(ids, 'mts-dark-accent', []),
        w(ids, 'image', 'mts-dark-img', image=img, image_size='large'),
        con(ids, 'mts-badge', [
            w(ids, 'image', 'mts-badge-ico', image=icon(badge_icon), image_size='full'),
            heading(ids, 'mts-badge-text', badge, 'div'),
        ], direction='row'),
    ])
    rows = []
    for n, (name, t, d) in enumerate(items, 1):
        words = [heading(ids, 'mts-ewp-title', t, 'h3')]
        if d:
            words.append(heading(ids, 'mts-ewp-desc', d, 'div'))
        rows.append(con(ids, 'mts-ewp-item mtp-ewp-item', [
            con(ids, 'mts-ewp-bar', []),
            w(ids, 'image', 'mts-ewp-ico', image=icon(name), image_size='full'),
            con(ids, 'mts-ewp-text', words),
            heading(ids, 'mts-ewp-num', f'{n:02d}', 'div'),
        ], direction='row'))
    text_col = con(ids, 'mts-dark-text', [
        con(ids, 'mts-head', [heading(ids, 'mts-kicker mts-kicker-light', kicker, 'div'),
                              heading(ids, 'mts-h2 mts-h2-light', title, 'h2')]),
        con(ids, 'mts-ewp mtp-ewp-list', rows),
    ])
    inner = con(ids, 'mts-dark-inner', [media_col, text_col], direction='row')
    return con(ids, 'mts mts-dark', [con(ids, 'mts-dark-grid', []), inner], _title=section_title)


HOME_SVC = [('Home', '/'), ('Our Services', '/#services')]
LOAD_SVC = HOME_SVC + [('Load Systems', '/services/load-systems/')]
CONTACT_SUB = 'Feel free to contact our office for further information.'
CALL_SUB = 'Call us to arrange an appointment to discuss your requirements.'
TOUGH = ('Our experience in working with electronics used in plant and equipment has given our engineers the expertise to '
         'ensure that all designs are robust, reliable and made to withstand harsh conditions.')
LOADER_IMG = media(104, '2026/10/pexels-photo-28442180.jpeg', 'Front End Loader and Excavator Weighing Systems photo')
FORK_DIA = media(107, '2026/10/forklift-weighing-diagram.jpg', 'Fork lift weighing system: weighing indicator / display, printer / reader, hydraulic pressure sensors and sensor / transducer')
TELE_DIA = media(108, '2026/10/telehandler-diagram.jpg', 'Telescopic handler LMI system: angle &amp; length reel, pressure sensors, camera, CAN bus head, roll &amp; pitch sensor and display on CAN bus')
CRANE_IMG = media(102, '2026/10/pexels-photo-33488902.jpeg', 'Crane fitted with Microtec safety system')


def load(ids):
    return [
        hero(ids, 'Load Systems', '', media(33, '2026/10/pexels-photo-4705088.jpeg', 'Load Systems photo'), HOME_SVC),
        link_cards(ids, 'Load Systems', [
            ('Front End Loader and Excavator Weighing Systems', '/services/load-systems/loader-excavator-weighing/', LOADER_IMG, False),
            ('Forklift Weighing Systems', '/services/load-systems/forklift-weighing/', dict(FORK_DIA, alt='Forklift Weighing Systems photo'), True),
            ('Telescopic Handler', '/services/load-systems/telescopic-handler/', dict(TELE_DIA, alt='Telescopic Handler photo'), True),
            ('Crane Safety Systems', '/services/load-systems/crane-safety-systems/', dict(CRANE_IMG, alt='Crane Safety Systems photo'), False),
        ], '02 Load systems'),
        cta(ids, 'Need a load system for your machine?', CONTACT_SUB),
    ]


def loader(ids):
    return [
        hero(ids, 'Front End Loader and Excavator Weighing Systems',
             'This product is the result of many years of experience in the front end loader weighing field.',
             media(109, '2026/10/loader-weighing-diagram.jpg', 'Wheel loader weighing system: colour graphic display, junction box, angle sensors and pressure sensors'),
             LOAD_SVC, photo='wide', stack=True),
        stat_split(ids, 'Why it matters',
                   'It is essential for quarries and mines without weigh bridges or is ideal as a backup when the loading area is far from the weigh bridge.',
                   'The front end loader weighing systems speed up the loading operation and achieve maximum filling capacity of the truck and avoid truck over loads and under loads as well as reducing laps to weigh bridges.',
                   'Weighing accuracy', '1%', 'Weighing accuracy can be within 1%.', '02 Loader weighing'),
        icon_features(ids, 'Features &amp; options', [
            ('bars', 'The system stores and manages daily totals and can track different materials on the same truck.'),
            ('pulse', 'Dynamic and static systems are available.'),
            ('printer', 'Options such as printers and data management software are also available.'),
        ], '03 Features'),
        cta(ids, 'Talk to us about loader weighing', CONTACT_SUB),
    ]


def forklift(ids):
    return [
        hero(ids, 'Forklift Weighing System',
             'The forklift weighing systems are the result of over 20 years of experience in weighing systems for fork lifts, front end loaders and excavators.',
             FORK_DIA, LOAD_SVC, photo='card'),
        chip_split(ids, 'On board weighing',
                   'By having an accurate on board weighing system you can increase productivity and efficiency while reducing the risk of overload.',
                   [('Dynamic', True, False), ('Static', False, True), ('Optional printer', False, True)],
                   'Dynamic and static configurations are available with optional printer.', '02 Forklift weighing'),
        cta(ids, 'Talk to us about forklift weighing', CONTACT_SUB),
    ]


def telehandler(ids):
    return [
        hero(ids, 'Telescopic Handler',
             'The Telescopic Handler LMI systems are rated capacity limiting systems designed to meet Australian OH&amp;S requirements while being durable and easy to use.',
             TELE_DIA, LOAD_SVC, photo='card'),
        chip_split(ids, 'OEM build or retrofit',
                   'The system can be integrated as part of an OEM build or installed as a retrofit system.',
                   [('In built cameras', True, True), ('Attachment sensing', False, True)],
                   'The system is fully customisable with unlimited options such as in built cameras, attachment sensing etc.', '02 Telehandler'),
        cta(ids, 'Talk to us about telescopic handler LMI systems', CONTACT_SUB),
    ]


def crane(ids):
    return [
        hero(ids, 'Crane Safety Systems',
             'Specialist design and fitting of machine controlled systems. From load monitoring to warning lights and powerline protection, we help keep cranes, operators and sites safe.',
             CRANE_IMG, LOAD_SVC),
        tile_grid(ids, 'What we design and fit', 'Safety systems built around your crane',
                  'Every system is specified, fitted and calibrated by our engineers to suit your machine and your site.', [
                      ('crane', 'Load monitoring systems', 'Rated capacity and load monitoring so operators know exactly what the crane is lifting.'),
                      ('bulb', 'Light control modules', 'Interface the crane safety computer to external warning lights to alert personnel when the crane is near capacity or in alarm.'),
                      ('beacon', 'External LED warning lights', 'Long lasting, maintenance free lights built for harsh Australian conditions.'),
                      ('height', 'Height limiting systems', 'Prevent collision with overhead powerlines.'),
                      ('jib', 'Jib stow detection', 'Alert operators to faults when stowing a jib, preventing it from accidentally falling off.'),
                      ('bell', 'Alarm latching systems', 'Latch alarm events so they are acknowledged, supporting site OH&amp;S requirements.'),
                  ], '02 Crane safety'),
        quote_band(ids, 'Robust, reliable and made to withstand harsh conditions.', TOUGH, '03 Built for site'),
        cta(ids, 'Need a safety system designed or fitted to your crane?', CONTACT_SUB),
    ]


def ewp(ids):
    return [
        hero(ids, 'Elevated Work Platform Control Systems (EWP)',
             'Our EWP systems are EN280 compliant and fully customisable to suit your requirements.  Using CanBus technology '
             'minimises wiring, increases reliability and makes troubleshooting simpler.  Unlimited options and features are '
             'available such as radio control instead of fixed controls, data logging etc.',
             media(106, '2026/10/ewp-schematic.jpg', 'EWP control system layout: camera at platform, monitor in bucket, antenna / GPS unit, work lights, control valve unit and power unit'),
             HOME_SVC, photo='card', stack=True),
        dark_list(ids, media(103, '2026/10/pexels-photo-33694019-scaled.jpeg', 'EWP control box or platform controls'),
                  'shield', 'EN280 compliant', 'EWP control systems', 'Unlimited options and features are available', [
                      ('shield', 'EN280 compliant', ''),
                      ('sliders', 'Fully customisable to suit your requirements', ''),
                      ('canbus', 'CanBus technology', 'Minimises wiring, increases reliability and makes troubleshooting simpler.'),
                      ('radio', 'Radio control instead of fixed controls', ''),
                      ('bars', 'Data logging', ''),
                  ], '02 EWP'),
        cta(ids, 'Talk to us about an EWP control system', CONTACT_SUB),
    ]


def integration(ids):
    return [
        hero(ids, 'System Integration',
             'Design and fitting of machine control systems. We integrate electronics and safety systems across your machine, '
             'from custom control electronics to radio remotes, load systems and crane safety systems.',
             media(30, '2026/10/pexels-photo-31580848-scaled.jpeg', 'Machine control system integration'), HOME_SVC),
        tile_grid(ids, 'What we design and fit', 'Machine control systems, designed and fitted',
                  'We can assist you to customise a system to suit your needs.', [
                      ('chip', 'Customised machine control electronics', 'Custom electronic products and systems designed and manufactured for your machinery since 2007.'),
                      ('shield', 'Safety systems', 'Load monitoring, light control modules, warning lights, height limiting and alarm latching systems.'),
                      ('radio', 'Radio remote control', 'Radio control to complement your existing safety systems and controls, or to replace them.'),
                      ('bars', 'Load systems', 'Weighing systems for front end loaders, excavators, forklifts and telescopic handlers.'),
                      ('canbus', 'CanBus control systems', 'CanBus technology minimises wiring, increases reliability and makes troubleshooting simpler.'),
                      ('wrench', 'Complete installation', 'The full scope of work, including electronics, hydraulics, pneumatics and mechanical installation.'),
                  ], '02 Integration'),
        features(ids, 'How we work', 'From your requirements to a fitted, working system',
                 'Every system is specified, fitted and calibrated by our engineers to suit your machine and your site.',
                 'Robust, reliable and made to withstand harsh conditions. Our experience with electronics used in plant and equipment goes into every design.', [
                     ('Discuss your requirements', 'Call us to arrange an appointment so we can understand your machine, your site and what the system needs to do.'),
                     ('Design', 'Custom electronics and control systems designed and manufactured for your machinery.'),
                     ('Supply and fit', 'The complete supply and installation, covering electronics, hydraulics, pneumatics and mechanical installation.'),
                     ('Calibrate', 'Systems are calibrated by our engineers to suit your machine and your site.'),
                 ], '03 How we work'),
        cta(ids, 'Need a machine control system designed and fitted?', CALL_SUB),
    ]


def radio(ids):
    return [
        hero(ids, 'Radio Control Systems',
             'We supply and fit radio control systems to all types of machinery. From simple on/off functions to full proportional '
             'and digital control of machines, radio remote systems can save time and money by increasing your efficiency.',
             media(417, '2026/10/radio-remote-systems.jpg', 'Radio remote control systems and the industries they are used in'), HOME_SVC),
        tile_grid(ids, 'What we supply and fit', 'Radio control for all types of machinery',
                  'Every system is customised to suit your machine and your needs.', [
                      ('radio', 'Supply and fit', 'Radio control systems supplied and fitted to all types of machinery.'),
                      ('sliders', 'On/off to full proportional control', 'From simple on/off functions to full proportional and digital control of machines.'),
                      ('canbus', 'Go wireless', 'Have an existing wired control system? We can design systems to complement your existing safety systems and controls.'),
                      ('swap', 'Replacement systems', 'Radio control systems designed to replace your existing control systems.'),
                      ('shield', 'Safety upgrades', 'Systems designed to upgrade your machine to meet current safety standards.'),
                      ('wrench', 'Complete installation', 'The full scope of work, including electronics, hydraulics, pneumatics and mechanical installation.'),
                  ], '02 Radio control'),
        dark_list(ids, media(153, '2026/10/pexels-photo-35693092.jpeg', 'Mobile crane fitted with radio remote control'),
                  'shield', 'Radio remote systems', 'Our installations', 'Our installations have included radio remote systems for:', [
                      ('winch', 'Winches on tow trucks', ''),
                      ('conveyor', 'Conveyor belts', ''),
                      ('tree', 'Chippers', ''),
                      ('crane', 'Mobile rough terrain cranes', ''),
                      ('truck', 'Crane trucks', ''),
                      ('tower', '40 metre travel towers', ''),
                  ], '03 Installations'),
        quote_band(ids, 'Customised to suit your needs.',
                   'Call us to arrange an appointment to discuss your requirements so that we can assist you to customise a system '
                   'to suit your needs. We can handle the complete supply and installation of systems covering the full scope of '
                   'work including electronics, hydraulics, pneumatics and mechanical installation.', '04 Customised'),
        cta(ids, 'Talk to us about a radio control system', CALL_SUB),
    ]


PAGES = {'design': design, 'repairs': repairs, 'load': load, 'loader': loader, 'forklift': forklift,
         'telehandler': telehandler, 'crane': crane, 'ewp': ewp, 'integration': integration, 'radio': radio}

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
