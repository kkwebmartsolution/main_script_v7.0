<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Ntt_hook extends CI_Controller
{
    public function callback($env='')
    {
        $this->process($env,false);
    }

    public function returned($env='')
    {
        $this->process($env,true);
    }

    private function process($env,$returned)
    {
        if (!in_array(strtolower($_SERVER['HTTPS'] ?? ''),['on','1'],true)
            || $this->input->method()!=='post' || !in_array($env,['uat','production'],true)) show_404();
        date_default_timezone_set('Asia/Kolkata');
        $this->load->model('ntt_model');
        $this->output->set_header('Cache-Control: no-store')->set_content_type('text/plain');
        try {
            $state=$this->ntt_model->receive($env,$this->input->post('encData',false),$returned);
            $message=$env==='uat'?'UAT test only. No school fees credited. ':'';
            $this->output->set_output($returned?$message.'Payment status: '.$state.'. Check your invoice before paying again.':'OK');
        } catch (Throwable $e) {
            $this->output->set_status_header($e instanceof UnexpectedValueException?422:503)
                ->set_output('Payment unconfirmed. Check your invoice before paying again.');
        }
    }

    public function setup()
    {
        if (PHP_SAPI!=='cli') show_404();
        $sql=file_get_contents(FCPATH.'nttdatapay_database.sql');
        if (!$sql) exit(1);
        foreach (explode(';',$sql) as $statement) {
            if (trim($statement)!=='' && !$this->db->query(trim($statement))) exit(1);
        }
        echo "NTT tables installed. Branch settings preserved.\n";
        $this->load->model('ntt_model');
        try {
            $gateway=new Ntt_gateway('uat');
            $gateway->ready(0);
            echo "UAT configuration readable. Return URL ".$gateway->options()['returnUrl'].PHP_EOL;
        } catch (Throwable $e) {
            fwrite(STDERR,"UAT configuration unavailable for this CLI user. Check the private file and permissions.\n");
            exit(1);
        }
        foreach ($this->db->get('payment_gateway_settings')->result() as $s) {
            echo 'Branch '.$s->branch_id.' '.($s->enabled?$s->environment:'disabled').PHP_EOL;
        }
        echo "For unlisted branches enable UAT in School Settings > Payment Settings > NTT DATA payments.\n";
    }

    public function reconcile()
    {
        if (!is_cli()) show_404();
        date_default_timezone_set('Asia/Kolkata');
        $this->load->model('ntt_model');
        $rows=$this->db->query("SELECT * FROM payment_transactions WHERE status='pending' AND COALESCE(atom_id,candidate_atom_id) IS NOT NULL
            AND created_at>=? AND next_check<=? ORDER BY next_check LIMIT 30",
            [date('Y-m-d H:i:s',strtotime('-30 days')),date('Y-m-d H:i:s')])->result_array();
        foreach ($rows as $row) {
            try {
                $this->ntt_model->reconcile($row,$row['atom_id'] ?: $row['candidate_atom_id']);
            } catch (Throwable $e) {
                echo "Unconfirmed ".$row['merchant_ref'].PHP_EOL;
            }
        }
        echo count($rows)." checked".PHP_EOL;
    }
}
