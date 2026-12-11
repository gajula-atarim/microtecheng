<?php
// Full end-to-end check of the live store, run on the server through Atarim (code below is eval'd, so no opening tag is used there).
// Creates throwaway customers, orders, quotes, claims and hidden products, and deletes them all at the end.
return; // run via the bootstrap, which strips the first 4 lines
ignore_user_abort(true); @set_time_limit(1200);
$R=['RUNNING '.wp_date('H:i:s')]; $save=function() use (&$R){ update_option('mt_e2e_results',$R,false); }; $save();
$sec=''; $ok=function($n,$c,$x='') use (&$R,$save,&$sec){ $R[]=($c?'PASS ':'FAIL ').$sec.$n.($x!==''?' ['.$x.']':''); $save(); };
$G=function($u,$ck=[]){ return wp_remote_get($u,['timeout'=>45,'redirection'=>0,'sslverify'=>false,'cookies'=>$ck]); };
$P=function($u,$body,$ck=[],$hdr=[]){ return wp_remote_post($u,['timeout'=>45,'redirection'=>0,'sslverify'=>false,'cookies'=>$ck,'body'=>$body,'headers'=>$hdr]); };
$B='wp_remote_retrieve_body'; $C='wp_remote_retrieve_response_code'; $L=function($r){ return (string)wp_remote_retrieve_header($r,'location'); };
$F=function(){ wp_cache_flush(); };
$nonce=function($h,$name){ return preg_match('/name="'.preg_quote($name,'/').'" value="([^"]+)"/',$h,$m)?$m[1]:''; };
$formNonce=function($h,$action){ return preg_match('/mtq_nonce" value="([a-f0-9]+)"(?:(?!<\/form>).)*?value="'.$action.'"/s',$h,$m)?$m[1]:''; };
$errs=function($h){ return (bool)preg_match('/(Fatal error|Parse error|<b>Warning<\/b>|<b>Notice<\/b>|<b>Deprecated<\/b>|There has been a critical error)/',$h); };
$li=function($cookies){ foreach($cookies as $c) if(strpos($c->name,'wordpress_logged_in_')===0 && strlen(trim($c->value))>5 && $c->value!=='deleted') return true; return false; };
$acct=wc_get_page_permalink('myaccount'); $wish=get_permalink(1033); $turl=get_permalink((int)get_option('mt_track_page'));
$users=[]; $orders=[]; $claims=[]; $tmp=[]; $pw=[];
global $wpdb; $clearT=function() use ($wpdb){ $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_mtn\\_%' OR option_name LIKE '\\_transient\\_timeout\\_mtn\\_%'"); };
$thiess=get_page_by_path('thiess-spec-latching-light-control-module',OBJECT,'product'); $thiess_meta=$thiess?get_post_meta($thiess->ID,'_mt_stock_notify',true):'';
$pre=['users'=>count(get_users(['search'=>'mt-e2e-*','search_columns'=>['user_email']])),'quotes'=>count(wc_get_orders(['created_via'=>'mt-quote','limit'=>-1,'return'=>'ids','status'=>array_keys(wc_get_order_statuses())])),'claims'=>count(get_posts(['post_type'=>'mt_claim','post_status'=>'any','numberposts'=>-1])),'orders'=>count(wc_get_orders(['limit'=>-1,'return'=>'ids','status'=>array_keys(wc_get_order_statuses())]))];
$R[]='BEFORE: '.wp_json_encode($pre); $save();
$done=false;
$cleanup=function() use (&$users,&$orders,&$claims,&$tmp,&$R,$save,$clearT,$thiess,$thiess_meta,&$done){
  if($done) return; $done=true; wp_cache_flush();
  foreach($claims as $c){ foreach(get_children(['post_parent'=>$c,'post_type'=>'attachment']) as $a) wp_delete_attachment($a->ID,true); wp_delete_post($c,true); }
  foreach(array_unique($orders) as $oid){ $o=wc_get_order($oid); if($o) $o->delete(true); }
  foreach($tmp as $pid){ $p=wc_get_product($pid); if($p){ if($p->is_type('variable')) foreach($p->get_children() as $c){ $cp=wc_get_product($c); if($cp) $cp->delete(true);} $p->delete(true);} if(function_exists('as_unschedule_all_actions')) as_unschedule_all_actions('mtn_send',[(int)$pid],'microtec'); }
  require_once ABSPATH.'wp-admin/includes/user.php';
  foreach($users as $uid){ foreach(get_posts(['post_type'=>'mt_claim','author'=>$uid,'post_status'=>'any','numberposts'=>-1]) as $c){ foreach(get_children(['post_parent'=>$c->ID,'post_type'=>'attachment']) as $a) wp_delete_attachment($a->ID,true); wp_delete_post($c->ID,true);} foreach(wc_get_orders(['customer_id'=>$uid,'limit'=>-1,'status'=>array_keys(wc_get_order_statuses())]) as $o) $o->delete(true); wp_delete_user($uid); }
  if($thiess){ if($thiess_meta==='') delete_post_meta($thiess->ID,'_mt_stock_notify'); else update_post_meta($thiess->ID,'_mt_stock_notify',$thiess_meta); }
  $clearT(); wp_cache_flush();
  $R[]='AFTER: '.wp_json_encode(['users'=>count(get_users(['search'=>'mt-e2e-*','search_columns'=>['user_email']])),'quotes'=>count(wc_get_orders(['created_via'=>'mt-quote','limit'=>-1,'return'=>'ids','status'=>array_keys(wc_get_order_statuses())])),'claims'=>count(get_posts(['post_type'=>'mt_claim','post_status'=>'any','numberposts'=>-1])),'orders'=>count(wc_get_orders(['limit'=>-1,'return'=>'ids','status'=>array_keys(wc_get_order_statuses())])),'test products'=>count(get_posts(['post_type'=>['product','product_variation'],'post_status'=>'any','s'=>'MT E2E','numberposts'=>-1]))]);
  $R[]='DONE '.wp_date('H:i:s'); $save();
};
register_shutdown_function($cleanup);
$mk=function() use ($G,$P,$B,$nonce,$acct,&$users,&$pw){ $e='mt-e2e-'.strtolower(wp_generate_password(6,false,false)).'@example.com'; $p='Mt'.wp_generate_password(14,false).'!7x'; $h=$B($G($acct)); $r=$P($acct,['email'=>$e,'password'=>$p,'woocommerce-register-nonce'=>$nonce($h,'woocommerce-register-nonce'),'register'=>'Register']); $u=get_user_by('email',$e); if($u){ $users[]=$u->ID; $pw[$u->ID]=$p; } return [$u, wp_remote_retrieve_cookies($r)]; };
try {
// ===== 1. Every page loads
$sec='Pages: ';
$urls=[]; foreach(get_pages(['post_status'=>'publish']) as $pg) $urls['page '.$pg->post_name]=get_permalink($pg);
foreach(wc_get_products(['status'=>'publish','limit'=>-1,'return'=>'ids']) as $pid) $urls['product '.$pid]=get_permalink($pid);
foreach(get_terms(['taxonomy'=>'product_cat','hide_empty'=>true]) as $t) $urls['category '.$t->slug]=get_term_link($t);
foreach(get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>-1]) as $po) $urls['post '.$po->post_name]=get_permalink($po);
$urls['search']=home_url('/?s=sensor'); $urls['404 page']=home_url('/zq'.strtolower(wp_generate_password(10,false,false)).'/');
$bad=[]; $n=0; $notfound=null;
foreach($urls as $k=>$u){ if(!is_string($u)) continue; $r=$G($u); $c=$C($r); $h=$B($r); $n++;
  if($k==='404 page'){ $notfound=$c; continue; }
  if($k==='page checkout' && in_array($c,[301,302])) continue; if($c!==200 || $errs($h) || strpos($h,'id="mt-acct-dd"')===false) $bad[]=$k.':'.$c.($errs($h)?' php-error':'').(strpos($h,'id="mt-acct-dd"')===false?' no-header':''); }
$ok('All '.($n-1).' pages, products, categories and posts load (200, no PHP errors, site header present)', !$bad, implode(', ',array_slice($bad,0,15)));
$ok('Unknown address shows a 404 page', $notfound===404, (string)$notfound);
// ===== 2. Account
$sec='Account: ';
$h=$B($G($acct));
$ok('Log in and Register forms shown', strpos($h,'id="customer_login"')!==false && strpos($h,'woocommerce-form-register')!==false && strpos($h,'id="reg_password"')!==false);
$ok('Logged-out menu has Log in, Register, Wishlist, Track order', strpos($h,'<span>Log in</span>')&&strpos($h,'<span>Register</span>')&&strpos($h,'<span>Wishlist</span>')&&strpos($h,'<span>Track order</span>'));
list($ua,$ca)=$mk(); list($ub,$cb)=$mk();
$ok('Register creates a customer and logs them in', $ua && in_array('customer',(array)$ua->roles) && $li($ca) && $ub);
$pages=['dashboard'=>$acct,'orders'=>wc_get_account_endpoint_url('orders'),'quotes'=>$acct.'quotes/','pay invoices'=>$acct.'pay-invoices/','resolution centre'=>$acct.'resolution-centre/','addresses'=>wc_get_account_endpoint_url('edit-address'),'account details'=>wc_get_account_endpoint_url('edit-account'),'wishlist'=>$wish];
$badp=[]; $H=[]; foreach($pages as $k=>$u){ $r=$G($u,$ca); $H[$k]=$B($r); if($C($r)!==200 || $errs($H[$k]) || strpos($H[$k],'Signed in as')===false) $badp[]=$k.':'.$C($r); }
$ok('All 8 account pages load when logged in', !$badp, implode(', ',$badp));
$d=$H['dashboard'];
$ok('Account menu: Orders, Quotes, Pay invoices, Resolution Centre, Wishlist, in that order', (bool)preg_match('/link--orders.*link--quotes.*link--pay-invoices.*link--resolution-centre.*link--wishlist/s',$d));
$ok('Account menu keeps Addresses, Account details, Log out', strpos($d,'link--edit-address')&&strpos($d,'link--edit-account')&&strpos($d,'link--customer-logout'));
$ok('Header drop-down has the account links', strpos($d,'<span>Orders</span>')&&strpos($d,'<span>Quotes</span>')&&strpos($d,'<span>Pay invoices</span>')&&strpos($d,'<span>Resolution Centre</span>')&&strpos($d,'<span>Log out</span>'));
$ea=$H['account details'];
$P(wc_get_account_endpoint_url('edit-account'),['account_first_name'=>'Test','account_last_name'=>'Customer','account_display_name'=>'Test Customer','account_email'=>$ua->user_email,'password_current'=>'','password_1'=>'','password_2'=>'','save-account-details-nonce'=>$nonce($ea,'save-account-details-nonce'),'_wp_http_referer'=>'/my-account/edit-account/','action'=>'save_account_details'],$ca);
$ok('Account details save (name shows in the header)', strpos($B($G($acct,$ca)),'Signed in as<b>Test Customer</b>')!==false);
$eb=$B($G(wc_get_account_endpoint_url('edit-address').'billing/',$ca));
$P(wc_get_account_endpoint_url('edit-address').'billing/',['billing_first_name'=>'Test','billing_last_name'=>'Customer','billing_company'=>'','billing_country'=>'AU','billing_address_1'=>'1 Test St','billing_address_2'=>'','billing_city'=>'Dandenong','billing_state'=>'VIC','billing_postcode'=>'3175','billing_phone'=>'0397922243','billing_email'=>$ua->user_email,'save_address'=>'Save address','woocommerce-edit-address-nonce'=>$nonce($eb,'woocommerce-edit-address-nonce'),'action'=>'edit_address','_wp_http_referer'=>'/my-account/edit-address/billing/'],$ca); $F();
$ok('Billing address saves', get_user_meta($ua->ID,'billing_postcode',true)==='3175' && get_user_meta($ua->ID,'billing_city',true)==='Dandenong');
$lo=preg_match('/href="([^"]*customer-logout[^"]*)" role="menuitem"/',$d,$m)?html_entity_decode($m[1]):'';
$r=$G($lo,$ca); $ok('Log out ends the session', in_array($C($r),[301,302]) && strpos($B($G($acct,wp_remote_retrieve_cookies($r))),'Signed in as')===false);
$h=$B($G($acct));
$r=$P($acct,['username'=>$ua->user_email,'password'=>$pw[$ua->ID],'woocommerce-login-nonce'=>$nonce($h,'woocommerce-login-nonce'),'login'=>'Log in']); $ok('Log in with email and password works', $li(wp_remote_retrieve_cookies($r))); $ca=wp_remote_retrieve_cookies($r);
$r=$P($acct,['username'=>$ua->user_email,'password'=>'wrong-pass','woocommerce-login-nonce'=>$nonce($h,'woocommerce-login-nonce'),'login'=>'Log in']); $ok('Wrong password refused', !$li(wp_remote_retrieve_cookies($r)) && stripos($B($r),'incorrect')!==false);
$r=$P($acct,['email'=>$ua->user_email,'password'=>'Xx'.wp_generate_password(14,false).'!1','woocommerce-register-nonce'=>$nonce($h,'woocommerce-register-nonce'),'register'=>'Register']); $ok('Registering the same email again refused', stripos($B($r),'already registered')!==false);
$lp=wc_lostpassword_url(); $h=$B($G($lp));
$r=$P($lp,['user_login'=>$ub->user_email,'wc_reset_password'=>'true','woocommerce-lost-password-nonce'=>$nonce($h,'woocommerce-lost-password-nonce'),'_wp_http_referer'=>'/my-account/lost-password/']);
$ok('Forgotten password request accepted', strpos($L($r),'reset-link-sent')!==false, $L($r));
$badr=[]; foreach(['/_myacct'=>$acct,'/_myacct/wishlist'=>$wish,'/_myacct/nr_track_order'=>$turl] as $p=>$want){ $r=$G(home_url($p)); if(!in_array($C($r),[301,302]) || $L($r)!==$want) $badr[]=$p.' '.$C($r).' '.$L($r); }
$ok('Old Neto account links redirect', !$badr, implode('; ',$badr));
// ===== 3. Shop and cart
$sec='Shop: ';
$h708=$B($G(get_permalink(708)));
$ok('Prices include GST (Tadano Length Cable $14.96)', strpos($h708,'14.96')!==false && strpos($h708,'13.60')===false);
$ok('Product page: add to cart, wishlist, shipping calculator, product script', strpos($h708,'class="cart"')!==false && strpos($h708,'mt-wish')!==false && strpos($h708,'mt-ship-form')!==false && strpos($h708,'mt-product.js')!==false);
$ok('Call-for-price product shows Call for price and Log in to request a quote', strpos($h=$B($G(get_permalink(701))),'Call for price')!==false && strpos($h,'Log in to request a quote')!==false);
$add=$P(get_permalink(708),['add-to-cart'=>708,'quantity'=>2]); $c0=wp_remote_retrieve_cookies($add);
$cart=json_decode($B($G(rest_url('wc/store/v1/cart'),$c0)),true); $q=0; foreach((array)($cart['items']??[]) as $it) if($it['id']==708) $q=$it['quantity'];
$ok('Add to cart from the product page (qty 2)', $q==2, 'qty '.$q);
$ok('Header cart count shows 2', (bool)preg_match('/class="mt-cart-count">2</',$B($G(home_url('/'),$c0))));
$aj=json_decode($B($P(home_url('/?wc-ajax=add_to_cart'),['product_id'=>708,'quantity'=>1],$c0)),true);
$ok('Add to cart from listings updates the header count without reloading', isset($aj['fragments']['span.mt-cart-count']) && strpos($aj['fragments']['span.mt-cart-count'],'>3<')!==false);
$hc=$B($G(wc_get_cart_url(),$c0)); $ok('Cart page lists the item', strpos($hc,'Tadano Length Cable')!==false || strpos($hc,'wc-block-cart')!==false || strpos($hc,'woocommerce-cart-form')!==false);
$hk=$G(wc_get_checkout_url(),$c0); $ok('Checkout page opens with items in the cart', $C($hk)==200 && !$errs($B($hk)));
$sj=json_decode($B($G(home_url('/?wc-ajax=mt_shipping_quote&product_id=708&qty=1&country=AU&postcode=3175'))),true);
$R[]='INFO Shipping calculator for 3175: '.substr(wp_strip_all_tags(wp_json_encode($sj['data']??$sj)),0,200).' (no rates set yet: before launch)'; $save();
$bj=json_decode($B($G(home_url('/?wc-ajax=mt_shipping_quote&product_id=708&qty=1&country=AU&postcode=99'))),true);
$ok('Shipping calculator rejects a bad post code', isset($bj['success']) && !$bj['success']);
$sp=json_decode($B($G(rest_url('wc/store/v1/products?include=708'))),true); $ok('Product feed used by Wishlist and search works', isset($sp[0]['id']) && $sp[0]['id']==708);
$ws=json_decode($B($G(rest_url('wp/v2/search?type=post&subtype=product,page&per_page=3&search=sensor'))),true); $ok('Search suggestions feed works', is_array($ws) && count($ws)>0, is_array($ws)?count($ws).' hits':'');
$hs=$B($G(home_url('/?s=sensor'))); $ok('Search results page finds products', strpos($hs,'/product/')!==false);
// ===== 4. Quotes
$sec='Quotes: ';
$h=$B($G(get_permalink(701),$ca));
$P(get_permalink(701),['mtf_action'=>'quote_product','product_id'=>701,'qty'=>4,'mtq_nonce'=>$nonce($h,'mtq_nonce')],$ca); $F();
$q1=wc_get_orders(['customer_id'=>$ua->ID,'created_via'=>'mt-quote','limit'=>1,'orderby'=>'ID','order'=>'DESC','status'=>array_keys(wc_get_order_statuses())]); $q1=$q1?$q1[0]:null; if($q1) $orders[]=$q1->get_id();
$it=$q1?array_values($q1->get_items()):[];
$ok('Request a quote from a call-for-price product', $q1 && $q1->has_status('mt-quote-req') && $it && $it[0]->get_product_id()==701 && $it[0]->get_quantity()==4);
$add=$P(get_permalink(708),['add-to-cart'=>708,'quantity'=>3],$ca); $ca2=array_merge($ca,wp_remote_retrieve_cookies($add));
$hc=$B($G(wc_get_cart_url(),$ca2)); $ok('Cart shows the Request a quote box', strpos($hc,'id="mtf-quote-box"')!==false);
$P(wc_get_cart_url(),['mtf_action'=>'quote_cart','mtq_note'=>'Freight to 3175 please.','mtq_nonce'=>$nonce($hc,'mtq_nonce')],$ca2); $F();
$q2=wc_get_orders(['customer_id'=>$ua->ID,'created_via'=>'mt-quote','limit'=>1,'orderby'=>'ID','order'=>'DESC','status'=>array_keys(wc_get_order_statuses())]); $q2=$q2?$q2[0]:null; if($q2 && $q1 && $q2->get_id()!=$q1->get_id()) $orders[]=$q2->get_id(); else $q2=null;
$it2=$q2?array_values($q2->get_items()):[];
$ok('Request a quote for the whole cart, with a note', $q2 && $it2 && $it2[0]->get_product_id()==708 && $it2[0]->get_quantity()==3 && $q2->get_customer_note()==='Freight to 3175 please.');
$cart=json_decode($B($G(rest_url('wc/store/v1/cart'),$ca2)),true); $ok('Cart empties after the quote request', ($cart['items_count']??-1)==0);
$hq=$B($G($acct.'quotes/',$ca)); $ok('Quotes list shows both, Waiting for prices', $q1 && $q2 && strpos($hq,'#Q'.$q1->get_order_number())!==false && strpos($hq,'#Q'.$q2->get_order_number())!==false && substr_count($hq,'Waiting for prices')>=2);
$ho=$B($G($acct.'orders/',$ca)); $ok('Quote requests stay out of Orders', $q1 && strpos($ho,'>#'.$q1->get_order_number())===false);
$ok('Another customer cannot open the quote', strpos($B($G($acct.'quotes/'.$q1->get_id().'/',$cb)),'Quote not found')!==false);
$i1=array_values($q1->get_items())[0]; $i1->set_subtotal(400); $i1->set_total(400); $i1->save(); $q1->calculate_totals(); $q1->update_meta_data('_mt_quote_message','In stock, ships same day.'); $q1->save(); $q1->update_status('mt-quote','Priced (test).'); $F();
$q1=wc_get_order($q1->get_id()); $exp=(int)$q1->get_meta('_mt_quote_expires');
$ok('Staff send the price: valid for 30 days', $exp>time()+29*DAY_IN_SECONDS && $exp<time()+31*DAY_IN_SECONDS);
$hq1=$B($G($acct.'quotes/'.$q1->get_id().'/',$ca));
$ok('Customer sees Ready to accept, staff note, Accept and Print', strpos($hq1,'Ready to accept')!==false && strpos($hq1,'In stock, ships same day.')!==false && strpos($hq1,'value="quote_accept"')!==false && strpos($hq1,'Print / save as PDF')!==false);
$q1->update_meta_data('_mt_quote_expires',time()-60); $q1->save();
$hx=$B($G($acct.'quotes/'.$q1->get_id().'/',$ca)); $ok('Expired quote: no Accept, offers Request again', strpos($hx,'Expired')!==false && strpos($hx,'value="quote_accept"')===false && strpos($hx,'value="quote_again"')!==false);
$P($acct.'quotes/'.$q1->get_id().'/',['mtf_action'=>'quote_accept','order_id'=>$q1->get_id(),'mtq_nonce'=>$formNonce($hq1,'quote_accept')],$ca); $F();
$ok('Accepting an expired quote is refused', wc_get_order($q1->get_id())->has_status('mt-quote'));
$q1=wc_get_order($q1->get_id()); $q1->update_meta_data('_mt_quote_expires',time()+7*DAY_IN_SECONDS); $q1->save();
$hq1=$B($G($acct.'quotes/'.$q1->get_id().'/',$ca));
$r=$P($acct.'quotes/'.$q1->get_id().'/',['mtf_action'=>'quote_accept','order_id'=>$q1->get_id(),'mtq_nonce'=>$formNonce($hq1,'quote_accept')],$ca); $F();
$q1=wc_get_order($q1->get_id()); $ok('Accept: becomes Pending payment and goes to the pay page', $q1->has_status('pending') && strpos($L($r),'order-pay')!==false, $q1->get_status());
$hp=$B($G($L($r),$ca)); $ok('Pay page opens', strpos($hp,'order_review')!==false || strpos($hp,'woocommerce-pay')!==false);
$q2->update_status('mt-quote','Priced (test).'); $h2=$B($G($acct.'quotes/'.$q2->get_id().'/',$ca));
$P($acct.'quotes/'.$q2->get_id().'/',['mtf_action'=>'quote_decline','order_id'=>$q2->get_id(),'mtq_nonce'=>$formNonce($h2,'quote_decline')],$ca); $F();
$ok('Decline: cancelled and shown as Declined', wc_get_order($q2->get_id())->has_status('cancelled') && strpos($B($G($acct.'quotes/',$ca)),'Declined')!==false);
$h2=$B($G($acct.'quotes/'.$q2->get_id().'/',$ca));
$P($acct.'quotes/'.$q2->get_id().'/',['mtf_action'=>'quote_again','order_id'=>$q2->get_id(),'mtq_nonce'=>$formNonce($h2,'quote_again')],$ca); $F();
$q3=wc_get_orders(['customer_id'=>$ua->ID,'created_via'=>'mt-quote','limit'=>1,'orderby'=>'ID','order'=>'DESC','status'=>array_keys(wc_get_order_statuses())])[0]; if($q3->get_id()!=$q2->get_id()) $orders[]=$q3->get_id();
$ok('Request again makes a new request with the same items', $q3->get_id()!=$q2->get_id() && $q3->has_status('mt-quote-req') && array_values($q3->get_items())[0]->get_product_id()==708);
// ===== 5. Pay invoices
$sec='Pay invoices: ';
$hi=$B($G($acct.'pay-invoices/',$ca)); $ok('Unpaid order listed with Pay button and Total outstanding', strpos($hi,$q1->get_order_number())!==false && strpos($hi,'Unpaid')!==false && strpos($hi,'Total outstanding')!==false && strpos($hi,'order-pay')!==false);
$q1->update_meta_data('_mt_invoice_due',wp_date('Y-m-d',time()-3*DAY_IN_SECONDS)); $q1->save();
$ok('Past the due date shows Overdue', strpos($B($G($acct.'pay-invoices/',$ca)),'Overdue')!==false);
$ok('Another customer sees no invoices', strpos($B($G($acct.'pay-invoices/',$cb)),'no unpaid invoices')!==false);
// ===== 6. Resolution Centre
$sec='Resolution Centre: ';
$ord=wc_create_order(['customer_id'=>$ua->ID]); $ord->add_product(wc_get_product(708),2); $ord->set_billing_email($ua->user_email); $ord->calculate_totals(); $ord->set_status('completed'); $ord->save(); $orders[]=$ord->get_id();
$hr=$B($G($acct.'resolution-centre/',$ca)); $itemId=array_keys($ord->get_items())[0];
$ok('Claim form lists the order and its items', strpos($hr,'value="'.$ord->get_id().'"')!==false && strpos($hr,'items['.$ord->get_id().']['.$itemId.'][on]')!==false);
$cn=$nonce($hr,'mtc_nonce');
$P($acct.'resolution-centre/',['mtf_action'=>'claim_new','mtc_nonce'=>$cn,'order_id'=>$ord->get_id(),'type'=>'warranty','description'=>'x'],$ca); $F();
$ok('Claim with no item ticked refused', !get_posts(['post_type'=>'mt_claim','author'=>$ua->ID,'post_status'=>'any','numberposts'=>1]));
$P($acct.'resolution-centre/',['mtf_action'=>'claim_new','mtc_nonce'=>$nonce($B($G($acct.'resolution-centre/',$cb)),'mtc_nonce'),'order_id'=>$ord->get_id(),'type'=>'warranty','description'=>'not mine','items['.$ord->get_id().']['.$itemId.'][on]'=>1],$cb); $F();
$ok('Another customer cannot claim against this order', !get_posts(['post_type'=>'mt_claim','author'=>$ub->ID,'post_status'=>'any','numberposts'=>1]));
$mp=function($fields,$files) use ($P,$acct,$ca){ $bd=wp_generate_password(24,false); $body=''; foreach($fields as $k=>$v) $body.="--$bd\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n"; foreach($files as $fn=>$ct) $body.="--$bd\r\nContent-Disposition: form-data; name=\"photos[]\"; filename=\"$fn\"\r\nContent-Type: image/png\r\n\r\n$ct\r\n"; $body.="--$bd--\r\n"; return $P($acct.'resolution-centre/',$body,$ca,['Content-Type'=>'multipart/form-data; boundary='.$bd]); };
$f=['mtf_action'=>'claim_new','mtc_nonce'=>$cn,'order_id'=>$ord->get_id(),'type'=>'warranty','outcome'=>'repair','description'=>"Display flickers after 2 weeks.",'items['.$ord->get_id().']['.$itemId.'][on]'=>'1','items['.$ord->get_id().']['.$itemId.'][qty]'=>'5'];
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$mp($f,['evil.php'=>'<?php echo 1;']); $F();
$ok('Claim with an unsafe file (.php) refused', !get_posts(['post_type'=>'mt_claim','author'=>$ua->ID,'post_status'=>'any','numberposts'=>1]));
$r=$mp($f,['fault.png'=>$png]); $F();
$cl=get_posts(['post_type'=>'mt_claim','author'=>$ua->ID,'post_status'=>'any','numberposts'=>1]); $cid=$cl?$cl[0]->ID:0; if($cid) $claims[]=$cid;
$att=$cid?get_children(['post_parent'=>$cid,'post_type'=>'attachment']):[]; $its=$cid?get_post_meta($cid,'_mt_items',true):[];
$ok('Claim saved with photo; quantity capped at the 2 ordered', $cid && get_post_meta($cid,'_mt_type',true)==='warranty' && $its && $its[0]['qty']==2 && count($att)===1, $cid?count($att).' file(s), qty '.($its[0]['qty']??'?'):'no claim; '.$L($r));
$hasNote=false; foreach(wc_get_order_notes(['order_id'=>$ord->get_id()]) as $nn) if(strpos($nn->content,'#R'.$cid)!==false) $hasNote=true; $ok('Order gets a note about the claim', $hasNote);
$hcl=$B($G($acct.'resolution-centre/'.$cid.'/',$ca)); $ok('Customer sees the claim: Received, description, photo', strpos($hcl,'Received')!==false && strpos($hcl,'Display flickers')!==false && strpos($hcl,'mtf-files')!==false);
$ok('Another customer cannot see the claim', strpos($B($G($acct.'resolution-centre/'.$cid.'/',$cb)),'Claim not found')!==false);
$admins=get_users(['role'=>'administrator','number'=>1]); wp_set_current_user($admins[0]->ID);
$_POST=['mtc_admin_nonce'=>wp_create_nonce('mtc_admin_'.$cid),'mtc_status'=>'review','mtc_reply'=>'Please send the unit in.']; do_action('save_post_mt_claim',$cid); $_POST=[]; wp_set_current_user(0); $F();
$hcl=$B($G($acct.'resolution-centre/'.$cid.'/',$ca)); $ok('Staff status and reply shown to the customer', strpos($hcl,'In review')!==false && strpos($hcl,'Please send the unit in.')!==false);
// ===== 7. Staff screens
$sec='Staff screens: ';
$aid=$admins[0]->ID; $expT=time()+900; $tok=WP_Session_Tokens::get_instance($aid)->create($expT);
$ac=[new WP_Http_Cookie(['name'=>SECURE_AUTH_COOKIE,'value'=>wp_generate_auth_cookie($aid,$expT,'secure_auth',$tok)]),new WP_Http_Cookie(['name'=>AUTH_COOKIE,'value'=>wp_generate_auth_cookie($aid,$expT,'auth',$tok)]),new WP_Http_Cookie(['name'=>LOGGED_IN_COOKIE,'value'=>wp_generate_auth_cookie($aid,$expT,'logged_in',$tok)])];
$AG=function($u) use ($ac){ return wp_remote_get($u,['timeout'=>45,'redirection'=>0,'sslverify'=>false,'cookies'=>$ac]); };
$r=$AG($q1->get_edit_order_url()); $ok('Order screen: quote statuses and invoice due date', $C($r)==200 && strpos($B($r),'Quote sent')!==false && strpos($B($r),'mt_invoice_due')!==false);
$h=$B($AG(wc_get_order($q3->get_id())->get_edit_order_url())); $ok('Quote screen: valid-until and note to customer', strpos($h,'mt_quote_expires')!==false && strpos($h,'mt_quote_message')!==false);
$r=$AG(admin_url('edit.php?post_type=mt_claim')); $ok('Resolution Centre list shows the claim', $C($r)==200 && strpos($B($r),'#'.$ord->get_order_number())!==false);
$h=$B($AG(admin_url('post.php?post='.$cid.'&action=edit'))); $ok('Claim screen: details and reply box', strpos($h,'Claim details')!==false && strpos($h,'mtc_reply')!==false);
$badA=[]; foreach(['dashboard'=>admin_url(),'orders'=>admin_url('admin.php?page=wc-orders'),'products'=>admin_url('edit.php?post_type=product'),'pages'=>admin_url('edit.php?post_type=page')] as $k=>$u){ $r=$AG($u); if($C($r)!==200 || $errs($B($r))) $badA[]=$k.':'.$C($r); }
$ok('Main admin screens load', !$badA, implode(', ',$badA));
// ===== 8. Track order
$sec='Track order: ';
$o=wc_create_order(); $o->add_product(wc_get_product(708),1); $o->set_billing_email('mt-e2e-guest@example.com'); $o->set_billing_first_name('Guest'); $o->calculate_totals(); $o->set_status('processing'); $o->save(); $orders[]=$o->get_id();
$th=$B($G($turl)); $tn=$nonce($th,'woocommerce-order-tracking-nonce');
$ok('Page shows heading, help text and form', strpos($th,'class="mt-acct-title">Track order<')!==false && strpos($th,'name="orderid"')!==false && strpos($th,'Your order number is in your order confirmation email')!==false);
$hh=$B($G(home_url('/'))); $ok('Header and account menu link to it', strpos($hh,'href="'.$turl.'"')!==false);
$h=$B($P($turl,['orderid'=>$o->get_order_number(),'order_email'=>'MT-E2E-guest@example.com','woocommerce-order-tracking-nonce'=>$tn,'track'=>'Track']));
$ok('Guest with order number and email sees status and items', strpos($h,'order-info')!==false && strpos($h,'Tadano Length Cable')!==false);
$h=$B($P($turl,['orderid'=>$o->get_order_number(),'order_email'=>'someone-else@example.com','woocommerce-order-tracking-nonce'=>$tn,'track'=>'Track']));
$ok('Wrong email shows nothing', strpos($h,'Tadano Length Cable')===false && stripos($h,'could not be found')!==false);
// ===== 9. Wishlist
$sec='Wishlist: ';
$hp=$B($G(get_permalink(708),$ca)); preg_match('/window\.mtProduct\.account = \{[^}]*"nonce":"([a-f0-9]+)"/',$hp,$wm); $wn=$wm[1]??'';
$wurl=home_url(WC_AJAX::get_endpoint('mt_wishlist_save'));
$P($wurl,['nonce'=>$wn,'ids'=>'708,701,99999999,708'],$ca); $F();
$ok('Logged-in list saved to the account (bad and duplicate ids dropped)', get_user_meta($ua->ID,'_mt_wishlist',true)===[708,701]);
$ok('Saved list loads on the next page (any device)', strpos($B($G(get_permalink(657),$ca)),'"saved":[708,701]')!==false);
$r=$P($wurl,['nonce'=>$wn,'ids'=>'657'],$cb); $F(); $ok('Another customer cannot write to it', $C($r)==403 && get_user_meta($ua->ID,'_mt_wishlist',true)===[708,701]);
$r=$P($wurl,['nonce'=>'bad','ids'=>'657'],$ca); $ok('Forged request refused', $C($r)==403);
$ok('Logged out: browser-only list', strpos($h708,'window.mtProduct.account = false')!==false && strpos($B($G($wish)),'to keep it with your account')!==false);
$ok('Wishlist page (logged in) says it is saved to the account', strpos($B($G($wish,$ca)),'Saved to your account')!==false);
// ===== 10. Notify me
$sec='Notify me: ';
$clearT();
if($thiess){ $h=$B($G(get_permalink($thiess->ID))); $ok('Out-of-stock product shows the form', strpos($h,'id="mt-notify"')!==false && strpos($h,'name="mtn_email"')!==false); }
$ok('In-stock product has no form', strpos($h708,'id="mt-notify"')===false);
$tp=new WC_Product_Simple(); $tp->set_name('MT E2E notify test'); $tp->set_regular_price('10'); $tp->set_status('publish'); $tp->set_catalog_visibility('hidden'); $tp->set_stock_status('outofstock'); $tid=$tp->save(); $tmp[]=$tid; $tu=get_permalink($tid);
$nn=$nonce($B($G($tu)),'mtn_nonce');
$P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>$nn,'mtn_email'=>'MT-E2E-N1@example.com','mtn_website'=>'']); $F();
$P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>$nn,'mtn_email'=>'mt-e2e-n1@example.com','mtn_website'=>'']); $F();
$l=get_post_meta($tid,'_mt_stock_notify',true); $ok('Guest sign-up stored once, lower case', is_array($l) && count($l)===1 && isset($l['mt-e2e-n1@example.com']));
$P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>$nn,'mtn_email'=>'bot@example.com','mtn_website'=>'http://spam']);
$P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>$nn,'mtn_email'=>'not-an-email','mtn_website'=>'']);
$P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>'bad','mtn_email'=>'mt-e2e-n9@example.com','mtn_website'=>'']); $F();
$ok('Spam bot, bad email and forged form not stored', count((array)get_post_meta($tid,'_mt_stock_notify',true))===1);
$hl=$B($G($tu,$ca)); $P($tu,['mtn_action'=>'notify','product_id'=>$tid,'mtn_nonce'=>$nonce($hl,'mtn_nonce'),'mtn_email'=>$ua->user_email,'mtn_website'=>''],$ca); $F();
$hl=$B($G($tu,$ca)); $ok('Logged-in sign-up stored, confirmation shown, then "We\'ll email you"', isset(get_post_meta($tid,'_mt_stock_notify',true)[strtolower($ua->user_email)]) && strpos($hl,'is back in stock.')!==false && strpos($hl,'mtn-on')!==false);
$ok('Staff see who is waiting on the product screen', strpos($B($AG(admin_url('post.php?post='.$tid.'&action=edit'))),'mt-e2e-n1@example.com')!==false);
$p=wc_get_product($tid); $p->set_stock_status('instock'); $p->save();
$ok('Back in stock queues the emails', as_has_scheduled_action('mtn_send',[(int)$tid],'microtec')===true);
as_unschedule_all_actions('mtn_send',[(int)$tid],'microtec'); do_action('mtn_send',$tid); $F();
$sent=get_post_meta($tid,'_mt_stock_notify_sent',true); $ok('One email each sent, list cleared', !get_post_meta($tid,'_mt_stock_notify',true) && is_array($sent) && strpos(end($sent),':2')!==false, wp_json_encode($sent));
$attr=new WC_Product_Attribute(); $attr->set_name('Size'); $attr->set_options(['Small','Large']); $attr->set_visible(true); $attr->set_variation(true);
$vp=new WC_Product_Variable(); $vp->set_name('MT E2E notify variable'); $vp->set_status('publish'); $vp->set_catalog_visibility('hidden'); $vp->set_attributes([$attr]); $vid=$vp->save(); $tmp[]=$vid;
$vs=[]; foreach(['Small','Large'] as $op){ $v=new WC_Product_Variation(); $v->set_parent_id($vid); $v->set_attributes(['size'=>$op]); $v->set_regular_price('20'); $v->set_stock_status('outofstock'); $vs[]=$v->save(); }
WC_Product_Variable::sync($vid); $F();
$ok('Product with options, all out: form shown', strpos($B($G(get_permalink($vid))),'id="mt-notify"')!==false);
update_post_meta($vid,'_mt_stock_notify',['mt-e2e-v1@example.com'=>time()]);
$v=wc_get_product($vs[0]); $v->set_stock_status('instock'); $v->save(); $F();
$ok('One option back in stock: queued once', as_has_scheduled_action('mtn_send',[(int)$vid],'microtec')===true && count(as_get_scheduled_actions(['hook'=>'mtn_send','args'=>[(int)$vid],'group'=>'microtec','status'=>ActionScheduler_Store::STATUS_PENDING],'ids'))===1);
as_unschedule_all_actions('mtn_send',[(int)$vid],'microtec'); do_action('mtn_send',$vid); $F();
$ok('Email sent, list cleared', !get_post_meta($vid,'_mt_stock_notify',true));
WP_Session_Tokens::get_instance($aid)->destroy($tok);
// ===== 11. Settings and email
$sec='Settings: ';
$ok('Invoice email switched on', 'yes'===(get_option('woocommerce_customer_invoice_settings')['enabled']??''));
$ok('Site mail function accepts messages', (bool)mtf_mail('mt-e2e-mail@example.com','Test','Test','<p>test</p>'));
$gw=[]; foreach(WC()->payment_gateways()->payment_gateways() as $id=>$g) if('yes'===$g->enabled) $gw[]=$id;
$R[]='INFO Payment methods switched on: '.($gw?implode(', ',$gw):'none').' (card and PayPal connect before launch)';
$R[]='INFO Search engines: '.(get_option('blog_public')?'visible':'hidden (turned on at launch)');
$R[]='INFO Shipping zones with methods: '.count(array_filter(WC_Shipping_Zones::get_zones(),function($z){ return !empty($z['shipping_methods']); })); $save();
} catch(Throwable $e){ $R[]='ERROR '.$e->getMessage().' @line '.$e->getLine(); $save(); }
$cleanup();
return $R;
