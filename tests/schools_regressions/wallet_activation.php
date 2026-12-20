<?php
// Real wallet source, SQLite in-memory rows, synthetic key, provider seam overridden.
error_reporting(E_ALL & ~E_DEPRECATED);
$site=dirname(__DIR__,2);
define('BASEPATH',$site.'/system/');define('APPPATH',$site.'/application/');define('VIEWPATH',APPPATH.'views/');
class CI_Model {public $db; function __construct(){$this->db=$GLOBALS['db'];}}
function base_url($s=''){return 'https://school.example.invalid/'.$s;}
function html_escape($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function form_open($s,$a=[]){return '<form method="post"><input name="csrf_fixture">';}
function form_close(){return '</form>';}
require __DIR__.'/sqlite_wallet_fixture.php';
require APPPATH.'models/Whatsapp_wallet_model.php';
$db=new WalletMemoryDb;
putenv('SCHOOL_AI_MASTER_KEY='.base64_encode(str_repeat('T',32)));
class FixtureWallet extends Whatsapp_wallet_model {public $calls=0,$order=[],$throws=false;protected function cashfree($mode,$path,$body=null){$this->calls++;if($this->throws)throw new RuntimeException('fixture provider error');return $body?['order_id'=>$body['order_id'],'payment_session_id'=>'synthetic-session']:$this->order;}public function actualCashfree($mode){return parent::cashfree($mode,'');}public function enc($s,$c){return $this->seal($s,$c);}public function dec($s,$c){return $this->open($s,$c);}}
$wallet=new FixtureWallet;$n=0;$failed=0;function ok($v,$m='assertion'){if(!$v)throw new Exception($m);}function test($name,$fn){global $n,$failed;$n++;try{$fn();print "PASS $name\n";}catch(Throwable $e){$failed++;print 'FAIL '.$name.': '.$e->getMessage()."\n";}}function reject($fn,$needle){try{$fn();}catch(RuntimeException $e){ok(strpos($e->getMessage(),$needle)!==false,$e->getMessage());return;}throw new Exception('expected rejection');}function funds($branch,$paise){global $db;$db->replace('wa_ai_wallet',['branch_id'=>$branch,'paise'=>$paise]);}
test('explicit approval enables billing',fn()=>ok($wallet->billingEnabled(),'BILLING_ENABLED must be true'));
test('price is exactly 25 paise',fn()=>ok(Whatsapp_wallet_model::PRICE===25));
test('missing or zero balance reserves nothing',function()use($wallet,$db){ok(!$wallet->reserve(14,'missing'));funds(14,24);ok(!$wallet->reserve(14,'low'));ok($wallet->balance(14)===24&&$db->count_all('wa_ai_transactions')===0);});
test('reserve once duplicate rolls back no second debit',function()use($wallet,$db){funds(14,100);ok($wallet->reserve(14,'once'));ok($wallet->balance(14)===75);ok(!$wallet->reserve(14,'once'));ok($wallet->balance(14)===75);ok(!$wallet->reserve(15,'once'));ok($wallet->balance(15)===0);});
test('accepted send settles exactly once no refund',function()use($wallet){ok($wallet->finishSend(14,'once',true));ok(!$wallet->finishSend(14,'once',false));ok($wallet->balance(14)===75);});
test('unaccepted send refunds once and tenant cannot settle',function()use($wallet){ok($wallet->reserve(14,'refund'));ok(!$wallet->finishSend(15,'refund',false));ok($wallet->finishSend(14,'refund',false));ok(!$wallet->finishSend(14,'refund',false));ok($wallet->balance(14)===75);});
function pendingOrder($suffix,$mode='production',$branch=14){global $db,$wallet;$ref='wa_'.str_pad(dechex($suffix),32,'0',STR_PAD_LEFT);$db->insert('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref,'paise'=>10000,'state'=>'pending','mode'=>$mode]);$wallet->order=['order_id'=>$ref,'order_currency'=>'INR','order_amount'=>100,'order_status'=>'PAID','customer_details'=>['customer_id'=>'school_'.$branch]];return $ref;}
foreach(['order_id'=>'wa_wrong','order_currency'=>'USD','order_amount'=>99,'order_status'=>'ACTIVE'] as $field=>$bad)test('verification rejects '.$field,function()use($wallet,$field,$bad){$ref=pendingOrder(['order_id'=>11,'order_currency'=>12,'order_amount'=>13,'order_status'=>14][$field]);$wallet->order[$field]=$bad;$before=$wallet->balance(14);reject(fn()=>$wallet->verifyOrder(14,$ref),$field==='order_status'?'not confirmed':'mismatch');ok($wallet->balance(14)===$before);});
test('verification rejects cross-tenant before provider',function()use($wallet){$ref=pendingOrder(100);$n=$wallet->calls;reject(fn()=>$wallet->verifyOrder(15,$ref),'not found');ok($wallet->calls===$n);});
test('verification requires provider matching customer tenant',function()use($wallet){$ref=pendingOrder(101);$wallet->order['customer_details']['customer_id']='school_15';$before=$wallet->balance(14);reject(fn()=>$wallet->verifyOrder(14,$ref),'mismatch');ok($wallet->balance(14)===$before);});
test('verification requires valid stored mode before provider',function()use($wallet){$ref=pendingOrder(102,'invalid');$n=$wallet->calls;reject(fn()=>$wallet->verifyOrder(14,$ref),'mode');ok($wallet->calls===$n);});
test('valid production paid adds once only',function()use($wallet){$ref=pendingOrder(103);$before=$wallet->balance(14);ok($wallet->verifyOrder(14,$ref)==='Payment verified.');ok($wallet->balance(14)===$before+10000);$n=$wallet->calls;$wallet->verifyOrder(14,$ref);ok($wallet->balance(14)===$before+10000&&$wallet->calls===$n);});
test('sandbox paid never adds spendable funds',function()use($wallet,$db){$ref=pendingOrder(104,'sandbox');$before=$wallet->balance(14);ok(strpos($wallet->verifyOrder(14,$ref),'No real balance')!==false);ok($wallet->balance(14)===$before);ok($db->get_where('wa_ai_transactions',['reference'=>$ref])->row('state')==='test paid');});
test('provider failure never credits',function()use($wallet){$ref=pendingOrder(105);$before=$wallet->balance(14);$wallet->throws=true;reject(fn()=>$wallet->verifyOrder(14,$ref),'fixture provider');$wallet->throws=false;ok($wallet->balance(14)===$before);});
test('encrypted config validation preserves settings',function()use($wallet,$db){$wallet->configure('production','fixture-app','fixture-secret');$r=$db->get_where('wa_ai_payu',['id'=>1])->row_array();ok($wallet->dec($r['credentials'],'wallet:payu:production')==='["fixture-app","fixture-secret"]');reject(fn()=>$wallet->configure('invalid','a','b'),'Enter both');ok($db->get_where('wa_ai_payu',['id'=>1])->row_array()===$r);});
test('checkout only pending no funds until verification',function()use($wallet,$db){$before=$wallet->balance(14);$r=$wallet->checkout(14,'100','9876543210','Test','test@example.com');ok($r['payu_url']==='https://secure.payu.in/_payment' && $r['payu_fields']['amount']==='108.96' && $r['payu_fields']['udf2']==='net_10000' && $r['summary']['fee_amount']==='8.96');ok($wallet->balance(14)===$before);});
test('charge breakdown guarantees full net bank settlement',function(){foreach([1,100,125,1000,10000,99999] as $rupees){$c=Whatsapp_wallet_model::chargeBreakdown($rupees);$payable=$c['payable_paise']/100;$settled=$payable*(1-Whatsapp_wallet_model::PAYU_FEE_RATE);$final=$settled*(1-Whatsapp_wallet_model::SETTLEMENT_FEE_RATE);ok($c['net_paise']===$rupees*100 && $c['fee_paise']===$c['payable_paise']-$c['net_paise'] && $final+1e-9>=$rupees,"short for $rupees: $final");}});
test('invalid checkout does not call provider',function()use($wallet){$n=$wallet->calls;reject(fn()=>$wallet->checkout(14,'0','invalid'),'whole rupees');ok($wallet->calls===$n);});
test('enabled zero balance wallet UI states paused and actual mode',function(){$billing_enabled=true;$notice=$error='';$branch=14;$branches=[];$super=false;$school=['name'=>'Synthetic'];$mode='production';$url='wallet';$balance=0;$pending=$history=[];ob_start();include VIEWPATH.'school_settings/wallet.php';$s=ob_get_clean();ok(strpos($s,'Top up to resume WhatsApp AI replies.')!==false);ok(strpos($s,'value="pay"')!==false);ok(strpos($s,'value="configure"')===false);ok(strpos($s,'await explicit activation')===false);});
test('actual Cashfree transport rejects invalid mode before network',fn()=>reject(fn()=>$wallet->actualCashfree('invalid'),'mode'));
test('checkout rejects corrupt mode before provider',function()use($wallet,$db){$db->update('wa_ai_payu',['mode'=>'invalid'],['id'=>1]);$n=$wallet->calls;reject(fn()=>$wallet->checkout(14,'1','9876543210'),'mode');ok($wallet->calls===$n);$db->update('wa_ai_payu',['mode'=>'production'],['id'=>1]);});
test('AI settings billing banner shows price and paused state',function(){$src=file_get_contents(APPPATH.'views/school_settings/whatsapp_ai.php');$start=strpos($src,'<div class="alert alert-');$end=strpos($src,'</div>',$start);$fragment=substr($src,$start,$end+6-$start);foreach([0,25] as $wallet_balance){$branch_id=14;$tmp=tempnam(sys_get_temp_dir(),'schools-banner-');file_put_contents($tmp,$fragment);ob_start();include $tmp;$s=ob_get_clean();unlink($tmp);ok(strpos($s,'0.25')!==false,'pricing missing');ok(strpos($s,'await explicit activation')===false,'stale approval banner');ok((strpos($s,'Replies are paused')!==false)===($wallet_balance<25),'pause state mismatch');}});
class PayuFixture extends Whatsapp_wallet_model {
    public $changes = [];
    public $requests = 0;
    protected function payuRequest($mode,$params) {
        $this->requests++;
        $ref=$params['var1'];
        ok($params['command']==='verify_payment' && $params['key']==='key');
        ok($params['hash']===hash('sha512',"key|verify_payment|$ref|salt"));
        return ['status'=>1,'transaction_details'=>[$ref=>array_replace([
            'txnid'=>$ref,'amt'=>$this->expectedAmt,'udf1'=>'school_33','udf2'=>$this->expectedUdf2,'productinfo'=>'School AI Wallet',
            'status'=>'success','unmappedstatus'=>'captured','mihpayid'=>'1234'
        ],$this->changes)]];
    }
    public $expectedAmt = '136.20';
    public $expectedUdf2 = 'net_12500';
}
$payu = new PayuFixture;
$payu->configure('production','key','salt');
$form=$payu->checkout(33,'125','9876543210','Test','test@example.org');
$post=$form['payu_fields'];
$ref=$post['txnid'];
$payu->expectedAmt=$post['amount'];
$payu->expectedUdf2=$post['udf2'];
test('PayU hosted checkout signature and no salt in form',function()use($form,$post,$ref){
    $amt=$post['amount'];
    $udf2=$post['udf2'];
    ok($amt==='136.20' && $udf2==='net_12500');
    ok($post['hash']===hash('sha512',"key|$ref|$amt|School AI Wallet|Test|test@example.org|school_33|$udf2|||||||||salt"));
    ok($post['surl']===$post['furl'] && !str_contains(json_encode($form),'salt'));
});
$post['status']='success';
$post['hash']=hash('sha512',"salt|success|||||||||{$post['udf2']}|school_33|test@example.org|Test|School AI Wallet|{$post['amount']}|$ref|key");
test('PayU tampered callback blocked before network',function()use($payu,$post){
    $post['amount']='1.00';
    try { $payu->payuCallback($post); throw new Exception('invalid signature accepted'); }
    catch (InvalidArgumentException $e) { ok($payu->requests===0); }
});
foreach (['txnid'=>'other','udf1'=>'school_15','udf2'=>'net_10000','udf2_empty'=>'','amt'=>'125.00','amt_short'=>'136.19','productinfo'=>'Other','currency'=>'USD',
    'unmappedstatus'=>'auth','status'=>'failure','mihpayid'=>''] as $field=>$value) {
    $keyName = $field==='amt_short' ? 'amt' : ($field==='udf2_empty' ? 'udf2' : $field);
    test('PayU rejects incorrect '.$field,function()use($payu,$post,$keyName,$value){
        $payu->changes=[$keyName=>$value];
        try { $payu->payuCallback($post); throw new Exception('invalid payment accepted'); }
        catch (RuntimeException $e) { ok($payu->balance(33)===0); }
    });
}
test('PayU webhook plus browser return only credit net wallet amount once',function()use($payu,$post,$ref){
    $payu->changes=[];
    $before=$payu->requests;
    $payu->payuCallback($post);
    $payu->payuCallback($post);
    $payu->verifyOrder(33,$ref);
    ok($payu->balance(33)===12500 && $payu->requests===$before+1);
});
test('PayU legacy pending order without udf2 still verifies face value',function()use($payu,$db){
    $legacyRef='pu'.str_repeat('b',18);
    $db->insert('wa_ai_transactions',['branch_id'=>33,'reference'=>$legacyRef,'paise'=>5000,'state'=>'pending','mode'=>'production']);
    $payu->changes=['amt'=>'50.00','udf2'=>'','txnid'=>$legacyRef];
    $payu->verifyOrder(33,$legacyRef);
    ok($payu->balance(33)===17500);
    $payu->changes=[];
});
test('PayU sandbox checkout cannot credit funds',function()use($payu){
    $payu->configure('sandbox','key','salt');
    $form=$payu->checkout(33,'125','9876543210','Test','test@example.org');
    $payu->expectedAmt=$form['payu_fields']['amount'];
    $payu->expectedUdf2=$form['payu_fields']['udf2'];
    ok($form['payu_url']==='https://test.payu.in/_payment');
    $payu->verifyOrder(33,$form['payu_fields']['txnid']);
    ok($payu->balance(33)===17500);
});
test('discount codes never appear in wallet view HTML or JS',function(){
    $billing_enabled=true;$notice=$error='';$branch=14;$branches=[];$super=false;$school=['name'=>'Synthetic'];$mode='production';$url='wallet';$balance=0;$pending=$history=[];
    ob_start();include VIEWPATH.'school_settings/wallet.php';$html=ob_get_clean();
    ok(stripos($html,'J-20')===false && stripos($html,'NEWONE100')===false,'coupon code leaked to client');
    ok(strpos($html,'name="coupon"')!==false && strpos($html,'preview_coupon')!==false);
});
test('invalid coupon rejected',fn()=>reject(fn()=>$payu->previewCoupon(44,'100','INVALID'),'Invalid discount code'));
test('NEWONE100 rejects amount above 100 rupees',function()use($payu){
    reject(fn()=>$payu->previewCoupon(44,'101','NEWONE100'),'up to ₹100');
    reject(fn()=>$payu->checkout(44,'101','9876543210','Test','test@example.org','NEWONE100'),'up to ₹100');
    ok($payu->balance(44)===0);
});
test('NEWONE100 credits without gateway once per school only',function()use($payu,$db){
    $db->query('DELETE FROM wa_ai_payu'); // No gateway configured at all.
    $res=$payu->checkout(44,'100','','','','  newone100 ');
    ok(!empty($res['credited']) && empty($res['payu_url']) && $payu->balance(44)===10000);
    reject(fn()=>$payu->checkout(44,'50','','','','NEWONE100'),'already been used');
    ok($payu->balance(44)===10000);
    $other=$payu->checkout(45,'50','','','','NEWONE100');
    ok(!empty($other['credited']) && $payu->balance(45)===5000);
});
test('J-20 applies 20 percent off before charges and enforces one-time per school',function()use($payu){
    $payu->configure('production','key','salt');
    $form=$payu->checkout(44,'100','9876543210','Test','test@example.org','j-20');
    $post=$form['payu_fields'];
    $ref=$post['txnid'];
    ok($post['amount']==='87.17' && $post['udf2']==='net_10000' && $post['udf3']==='cpn_J-20');
    $settled=87.17*(1-Whatsapp_wallet_model::PAYU_FEE_RATE)*(1-Whatsapp_wallet_model::SETTLEMENT_FEE_RATE);
    ok($settled>=80.00,'bank settlement short for J-20');
    $payu->expectedAmt='87.17';
    $payu->expectedUdf2='net_10000';
    $payu->changes=['udf1'=>'school_44','udf3'=>'cpn_J-20'];
    $payu->verifyOrder(44,$ref);
    ok($payu->balance(44)===20000); // 100 from NEWONE100 + 100 from J-20
    reject(fn()=>$payu->checkout(44,'100','9876543210','Test','test@example.org','J-20'),'already been used');
    reject(fn()=>$payu->previewCoupon(44,'100','J-20'),'already been used');
    $other=$payu->checkout(45,'100','9876543210','Test','test@example.org','J-20');
    ok($other['payu_fields']['amount']==='87.17' && $other['payu_fields']['udf3']==='cpn_J-20');
    // Sandbox redemption must not consume real one-time coupon.
    $payu->configure('sandbox','key','salt');
    $sb=$payu->checkout(46,'100','9876543210','Test','test@example.org','J-20');
    $payu->changes=['udf1'=>'school_46','udf3'=>'cpn_J-20'];
    $payu->verifyOrder(46,$sb['payu_fields']['txnid']);
    ok($payu->balance(46)===0);
    $payu->previewCoupon(46,'100','J-20'); // Still available!
    // Reject tampered 100% coupon or wrong amount via PayU verify.
    $payu->configure('production','key','salt');
    $bad=$payu->checkout(47,'100','9876543210','Test','test@example.org','J-20');
    $payu->changes=['udf1'=>'school_47','udf3'=>'cpn_NEWONE100','amt'=>'0.00'];
    reject(fn()=>$payu->verifyOrder(47,$bad['payu_fields']['txnid']),'mismatch');
    $payu->changes=['udf1'=>'school_47','udf3'=>'cpn_J-20','amt'=>'87.16'];
    reject(fn()=>$payu->verifyOrder(47,$bad['payu_fields']['txnid']),'mismatch');
    ok($payu->balance(47)===0);
    $payu->changes=[];
});
echo "RESULT $n tests, $failed failures. SQLite in-memory only; fake provider.\n";exit($failed?1:0);
