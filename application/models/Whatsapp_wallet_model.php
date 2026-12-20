<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'models/Whatsapp_ai_model.php';

class Whatsapp_wallet_model extends Whatsapp_ai_model
{
    const PRICE = 25;
    // Wallet top-ups and 25-paise reply billing explicitly authorized.
    const BILLING_ENABLED = true;

    public function billingEnabled() { return self::BILLING_ENABLED; }
    private function requireBilling()
    {
        if (!self::BILLING_ENABLED) throw new RuntimeException('Wallet billing and top-ups are awaiting explicit activation approval. Existing AI opt-ins continue without wallet charges.');
    }

    public function balance($branch)
    {
        return (int)$this->db->get_where('wa_ai_wallet',['branch_id'=>$branch])->row('paise');
    }

    // Commit the reservation before contacting WhatsApp. Never hold locks over HTTP.
    private function atomic($change)
    {
        if (!$this->db->trans_begin()) throw new RuntimeException('Wallet unavailable.');
        try {
            $ok = $change();
            if (!$this->db->trans_status()) throw new RuntimeException('Wallet update failed.');
            if (!$ok) {
                $this->db->trans_rollback();
                return false;
            }
            if (!$this->db->trans_commit()) throw new RuntimeException('Wallet commit failed.');
            return true;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
    }

    public function reserve($branch,$ref)
    {
        $this->requireBilling();
        return $this->atomic(function () use ($branch,$ref) {
            $this->db->query('UPDATE wa_ai_wallet SET paise=paise-? WHERE branch_id=? AND paise>=?',
                [self::PRICE,$branch,self::PRICE]);
            if ($this->db->affected_rows() !== 1) return false;
            // Duplicate replay must roll back the debit, not raise a DB debug error.
            if (!$this->db->query('INSERT IGNORE INTO wa_ai_transactions (branch_id,reference,paise,state) VALUES (?,?,?,?)',
                [$branch,$ref,-self::PRICE,'reserved'])) return false;
            return $this->db->affected_rows() === 1;
        });
    }

    private function settle($branch,$ref,$from,$to,$credit)
    {
        return $this->atomic(function () use ($branch,$ref,$from,$to,$credit) {
            $this->db->update('wa_ai_transactions',['state'=>$to],
                ['branch_id'=>$branch,'reference'=>$ref,'state'=>$from]);
            if ($this->db->affected_rows() !== 1) return false;
            if (!$credit) return true;
            return $this->db->query('INSERT INTO wa_ai_wallet(branch_id,paise) VALUES (?,?)
                ON DUPLICATE KEY UPDATE paise=paise+VALUES(paise)',[$branch,$credit]);
        });
    }

    public function finishSend($branch,$ref,$accepted)
    {
        $this->requireBilling();
        return $this->settle($branch,$ref,'reserved',$accepted?'sent':'refunded',$accepted?0:self::PRICE);
    }

    public function gatewayMode()
    {
        return $this->db->select('mode')->get_where('wa_ai_payu',['id'=>1])->row('mode');
    }

    public function configure($mode,$app,$secret)
    {
        // Saving encrypted gateway configuration does not activate payments or charges.
        if (!in_array($mode,['sandbox','production'],true) || !is_string($app) || !is_string($secret)
            || !preg_match('/^[a-zA-Z0-9_-]{1,255}$/D',$app) || !preg_match('/^[!-~]{1,255}$/D',$secret)
            || strpos($secret,'|')!==false) {
            throw new RuntimeException('Enter both PayU credentials and select a mode.');
        }
        $keys = $this->seal(json_encode([$app,$secret]),'wallet:payu:'.$mode);
        if (!$this->db->replace('wa_ai_payu',['id'=>1,'mode'=>$mode,'credentials'=>$keys]))
            throw new RuntimeException('Could not save PayU settings.');
    }

    // Legacy Cashfree references may still require reconciliation. No new orders here.
    protected function cashfree($mode,$path,$body=null)
    {
        $this->requireBilling();
        if (!in_array($mode,['sandbox','production'],true)) throw new RuntimeException('Invalid Cashfree mode.');
        $config = $this->db->get_where('wa_ai_cashfree',['id'=>1,'mode'=>$mode])->row_array();
        if (!$config) throw new RuntimeException('Cashfree is unavailable for this mode.');
        [$app,$secret] = json_decode($this->open($config['credentials'],'wallet:'.$mode),true);
        $host = $mode==='production' ? 'api.cashfree.com' : 'sandbox.cashfree.com';
        $ch = curl_init('https://'.$host.'/pg/orders'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-api-version: 2025-01-01',
                'x-client-id: '.$app,'x-client-secret: '.$secret]]);
        $result = json_decode((string)curl_exec($ch),true);
        $status = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        $operation = 'verify order';
        if ($errno) {
            $hint = [6=>'DNS lookup failed.',7=>'Connection failed.',28=>'Request timed out.',
                60=>'Certificate verification failed. Check the PHP CA bundle.'];
            throw new RuntimeException("Cashfree $operation (cURL $errno). ".($hint[$errno] ?? 'Check server connectivity.'));
        }
        if ($status<200 || $status>=300 || !is_array($result)) {
            // Only expose a short provider code. Raw responses can contain customer data.
            $code = $result['code'] ?? '';
            $detail = is_string($code) && preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$code) ? " / $code" : '';
            $hint = 'Retry later or check the Cashfree dashboard.';
            if (in_array($status,[401,403],true)) $hint = "Check $mode Payment Gateway credentials and account permissions.";
            elseif ($status===404 && !$body) $hint = "Order not found in the configured $mode account. Check payment status before retrying.";
            elseif ($status===400 || $status===422) $hint = 'Check the amount, mobile number and return URL.';
            throw new RuntimeException("Cashfree $operation (HTTP $status$detail). $hint");
        }
        return $result;
    }

    private function payuKeys($mode)
    {
        if (!in_array($mode,['sandbox','production'],true)) throw new RuntimeException('Invalid PayU mode.');
        $row = $this->db->get_where('wa_ai_payu',['id'=>1,'mode'=>$mode])->row_array();
        if (!$row) throw new RuntimeException('PayU is not configured for this order mode.');
        return json_decode($this->open($row['credentials'],'wallet:payu:'.$mode),true);
    }

    private static function signedFields($fields)
    {
        $values = [];
        foreach (['txnid','amount','productinfo','firstname','email','udf1','udf2','udf3','udf4','udf5'] as $name) {
            $value = $fields[$name] ?? '';
            if (!is_string($value) || strpos($value,'|')!==false) throw new RuntimeException('Invalid PayU field.');
            $values[] = $value;
        }
        return $values;
    }

    public function checkout($branch,$amount,$phone,$name='',$email='')
    {
        $this->requireBilling();
        $mode = $this->gatewayMode();
        if (!$mode) throw new RuntimeException('Ask the superadmin to set up PayU.');
        [$key,$salt] = $this->payuKeys($mode);
        if (!is_scalar($amount) || !is_string($phone) || !preg_match('/^[1-9][0-9]{0,4}$/D',(string)$amount)
            || !preg_match('/^[6-9][0-9]{9}$/D',$phone))
            throw new RuntimeException('Enter whole rupees (1–99,999) and a 10-digit Indian mobile number.');
        if (!is_string($name) || !preg_match("/^[\\p{L}][\\p{L}\\p{M} .'-]{0,59}$/uD",$name)
            || !is_string($email) || strlen($email)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL))
            throw new RuntimeException('Enter the payer’s first name and a valid email address.');
        $url = base_url('whatsapp_ai/payu_return');
        $ref = 'pu'.bin2hex(random_bytes(9));
        $fields = ['key'=>$key,'txnid'=>$ref,'amount'=>$amount.'.00','productinfo'=>'School AI Wallet',
            'firstname'=>trim($name),'email'=>$email,'phone'=>$phone,'udf1'=>'school_'.$branch,
            'surl'=>$url,'furl'=>$url,'curl'=>$url];
        $fields['hash'] = hash('sha512',$key.'|'.implode('|',self::signedFields($fields)).'||||||'.$salt);
        if (!$this->db->insert('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref,
            'state'=>'pending','mode'=>$mode,'paise'=>100*(int)$amount])) throw new RuntimeException('Order creation failed.');
        return ['payu_url'=>$mode==='production'?'https://secure.payu.in/_payment':'https://test.payu.in/_payment',
            'payu_fields'=>$fields];
    }

    protected function payuRequest($mode,$params)
    {
        $host = $mode==='production'?'info.payu.in':'test.payu.in';
        $ch = curl_init('https://'.$host.'/merchant/postservice?form=2');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,
            CURLOPT_POSTFIELDS=>http_build_query($params),CURLOPT_HTTPHEADER=>['Accept: application/json']]);
        $result = json_decode((string)curl_exec($ch),true);
        $status = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno || $status!==200 || !is_array($result))
            throw new RuntimeException("PayU verification unavailable (HTTP $status, cURL $errno). Retry from pending top-ups.");
        return $result;
    }

    // Both the browser return and payment webhook may arrive without a login session.
    public function payuCallback($post)
    {
        $this->requireBilling();
        $ref = $post['txnid'] ?? '';
        if (!is_string($ref) || !preg_match('/^pu[a-f0-9]{18}$/D',$ref)) throw new InvalidArgumentException('Invalid reference.');
        $row = $this->db->get_where('wa_ai_transactions',['reference'=>$ref])->row_array();
        if (!$row) throw new InvalidArgumentException('Unknown order.');
        [$key,$salt] = $this->payuKeys($row['mode']);
        $extra = $post['additionalCharges'] ?? $post['additional_charges'] ?? '';
        $status = $post['status'] ?? '';
        if (($post['key']??null)!==$key || !is_string($status) || !is_string($extra)
            || !is_string($post['hash']??null)) throw new InvalidArgumentException('Invalid response.');
        $reverse = $salt.'|'.$status.'||||||'.implode('|',array_reverse(self::signedFields($post))).'|'.$key;
        $expected = hash('sha512',($extra!==''?$extra.'|':'').$reverse);
        if (!hash_equals($expected,strtolower($post['hash']))) throw new InvalidArgumentException('Invalid response signature.');
        if ($status==='success') $this->verifyOrder((int)$row['branch_id'],$ref);
        return ['branch'=>(int)$row['branch_id'],'reference'=>$ref,'success'=>$status==='success'];
    }

    private function verifyPayu($row)
    {
        $ref = $row['reference'];
        [$key,$salt] = $this->payuKeys($row['mode']);
        $response = $this->payuRequest($row['mode'],['key'=>$key,'command'=>'verify_payment','var1'=>$ref,
            'hash'=>hash('sha512',$key.'|verify_payment|'.$ref.'|'.$salt)]);
        $payment = $response['transaction_details'][$ref] ?? [];
        if (!in_array($response['status']??null,[1,'1'],true) || ($payment['status']??'')!=='success'
            || ($payment['unmappedstatus']??'')!=='captured' || empty($payment['mihpayid']))
            throw new RuntimeException('PayU payment not confirmed. Check payment status and verify again before paying twice.');
        $amount = $payment['transaction_amount'] ?? $payment['amt'] ?? null;
        if (($payment['txnid']??'')!==$ref || ($payment['udf1']??'')!=='school_'.$row['branch_id']
            || ($payment['productinfo']??'')!=='School AI Wallet' || ($payment['currency']??'INR')!=='INR'
            || !is_numeric($amount) || !preg_match('/^[0-9]{1,5}(?:[.]0{1,2})?$/D',(string)$amount)
            || (int)$amount*100!==(int)$row['paise']) throw new RuntimeException('PayU order details mismatch.');
    }

    public function verifyOrder($branch,$ref)
    {
        $this->requireBilling();
        if (!is_string($ref) || !preg_match('/^(?:wa_[a-f0-9]{32}|pu[a-f0-9]{18})$/D',$ref)) throw new RuntimeException('Invalid order.');
        $row = $this->db->get_where('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref])->row_array();
        if (!$row) throw new RuntimeException('Order not found.');
        if ($row['state']==='credited') return 'Payment verified. ₹'.number_format($row['paise']/100,2).' credited to this wallet.';
        if ($row['state']==='test paid') return 'Sandbox payment verified. No real balance added.';
        if ($row['state']!=='pending') return 'Order already processed.';
        if (!in_array($row['mode'],['sandbox','production'],true)) throw new RuntimeException('Invalid payment mode.');
        if (substr($ref,0,2)==='pu') {
            $this->verifyPayu($row);
        } else {
            $order = $this->cashfree($row['mode'],'/'.$ref);
            if (($order['order_id']??'')!==$ref || ($order['order_currency']??'')!=='INR'
                || ($order['customer_details']['customer_id']??'')!=='school_'.$branch
                || !is_numeric($order['order_amount']??null) || (float)$order['order_amount'] !== (float)$row['paise']/100.0)
                throw new RuntimeException('Order details mismatch.');
            if (($order['order_status']??'')!=='PAID') throw new RuntimeException('Payment not confirmed. Verify again after payment.');
        }
        $test = $row['mode']==='sandbox';
        $this->settle($branch,$ref,'pending',$test?'test paid':'credited',$test?0:(int)$row['paise']);
        return $test?'Sandbox payment verified. No real balance added.':'Payment verified.';
    }
}
