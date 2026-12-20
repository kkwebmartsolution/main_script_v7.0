<?php
error_reporting(E_ALL & ~E_DEPRECATED);
$live=dirname(__DIR__,2);
define('BASEPATH',$live.'/system/');define('APPPATH',$live.'/application/');define('VIEWPATH',APPPATH.'views/');
function log_message($a,$b){} function is_php($v){return version_compare(PHP_VERSION,$v,'>=');} function config_item($key){return $key==='subclass_prefix'?'MY_':null;}
function &is_loaded($s=''){static $a=[];return $a;} function &get_instance(){return CI_Controller::get_instance();}
function &load_class($name,$dir='core'){static $loader;if($name!=='Loader')throw new Exception('Unexpected service');if(!$loader)$loader=new RegressionLoader;return $loader;}
function show_error($m){throw new Exception($m);} function can_use_ai_wallet(){return true;} function is_superadmin_loggedin(){return $GLOBALS['super'];} function get_loggedin_branch_id(){return 14;} function base_url($s=''){return 'https://school.example.invalid/'.$s;}
require BASEPATH.'core/Loader.php';require BASEPATH.'core/Controller.php';require BASEPATH.'core/Model.php';
class RegressionLoader extends CI_Loader { public function initialize(){return $this;} }
class Whatsapp_wallet_model extends CI_Model {function balance($b){if($b!==14)throw new Exception('Wrong branch');return 12345;}}
class FakeInput {function get($k){return $GLOBALS['branch'];}}
$ci=new CI_Controller;$ci->input=new FakeInput;
$source=file_get_contents($argv[1]??APPPATH.'views/layout/topbar.php');$start=strpos($source,'<?php if (can_use_ai_wallet())');$end=strpos($source,'<?php } ?>',$start);if($start===false||$end===false)throw new Exception('Wallet block missing');$file=tempnam(sys_get_temp_dir(),'schools-wallet-view-');file_put_contents($file,substr($source,$start,$end+strlen('<?php } ?>')-$start));
set_error_handler(function($s,$m){throw new ErrorException($m,0,$s);});
$GLOBALS['super']=false;$GLOBALS['branch']=0;$out=$ci->load->file($file,true);if(strpos($out,'123.45')===false)throw new Exception('Balance missing');echo "PASS real CI Loader first-render wallet balance and branch\n";
$GLOBALS['super']=true;$GLOBALS['branch']=0;$out=$ci->load->file($file,true);if(strpos($out,'Wallet')===false)throw new Exception('Selector missing');echo "PASS superadmin no-branch navigation\n";
unlink($file);
