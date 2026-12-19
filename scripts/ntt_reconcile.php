<?php
if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
$_SERVER['HTTP_HOST']='localhost';
$_SERVER['REQUEST_URI']='/ntt_hook/reconcile';
$_SERVER['SCRIPT_NAME']='/index.php';
$_SERVER['argv']=['index.php','ntt_hook','reconcile'];
require 'index.php';
