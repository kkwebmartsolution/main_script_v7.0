<?php
defined('BASEPATH') or exit('No direct script access allowed');

final class Ntt_gateway
{
    private $prefix;
    private $uat;
    private $local = [];
    public $mid;

    public function __construct($environment)
    {
        self::check(in_array($environment, ['uat','production'], true));
        $this->uat = $environment === 'uat';
        // UAT only. The web application and CLI worker share the same private file.
        if ($this->uat && !getenv('NTT_UAT_MID')) {
            $file=getenv('NTT_UAT_CONFIG_FILE');
            if (!$file && PHP_OS_FAMILY==='Linux' && is_readable('/etc/ramom/ntt-schools-uat.json')) {
                $file='/etc/ramom/ntt-schools-uat.json';
            }
            if (!$file && defined('FCPATH')) {
                $dir=rtrim(FCPATH, DIRECTORY_SEPARATOR);
                while ($dir!==dirname($dir)) {
                    if (basename($dir)==='public_html') {
                        $file=dirname($dir).'/ntt-schools-uat.json';
                        break;
                    }
                    $dir=dirname($dir);
                }
            }
            if (!$file && PHP_OS_FAMILY==='Windows' && getenv('LOCALAPPDATA')) {
                $file=getenv('LOCALAPPDATA').'/Ramom/ntt-uat.json';
            }
            if ($file && is_file($file)) {
                $this->local=json_decode(file_get_contents($file),true,8,JSON_THROW_ON_ERROR);
            }
        }
        $this->prefix = 'NTT_' . strtoupper($environment) . '_';
        $this->mid = $this->setting('MID');
        self::check(ctype_digit($this->mid) && ($this->uat === ($this->mid === '446442')));
    }

    public static function check($ok)
    {
        if (!$ok) throw new UnexpectedValueException('NTT validation failed');
    }

    private function setting($name)
    {
        $v = getenv($this->prefix . $name);
        if ($v === false) $v=$this->local[$name] ?? false;
        if ($v === false || $v === '') throw new LogicException('Missing NTT configuration');
        return $v;
    }

    public static function money($v)
    {
        self::check(is_scalar($v) && !is_bool($v) && preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string)$v));
        return number_format((float)$v, 2, '.', '');
    }

    private function crypt($value, $decrypt, $report = false)
    {
        if ($decrypt) self::check(is_string($value) && ctype_xdigit($value) && strlen($value)%32===0);
        $side = ($report ? 'REPORT_' : '') . ($decrypt ? 'RES_' : 'REQ_');
        $bits = $report ? (int)$this->setting('REPORT_BITS') : 256;
        $iterations = $report ? (int)$this->setting('REPORT_ITERATIONS') : 65536;
        $iv = $report ? hex2bin($this->setting('REPORT_IV_HEX')) : pack('C*', ...range(0,15));
        self::check(strlen($iv) === 16 && in_array($bits,[128,192,256],true) && $iterations > 0);
        $key = hash_pbkdf2($report ? 'sha1' : 'sha512', $this->setting($side.'KEY'),
            $this->setting($side.'SALT'), $iterations, $bits / 8, true);
        $cipher = 'aes-'.$bits.'-cbc';
        if ($decrypt) {
            $plain = openssl_decrypt(hex2bin($value),$cipher,$key,OPENSSL_RAW_DATA,$iv);
            self::check($plain !== false);
            return json_decode($plain,true,64,JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        }
        $bytes = openssl_encrypt($value,$cipher,$key,OPENSSL_RAW_DATA,$iv);
        self::check($bytes !== false);
        return strtoupper(bin2hex($bytes));
    }

    private function post($url, $fields)
    {
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false
        ]);
        $body = curl_exec($c);
        $http = curl_getinfo($c,CURLINFO_HTTP_CODE);
        $errno = curl_errno($c);
        curl_close($c);
        if ($body === false || $http !== 200) throw new RuntimeException('Transport error', $errno ?: $http);
        return trim($body);
    }

    private function request($url,$head,$merchant,$payment,$extra = [])
    {
        $payload = ['payInstrument'=>[
            'headDetails'=>$head,
            'merchDetails'=>['merchId'=>$this->mid]+$merchant,
            'payDetails'=>$payment
        ]+$extra];
        $enc = $this->crypt(json_encode($payload,JSON_THROW_ON_ERROR),false);
        parse_str($this->post($url,['merchId'=>$this->mid,'encData'=>$enc]),$response);
        self::check(($response['merchId'] ?? $this->mid) === $this->mid);
        return $this->crypt($response['encData'] ?? '',true);
    }

    public function checkout($t,$email,$mobile)
    {
        $url = $this->uat ? 'https://paynetzuat.atomtech.in/ots/aipay/auth' : $this->setting('AUTH_URL');
        self::check(preg_match('~^https://[a-z0-9.-]+\.atomtech\.in/ots/aipay/auth$~D',$url));
        $result = $this->request($url,['version'=>'OTSv1.1','api'=>'AUTH','platform'=>'FLASH'],
            ['userId'=>'','password'=>$this->setting('PASSWORD'),'merchTxnId'=>$t['merchant_ref'],'merchTxnDate'=>$t['created_at']],
            ['amount'=>$t['amount'],'product'=>$t['product'],'txnCurrency'=>'INR'],
            ['custDetails'=>['custEmail'=>$email,'custMobile'=>$mobile]]);
        self::check(($result['responseDetails']['txnStatusCode'] ?? '') === 'OTS0000'
            && ctype_digit((string)($result['atomTokenId'] ?? '')));
        return (string)$result['atomTokenId'];
    }

    public function ready($branch)
    {
        $this->options();
        foreach (['PASSWORD','REQ_HASH','RES_HASH','REQ_KEY','RES_KEY','REQ_SALT','RES_SALT'] as $name) {
            $this->setting($name);
        }
        if (!$this->uat) {
            self::check((int)$this->setting('BRANCH_ID')===(int)$branch);
            $this->setting('AUTH_URL');
        }
    }

    public function options()
    {
        $base = rtrim($this->setting('BASE_URL'),'/');
        self::check(filter_var($base,FILTER_VALIDATE_URL) && strpos($base,'https://') === 0
            && !parse_url($base,PHP_URL_QUERY) && !parse_url($base,PHP_URL_FRAGMENT));
        return ['script'=>'https://'.($this->uat?'pgtest':'psa').'.atomtech.in/staticdata/ots/js/atomcheckout.js',
            'mode'=>$this->uat?'uat':$this->setting('JS_MODE'),
            'returnUrl'=>$base.'/ntt_hook/returned/'.($this->uat?'uat':'production')];
    }

    private function signature($t,$amount,$api,$side)
    {
        return hash_hmac('sha512',$this->mid.$this->setting('PASSWORD').$t['merchant_ref'].$amount.'INR'.$api,
            $this->setting($side.'_HASH'));
    }

    public function callback($enc)
    {
        self::check(is_string($enc) && strlen($enc)<=65536);
        $r = $this->crypt($enc,true);
        self::check(isset($r['payInstrument']['merchDetails']['merchTxnId']));
        return $r['payInstrument'];
    }

    public function validate($r,$t,$requery = false)
    {
        $p = $r['payDetails'] ?? [];
        $m = $r['merchDetails'] ?? [];
        $atom = (string)($p['atomTxnId'] ?? '');
        $code = $r['responseDetails']['statusCode'] ?? '';
        self::check($t['merchant_id'] === $this->mid && (string)($m['merchId'] ?? '') === $this->mid
            && ($m['merchTxnId'] ?? '') === $t['merchant_ref'] && preg_match('/^[1-9]\d{0,24}$/D',$atom)
            && (!$t['atom_id'] || $t['atom_id'] === $atom)
            && self::money($p['amount'] ?? '') === $t['amount'] && ($p['txnCurrency'] ?? 'INR') === 'INR'
            && ($p['product'] ?? $t['product']) === $t['product'] && preg_match('/^OTS\d{4}$/D',$code));
        if (isset($p['signature'])) {
            if ($requery) {
                $expected = $this->signature($t,$t['amount'],'TXNVERIFICATION','RES');
            } else {
                $mode = $r['payModeSpecificData'] ?? [];
                $channel = $mode['subChannel'] ?? '';
                $channel = is_array($channel) ? ($channel[0] ?? '') : $channel;
                $text = $this->mid.$atom.$t['merchant_ref'].self::money($p['totalAmount'] ?? '').$code.$channel.($mode['bankDetails']['bankTxnId'] ?? '');
                $expected = hash_hmac('sha512',$text,$this->setting('RES_HASH'));
            }
            self::check(hash_equals($expected,strtolower($p['signature'])));
        }
        return [$atom,$code];
    }

    public function verify($t,$atom)
    {
        $api = 'TXNVERIFICATION';
        $url = 'https://'.($this->uat?'paynetzuat':'payment1').'.atomtech.in/ots/payment/status';
        $r = $this->request($url,['api'=>$api,'source'=>'OTS'],
            ['password'=>$this->setting('PASSWORD'),'merchTxnId'=>$t['merchant_ref'],'merchTxnDate'=>substr($t['created_at'],0,10)],
            ['atomTxnId'=>$atom,'amount'=>$t['amount'],'txnCurrency'=>'INR','signature'=>$this->signature($t,$t['amount'],$api,'REQ')]);
        foreach ($r['payInstrument'] ?? [] as $item) {
            if ((string)($item['payDetails']['atomTxnId'] ?? '') === $atom) return $this->validate($item,$t,true)[1];
        }
        throw new UnexpectedValueException('No matching transaction');
    }

    public function refund($t,$refund = null)
    {
        $url = 'https://'.($this->uat?'caller':'payment').'.atomtech.in/ots/payment/'.($refund?'refund':'status');
        $merchant = ['password'=>$this->setting('PASSWORD')];
        $pay = ['atomTxnId'=>$t['atom_id'],'prodDetails'=>[['prodName'=>$t['product']]]];
        if ($refund) {
            $head = ['api'=>'REFUNDINIT','source'=>'OTS'];
            $merchant['merchTxnId'] = $t['merchant_ref'];
            $pay += ['txnCurrency'=>'INR','totalRefundAmount'=>$refund['amount'],
                'signature'=>$this->signature($t,$refund['amount'],'REFUNDINIT','REQ')];
            $pay['prodDetails'][0] += ['prodRefundAmount'=>$refund['amount'],'prodRefundId'=>$refund['reference']];
        } else {
            $head = ['api'=>'REFUNDSTATUS','source'=>'OTS_ARS'];
            $merchant['password'] = base64_encode($merchant['password']);
        }
        $result = $this->request($url,$head,$merchant,$pay);
        return $result['payInstrument'] ?? [];
    }

    public function settlements($date,$atom)
    {
        self::check(($date === '' && ctype_digit($atom)) || ($atom === '' && $date === date('Y-m-d',strtotime($date))));
        $plain = "merchantId={$this->mid}|settlementDate=$date|transactionId=$atom|responseType=json";
        $url = 'https://'.($this->uat?'titanuat':'pgreports').'.atomtech.in/SettlementReport/generateReport';
        $body = $this->post($url,['merchantId'=>$this->mid,'encData'=>$this->crypt($plain,false,true)]);
        $rows = $this->crypt($body,true,true);
        self::check(is_array($rows) && isset($rows[0]['atomTxnID']));
        return $rows;
    }
}
