<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'libraries/Ntt_gateway.php';

class Ntt_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('fees_model');
        $this->db->db_debug = false;
    }

    public function enableMissingUat(Ntt_gateway $gateway)
    {
        Ntt_gateway::check(PHP_SAPI==='cli' && $gateway->mid==='446442');
        $gateway->ready(0);
        // Never overwrite an administrator's choice, including an explicit disable.
        Ntt_gateway::check($this->db->query("INSERT INTO payment_gateway_settings
            (branch_id,enabled,environment,product,updated_by)
            SELECT b.id,1,'uat','NSE',0 FROM branch b
            LEFT JOIN payment_gateway_settings s ON s.branch_id=b.id
            WHERE s.branch_id IS NULL AND b.currency='INR'"));
        return $this->db->affected_rows();
    }

    public function logEvent($t,$action,$result)
    {
        $this->db->insert('payment_gateway_logs',['transaction_id'=>$t['id'] ?? null,
            'branch_id'=>$t['branch_id'],'environment'=>$t['environment'],'operation'=>$action,'result'=>$result]);
    }

    private function locked($id, $fn)
    {
        Ntt_gateway::check($this->db->trans_begin());
        try {
            $t = $this->db->query('SELECT * FROM payment_transactions WHERE id=? FOR UPDATE',[$id])->row_array();
            Ntt_gateway::check($t);
            $result = $fn($t);
            Ntt_gateway::check($this->db->trans_status() && $this->db->trans_commit());
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
    }

    private function balance($t,$initial)
    {
        $a = $t['allocation_id'];
        $type = $t['type_id'];
        $args = [$type,$a,$t['enroll_id'],$t['branch_id']];
        if ($a) {
            $row = $this->db->query('SELECT a.session_id FROM fee_allocation a JOIN fee_groups_details d
                ON d.fee_groups_id=a.group_id AND d.fee_type_id=? WHERE a.id=? AND a.student_id=? AND a.branch_id=? FOR UPDATE',$args)->row();
            Ntt_gateway::check($row);
            $b = $this->fees_model->getBalance($a,$type);
            if ($initial) $fine = $this->fees_model->feeFineCalculation($a,$type);
        } else {
            $row = $this->db->query('SELECT d.month,f.session_id FROM transport_fee_details d JOIN transport_fee_fine f
                ON f.id=d.transport_fee_fine_id WHERE d.id=? AND d.enroll_id=? AND f.branch_id=? FOR UPDATE',
                [$type,$t['enroll_id'],$t['branch_id']])->row();
            Ntt_gateway::check($row);
            $b = $this->fees_model->getTransportBalance($type);
            if ($initial) $fine = $this->fees_model->transportFeeFineCalculation($type,$row->month);
        }
        if ($initial) {
            Ntt_gateway::check($row->session_id == get_session_id());
            $b['due'] = number_format(max(0,$fine-$b['fine']),2,'.','');
        }
        return $b;
    }

    public static function allowedOrigin($environment)
    {
        if (in_array(strtolower($_SERVER['HTTPS'] ?? ''),['on','1'],true)) return true;
        return $environment==='uat'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '',['127.0.0.1','::1'],true)
            && preg_match('/^(localhost|127[.]0[.]0[.]1)(:[0-9]+)?$/iD',$_SERVER['HTTP_HOST'] ?? '');
    }

    public function start($stu,$params)
    {
        $s = $this->db->get_where('payment_gateway_settings',['branch_id'=>$stu['branch_id'],'enabled'=>1])->row_array();
        Ntt_gateway::check($s && self::allowedOrigin($s['environment']) && $params['currency']==='INR');
        $g = new Ntt_gateway($s['environment']);
        $g->ready($stu['branch_id']);
        $options = $g->options();
        $t = ['environment'=>$s['environment'],'merchant_id'=>$g->mid,'branch_id'=>$s['branch_id'],
            'enroll_id'=>$stu['enroll_id'],'product'=>$s['product'],'created_at'=>date('Y-m-d H:i:s'),
            'merchant_ref'=>'F'.bin2hex(random_bytes(12))];
        $cart=isset($params['items']);
        $items=$cart ? $params['items'] : [($params['allocation_id'] ?: 'transport').'|'.($params['type_id'] ?? $params['transport_fee_details_id'])];
        Ntt_gateway::check(is_array($items) && count($items)>0 && count($items)<=100);
        $lines=[];
        $total=$fines=0;
        foreach ($items as $item) {
            Ntt_gateway::check(is_string($item) && preg_match('/^(?:[1-9][0-9]{0,9}[|][1-9][0-9]{0,9}|transport[|][1-9][0-9]{0,9}(?:[|][0-9]{1,2})?)$/D',$item));
            [$allocation,$type]=explode('|',$item);
            $key=$allocation.'|'.$type;
            Ntt_gateway::check(!isset($lines[$key]));
            $line=['allocation_id'=>(int)$allocation,'type_id'=>(int)$type];
            $b=$this->balance($t+$line,true);
            $principal=$cart ? round($b['balance'],2) : Ntt_gateway::money($params['amount']);
            Ntt_gateway::check($principal>0 && $principal<=round($b['balance'],2));
            $line['fine']=$b['due'];
            $line['amount']=number_format($principal+$line['fine'],2,'.','');
            $total+=(int)round($line['amount']*100);
            $fines+=(int)round($line['fine']*100);
            $lines[$key]=$line;
        }
        $t['fine']=number_format($fines/100,2,'.','');
        $t['amount']=Ntt_gateway::money(number_format($total/100,2,'.',''));
        if ($cart) Ntt_gateway::check(Ntt_gateway::money($params['amount'])===$t['amount']);
        $t+=reset($lines);
        if (count($lines)>1) $t['merchant_ref']='M'.substr($t['merchant_ref'],1);
        $email = $stu['student_email'];
        $mobile = preg_replace('/^(\+91|91)(?=\d{10}$)/','',trim((string)get_type_name_by_id('student',$stu['student_id'],'mobileno')));
        if ($s['environment']==='uat') {
            $email='test@example.com';
            $mobile='8989889800';
        }
        Ntt_gateway::check(filter_var($email,FILTER_VALIDATE_EMAIL) && preg_match('/^\d{10}$/D',$mobile));
        Ntt_gateway::check($this->db->trans_begin());
        try {
            Ntt_gateway::check($this->db->insert('payment_transactions',$t));
            $t['id']=$this->db->insert_id();
            if (count($lines)>1) {
                foreach ($lines as $line) {
                    Ntt_gateway::check($this->db->insert('payment_fee_items',$line+['transaction_id'=>$t['id']]));
                }
            }
            Ntt_gateway::check($this->db->trans_status() && $this->db->trans_commit());
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
        try {
            $token=$g->checkout($t,$email,$mobile);
            $this->logEvent($t,'AUTH','OTS0000');
        } catch (Throwable $e) {
            $this->logEvent($t,'AUTH','unconfirmed '.$e->getCode());
            throw $e;
        }
        return $options+['amount'=>$t['amount'],'environment'=>$t['environment'],'ref'=>$t['merchant_ref'],
            'checkout'=>['atomTokenId'=>$token,'merchId'=>$g->mid,'custEmail'=>$email,'custMobile'=>$mobile,'returnUrl'=>$options['returnUrl']]];
    }

    private function postFee($t)
    {
        if ($t['merchant_ref'][0]!=='M') {
            $lines=[];
        } else {
            $lines=$this->db->order_by('allocation_id,type_id')->get_where('payment_fee_items',['transaction_id'=>$t['id']])->result_array();
            Ntt_gateway::check(count($lines)>1);
        }
        $total=0;
        foreach ($lines ?: [$t] as $line) {
            $b=$this->balance($line+$t,false);
            if (round($line['amount']-$line['fine'],2)>round($b['balance'],2)) return null;
            $total+=(int)round($line['amount']*100);
        }
        Ntt_gateway::check($total===(int)round($t['amount']*100));
        if (!$lines) return $this->postLine($t);
        $first=null;
        foreach ($lines as $line) {
            $receipt=$this->postLine($line+$t);
            $first=$first ?? $receipt;
            Ntt_gateway::check($this->db->where(['transaction_id'=>$t['id'],'allocation_id'=>$line['allocation_id'],
                'type_id'=>$line['type_id']])->update('payment_fee_items',['receipt_id'=>$receipt]));
        }
        return $first;
    }

    private function postLine($t)
    {
        $principal=number_format($t['amount']-$t['fine'],2,'.','');
        $method=$this->db->get_where('payment_types',['name'=>'NTT DATA','branch_id'=>0])->row();
        Ntt_gateway::check($method);
        $date=date('Y-m-d');
        $this->db->insert('fee_payment_history',['allocation_id'=>$t['allocation_id'],
            'type_id'=>$t['allocation_id']?$t['type_id']:0,'transport_fee_details_id'=>$t['allocation_id']?null:$t['type_id'],
            'amount'=>$principal,'fine'=>$t['fine'],'discount'=>0,'collect_by'=>'online','date'=>$date,
            'pay_via'=>$method->id,'remarks'=>'NTT DATA '.$t['merchant_ref'].' / '.$t['atom_id']]);
        $receipt=$this->db->insert_id();
        Ntt_gateway::check($receipt);
        $link=$this->db->get_where('transactions_links',['branch_id'=>$t['branch_id']])->row();
        if ($link && $link->status) {
            Ntt_gateway::check($this->db->query('SELECT id FROM accounts WHERE id=? AND branch_id=? FOR UPDATE',
                [$link->deposit,$t['branch_id']])->row());
            $this->fees_model->saveTransaction(['account_id'=>$link->deposit,'amount'=>$t['amount'],'date'=>$date],$receipt,$t['branch_id']);
        }
        return $receipt;
    }

    public function reconcile($t,$atom)
    {
        $g=new Ntt_gateway($t['environment']);
        Ntt_gateway::check($g->mid===$t['merchant_id'] && preg_match('/^[1-9]\d{0,24}$/D',(string)$atom)
            && (!$t['atom_id'] || $atom===$t['atom_id']));
        $result='unconfirmed';
        try {
            $code=$g->verify($t,$atom);
            $result=$this->locked($t['id'],function($row) use ($code,$atom) {
                Ntt_gateway::check(!$row['atom_id'] || $row['atom_id']===$atom);
                if (in_array($row['status'],['success','review'],true)) return 'duplicate';
                $status=['OTS0000'=>'success','OTS0002'=>'success','OTS0101'=>'cancelled',
                    'OTS0001'=>'failed','OTS0600'=>'failed'][$code] ?? 'pending';
                $update=['atom_id'=>$atom,'candidate_atom_id'=>null,'code'=>$code,'next_check'=>null];
                if ($status==='success' && $row['environment']==='production') {
                    $row['atom_id']=$atom;
                    $update['receipt_id']=$this->postFee($row);
                    if (!$update['receipt_id']) $status='review';
                }
                if ($status==='pending') $update['next_check']=date('Y-m-d H:i:s',time()+900);
                $this->db->where('id',$row['id'])->update('payment_transactions',$update+['status'=>$status]);
                return $status;
            });
            $this->logEvent($t,'TXNVERIFICATION',$code.' '.$result);
            return $result;
        } catch (Throwable $e) {
            $this->db->where(['id'=>$t['id'],'status'=>'pending'])->update('payment_transactions',
                ['next_check'=>date('Y-m-d H:i:s',time()+900)]);
            $this->logEvent($t,'TXNVERIFICATION','unconfirmed '.$e->getCode());
            throw $e;
        } finally {
            $this->db->insert('payment_reconciliation_logs',['transaction_id'=>$t['id'],'result'=>$result]);
        }
    }

    public function receive($environment,$enc,$returned)
    {
        $id=null;
        $result='rejected';
        try {
            $g=new Ntt_gateway($environment);
            $r=$g->callback($enc);
            $ref=$r['merchDetails']['merchTxnId'];
            Ntt_gateway::check(is_string($ref));
            $t=$this->db->get_where('payment_transactions',['environment'=>$environment,'merchant_ref'=>$ref])->row_array();
            Ntt_gateway::check($t && (!$returned || !empty($r['payDetails']['signature'])));
            [$atom]=$g->validate($r,$t);
            $id=$t['id'];
            if (in_array($t['status'],['success','review'],true)) return $result='duplicate';
            // Callback v1.3.1 permits null signatures. Only a server re-query can bind the ID.
            $this->db->where(['id'=>$id,'status'=>'pending','atom_id'=>null])->update('payment_transactions',
                ['candidate_atom_id'=>$atom,'next_check'=>date('Y-m-d H:i:s',time()+900)]);
            $result='unconfirmed';
            return $result=$this->reconcile($t,$atom);
        } finally {
            $this->db->insert('payment_callbacks',['transaction_id'=>$id,'digest'=>hash('sha256',is_string($enc)?$enc:''),
                'result'=>($returned?'return ':'callback ').$result]);
        }
    }

    public function refund($t,$reference,$amount)
    {
        $g=new Ntt_gateway($t['environment']);
        Ntt_gateway::check($g->mid===$t['merchant_id'] && preg_match('/^[a-f0-9]{32}$/D',$reference));
        $amount=Ntt_gateway::money($amount);
        $refund=['transaction_id'=>$t['id'],'reference'=>$reference,'amount'=>$amount,'requested_by'=>get_loggedin_user_id()];
        $this->locked($t['id'],function($row) use ($refund,$amount) {
            $reserved=$this->db->select_sum('amount')->get_where('payment_refunds',['transaction_id'=>$row['id']])->row()->amount;
            Ntt_gateway::check(in_array($row['status'],['success','review'],true) && $amount>0
                && round($reserved+$amount,2)<=$row['amount']);
            Ntt_gateway::check($this->db->insert('payment_refunds',$refund));
        });
        // A timeout leaves the reservation in place. Never replay a refund automatically.
        $r=$g->refund($t,$refund);
        $code=$r['responseDetails']['statusCode'] ?? '';
        Ntt_gateway::check(preg_match('/^OTS\d{4}$/D',$code));
        $this->logEvent($t,'REFUNDINIT',$reference.' '.$code);
        $p=$r['payDetails'] ?? [];
        $d=$p['prodDetails'][0] ?? [];
        $changes=['code'=>$code];
        if (in_array($code,['OTS0000','OTS0001'],true)) {
            Ntt_gateway::check((string)($p['atomTxnId'] ?? '')===$t['atom_id'] && ($d['prodRefundId'] ?? '')===$reference
                && ($d['prodName'] ?? '')===$t['product'] && Ntt_gateway::money($d['prodRefundAmount'] ?? '')===$amount
                && ctype_digit((string)($d['refundTxnId'] ?? '')));
            $changes+=['gateway_ref'=>$d['refundTxnId'],'status'=>'REFUND INITIATED'];
        }
        $this->db->where(['reference'=>$reference,'status'=>'unknown'])->update('payment_refunds',$changes);
    }

    public function refreshRefunds($t)
    {
        $g=new Ntt_gateway($t['environment']);
        Ntt_gateway::check($g->mid===$t['merchant_id'] && $t['atom_id']);
        $r=$g->refund($t);
        $code=$r['responseDetails']['statusCode'] ?? '';
        Ntt_gateway::check(preg_match('/^OTS\d{4}$/D',$code));
        $this->logEvent($t,'REFUNDSTATUS',$code);
        Ntt_gateway::check((string)($r['payDetails']['atomTxnId'] ?? '')===$t['atom_id']);
        foreach ($r['refundStatusDetails']['refundDetails'] ?? [] as $group) {
            if ($group['prodName']!==$t['product']) continue;
            foreach ($group['refundStatus'] as $item) {
                $ref=$item['prodRefundId'];
                $where=['transaction_id'=>$t['id'],'reference'=>$ref,'amount'=>Ntt_gateway::money($item['refundAmt'])];
                $row=$this->db->get_where('payment_refunds',$where)->row();
                if (!$row || ($row->gateway_ref && $row->gateway_ref!=(string)$item['refundTxnId'])) continue;
                Ntt_gateway::check(ctype_digit((string)$item['refundTxnId']) && preg_match('/^[A-Za-z ._-]{1,90}$/D',$item['remarks']));
                $this->db->where($where)->update('payment_refunds',['gateway_ref'=>$item['refundTxnId'],
                    'status'=>$item['remarks'],'code'=>$code]);
                $this->logEvent($t,'REFUNDSTATUS',$ref.' '.$item['remarks']);
            }
        }
    }

    public function reports($scope,$date,$atom)
    {
        $g=new Ntt_gateway($scope['environment']);
        $count=0;
        foreach ($g->settlements($date,$atom) as $r) {
            if ((string)$r['merchantID']!==$g->mid || ($atom && (string)$r['atomTxnID']!==$atom)) continue;
            $time=strtotime($r['settlementDate']);
            if (!$time || ($date && date('Y-m-d',$time)!==$date)) continue;
            $t=$this->db->get_where('payment_transactions',$scope+['merchant_id'=>$g->mid,'atom_id'=>$r['atomTxnID'],
                'merchant_ref'=>$r['merchantTxnID'],'product'=>$r['product']])->row();
            if (!$t) continue;
            Ntt_gateway::check($this->db->query('INSERT INTO payment_settlements
                (transaction_id,utr,settled_at,state,refund_ref,gross,net,status) VALUES (?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE net=VALUES(net),gross=VALUES(gross),status=VALUES(status),settled_at=VALUES(settled_at)',
                [$t->id,$r['settlementUTR'],date('Y-m-d H:i:s',$time),$r['txnState'],$r['refundRefNo'] ?? '',
                    $r['grossTxnAmount'],$r['netAmountToBePaid'],$r['paymentStatus']]));
            $count++;
        }
        $this->logEvent($scope,'settlement',$count.' matched');
        return $count;
    }
}
