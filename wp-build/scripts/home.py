"""Builds the homepage from Elementor's own widgets (containers, Heading, Text Editor, Image, Button),
so every title, paragraph, photo, icon, button and link can be edited in Elementor. The only
non-native widget left is a Shortcode widget holding the Contact Form 7 form (Elementor free has
no form widget).

The design's homepage was eight HTML widgets (sections/home.elementor.json). This script converts
that markup element by element, keeping the design's class names, so the look and the slider
behaviour (assets/js/mt-pages.js, keyed on the mtp-* hook classes) carry over:
  - an element holding other elements      -> Container (section / a / div), same classes
  - an element holding text                 -> Heading (Text Editor for <p>), classes on the widget
  - a text link styled as a pill            -> Button (classes prefixed b-, see mt-home.css)
  - a photo frame (div > img)               -> Image, the frame's classes on the widget
  - an inline SVG icon                      -> Image with a PNG of the icon (SVG uploads are blocked)
Each section sits in an outer container with the class mth (not mtp), so mt-pages.css does not
style the native blocks; mt-home.css carries the homepage rules from mt-pages.css rewritten for
Elementor's markup, generated here too.

    python3 home.py   ->  sections/home.native.json  and  theme/assets/css/mt-home.css
"""

import html, json, os, re, sys
from html.parser import HTMLParser

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from guides import Ids, con, w, heading, text  # noqa: E402

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.join(HERE, '..')
U = 'https://microteceng.wsdfy.com/wp-content/uploads/'

MEDIA = {  # upload path -> attachment id
    '2026/10/pexels-photo-11454241.jpeg': 29, '2026/10/pexels-photo-2136243.jpeg': 101,
    '2026/10/pexels-photo-29502219.jpeg': 28, '2026/10/pexels-photo-29827405.jpeg': 32,
    '2026/10/pexels-photo-31580848-scaled.jpeg': 30, '2026/10/pexels-photo-32588540-scaled.jpeg': 36,
    '2026/10/pexels-photo-33488902.jpeg': 102, '2026/10/pexels-photo-33694016-scaled.jpeg': 16,
    '2026/10/pexels-photo-34054470-scaled.jpeg': 15, '2026/10/pexels-photo-35072810-scaled.jpeg': 35,
    '2026/10/pexels-photo-35290678-scaled.jpeg': 154, '2026/10/pexels-photo-35693092.jpeg': 153,
    '2026/10/pexels-photo-36861987.jpeg': 20, '2026/10/pexels-photo-37492292-scaled.jpeg': 14,
    '2026/10/pexels-photo-37492293.jpeg': 21, '2026/10/pexels-photo-38146898.jpeg': 18,
    '2026/10/pexels-photo-38190066.jpeg': 98, '2026/10/pexels-photo-39105511.jpeg': 22,
    '2026/10/pexels-photo-4705088.jpeg': 33, '2026/10/pexels-photo-4993793.jpeg': 34,
    '2026/10/pexels-photo-5328573.jpeg': 19, '2026/10/pexels-photo-7286002.jpeg': 155,
    '2026/10/pexels-photo-7286016.jpeg': 156, '2026/10/pexels-photo-9242885.jpeg': 100,
    '2026/10/robway-1502-1445-lcd-tile.jpg': 588,
}
ICONS = {  # SVG path -> (attachment id, upload path); PNGs drawn in #3B479C, shown white by CSS where needed
    'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2': (1316, '2026/12/home-clock.png'),
    'M4 20l4-1 11-11-3-3L5 16zM14 6l3 3': (1312, '2026/12/home-pen.png'),
    'M12 3l9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5l9 4.5 9-4.5': (1313, '2026/12/home-layers.png'),
    'M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5': (1291, '2026/12/svc-shield2.png'),
    'M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9V16h7v-2.1A6 6 0 0 0 12 3z': (1279, '2026/12/svc-bulb.png'),
    'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5': (1315, '2026/12/home-doc.png'),
    'M4 5h16v10H4zM8 19h8M12 15v4M8 9h3M8 12h6': (1314, '2026/12/home-display.png'),
}
INLINE = {'span', 'br', 'strong', 'em', 'b', 'i', 'small'}
VOID = {'img', 'br', 'path', 'input', 'meta', 'hr'}
STATE = {'is-active'}
CSS_IN = os.path.join(ROOT, 'theme', 'assets', 'css', 'mt-pages.css')


# ---------------------------------------------------------------- HTML -> tree
class Node:
    def __init__(self, tag, attrs):
        self.tag, self.attrs, self.children = tag, dict(attrs), []

    @property
    def cls(self):
        return self.attrs.get('class', '').split()

    def elements(self):
        return [c for c in self.children if isinstance(c, Node)]

    def text(self):
        return ''.join(c if isinstance(c, str) else c.text() for c in self.children)


class Parser(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=False)
        self.root = Node('root', {})
        self.stack = [self.root]

    def handle_starttag(self, tag, attrs):
        n = Node(tag, attrs)
        self.stack[-1].children.append(n)
        if tag not in VOID:
            self.stack.append(n)

    def handle_startendtag(self, tag, attrs):
        self.stack[-1].children.append(Node(tag, attrs))

    def handle_endtag(self, tag):
        if tag in VOID:
            return
        while self.stack[-1].tag != tag:
            self.stack.pop()
        self.stack.pop()

    def handle_data(self, data):
        self.stack[-1].children.append(data)

    def handle_entityref(self, name):
        self.stack[-1].children.append(f'&{name};')

    def handle_charref(self, name):
        self.stack[-1].children.append(f'&#{name};')


def parse(markup):
    p = Parser()
    p.feed(markup)
    return p.root


def squash(s):
    return re.sub(r'\s+', ' ', s)


def inner_html(n):
    out = []
    for c in n.children:
        if isinstance(c, str):
            out.append(squash(c))
        elif c.tag == 'br':
            out.append('<br>')
        else:
            attrs = ''.join(f' {k}="{v}"' for k, v in c.attrs.items())
            out.append(f'<{c.tag}{attrs}>{inner_html(c)}</{c.tag}>')
    return ''.join(out).strip()


# ---------------------------------------------------------------- design CSS index
def strip_comments(css):
    return re.sub(r'/\*.*?\*/', '', css, flags=re.S)


def blocks(css):
    """Top-level (prelude, body) pairs."""
    out, i, n = [], 0, len(css)
    while i < n:
        j = css.find('{', i)
        if j < 0:
            break
        prelude, depth, k = css[i:j].strip(), 1, j + 1
        while depth:
            depth += {'{': 1, '}': -1}.get(css[k], 0)
            k += 1
        out.append((prelude, css[j + 1:k - 1]))
        i = k
    return out


def split_selectors(sel):
    parts, depth, cur = [], 0, ''
    for ch in sel:
        depth += {'(': 1, ')': -1}.get(ch, 0)
        if ch == ',' and depth == 0:
            parts.append(cur.strip())
            cur = ''
        else:
            cur += ch
    parts.append(cur.strip())
    return parts


def design_rules():
    """[(media or None, selector, body)] from mt-pages.css."""
    out = []
    for prelude, body in blocks(strip_comments(open(CSS_IN).read())):
        if prelude.startswith('@media'):
            out += [(prelude, s, b.strip()) for s, b in blocks(body)]
        elif not prelude.startswith('@'):
            out.append((None, prelude, body.strip()))
    return out


RULES = design_rules()
BASE = {}  # class -> declarations of its plain `.mtp.mtp.mtp .cls` rule
for media, sel, body in RULES:
    m = re.fullmatch(r'\.mtp\.mtp\.mtp \.([\w-]+)', sel)
    if m and media is None:
        BASE.setdefault(m.group(1), {}).update(
            (k.strip(), v.strip()) for k, v in (d.split(':', 1) for d in body.split(';') if ':' in d))


def props(classes):
    p = {}
    for c in classes:
        p.update(BASE.get(c, {}))
    return p


def direction(classes):
    p = props(classes)
    if 'flex-direction' in p:
        return 'column' if p['flex-direction'].startswith('column') else 'row'
    return 'row' if p.get('display') in ('flex', 'inline-flex') else 'column'


def is_pill(classes):
    p = props(classes)
    return any(k.startswith(('padding', 'background', 'border')) for k in p)


# ---------------------------------------------------------------- tree -> Elementor
class Build:
    def __init__(self, ids):
        self.ids = ids
        self.styles = {}       # inline style -> class name
        self.buttons = set()   # classes used on Button widgets (styled through .b-<class>)

    def classes(self, n):
        cls = list(n.cls)
        style = n.attrs.get('style')
        if style:
            name = self.styles.setdefault(style, f'mth-s{len(self.styles) + 1}')
            cls.append(name)
        return ' '.join(cls)

    def image(self, n, cls):
        src = n.attrs['src'].split('uploads/', 1)[1]
        return w(self.ids, 'image', cls, image={'id': MEDIA[src], 'url': U + src, 'alt': ''}, image_size='full')

    def icon(self, n):
        d = n.elements()[0].attrs['d']
        mid, path = ICONS[d]
        return w(self.ids, 'image', self.classes(n), image={'id': mid, 'url': U + path, 'alt': ''}, image_size='full')

    def leaf_ok(self, n):
        """Text of its own, with only inline markup that itself holds text (no empty decorative spans).
        An element made only of separate spans (a title and a description) becomes a container instead,
        so each part is its own widget."""
        has_text = any(isinstance(c, str) and c.strip() for c in n.children)
        for c in n.elements():
            if c.tag not in INLINE or (c.tag != 'br' and not c.text().strip()) or not self.leaf_ok_inner(c):
                return False
        return has_text

    def leaf_ok_inner(self, n):
        return all(c.tag in INLINE and self.leaf_ok_inner(c) for c in n.elements())

    def node(self, n):
        if not isinstance(n, Node):
            t = squash(n).strip()
            return heading(self.ids, '', t, 'div') if t else None
        cls = self.classes(n)
        kids = n.elements()
        if n.tag == 'svg':
            return self.icon(n)
        if n.tag == 'img':
            return self.image(n, ' '.join(c for c in n.cls if c != 'm0e7591'))
        if len(kids) == 1 and kids[0].tag == 'img' and not n.text().strip():
            extra = [c for c in kids[0].cls if c != 'm0e7591']
            return self.image(kids[0], ' '.join([cls] + extra).strip())
        if not n.children or (not kids and not n.text().strip()):
            return con(self.ids, cls, [])
        if self.leaf_ok(n) and all(c.tag != 'img' for c in kids):
            body = inner_html(n)
            if n.tag == 'a':
                url = html.unescape(n.attrs.get('href', ''))
                if is_pill(n.cls):
                    self.buttons.update(n.cls)
                    return w(self.ids, 'button', ' '.join('b-' + c for c in cls.split()), text=body,
                             link={'url': url, 'is_external': '', 'nofollow': ''})
                return heading(self.ids, cls, body, 'div', url)
            if n.tag == 'p':
                return text(self.ids, cls, f'<p>{body}</p>')
            return heading(self.ids, cls, body, n.tag if re.fullmatch(r'h[1-6]', n.tag) else 'div')
        children = [x for x in (self.node(c) for c in n.children) if x]
        extra = {}
        if n.tag in ('section', 'a'):
            extra['html_tag'] = n.tag
        if n.tag == 'a':
            extra['link'] = {'url': html.unescape(n.attrs.get('href', '')), 'is_external': '', 'nofollow': ''}
        if n.attrs.get('id'):
            extra['_element_id'] = n.attrs['id']
        return con(self.ids, cls, children, direction=direction(n.cls), **extra)


# ---------------------------------------------------------------- homepage tweaks
def hero_tweaks(root):
    """The hero caption under the photo changes with each slide. The design kept the captions in a
    data-slides attribute; here each tab carries its own (the subtitle, plus a hidden second line),
    so they can be edited in Elementor. mt-pages.js reads them from the tabs."""
    sec = root.elements()[0].elements()[0]
    slides = json.loads(html.unescape(sec.attrs.pop('data-slides')))
    tabs = [n for n in walk(sec) if 'mtp-cyc-hero-tab' in n.cls]
    for tab, s in zip(tabs, slides):
        words = [n for n in walk(tab) if 'mtp-c-home-104' in n.cls][0]
        sub = [n for n in words.elements() if 'mc05603' in n.cls][0]
        assert html.unescape(sub.text()) == s['cap'], (sub.text(), s)
        sub.attrs['class'] += ' mtp-hero-tab-cap'
        link = Node('span', {'class': 'mtp-hero-tab-link'})
        link.children.append(html.escape(s['link'], quote=False))
        words.children.append(link)


def categories_tweaks(root):
    """The design rotated five categories through four cards from a data-cats attribute. Here all
    five are real cards; the fifth (mtp-cat-spare) is hidden and only feeds the rotation."""
    grid = [n for n in walk(root) if 'mtp-cats' in n.cls][0]
    cats = json.loads(html.unescape(grid.attrs.pop('data-cats')))
    cards = [n for n in grid.elements() if 'mtp-cat-card' in n.cls]
    assert len(cards) == 4 and len(cats) == 5
    for c in cats[len(cards):]:
        spare = parse(
            f'<a class="mb099a5 mh11 mtp-cat-card mtp-cat-spare" href="{html.escape(c["url"])}">'
            f'<div class="mf2a67f"><img class="m0e7591 mtp-cat-img" src="{c["img"]}" alt=""></div>'
            f'<div class="m1ee890"><span class="mf63644 mtp-cat-name">{html.escape(c["name"])}</span>'
            f'<span class="mb0299f mtp-cat-desc">{html.escape(c["desc"])}</span>'
            f'<div class="m8ba0f3">View more →</div></div></a>').elements()[0]
        grid.children.insert(grid.children.index(cards[-1]) + 1, spare)


def walk(n):
    for c in n.elements():
        yield c
        yield from walk(c)


TWEAKS = {'01 Hero': hero_tweaks, '02 Categories': categories_tweaks}


def build(ids):
    src = json.load(open(os.path.join(ROOT, 'sections', 'home.elementor.json')))
    b = Build(ids)
    out = []
    for sec in src:
        title = sec['settings']['_title']
        wid = sec['elements'][0]
        if wid['widgetType'] == 'shortcode':
            # Enquiry: native blocks around the Contact Form 7 form, which stays a Shortcode widget.
            markup = wid['settings']['shortcode']
            form = re.search(r'<div class="mtp-form">\s*(\[contact-form-7[^\]]*\])\s*</div>', markup)
            markup = markup.replace(form.group(0), '<div class="mtp-form-slot"></div>')
        else:
            markup, form = wid['settings']['html'], None
        root = parse(markup)
        if title in TWEAKS:
            TWEAKS[title](root)
        wrap = root.elements()[0]
        assert wrap.cls == ['mtp'] and len(wrap.elements()) == 1, title
        section = b.node(wrap.elements()[0])
        if form:
            slot = find(section, 'mtp-form-slot')
            slot.update(w(ids, 'shortcode', 'mtp-form', shortcode=form.group(1)))
        out.append(con(ids, 'mtp-con mth', [section], _title=title))
    return out, b


def find(el, cls):
    if cls in el['settings'].get('css_classes', '').split():
        return el
    for c in el['elements']:
        r = find(c, cls)
        if r:
            return r


# ---------------------------------------------------------------- mt-home.css
def all_classes(els, acc=None):
    acc = set() if acc is None else acc
    for e in els:
        s = e['settings']
        cls = (s.get('css_classes', '') + ' ' + s.get('_css_classes', '')).split()
        acc.update(c[2:] if c.startswith('b-') else c for c in cls)  # Button design classes are b-<class>
        for k in ('title', 'editor', 'text'):
            acc.update(c for m in re.findall(r'class="([^"]+)"', s.get(k, '')) for c in m.split())
        all_classes(e['elements'], acc)
    return acc


def rewrite(sel, used, buttons):
    """`.mtp.mtp.mtp X` -> `.mth.mth.mth.mth X`, plus a Button variant when the subject is a button."""
    out = []
    if not sel.startswith('.mtp.mtp.mtp'):
        return out
    toks = set(re.findall(r'\.([\w-]+)', sel)) - {'mtp'}
    form = 'mtp-form' in toks
    if not form and (not toks or not (toks - STATE - {'is-swapping'}) <= used):
        return out
    base = '.mth.mth.mth.mth' + sel[len('.mtp.mtp.mtp'):]
    out.append(base)
    head, _, subj = base.rpartition(' ')
    subj_cls = set(re.findall(r'\.([\w-]+)', subj))
    if subj_cls & buttons:
        m = re.fullmatch(r'((?:\.[\w-]+)+)((?::[\w-]+(?:\([^)]*\))?)*)', subj)
        if m:
            comp = ''.join('.b-' + c for c in re.findall(r'\.([\w-]+)', m.group(1)))
            out.append(f'{head} {comp} .elementor-button{m.group(2)}')
    return out


GLUE = """/*
 * Microtec Engineering: homepage built from Elementor's own widgets (wp-build/scripts/home.py).
 * Generated: the homepage rules of mt-pages.css, rewritten from .mtp (the old HTML widgets) to .mth
 * (the outer container of each native section), so they style Elementor's containers and widgets
 * the same way. Text styles sit on each widget and its inner title / paragraph inherits them;
 * pill links are Button widgets whose design classes are prefixed b- and style the inner
 * .elementor-button. Regenerate with `python3 home.py` after changing mt-pages.css.
 */

/* Section wrapper: the design's page defaults (as .mtp) */
.e-con.mth { font-family: 'Inter', sans-serif; color: #1E2433; -webkit-font-smoothing: antialiased; line-height: normal; font-size: 16px; }
.mth *, .mth *::before, .mth *::after { box-sizing: border-box; }
.mth.mth.mth a { color: #2E3880; text-decoration: none; }
.mth.mth.mth a:where(:hover) { color: #3B479C; text-decoration: underline; }
@media (prefers-reduced-motion: reduce) {
	.mth *, .mth *::before, .mth *::after { transition: none !important; animation: none !important; }
}

/* Elementor containers: no spacing, sizing or wrapping of their own, so they behave like the design's elements */
.mth.mth .e-con.e-con {
	--padding-top: 0px; --padding-right: 0px; --padding-bottom: 0px; --padding-left: 0px;
	--margin-top: 0px; --margin-right: 0px; --margin-bottom: 0px; --margin-left: 0px;
	--gap: 0px; --row-gap: 0px; --column-gap: 0px; --width: auto; --min-height: 0px;
	--flex-wrap: nowrap; --justify-content: normal; --align-items: normal; --align-content: normal;
	--container-widget-width: auto; --container-widget-height: auto; --container-widget-flex-grow: 0;
	--container-widget-align-self: auto; --flex-grow: 0; --flex-shrink: 1; --flex-basis: auto;
	--border-radius: 0; --overflow: visible; --position: static;
}
.mth.mth a.e-con { text-decoration: none; }

/* Elementor widgets: take the text styles of the design element they replace */
.mth.mth.mth .elementor-widget { color: inherit; font: inherit; letter-spacing: inherit; text-transform: inherit; text-align: inherit; margin: 0; }
.mth.mth.mth .elementor-widget-text-editor { margin: 1em 0; }
.mth.mth.mth :is(.elementor-heading-title, .elementor-widget-text-editor p, .elementor-widget-text-editor .elementor-widget-container) {
	font: inherit; color: inherit; line-height: inherit; letter-spacing: inherit; text-transform: inherit;
	text-align: inherit; text-wrap: inherit; white-space: inherit; margin: 0; padding: 0;
}
.mth.mth.mth .elementor-heading-title a { color: inherit; text-decoration: inherit; }
.mth.mth.mth .elementor-widget-button .elementor-button {
	display: inline-block; background: none; border: 0; border-radius: 0; padding: 0; margin: 0; box-shadow: none;
	color: inherit; fill: inherit; font: inherit; line-height: inherit; letter-spacing: inherit; text-transform: inherit; text-decoration: none;
}
.mth.mth.mth .elementor-button :is(.elementor-button-content-wrapper, .elementor-button-text) {
	display: inherit; align-items: inherit; justify-content: inherit; gap: inherit; flex-direction: inherit;
}

/* Photos and icons fill the frame the design element gave them */
.mth.mth.mth .elementor-widget-image :is(.elementor-widget-container, a, figure) { display: block; width: 100%; height: 100%; margin: 0; }
.mth.mth.mth .elementor-widget-image img {
	display: block; width: 100%; height: 100%; max-width: none; object-fit: cover; contain: size;
	border: 0; border-radius: 0; box-shadow: none;
}
/* Icons are blue PNGs: white on the blue tiles, blue on the highlighted "Why choose" card */
.mth.mth.mth :is(.mtp-c-home-168, .mc4771a) img { object-fit: contain; filter: brightness(0) invert(1); }
.mth.mth.mth .is-active .mtp-c-home-168 img { filter: none; }

/* Hero: each tab's caption line, and the fifth category card, feed the sliders but are not shown
   (visible, faded, while editing in Elementor) */
.mth .mtp-hero-tab-link, .mth .mtp-cat-spare { display: none !important; }
.elementor-editor-active .mth .mtp-hero-tab-link { display: block !important; opacity: .6; }
.elementor-editor-active .mth .mtp-cat-spare { display: flex !important; opacity: .6; }

/* The services slider clips its track, so the track's width must not widen the section (it would on phones) */
.mth.mth.mth.mth .mtp-svc { contain: inline-size; width: 100%; }

/* The slider arrows were <button>s, which centre their glyph */
.mth.mth.mth.mth :is(.m68dd2b, .medfea7) { display: flex; align-items: center; justify-content: center; text-align: center; }

/* Inline styles from the design markup */
"""


def css(els, b):
    used = all_classes(els)
    out = [GLUE]
    out += [f'.mth.mth.mth.mth .{name} {{ {style.strip().rstrip(";")} }}' for style, name in b.styles.items()]
    # A block with max-width and margin:auto fills its parent in normal flow, but in Elementor's
    # flex-column containers auto margins stop the stretch, so it would shrink to its content.
    wide = sorted(c for c, p in BASE.items() if c in used and 'max-width' in p and 'auto' in p.get('margin', ''))
    if wide:
        out.append('\n/* Centred blocks keep their full width */')
        out.append(', '.join(f'.mth.mth.mth.mth .{c}' for c in wide) + ' { width: 100%; }')
    out.append('\n/* Design rules (from mt-pages.css) */')
    media_groups = {}
    for media, sel, body in RULES:
        sels = [s for part in split_selectors(sel) for s in rewrite(part, used, b.buttons)]
        if not sels:
            continue
        rule = f'{", ".join(sels)} {{ {body.strip()} }}'
        if media:
            media_groups.setdefault(media, []).append(rule)
        else:
            out.append(rule)
    for media, rules in media_groups.items():
        out.append(media + ' {\n  ' + '\n  '.join(rules) + '\n}')
    return '\n'.join(out) + '\n'


if __name__ == '__main__':
    els, b = build(Ids('home-native'))
    json.dump(els, open(os.path.join(ROOT, 'sections', 'home.native.json'), 'w'), ensure_ascii=False, indent=1)
    open(os.path.join(ROOT, 'theme', 'assets', 'css', 'mt-home.css'), 'w').write(css(els, b))

    def count(items, c):
        for e in items:
            k = e.get('widgetType', e['elType'])
            c[k] = c.get(k, 0) + 1
            count(e['elements'], c)
        return c
    c = count(els, {})
    assert 'html' not in c and c.get('shortcode') == 1, c
    print(c, len(json.dumps(els, ensure_ascii=False, separators=(',', ':'))), 'buttons:', sorted(b.buttons))
