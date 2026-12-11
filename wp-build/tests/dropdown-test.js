const {chromium,devices}=require('playwright');
(async()=>{const b=await chromium.launch();const url='http://127.0.0.1:8765/';const r=[];const ok=(n,c)=>r.push((c?'PASS ':'FAIL ')+n);
// desktop
let p=await b.newPage({viewport:{width:1440,height:800}});await p.goto(url);
const vis=async()=>p.evaluate(()=>{const d=document.getElementById('mt-acct-dd');return !!d&&getComputedStyle(d).display!=='none'});
ok('dropdown moved under account icon (not cart)',await p.evaluate(()=>document.getElementById('mt-acct-dd').parentElement.querySelector('a').getAttribute('href')==='/my-account/'));
ok('hidden at start',!(await vis()));
await p.hover('a[href="/my-account/"].elementor-icon');ok('hover opens',await vis());
ok('aria-expanded true',await p.getAttribute('a.elementor-icon[href="/my-account/"]','aria-expanded')==='true');
await p.hover('a[href="/wishlist/"]');await p.waitForTimeout(300);ok('moving into menu keeps it open',await vis());
const box=await p.evaluate(()=>{const i=document.querySelector('a.elementor-icon[href="/my-account/"]').getBoundingClientRect(),q=document.querySelector('.mt-acct-dd__panel').getBoundingClientRect();return {ic:i.left+i.width/2,pc:q.left+q.width/2,arrow:getComputedStyle(document.querySelector('.mt-acct-dd__panel')).getPropertyValue('--mt-dd-arrow')}});ok('panel centred under icon ('+Math.round(box.ic)+' vs '+Math.round(box.pc)+'), arrow '+box.arrow,Math.abs(box.ic-box.pc)<2);
await p.mouse.move(10,700);await p.waitForTimeout(400);ok('mouse leave closes',!(await vis()));
await p.click('a.elementor-icon[href="/my-account/"]');ok('desktop click follows link to My account',p.url().endsWith('/my-account/'));
await p.goto(url);await p.keyboard.press('Tab');ok('Tab focus opens',await vis());await p.keyboard.press('Escape');ok('Esc closes',!(await vis()));
await p.goto(url);await p.keyboard.press('Tab');await p.keyboard.press('Tab');ok('Tab into menu stays open, focus on '+await p.evaluate(()=>document.activeElement.textContent),await vis());
// phone
const c=await b.newContext({...devices['iPhone 13']});p=await c.newPage();await p.goto(url);
await p.tap('a.elementor-icon[href="/my-account/"]');await p.waitForTimeout(200);ok('phone: first tap opens, stays on page',(await vis())&&p.url().endsWith(':8765/'));
const w=await p.evaluate(()=>{const q=document.querySelector('.mt-acct-dd__panel').getBoundingClientRect();return [q.left,innerWidth-q.right]});ok('phone: full width with side gaps '+w.map(Math.round),w[0]>=10&&w[1]>=10);
await p.tap('a.elementor-icon[href="/my-account/"]');await p.waitForTimeout(200);ok('phone: second tap closes',!(await vis()));
await p.tap('a.elementor-icon[href="/my-account/"]');await p.tap('#out');await p.waitForTimeout(200);ok('phone: tap outside closes',!(await vis()));
await p.tap('a.elementor-icon[href="/my-account/"]');await p.tap('a[href="/wishlist/"]');await p.waitForTimeout(300);ok('phone: menu link navigates',p.url().endsWith('/wishlist/'));
console.log(r.join('\n'));await b.close();})();
