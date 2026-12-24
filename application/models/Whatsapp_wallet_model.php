<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'models/Whatsapp_ai_model.php';

class Whatsapp_wallet_model extends Whatsapp_ai_model
{
    const PRICE = 25;
    const ANNOUNCEMENT_PRICE = 95;
    // PayU fee (2% + 18% GST on 2%) = 2.36%; bank settlement deduction = 6%.
    const PAYU_FEE_RATE = 0.0236;
    const SETTLEMENT_FEE_RATE = 0.06;
    const CONVENIENCE_FEE_LABEL = 'Gateway & Settlement Charges';
    // Server-side discount codes. Never expose these values in views or client-side JS.
    const COUPONS = [
        'J-20' => ['percent' => 20, 'max_rupees' => 99999, 'one_time' => true],
        'NEWONE100' => ['percent' => 100, 'max_rupees' => 100, 'one_time' => true],
    ];
    // Wallet top-ups and 25-paise reply billing explicitly authorized.
    const BILLING_ENABLED = true;

    public static function chargeBreakdown($rupees, $discountPercent = 0)
    {
        if (!is_scalar($rupees) || !preg_match('/^[1-9][0-9]{0,4}$/D',(string)$rupees))
            throw new RuntimeException('Enter whole rupees (1–99,999).');
        if (!is_int($discountPercent) || $discountPercent < 0 || $discountPercent > 100)
            throw new RuntimeException('Invalid discount percentage.');
        $netPaise = 100 * (int)$rupees;
        $discountPaise = (int)round(($netPaise * $discountPercent) / 100);
        $discountedBasePaise = max(0,$netPaise - $discountPaise);
        if ($discountedBasePaise === 0) {
            $payablePaise = 0;
            $feePaise = 0;
        } else {
            $divisor = (1 - self::PAYU_FEE_RATE) * (1 - self::SETTLEMENT_FEE_RATE);
            // Round up to the nearest paisa so net bank settlement never falls short.
            $payablePaise = (int)ceil(round($discountedBasePaise / $divisor,6));
            $feePaise = $payablePaise - $discountedBasePaise;
        }
        return [
            'net_paise' => $netPaise,
            'discount_percent' => $discountPercent,
            'discount_paise' => $discountPaise,
            'discounted_base_paise' => $discountedBasePaise,
            'fee_paise' => $feePaise,
            'payable_paise' => $payablePaise,
            'net_amount' => number_format($netPaise / 100,2,'.',''),
            'discount_amount' => number_format($discountPaise / 100,2,'.',''),
            'fee_amount' => number_format($feePaise / 100,2,'.',''),
            'payable_amount' => number_format($payablePaise / 100,2,'.',''),
        ];
    }

    private static function normalizeCoupon($code)
    {
        if (!is_string($code)) return '';
        $normalized = strtoupper(trim($code));
        return strlen($normalized) <= 32 ? $normalized : '__INVALID__';
    }

    private static function couponClaimRef($branch, $code)
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/','',$code));
        return 'cpn_'.$slug.'_b'.(int)$branch;
    }

    private function couponUsed($branch, $code)
    {
        $ref = self::couponClaimRef($branch,$code);
        return (bool)$this->db->select('id')->get_where('wa_ai_transactions',['reference'=>$ref])->row('id');
    }

    public function previewCoupon($branch, $amount, $couponCode)
    {
        $this->requireBilling();
        if (!is_scalar($amount) || !preg_match('/^[1-9][0-9]{0,4}$/D',(string)$amount))
            throw new RuntimeException('Enter whole rupees (1–99,999).');
        $code = self::normalizeCoupon($couponCode);
        if ($code === '' || !isset(self::COUPONS[$code]))
            throw new RuntimeException('Invalid discount code.');
        $rule = self::COUPONS[$code];
        if ((int)$amount > $rule['max_rupees'])
            throw new RuntimeException('This discount code is valid for up to ₹'.number_format($rule['max_rupees']).' only.');
        if ($rule['one_time'] && $this->couponUsed($branch,$code))
            throw new RuntimeException('This discount code has already been used for this school.');
        return self::chargeBreakdown($amount,$rule['percent']) + ['code' => $code];
    }

    private function redeemCoupon($branch, $amount, $couponCode)
    {
        $preview = $this->previewCoupon($branch,$amount,$couponCode);
        if ($preview['payable_paise'] !== 0)
            throw new RuntimeException('This discount code requires online payment.');
        $claimRef = self::couponClaimRef($branch,$preview['code']);
        $credited = $this->atomic(function () use ($branch,$claimRef,$preview) {
            if (!$this->db->query('INSERT IGNORE INTO wa_ai_transactions (branch_id,reference,paise,state,mode) VALUES (?,?,?,?,?)',
                [$branch,$claimRef,$preview['net_paise'],'credited','coupon'])) return false;
            if ($this->db->affected_rows() !== 1) return false;
            return $this->db->query('INSERT INTO wa_ai_wallet(branch_id,paise) VALUES (?,?)
                ON DUPLICATE KEY UPDATE paise=paise+VALUES(paise)',[$branch,$preview['net_paise']]);
        });
        if (!$credited) throw new RuntimeException('This discount code has already been used for this school.');
        return [
            'credited' => true,
            'reference' => $claimRef,
            'summary' => $preview,
            'message' => 'Discount applied! ₹'.$preview['net_amount'].' credited to this wallet.',
        ];
    }

    private static function rupeesToPaise($amount)
    {
        if (!is_scalar($amount)) return null;
        $value = trim((string)$amount);
        if (!preg_match('/^([0-9]{1,6})(?:\.([0-9]{1,2}))?$/D',$value,$match)) return null;
        return ((int)$match[1]) * 100 + (int)str_pad($match[2] ?? '',2,'0',STR_PAD_RIGHT);
    }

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

    public function reserve($branch,$ref,$price = self::PRICE)
    {
        $this->requireBilling();
        if (!in_array($price, [self::PRICE, self::ANNOUNCEMENT_PRICE], true)) throw new InvalidArgumentException('Invalid message price');
        return $this->atomic(function () use ($branch,$ref,$price) {
            $this->db->query('UPDATE wa_ai_wallet SET paise=paise-? WHERE branch_id=? AND paise>=?',
                [$price,$branch,$price]);
            if ($this->db->affected_rows() !== 1) return false;
            // Duplicate replay must roll back the debit, not raise a DB debug error.
            if (!$this->db->query('INSERT IGNORE INTO wa_ai_transactions (branch_id,reference,paise,state) VALUES (?,?,?,?)',
                [$branch,$ref,-$price,'reserved'])) return false;
            return $this->db->affected_rows() === 1;
        });
    }

    private function settle($branch,$ref,$from,$to,$credit)
    {
        return $this->atomic(function () use ($branch,$ref,$from,$to,$credit) {
            $this->db->update('wa_ai_transactions',['state'=>$to],
                ['branch_id'=>$branch,'reference'=>$ref,'state'=>$from]);
            if ($this->db->affected_rows() !== 1) return false;
            if ($to === 'refunded') {
                // Reverse the actual reservation, including after a tariff change.
                $credit = -(int) $this->db->get_where('wa_ai_transactions', ['branch_id'=>$branch,'reference'=>$ref])->row('paise');
                if ($credit <= 0) return false;
            }
            if (!$credit) return true;
            return $this->db->query('INSERT INTO wa_ai_wallet(branch_id,paise) VALUES (?,?)
                ON DUPLICATE KEY UPDATE paise=paise+VALUES(paise)',[$branch,$credit]);
        });
    }

    public function finishSend($branch,$ref,$accepted)
    {
        $this->requireBilling();
        return $this->settle($branch,$ref,'reserved',$accepted?'sent':'refunded',0);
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

    public function checkout($branch,$amount,$phone,$name='',$email='',$couponCode='')
    {
        $this->requireBilling();
        $code = self::normalizeCoupon($couponCode);
        $appliedCode = '';
        $charges = null;
        if ($code !== '') {
            $charges = $this->previewCoupon($branch,$amount,$code);
            // 100% discount skips the payment gateway and credits atomically once per school.
            if ($charges['payable_paise'] === 0) {
                return $this->redeemCoupon($branch,$amount,$code);
            }
            $appliedCode = $charges['code'];
        }
        $mode = $this->gatewayMode();
        if (!$mode) throw new RuntimeException('Ask the superadmin to set up PayU.');
        [$key,$salt] = $this->payuKeys($mode);
        if (!is_scalar($amount) || !is_string($phone) || !preg_match('/^[1-9][0-9]{0,4}$/D',(string)$amount)
            || !preg_match('/^[6-9][0-9]{9}$/D',$phone))
            throw new RuntimeException('Enter whole rupees (1–99,999) and a 10-digit Indian mobile number.');
        if (!is_string($name) || !preg_match("/^[\\p{L}][\\p{L}\\p{M} .'-]{0,59}$/uD",$name)
            || !is_string($email) || strlen($email)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL))
            throw new RuntimeException('Enter the payer’s first name and a valid email address.');
        if ($charges === null) $charges = self::chargeBreakdown($amount);
        $url = base_url('whatsapp_ai/payu_return');
        $ref = 'pu'.bin2hex(random_bytes(9));
        $fields = ['key'=>$key,'txnid'=>$ref,'amount'=>$charges['payable_amount'],'productinfo'=>'School AI Wallet',
            'firstname'=>trim($name),'email'=>$email,'phone'=>$phone,'udf1'=>'school_'.$branch,
            'udf2'=>'net_'.$charges['net_paise'],'surl'=>$url,'furl'=>$url,'curl'=>$url];
        if ($appliedCode !== '') $fields['udf3'] = 'cpn_'.$appliedCode;
        $fields['hash'] = hash('sha512',$key.'|'.implode('|',self::signedFields($fields)).'||||||'.$salt);
        if (!$this->db->insert('wa_ai_transactions',['branch_id'=>$branch,'reference'=>$ref,
            'state'=>'pending','mode'=>$mode,'paise'=>$charges['net_paise']])) throw new RuntimeException('Order creation failed.');
        return ['payu_url'=>$mode==='production'?'https://secure.payu.in/_payment':'https://test.payu.in/_payment',
            'payu_fields'=>$fields,'summary'=>$charges + ($appliedCode!==''?['code'=>$appliedCode]:[])];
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
        $paidPaise = self::rupeesToPaise($amount);
        $netPaise = (int)$row['paise'];
        $udf2 = (string)($payment['udf2'] ?? '');
        $udf3 = (string)($payment['udf3'] ?? '');
        $couponCode = '';
        if ($udf3 !== '') {
            if (strpos($udf3,'cpn_') !== 0) throw new RuntimeException('PayU order details mismatch.');
            $couponCode = substr($udf3,4);
            $rule = self::COUPONS[$couponCode] ?? null;
            if (!$rule || $rule['percent'] >= 100 || $netPaise <= 0 || $netPaise % 100 !== 0
                || ($netPaise / 100) > $rule['max_rupees']) {
                throw new RuntimeException('PayU order details mismatch.');
            }
            $expectedPayable = self::chargeBreakdown((int)($netPaise / 100),$rule['percent'])['payable_paise'];
            $amountMatches = ($udf2 === 'net_'.$netPaise && $paidPaise === $expectedPayable);
        } else {
            $expectedPayable = ($netPaise > 0 && $netPaise % 100 === 0 && $netPaise <= 9999900)
                ? self::chargeBreakdown((int)($netPaise / 100))['payable_paise']
                : null;
            // New orders carry udf2=net_<paise> and pay the fee-inclusive total; legacy pending orders have empty udf2.
            $amountMatches = ($udf2 === 'net_'.$netPaise && $expectedPayable !== null && $paidPaise === $expectedPayable)
                || ($udf2 === '' && $paidPaise === $netPaise);
        }
        if (($payment['txnid']??'')!==$ref || ($payment['udf1']??'')!=='school_'.$row['branch_id']
            || ($payment['productinfo']??'')!=='School AI Wallet' || ($payment['currency']??'INR')!=='INR'
            || $paidPaise === null || !$amountMatches) throw new RuntimeException('PayU order details mismatch.');
        return $couponCode;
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
        $usedCoupon = '';
        if (substr($ref,0,2)==='pu') {
            $usedCoupon = $this->verifyPayu($row);
        } else {
            $order = $this->cashfree($row['mode'],'/'.$ref);
            if (($order['order_id']??'')!==$ref || ($order['order_currency']??'')!=='INR'
                || ($order['customer_details']['customer_id']??'')!=='school_'.$branch
                || !is_numeric($order['order_amount']??null) || (float)$order['order_amount'] !== (float)$row['paise']/100.0)
                throw new RuntimeException('Order details mismatch.');
            if (($order['order_status']??'')!=='PAID') throw new RuntimeException('Payment not confirmed. Verify again after payment.');
        }
        $test = $row['mode']==='sandbox';
        if ($usedCoupon !== '' && !$test && (self::COUPONS[$usedCoupon]['one_time'] ?? false)) {
            $claimRef = self::couponClaimRef($branch,$usedCoupon);
            $this->atomic(function () use ($branch,$ref,$row,$claimRef) {
                $this->db->update('wa_ai_transactions',['state'=>'credited'],
                    ['branch_id'=>$branch,'reference'=>$ref,'state'=>'pending']);
                if ($this->db->affected_rows() !== 1) return false;
                if (!$this->db->query('INSERT INTO wa_ai_wallet(branch_id,paise) VALUES (?,?)
                    ON DUPLICATE KEY UPDATE paise=paise+VALUES(paise)',[$branch,(int)$row['paise']])) return false;
                return (bool)$this->db->query('INSERT IGNORE INTO wa_ai_transactions (branch_id,reference,paise,state,mode) VALUES (?,?,0,?,?)',
                    [$branch,$claimRef,'coupon used','coupon']);
            });
        } else {
            $this->settle($branch,$ref,'pending',$test?'test paid':'credited',$test?0:(int)$row['paise']);
        }
        return $test?'Sandbox payment verified. No real balance added.':'Payment verified.';
    }
}
