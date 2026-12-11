// Browser test for the account-features script in assets/js/mt-account.js:
// claim form item groups, decline confirm, print button, and cart quote box placement.
// Run: node tests/features-js-test.js  (from wp-build/)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const theme = path.join(__dirname, '..', 'theme', 'assets');
const css = fs.readFileSync(path.join(theme, 'css', 'mt-account.css'), 'utf8');
const js = fs.readFileSync(path.join(theme, 'js', 'mt-account.js'), 'utf8');

const claimHtml = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>${css}</style></head>
<body class="woocommerce-account"><div class="woocommerce"><div class="woocommerce-MyAccount-content">
<form method="post" class="mtf-claim" action="about:blank">
<div class="mtf-grid2"><div class="mtf-fld"><label for="mtc-order">Order</label><select id="mtc-order" name="order_id"><option value="11">#11</option><option value="22">#22</option></select></div></div>
<fieldset class="mtf-fld"><legend>Items</legend>
<div class="mtf-items" data-order="11"><div class="mtf-item"><label><input type="checkbox" name="items[11][1][on]" value="1"> A</label><label class="mtf-item-q"><input type="number" name="items[11][1][qty]" value="2"></label></div></div>
<div class="mtf-items" data-order="22" hidden><div class="mtf-item"><label><input type="checkbox" name="items[22][5][on]" value="1"> B</label><label class="mtf-item-q"><input type="number" name="items[22][5][qty]" value="1"></label></div></div>
</fieldset><button type="submit" class="mtf-btn">Submit claim</button></form>
<form method="post" class="mtf-inline mtf-confirm" data-confirm="Decline this quote?" id="decl" action="/declined"><button type="submit" id="declbtn">Decline</button></form>
<button type="button" class="mtf-btn mtf-print" id="pr">Print / save as PDF</button>
</div></div><script>${js}</script></body></html>`;

const cartHtml = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>${css}</style></head><body>
<div class="wp-block-woocommerce-cart" id="cart"><div class="wp-block-woocommerce-empty-cart-block" id="empty" style="display:none">Empty</div><div id="sidebar"></div></div>
<div class="mtf-quote-box" id="mtf-quote-box"><h3>Need a quote instead?</h3></div>
<script>${js}</script></body></html>`;

const results = [];
const ok = (n, c, x) => { results.push((c ? 'PASS ' : 'FAIL ') + n + (x !== undefined ? ' [' + x + ']' : '')); };

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));

  // Claim form
  await page.route('http://t.local/claim', r => r.fulfill({ contentType: 'text/html', body: claimHtml }));
  await page.route('http://t.local/declined', r => r.fulfill({ contentType: 'text/html', body: 'declined-page' }));
  await page.goto('http://t.local/claim');
  const state = () => page.evaluate(() => [...document.querySelectorAll('.mtf-items')].map(g => ({ o: g.dataset.order, hidden: g.hidden, visible: !!g.offsetParent, disabled: [...g.querySelectorAll('input')].every(i => i.disabled) })));
  let s = await state();
  ok('Claim: first order items shown and enabled', s[0].visible && !s[0].disabled);
  ok('Claim: other order items hidden and disabled', !s[1].visible && s[1].disabled);
  await page.selectOption('#mtc-order', '22');
  s = await state();
  ok('Claim: switching order swaps the items', !s[0].visible && s[0].disabled && s[1].visible && !s[1].disabled);
  await page.check('input[name="items[22][5][on]"]');
  const posted = await page.evaluate(() => [...new FormData(document.querySelector('.mtf-claim')).keys()]);
  ok('Claim: only the chosen order items are submitted', posted.includes('items[22][5][on]') && !posted.some(k => k.startsWith('items[11]')), posted.join(','));

  // Print
  await page.evaluate(() => { window.__printed = 0; window.print = () => { window.__printed++; }; });
  await page.click('#pr');
  ok('Print button calls print', await page.evaluate(() => window.__printed) === 1);

  // Decline confirm: cancel keeps you on the page, OK submits
  page.once('dialog', d => d.dismiss());
  await page.click('#declbtn');
  await page.waitForTimeout(300);
  ok('Decline: Cancel in the confirm keeps the quote', page.url() === 'http://t.local/claim');
  page.once('dialog', d => { ok('Decline: confirm text', d.message() === 'Decline this quote?', d.message()); d.accept(); });
  await Promise.all([page.waitForNavigation(), page.click('#declbtn')]);
  ok('Decline: OK submits the form', page.url().endsWith('/declined'));

  // Cart quote box
  await page.route('http://t.local/cart', r => r.fulfill({ contentType: 'text/html', body: cartHtml }));
  await page.goto('http://t.local/cart');
  await page.evaluate(() => { window.__box = document.getElementById('mtf-quote-box'); });
  ok('Cart: box visible before the block renders', await page.evaluate(() => !document.getElementById('mtf-quote-box').hidden));
  await page.evaluate(() => { const d = document.createElement('div'); d.className = 'wc-block-cart__submit-container'; d.innerHTML = '<a>Proceed to checkout</a>'; document.getElementById('sidebar').appendChild(d); });
  await page.waitForTimeout(150);
  ok('Cart: box moves under Proceed to checkout', await page.evaluate(() => { const b = document.getElementById('mtf-quote-box'); return b.previousElementSibling && b.previousElementSibling.classList.contains('wc-block-cart__submit-container'); }));
  await page.evaluate(() => { const sb = document.getElementById('sidebar'); sb.innerHTML = ''; const d = document.createElement('div'); d.className = 'wc-block-cart__submit-container'; d.textContent = 'Proceed'; sb.appendChild(d); });
  await page.waitForTimeout(150);
  ok('Cart: box stays in place after the cart re-renders', await page.evaluate(() => { const b = document.getElementById('mtf-quote-box'); return document.body.contains(b) && b.previousElementSibling && b.previousElementSibling.classList.contains('wc-block-cart__submit-container'); }));
  await page.evaluate(() => { document.getElementById('empty').style.display = 'block'; document.getElementById('sidebar').innerHTML = ''; });
  await page.waitForTimeout(150);
  ok('Cart: box hidden when the cart is emptied', await page.evaluate(() => window.__box.hidden && !window.__box.offsetParent));

  ok('No JavaScript errors', errors.length === 0, errors.join(' | '));
  await browser.close();
  console.log(results.join('\n'));
  console.log(results.filter(r => r.startsWith('PASS')).length + '/' + results.length + ' pass');
})();
