<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH',__DIR__);
require __DIR__.'/../application/libraries/Ntt_gateway.php';
date_default_timezone_set('Asia/Kolkata');
$g = new Ntt_gateway('uat');
$sign = new ReflectionMethod($g,'signature');
$expected = 'f6baf5a945f3f1f0db9d02e04df7fd5a287a7f35b50375f700894196c340b4a82e89c13e1e0078ba1b974f67d917c1c60946888002a3be8c867e715f7da6c68c';
Ntt_gateway::check($sign->invoke($g,['merchant_ref'=>'67a44ce2ed4c6'],'10.00','TXNVERIFICATION','REQ') === $expected);
echo "Re-query PDF signature matched\n";
if (($argv[1] ?? '') === 'timeout') {
    $socket=stream_socket_server('tcp://127.0.0.1:0');
    $post=new ReflectionMethod($g,'post');
    try {
        $post->invoke($g,'https://'.stream_socket_get_name($socket,false),[]);
        throw new Exception('Expected a timeout');
    } catch (RuntimeException $e) {
        Ntt_gateway::check($e->getCode()===CURLE_OPERATION_TIMEDOUT);
        echo "Loopback TLS timeout detected\n";
    } finally {
        fclose($socket);
    }
}
$t = ['merchant_ref'=>'U'.bin2hex(random_bytes(10)), 'amount'=>'10.00','product'=>'NSE',
    'created_at'=>date('Y-m-d H:i:s'),'merchant_id'=>$g->mid,'atom_id'=>null];
if (($argv[1] ?? '') === 'auth') {
    echo "AUTH request ".$t['merchant_ref']."\n";
    try {
        $g->checkout($t,'test@example.com','8989889800');
        echo "Token received. No card transaction attempted.\n";
    } catch (Throwable $e) {
        echo get_class($e)." code ".$e->getCode()."\n";
        exit(1);
    }
    exit;
}
$invalid = ['merchDetails'=>['merchTxnId'=>$t['merchant_ref'],'merchId'=>$g->mid],
    'payDetails'=>['amount'=>'10.00','atomTxnId'=>'123456','signature'=>str_repeat('0',128)],
    'responseDetails'=>['statusCode'=>'OTS0551']];
foreach (['hash','amount','ciphertext'] as $case) {
    try {
        if ($case === 'ciphertext') $g->callback('not-hex');
        if ($case === 'amount') {
            unset($invalid['payDetails']['signature']);
            $invalid['payDetails']['amount']='9.99';
        }
        $g->validate($invalid,$t);
        throw new Exception("Accepted invalid $case");
    } catch (UnexpectedValueException $e) {
        echo "Rejected invalid $case\n";
    }
}
