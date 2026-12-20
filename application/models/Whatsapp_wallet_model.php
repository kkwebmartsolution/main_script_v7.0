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
        return $this->db->select('mode')->get_where('wa_ai_cashfree',['id'=>1])->row('mode');
    }

    public function configure($mode,$app,$secret)
    {
        // Saving encrypted gateway configuration does not activate payments or charges.
        if (!in_array($mode,['sandbox','production'],true) || !is_string($app) || !is_string($secret)
            || !preg_match('/^[!-~]{1,255}$/D',$app) || !preg_match('/^[!-~]{1,255}$/D',$secret)) {
            throw new RuntimeException('Enter both Cashfree keys and select a mode.');
        }
        $keys = $this->seal(json_encode([$app,$secret]),'wallet:'.$mode);
        if (!$this->db->replace('wa_ai_cashfree',['id'=>1,'mode'=>$mode,'credentials'=>$keys]))
            throw new RuntimeException('Could not save Cashfree settings.');
    }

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
        if ($body) curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body));
        $result = json_decode((string)curl_exec($ch),true);
        $status = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        $operation = $body ? 'create order' : 'verify order';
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

    public function checkout($branch,$amount,$phone)
    {
        $this->requireBilling();
        $mode = $this->gatewayMode();
        if (!$mode) throw new RuntimeException('Ask the superadmin to set up Cashfree.');
        if (!in_array($mode,['sandbox','production'],true)) throw new RuntimeException('Invalid Cashfree mode.');
        if (!preg_match('/^[1-9][0-9]{0,4}$/D',(string)$amount) || !preg_match('/^[6-9][0-9]{9}$/D',(string)$phone))
            throw new RuntimeException('Enter whole rupees (1–99,999) and a 10-digit Indian mobile number.');
        $ref = 'wa_'.bin2hex(random_bytes(16));
        if (!$this->db->insert('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref,
            'state'=>'pending','mode'=>$mode,'paise'=>100*(int)$amount])) throw new RuntimeException('Order creation failed.');
        $order = $this->cashfree($mode,'',['order_id'=>$ref,'order_amount'=>(int)$amount,'order_currency'=>'INR',
            'customer_details'=>['customer_id'=>'school_'.$branch,'customer_phone'=>$phone],
            'order_meta'=>['return_url'=>base_url('school_settings/wallet?branch_id='.$branch.'&order='.$ref)]]);
        if (($order['order_id']??'')!==$ref || empty($order['payment_session_id']))
            throw new RuntimeException('Missing Cashfree checkout session.');
        return ['environment'=>$mode,'payment_session_id'=>$order['payment_session_id']];
    }

    public function verifyOrder($branch,$ref)
    {
        $this->requireBilling();
        if (!is_string($ref) || !preg_match('/^wa_[a-f0-9]{32}$/D',$ref)) throw new RuntimeException('Invalid order.');
        $row = $this->db->get_where('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref])->row_array();
        if (!$row) throw new RuntimeException('Order not found.');
        if ($row['state']!=='pending') return 'Order already processed.';
        if (!in_array($row['mode'],['sandbox','production'],true)) throw new RuntimeException('Invalid Cashfree mode.');
        $order = $this->cashfree($row['mode'],'/'.$ref);
        if (($order['order_id']??'')!==$ref || ($order['order_currency']??'')!=='INR'
            || ($order['customer_details']['customer_id']??'')!=='school_'.$branch
            || !is_numeric($order['order_amount']??null) || (float)$order['order_amount'] !== (float)$row['paise']/100.0)
            throw new RuntimeException('Order details mismatch.');
        if (($order['order_status']??'')!=='PAID') throw new RuntimeException('Payment not confirmed. Verify again after payment.');
        $test = $row['mode']==='sandbox';
        $this->settle($branch,$ref,'pending',$test?'test paid':'credited',$test?0:(int)$row['paise']);
        return $test?'Sandbox payment verified. No real balance added.':'Payment verified.';
    }
}
