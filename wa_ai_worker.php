<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
chdir(__DIR__);
$_SERVER['HTTP_HOST'] = 'schools.kkwebmart.in';
$_SERVER['REQUEST_URI'] = '/whatsapp_ai/worker';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = '443';
$_SERVER['argv'] = ['index.php','whatsapp_ai','worker',($argv[1] ?? '') === '--check' ? 'check' : 'run'];
require __DIR__.'/index.php';
