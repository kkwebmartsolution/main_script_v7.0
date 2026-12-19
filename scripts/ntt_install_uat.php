<?php
if (PHP_SAPI !== 'cli') exit;
function unpackNttUat($key)
{
    $blob = base64_decode(trim(file_get_contents(__DIR__.'/ntt-schools-uat.enc')), true);
    if (strlen($key) !== 32 || !$blob || strlen($blob) < 29) throw new RuntimeException('Invalid configuration');
    $plain = openssl_decrypt(substr($blob,28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA,
        substr($blob,0,12), substr($blob,12,16), 'ramom-schools-uat');
    if ($plain === false) throw new RuntimeException('UAT unlock failed');
    $config = json_decode($plain,true,8,JSON_THROW_ON_ERROR);
    if (($config['MID'] ?? '') !== '446442' || ($config['BASE_URL'] ?? '') !== 'https://schools.kkwebmart.in') {
        throw new RuntimeException('Wrong merchant or site');
    }
    return $plain;
}
if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return;
$group = $argv[1] ?? 'www-data';
$dir = '/etc/ramom';
$target = $dir.'/ntt-schools-uat.json';
umask(0077);
if (file_exists($target) || is_link($target)) exit("UAT file already exists. No changes made.\n");
if (!preg_match('/^[a-z_][a-z0-9_-]*$/iD',$group)) exit(1);
fwrite(STDERR, "Paste UAT unlock key: ");
system('stty -echo', $rc);
if ($rc !== 0) exit(1);
try {
    $key = base64_decode(trim(fgets(STDIN)),true);
} finally {
    system('stty echo');
    fwrite(STDERR, PHP_EOL);
}
$plain = unpackNttUat($key);
if (!is_dir($dir)) {
    if (!mkdir($dir,0700) || !chgrp($dir,$group) || !chmod($dir,0750)) exit(1);
}
$tmp = tempnam($dir,'ntt-');
if (!$tmp) exit(1);
try {
    if (file_put_contents($tmp,$plain)!==strlen($plain) || !chgrp($tmp,$group)
        || !chmod($tmp,0640) || !link($tmp,$target)) throw new RuntimeException('Installation failed');
} finally {
    unlink($tmp);
}
echo "Installed UAT configuration for schools.kkwebmart.in. Checkout settings unchanged.\n";
