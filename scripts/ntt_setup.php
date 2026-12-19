<?php
if (PHP_SAPI !== 'cli') exit;
$mode = $argv[1] ?? '';
if ($argc > 2 || !in_array($mode, ['', '--enable-missing-uat'], true)) {
    fwrite(STDERR, "Usage: php scripts/ntt_setup.php [--enable-missing-uat]\n");
    exit(1);
}
define('NTT_ENABLE_MISSING_UAT', $mode === '--enable-missing-uat');
chdir(dirname(__DIR__));
$_SERVER['HTTP_HOST']='localhost';
$_SERVER['REQUEST_URI']='/ntt_hook/setup';
$_SERVER['SCRIPT_NAME']='/index.php';
$_SERVER['argv']=['index.php','ntt_hook','setup'];
require 'index.php';
