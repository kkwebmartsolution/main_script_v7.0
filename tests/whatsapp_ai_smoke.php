<?php
// Run from CLI only. Every test table is TEMPORARY on this connection.
if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
$argv = ['worker','--check'];
require 'wa_ai_worker.php';
$ci = get_instance();
$db = $ci->db;
function verifyBot($ok,$name) {
    if (!$ok) {fwrite(STDERR,"FAIL $name\n"); exit(1);}
    echo "PASS $name\n";
}
class TestSchoolBot extends Whatsapp_hook_model {
    public $sent = 0;
    public $phone = '919876543210';
    public $calls = 0;
    public $endpoint = null;
    protected function request($key,$path,$method='GET',$body=null) {
        if ($path==='/me') return ['account'=>['id'=>'test'],'key'=>['scopes'=>['contacts:read','messages:send','webhooks:manage']]];
        if ($path==='/webhooks' && $method==='GET') return $this->endpoint ? [$this->endpoint] : [];
        if ($path==='/webhooks' && $method==='POST') {
            $this->endpoint = $body + ['id'=>'test-hook','is_active'=>true];
            return $this->endpoint + ['secret'=>'test-secret'];
        }
        if ($path==='/webhooks/test-hook' && $method==='DELETE') { $this->endpoint=null;return ['deleted'=>true]; }
        if ($path==='/contacts/test') return ['id'=>'test','phone'=>$this->phone];
        if ($path==='responses') {
            $this->calls++;
            verifyBot($body['input']==='Hi' && $body['store']===false,'greeting only');
            return ['status'=>'completed','output'=>[['content'=>[['type'=>'output_text','text'=>'Namaste!']]]]];
        }
        if ($path==='/messages') {
            verifyBot($body['to']==='+919876543210','verified destination');
            $this->sent++;
            return ['message_id'=>'test'];
        }
        throw new Exception('Unexpected endpoint');
    }
}
$tables = [];
foreach (explode(';',file_get_contents(APPPATH.'whatsapp_ai.sql')) as $sql) {
    if (preg_match('/CREATE TABLE IF NOT EXISTS (wa_ai_\w+)/',$sql,$m)) {
        verifyBot($db->query(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE',$sql)), $m[1]);
        $tables[]=$m[1];
    }
}
foreach (['enroll'=>'branch_id INT,student_id INT,session_id INT','student'=>'id INT,active INT,parent_id INT,mobileno VARCHAR(24)',
    'parent'=>'id INT,active INT,branch_id INT,mobileno VARCHAR(24)','global_settings'=>'id INT,session_id INT'] as $table=>$columns) {
    verifyBot($db->query("CREATE TEMPORARY TABLE $table ($columns)"),$table);
}
$db->data_cache['table_names']=$tables;
$db->query('INSERT INTO global_settings VALUES (1,2)');
$db->query('INSERT INTO enroll VALUES (14,3,2)');
$db->query("INSERT INTO student VALUES (3,1,1,'')");
$db->query("INSERT INTO parent VALUES (1,1,14,'98765 43210')");
$bot = new TestSchoolBot();
$settings=['action'=>'save','model'=>'gpt-4.1-mini','auto_reply'=>1];
$bot->apply(14,$settings+['wa_key'=>'test','ai_key'=>'test']);
$bot->apply(14,$settings);
verifyBot($bot->settings(14)['ai'] && !$bot->settings(15)['ai'],'save and isolation');
$bot->manage(14,'register');
verifyBot(strpos($bot->manage(14,'status'),'Active')===0,'registration');
function inboundTest($bot,$message,$text='Hi',$branch=14,$time=0,$secret='test-secret') {
    $raw=json_encode(['account_id'=>'test','event'=>'message.received','data'=>['contact_id'=>'test','content_type'=>'text','whatsapp_message_id'=>$message,'text'=>$text]]);
    $ts=time()+$time;
    return $bot->receive($branch,$raw,'test-hook',"t=$ts,v1=".hash_hmac('sha256',$ts.'.'.$raw,$secret));
}
verifyBot(inboundTest($bot,'a','Hi',14,-600)===403 && inboundTest($bot,'a','Hi',14,0,'bad')===403 && inboundTest($bot,'a','Hi',15)===403,'stale, invalid and wrong branch rejected');
verifyBot(inboundTest($bot,'a')===200 && inboundTest($bot,'a')===200,'delivery and duplicate');
$bot->work();
verifyBot($bot->sent===1 && $db->count_all('wa_ai_inbox')===1,'single verified guardian reply');
$bot->phone='919999999999';
inboundTest($bot,'b');
inboundTest($bot,'c','Fees');
$bot->work();
verifyBot($bot->calls===1 && $bot->sent===1,'unknown and unsupported ignored');
$bot->phone='919876543210';
$db->query('UPDATE parent SET active=0');
inboundTest($bot,'d');
$bot->work();
verifyBot($bot->calls===1,'inactive guardian ignored');
$db->query("UPDATE student SET mobileno='9876543210'");
inboundTest($bot,'e');
$bot->work();
verifyBot($bot->sent===2,'registered student');
inboundTest($bot,'live1');
inboundTest($bot,'live2');
$ticks=0;
$bot->listen(function () use (&$ticks) { return ++$ticks > 3; });
verifyBot($bot->sent===4 && $ticks===4,'continuous worker drains two jobs, idles and stops');
$settings['auto_reply']=0;
$bot->apply(14,$settings);
inboundTest($bot,'f');
$bot->work();
verifyBot($bot->sent===4 && !$db->query('SELECT id FROM wa_ai_inbox WHERE payload IS NOT NULL')->num_rows(),'off and no lingering payload');
$bot->manage(14,'disconnect');
verifyBot(inboundTest($bot,'g')===403 && !$bot->endpoint,'disconnect');
