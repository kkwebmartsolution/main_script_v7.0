<?php
// Synthetic fixtures only; no real DB, provider calls or application boot.
error_reporting(E_ALL & ~E_DEPRECATED); ob_start();
$live=dirname(__DIR__,2); define('BASEPATH',$live.'/system/'); define('APPPATH',$live.'/application/');
class CI_Model {public $db;}
class Admin_Controller {public $data=[],$db,$input,$config,$session,$load,$output,$school_model,$waWallet;}
// Test the disabled variant in an isolated copy, never change production flags.
$fixture=tempnam(sys_get_temp_dir(),'schools-held-model-');
file_put_contents($fixture,str_replace('const BILLING_ENABLED = true;','const BILLING_ENABLED = false;',file_get_contents(APPPATH.'models/Whatsapp_wallet_model.php')));
require $fixture;unlink($fixture); require APPPATH.'controllers/School_settings.php';
function html_escape($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');} function base_url($s=''){return 'https://school.example.invalid/'.$s;}
function form_open($s,$a=[]){return '<form method="post"><input name="school_csrf_name" value="synthetic">';} function form_close(){return '</form>';}
function can_use_ai_wallet(){return $GLOBALS['allowed'];} function is_superadmin_loggedin(){return $GLOBALS['super'];}
class Boundary extends Exception {} function access_denied(){throw new Boundary('denied');} function show_404(){throw new Boundary('404');} function redirect($s){throw new Boundary('redirect:'.$s);}
class MemDb {
 public $writes=[],$reads=[],$where=[];
 function replace($t,$r){$this->writes[]=[$t,$r];return true;}
 function select($s){return $this;} function where(...$a){return $this;} function join(...$a){return $this;} function order_by(...$a){return $this;} function limit($n){return $this;}
 function get_where($t,$w){$this->reads[]=[$t,$w];$this->where=$w;return new Result($t,$w);} function get($t){return new Result($t,[]);}
 function __call($n,$a){throw new Exception('Unexpected DB write: '.$n);}
}
class Result {private $t,$w; function __construct($t,$w){$this->t=$t;$this->w=$w;} function row_array(){return $this->t==='branch'&&($this->w['id']??0)===14?['id'=>14,'name'=>'Fixture school']:[];} function row($n){return $n==='paise'?12345:null;} function result_array(){return [];}}
class WalletProbe extends Whatsapp_wallet_model {function decryptFixture($s,$c){return $this->open($s,$c);} function gatewayFixture(){return $this->cashfree('sandbox','');} function roundtrip(){return $this->open($this->seal('synthetic-only','fixture'),'fixture')==='synthetic-only';}}
$count=0;$failed=0; function check($name,$f){global $count,$failed;$count++;try{$f();echo "PASS $name\n";}catch(Throwable $e){$failed++;echo "FAIL $name: ".$e->getMessage()."\n";}} function ok($b,$m='assertion failed'){if(!$b)throw new Exception($m);} function rejects($f,$needle){try{$f();}catch(RuntimeException $e){ok(strpos($e->getMessage(),$needle)!==false,$e->getMessage());return;}throw new Exception('Expected rejection');}
putenv('SCHOOL_AI_MASTER_KEY='.base64_encode(str_repeat('x',32)));$w=new WalletProbe;$w->db=new MemDb;
check('configuration saves encrypted while billing held',function()use($w){$w->configure('sandbox','fixture-app','fixture-secret');$r=$w->db->writes[0];ok($r[0]==='wa_ai_payu'&&$r[1]['id']===1&&$r[1]['mode']==='sandbox');ok(strpos($r[1]['credentials'],'fixture')===false);ok(json_decode($w->decryptFixture($r[1]['credentials'],'wallet:payu:sandbox'),true)===['fixture-app','fixture-secret']);ok(!$w->billingEnabled());});
foreach([['invalid','a','b'],['sandbox','','b'],['production','a',"bad\n"],['sandbox',[], 'b'],['sandbox','a',str_repeat('z',256)]] as $i=>$a)check('invalid input no overwrite '.$i,function()use($w,$a){$n=count($w->db->writes);rejects(fn()=>$w->configure(...$a),'Enter both');ok(count($w->db->writes)===$n);});
check('encryption prerequisite failure no overwrite',function()use($w){$n=count($w->db->writes);putenv('SCHOOL_AI_MASTER_KEY=invalid');rejects(fn()=>$w->configure('production','a','b'),'Server key missing');ok(count($w->db->writes)===$n);putenv('SCHOOL_AI_MASTER_KEY='.base64_encode(str_repeat('x',32)));});
foreach(['reserve'=>fn()=>$w->reserve(14,'fixture'),'finishSend'=>fn()=>$w->finishSend(14,'fixture',true),'checkout'=>fn()=>$w->checkout(14,'1','9999999999'),'verifyOrder'=>fn()=>$w->verifyOrder(14,'wa_'.str_repeat('a',32)),'cashfree'=>fn()=>$w->gatewayFixture()] as $n=>$f)check('hold blocks '.$n.' before DB/network',function()use($w,$f){$before=[$w->db->reads,$w->db->writes];rejects($f,'awaiting explicit activation');ok([$w->db->reads,$w->db->writes]===$before);});
function renderWallet($super,$selected){$billing_enabled=false;$notice=$error='';$branch=14;$branches=[['id'=>14,'name'=>'Fixture school','paise'=>12345]];$school=$selected?['id'=>14,'name'=>'Fixture school']:[];$mode='sandbox';$url='school_settings/wallet?branch_id=14';$balance=12345;$pending=[['reference'=>'fixture','created_at'=>'fixture','paise'=>100,'mode'=>'sandbox']];$history=[];ob_start();include APPPATH.'views/school_settings/wallet.php';return ob_get_clean();}
foreach([true,false] as $selected)check('superadmin held view config '.(int)$selected,function()use($selected){$s=renderWallet(true,$selected);ok(strpos($s,'value="configure"')!==false,'configuration hidden');ok(strpos($s,'school_csrf_name')!==false);ok(strpos($s,'value="pay"')===false);ok(strpos($s,'Verify payment')===false);ok(strpos($s,'payments and wallet charges remain disabled')!==false,'hold explanation absent');});
check('normaladmin held view no configuration/payment',function(){$s=renderWallet(false,true);ok(strpos($s,'value="configure"')===false&&strpos($s,'value="pay"')===false);ok(strpos($s,'123.45')!==false);});
class InputStub {public $post=[],$get=[],$method='post';function method(){return $this->method;}function post($k){return $this->post[$k]??null;}function get($k){return $this->get[$k]??null;}}
class ConfigStub {public $csrf=true;function item($k){return $this->csrf;}}
class SessionStub {function flashdata($k){return '';}function set_flashdata($k,$v){}}
class LoaderStub {public $last;function model(...$a){}function view($n,$d){$this->last=$d;}}
class OutputStub {function set_header($s){}}
class SchoolStub {function getBranchID(){return 14;}}
function controllerFixture(){global $w;$c=(new ReflectionClass('School_settings'))->newInstanceWithoutConstructor();$c->db=new MemDb;$c->waWallet=$w;$c->input=new InputStub;$c->config=new ConfigStub;$c->session=new SessionStub;$c->load=new LoaderStub;$c->output=new OutputStub;$c->school_model=new SchoolStub;return $c;}
$GLOBALS['allowed']=true;$GLOBALS['super']=true;
check('actual controller superadmin configure held redirects',function()use($w){$c=controllerFixture();$c->input->post=['action'=>'configure','mode'=>'production','app'=>'synthetic','secret'=>'synthetic'];$n=count($w->db->writes);try{$c->wallet();}catch(Boundary $e){ok(strpos($e->getMessage(),'redirect:school_settings/wallet?branch_id=14')===0);ok(count($w->db->writes)===$n+1);return;}throw new Exception($c->data['error']??'No redirect');});
check('actual controller normaladmin cannot configure',function()use($w){$GLOBALS['super']=false;$c=controllerFixture();$c->input->post=['action'=>'configure'];$n=count($w->db->writes);try{$c->wallet();}catch(Boundary $e){ok($e->getMessage()==='denied');ok(count($w->db->writes)===$n);return;}throw new Exception('Not denied');});
check('actual controller CSRF-disabled fail closed',function()use($w){$GLOBALS['super']=true;$c=controllerFixture();$c->config->csrf=false;$c->input->post=['action'=>'configure'];$n=count($w->db->writes);try{$c->wallet();}catch(Boundary $e){ok($e->getMessage()==='denied'&&count($w->db->writes)===$n);return;}throw new Exception('Not denied');});
check('actual controller unauthorized access denied',function(){$GLOBALS['allowed']=false;try{controllerFixture()->wallet();}catch(Boundary $e){ok($e->getMessage()==='denied');$GLOBALS['allowed']=true;return;}throw new Exception('Not denied');});
foreach(['pay','verify'] as $a)check('actual controller held '.$a.' preserves account scope',function()use($w,$a){$GLOBALS['super']=false;$c=controllerFixture();if($a==='pay')$c->input->post=['action'=>'pay'];else{$c->input->method='get';$c->input->get=['order'=>'wa_'.str_repeat('a',32),'branch_id'=>999];}$n=count($w->db->writes);$c->wallet();ok(strpos($c->data['error'],'awaiting explicit activation')!==false);ok($c->data['branch']===14&&$c->data['balance']===12345);ok(count($w->db->writes)===$n);foreach($c->db->reads as [$t,$where])if($t==='wa_ai_transactions')ok($where['branch_id']===14);});
function config_item($k){return $k==='csrf_exclude_uris'?[]:false;} function log_message($a,$b){}
require BASEPATH.'core/Security.php';
class SecurityFixture extends CI_Security {function __construct(){} function csrf_set_cookie(){return $this;} function csrf_show_error(){throw new Boundary('csrf rejected');}}
foreach(['missing','mismatch','valid'] as $kind)check('real CI CSRF middleware '.$kind.' configure boundary',function()use($w,$kind){$GLOBALS['super']=true;$GLOBALS['allowed']=true;$c=controllerFixture();$c->input->post=['action'=>'configure','mode'=>'sandbox','app'=>'fixture','secret'=>'fixture'];$_SERVER['REQUEST_METHOD']='POST';$_COOKIE=['ci_csrf_token'=>str_repeat('a',32)];$_POST=$kind==='missing'?[]:['ci_csrf_token'=>str_repeat($kind==='valid'?'a':'b',32)];$n=count($w->db->writes);try{(new SecurityFixture)->csrf_verify();$c->wallet();}catch(Boundary $e){if($kind==='valid'){ok(strpos($e->getMessage(),'redirect:')===0);ok(count($w->db->writes)===$n+1);}else{ok($e->getMessage()==='csrf rejected');ok(count($w->db->writes)===$n);}return;}throw new Exception('Boundary not reached');});
echo "RESULT $count tests, $failed failures\n";ob_end_flush();exit($failed?1:0);
