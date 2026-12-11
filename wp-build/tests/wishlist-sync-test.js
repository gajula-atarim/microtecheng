// Browser test for the account wishlist sync in theme/assets/js/mt-product.js.
// Run: node tests/wishlist-sync-test.js  (from wp-build/)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const js = fs.readFileSync(path.join(__dirname, '..', 'theme', 'assets', 'js', 'mt-product.js'), 'utf8');
const page = (account, pid) => `<!doctype html><html><body>
<div class="summary"><button type="button" class="mt-wish" data-id="${pid}" aria-pressed="false"><span class="mt-wish-label">Add to wishlist</span></button></div>
<script>window.mtProduct={rest:'/wp-json/',wishlist:'/wishlist/',shop:'/products/'};window.mtProduct.account=${JSON.stringify(account)};</script>
<script>${js}</script></body></html>`;
const R = []; const ok = (n, c, x) => R.push((c ? 'PASS ' : 'FAIL ') + n + (x !== undefined ? ' [' + x + ']' : ''));
(async () => {
  const b = await chromium.launch(); const p = await b.newPage(); const posts = []; const errors = [];
  p.on('pageerror', e => errors.push(e.message));
  let html = '';
  await p.route('http://t.local/**', async r => {
    if (r.request().method() === 'POST') { posts.push(new URLSearchParams(r.request().postData()).get('ids') + '|' + new URLSearchParams(r.request().postData()).get('nonce')); return r.fulfill({ contentType: 'application/json', body: '{"success":true}' }); }
    r.fulfill({ contentType: 'text/html', body: html });
  });
  // Guest saves product 7 in the browser.
  html = page(false, 7); await p.goto('http://t.local/p');
  await p.click('.mt-wish');
  ok('Guest: saved in the browser, nothing sent', JSON.stringify(await p.evaluate(() => JSON.parse(localStorage.mtWishlist))) === '[7]' && posts.length === 0);
  // Logs in: account already has 5. Merge = [5,7], saved to the account.
  html = page({ saved: [5], save: 'http://t.local/save', nonce: 'n1' }, 9); await p.goto('http://t.local/p'); await p.waitForTimeout(200);
  ok('Login: browser list merged into the account list', JSON.stringify(await p.evaluate(() => JSON.parse(localStorage.mtWishlist))) === '[5,7]');
  ok('Login: merged list saved to the account with nonce', posts[0] === '5,7|n1', posts.join(' '));
  // Adds product 9 while logged in.
  await p.click('.mt-wish'); await p.waitForTimeout(200);
  ok('Logged in: adding saves to the account', posts[posts.length - 1] === '9,5,7|n1', posts.join(' '));
  ok('Button shows In your wishlist', (await p.textContent('.mt-wish-label')) === 'In your wishlist');
  // Next page load: account already matches, so nothing is re-sent.
  const n = posts.length;
  html = page({ saved: [9, 5, 7], save: 'http://t.local/save', nonce: 'n1' }, 9); await p.goto('http://t.local/p'); await p.waitForTimeout(200);
  ok('Logged in: no save when the lists already match', posts.length === n);
  // Removes 9.
  await p.click('.mt-wish'); await p.waitForTimeout(200);
  ok('Logged in: removing saves to the account', posts[posts.length - 1] === '5,7|n1', posts.join(' '));
  // Logs out: the account's list leaves the browser.
  html = page(false, 5); await p.goto('http://t.local/p');
  ok('Logout: account list cleared from the browser', await p.evaluate(() => localStorage.getItem('mtWishlist') === null && localStorage.getItem('mtWishlistAccount') === null));
  ok('Logout: button shows Add to wishlist', (await p.textContent('.mt-wish-label')) === 'Add to wishlist');
  ok('No JavaScript errors', errors.length === 0, errors.join(' | '));
  await b.close(); console.log(R.join('\n')); console.log(R.filter(r => r.startsWith('PASS')).length + '/' + R.length + ' pass');
})();
