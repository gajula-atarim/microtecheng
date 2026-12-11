const {chromium,devices}=require('playwright');
(async()=>{const b=await chromium.launch();const r=[];const ok=(n,c,x='')=>r.push((c?'PASS ':'FAIL ')+n+(x!==''?' ['+x+']':''));
const ship={"success":true,"data":{"rates":[],"message":"We don&rsquo;t have an online shipping rate for 3175 yet. Call <a href=\"tel:0397922243\">03 9792 2243</a> or email us."}};
for (const mode of ['desktop','phone']){
 const c=mode==='phone'?await b.newContext({...devices['iPhone 13']}):await b.newContext({viewport:{width:1440,height:900}});
 const p=await c.newPage();const errs=[];p.on('pageerror',e=>errs.push(e.message));p.on('console',m=>{if(m.type()==='error')errs.push(m.text())});
 let shipUrl='';await p.route('**/?wc-ajax=mt_shipping_quote*',rt=>{shipUrl=rt.request().url();rt.fulfill({contentType:'application/json',body:JSON.stringify(ship)})});
 await p.goto('http://127.0.0.1:8765/product.html');await p.waitForTimeout(300);
 const q=()=>p.inputValue('input.qty');
 ok(mode+': quantity − / + buttons added',await p.locator('.mt-qty-plus').count()===1&&await p.locator('.mt-qty-minus').count()===1);
 const tapOrClick=async s=>mode==='phone'?p.tap(s):p.click(s);
 await tapOrClick('.mt-qty-plus');await tapOrClick('.mt-qty-plus');ok(mode+': + twice gives 3',await q()==='3',await q());
 await tapOrClick('.mt-qty-minus');ok(mode+': − gives 2',await q()==='2');
 for(let i=0;i<4;i++)await tapOrClick('.mt-qty-minus');ok(mode+': cannot go below 1',await q()==='1');
 await tapOrClick('.mt-wish');ok(mode+': Add to wishlist saves product 708',(await p.evaluate(()=>localStorage.getItem('mtWishlist')))==='[708]');
 ok(mode+': button shows "In your wishlist" + View link',(await p.textContent('.mt-wish-label'))==='In your wishlist'&&await p.isVisible('.mt-wish-view'));
 await p.reload();await p.waitForTimeout(200);ok(mode+': wishlist remembered after reload',(await p.textContent('.mt-wish-label'))==='In your wishlist');
 await tapOrClick('.mt-wish');ok(mode+': second click removes it',(await p.evaluate(()=>localStorage.getItem('mtWishlist')))==='[]');
 await p.fill('.mt-ship-postcode','3175');await tapOrClick('.mt-ship-btn');await p.waitForTimeout(300);
 ok(mode+': shipping form calls the quote with product, qty, post code',/product_id=708/.test(shipUrl)&&/postcode=3175/.test(shipUrl)&&/qty=1/.test(shipUrl));
 ok(mode+': shipping result shown',/online shipping rate for 3175/.test(await p.textContent('.mt-ship-result')));
 // dropdown on the same page
 if(mode==='desktop'){await p.hover('a.elementor-icon[href="/my-account/"]');}else{await p.tap('a.elementor-icon[href="/my-account/"]');}
 ok(mode+': account dropdown opens on product page',await p.evaluate(()=>getComputedStyle(document.getElementById('mt-acct-dd')).display!=='none'));
 ok(mode+': add-to-cart form still submits normally',await p.evaluate(()=>{const f=document.querySelector('form.cart');let sub=false;f.addEventListener('submit',e=>{sub=true;e.preventDefault()});f.querySelector('button[name=add-to-cart]').click();return sub}));
 ok(mode+': no JavaScript errors',errs.length===0,errs.join(' | '));
 await c.close();}
console.log(r.join('\n'));await b.close();})();
