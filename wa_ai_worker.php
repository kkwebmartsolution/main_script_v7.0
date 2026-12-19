<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
chdir(__DIR__);
$_SERVER['HTTP_HOST'] = 'schools.kkwebmart.in';
$_SERVER['REQUEST_URI'] = '/whatsapp_ai/worker';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = '443';
$modes = [''=>'run','--check'=>'check','--listen'=>'listen'];
$arg = $argv[1] ?? '';
if (!isset($modes[$arg])) {
    fwrite(STDERR, "Usage: php wa_ai_worker.php [--check|--listen]\n");
    exit(2);
}
$_SERVER['argv'] = ['index.php','whatsapp_ai','worker',$modes[$arg]];
require __DIR__.'/index.php';
