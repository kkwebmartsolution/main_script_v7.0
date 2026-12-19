<?php
// Run from the extracted release outside htdocs, as the CloudPanel site user.
if (PHP_SAPI !== 'cli') exit;
umask(0077);
function ensure($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$home = '/home/schoolskw';
$root = $home.'/htdocs/schools.kkwebmart.in';
$private = $home.'/.school-ai';
$mode = $argv[1] ?? '--check';
ensure(in_array($mode,['--check','--fresh','--existing'],true),'Use --check, --fresh or --existing');
ensure(PHP_VERSION_ID >= 80100 && extension_loaded('mysqli') && extension_loaded('curl') && extension_loaded('openssl'),'Check PHP 8.1, mysqli, curl and openssl');
ensure(!function_exists('posix_geteuid') || posix_geteuid() === fileowner($home),'Use the schoolskw site user');
ensure(realpath($root)===$root && is_file($root.'/index.php') && !str_starts_with(__DIR__,$home.'/htdocs/'),'Check deployment paths');
ensure(!is_link($private) && (is_dir($private) || mkdir($private,0700)),'Cannot create private folder');
$backup=$private.'/backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
$files=['application/models/Whatsapp_ai_model.php','application/whatsapp_ai.sql','application/models/Whatsapp_hook_model.php',
 'application/controllers/Whatsapp_ai.php','wa_ai_worker.php','application/views/school_settings/whatsapp_ai.php',
 'application/controllers/School_settings.php','application/views/school_settings/sidebar.php','application/config/config.php'];
$changes=[];
foreach ($files as $path) {
    $dest=$root.'/'.$path;
    ensure(!is_link($dest) && is_writable(dirname($dest)),'Check directory for '.$path);
    $old=is_file($dest)?file_get_contents($dest):'';
    $new=$path==='application/config/config.php'?$old:file_get_contents(dirname(__DIR__).'/'.$path);
    ensure(is_string($old) && is_string($new) && $new!=='','Missing file '.$path);
    if ($path==='application/config/config.php') {
        $scope='whatsapp_ai/webhook/[1-9][0-9]*';
        if (!str_contains($old,$scope)) {
            $needle="\$config['csrf_exclude_uris'] = array(";
            ensure(substr_count($old,$needle)===1,'Merge csrf_exclude_uris manually');
            $new=str_replace($needle,$needle."'".$scope."', ",$old);
        }
    } elseif ($path==='application/controllers/School_settings.php') {
        $start='    public function whatsapp_ai()';
        $end='    public function whatsapp_setting()';
        ensure(substr_count($old,$end)===1 && substr_count($new,$start)===1,'Check School_settings controller');
        $block=substr($new,strpos($new,$start),strpos($new,$end)-strpos($new,$start));
        if (str_contains($old,$start)) {
            $offset=strpos($old,$start);
            ensure(strpos($old,$end)>$offset && substr_count(substr($old,$offset,strpos($old,$end)-$offset),'function ')===1,'Review existing whatsapp_ai method');
            $oldPart=substr($old,$offset,strpos($old,$end)-$offset);
            ensure(str_contains($oldPart,'Whatsapp_ai_model') || str_contains($oldPart,'Whatsapp_hook_model'),'Unexpected existing AI method');
            $new=str_replace($oldPart,$block,$old);
        } else {
            ensure(!str_contains($old,'function whatsapp_ai('),'Existing method needs manual merge');
            $new=str_replace($end,$block.$end,$old);
        }
    } elseif ($path==='application/views/school_settings/sidebar.php') {
        $anchor="        <?php } if (moduleIsEnabled('attendance')) { ?>";
        $start="            <?php if (get_permission('whatsapp_config', 'is_add')";
        ensure(substr_count($old,$anchor)===1 && substr_count($new,$start)===1 && str_contains($old,'whatsapp_setting'),'Review sidebar layout');
        $block=substr($new,strpos($new,$start),strpos($new,$anchor)-strpos($new,$start));
        $new=str_contains($old,'school_settings/whatsapp_ai')?$old:str_replace($anchor,$block.$anchor,$old);
    }
    if (str_ends_with($path,'.php')) token_get_all($new,TOKEN_PARSE);
    if ($new!==$old) $changes[$path]=$new;
}
echo 'Preflight passed. Changed files: '.count($changes).PHP_EOL;
if ($mode==='--check') exit;
$keyFile=$private.'/ramom-ai.key';
ensure(!is_link($keyFile),'Invalid key path');
if ($mode==='--fresh' && !is_file($keyFile)) {
    ensure(!getenv('SCHOOL_AI_MASTER_KEY'),'Use --existing with environment keys');
    $fp=fopen($keyFile,'xb');
    ensure($fp && fwrite($fp,base64_encode(random_bytes(32)))===44,'Cannot initialize server key');
    fclose($fp);
}
$key=getenv('SCHOOL_AI_MASTER_KEY') ?: (is_file($keyFile)?trim(file_get_contents($keyFile)):'');
ensure(strlen((string)base64_decode($key,true))===32,'Restore existing master key first');
if (!$changes) exit("Already installed.\n");
ensure(mkdir($backup,0700),'Backup folder error');
foreach ($changes as $path=>$contents) {
    if (!is_file($root.'/'.$path)) continue;
    $dir=dirname($backup.'/'.$path);
    ensure((is_dir($dir)||mkdir($dir,0700,true)) && copy($root.'/'.$path,$backup.'/'.$path),'Backup failed');
}
echo "Backup: $backup\n";
foreach ($changes as $path=>$contents) {
    $dest=$root.'/'.$path;
    $tmp=tempnam(dirname($dest),'wa-');
    ensure($tmp && file_put_contents($tmp,$contents)===strlen($contents) && chmod($tmp,is_file($dest)?fileperms($dest)&0777:0640) && rename($tmp,$dest),'Install failed for '.$path);
}
echo "Installed. Save settings on the site before registering. No webhook registered by installer.\n";
