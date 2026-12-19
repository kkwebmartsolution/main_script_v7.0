<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Ntt_admin extends Admin_Controller
{
    public function index()
    {
        if (!get_permission('payment_settings','is_view') || (!is_superadmin_loggedin() && !is_admin_loggedin())) access_denied();
        $this->load->model('ntt_model');
        $branch=(int)(is_superadmin_loggedin()?$this->input->get('branch_id'):get_loggedin_branch_id());
        if (!$branch || !$this->db->get_where('branch',['id'=>$branch])->row()) show_404();
        $settings=$this->db->get_where('payment_gateway_settings',['branch_id'=>$branch])->row_array()
            ?: ['enabled'=>0,'environment'=>'uat','product'=>'NSE'];
        $env=$this->input->get('env') ?: $settings['environment'];
        if (!in_array($env,['uat','production'],true)) show_404();
        $scope=['branch_id'=>$branch,'environment'=>$env];
        $url='ntt_admin/index?branch_id='.$branch.'&env='.$env;
        $canEdit=get_permission('payment_settings','is_add');
        $id=(int)$this->input->get('id');
        $detail=$id?$this->db->get_where('payment_transactions',$scope+['id'=>$id])->row_array():null;
        if ($id && !$detail) show_404();
        $nonce=$this->session->userdata('ntt_admin_nonce') ?: bin2hex(random_bytes(24));
        $this->session->set_userdata('ntt_admin_nonce',$nonce);
        if ($this->input->method()==='post') {
            if (!$canEdit || $this->input->post('nonce')!==$nonce || !in_array(strtolower($_SERVER['HTTPS'] ?? ''),['on','1'],true)) show_error('HTTPS and payment administrator access required.',403);
            $action=$this->input->post('action');
            $message='Request processed. Check the gateway log for the result.';
            try {
                if ($action==='settings') {
                    $product=$this->input->post('product');
                    Ntt_gateway::check(in_array($product,['NSE','BSE'],true));
                    $enabled=(int)($this->input->post('enabled')==='1');
                    if ($enabled) {
                        $g=new Ntt_gateway($env);
                        $g->ready($branch);
                    }
                    $user=get_loggedin_user_id();
                    Ntt_gateway::check($this->db->query('INSERT INTO payment_gateway_settings
                        (branch_id,enabled,environment,product,updated_by) VALUES (?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),environment=VALUES(environment),
                        product=VALUES(product),updated_by=VALUES(updated_by)',[$branch,$enabled,$env,$product,$user]));
                    $this->ntt_model->logEvent($scope,'settings',"$user $product enabled=$enabled");
                    $message='Checkout settings saved.';
                } elseif ($action==='date') {
                    $count=$this->ntt_model->reports($scope,$this->input->post('date'),'');
                    $message="$count settlement rows matched.";
                } else {
                    Ntt_gateway::check($detail);
                    switch ($action) {
                        case 'verify':
                            $this->ntt_model->reconcile($detail,$detail['atom_id'] ?: $this->input->post('atom'));
                            break;
                        case 'refund':
                            $this->ntt_model->refund($detail,$this->input->post('reference'),$this->input->post('amount'));
                            break;
                        case 'refund_status':
                            $this->ntt_model->refreshRefunds($detail);
                            break;
                        case 'settlement':
                            $count=$this->ntt_model->reports($scope,'',$detail['atom_id']);
                            $message="$count settlement rows matched.";
                            break;
                        default: throw new InvalidArgumentException();
                    }
                }
                set_alert('success',$message);
            } catch (Throwable $e) {
                $this->ntt_model->logEvent($detail ?: $scope,'error',get_class($e).' '.$e->getCode());
                set_alert('error','Request unconfirmed. Check the transaction, server configuration and gateway log before retrying.');
            }
            redirect(base_url($url.($id?'&id='.$id:'')));
            return;
        }
        $summary=$this->db->query("SELECT status,COUNT(*) n,SUM(amount) total FROM payment_transactions
            WHERE branch_id=? AND environment=? GROUP BY status",[$branch,$env])->result_array();
        $summary=array_column($summary,null,'status');
        $q=trim((string)$this->input->get('q'));
        $status=$this->input->get('status');
        $page=max(1,(int)$this->input->get('page'));
        $this->db->where($scope);
        if ($status && is_string($status)) $this->db->where('status',$status);
        if ($q!=='') $this->db->group_start()->like('merchant_ref',$q)->or_like('atom_id',$q)->group_end();
        $rows=$this->db->order_by('id','desc')->limit(51,($page-1)*50)->get('payment_transactions')->result_array();
        $tables=[];
        if ($detail) {
            foreach (['payment_refunds','payment_callbacks','payment_reconciliation_logs'] as $table) {
                $tables[$table]=$this->db->order_by('id','desc')->get_where($table,['transaction_id'=>$id])->result_array();
            }
        }
        $this->db->select('t.merchant_ref,s.utr,s.settled_at,s.state,s.refund_ref,s.gross,s.net,s.status')
            ->from('payment_settlements s')->join('payment_transactions t','t.id=s.transaction_id')
            ->where(['t.branch_id'=>$branch,'t.environment'=>$env]);
        if ($id) $this->db->where('t.id',$id);
        $tables['payment_settlements']=$this->db->order_by('s.settled_at','desc')->limit(100)->get()->result_array();
        $tables['payment_gateway_logs']=$this->db->order_by('id','desc')->limit(100)
            ->get_where('payment_gateway_logs',$scope+($id?['transaction_id'=>$id]:[]))->result_array();
        $this->data=array_merge($this->data,compact('branch','env','settings','url','canEdit','nonce','summary',
            'q','status','rows','page','detail','tables'),['title'=>'NTT DATA payments','sub_page'=>'school_settings/ntt','main_menu'=>'school_m']);
        $this->load->view('layout/index',$this->data);
    }
}
