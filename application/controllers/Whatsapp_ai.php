<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_ai extends CI_Controller
{
    public function payu_webhook()
    {
        $this->handlePayu(true);
    }

    public function payu_return()
    {
        $this->handlePayu(false);
    }

    private function handlePayu($webhook)
    {
        if ($this->input->method() !== 'post') return show_404();
        $this->output->set_header('Cache-Control: no-store');
        $this->load->model('Whatsapp_wallet_model','waWallet');
        $url = 'school_settings/wallet';
        try {
            $result = $this->waWallet->payuCallback($this->input->post(NULL,false));
            $url .= '?branch_id='.$result['branch'];
            $url .= $result['success'] ? '&order='.$result['reference'] : '&payu=unconfirmed';
            $status = 200;
        } catch (Throwable $e) {
            $status = $e instanceof InvalidArgumentException ? 400 : 503;
            $url .= '?payu=unconfirmed';
        }
        if (!$webhook) return redirect($url,'location',303);
        $this->output->set_status_header($status)->set_output($status===200?'OK':'Rejected');
    }

    public function webhook($branch='')
    {
        if ($this->input->method() !== 'post' || !preg_match('/^(?:0|[1-9][0-9]{0,8})$/D',$branch)) {
            show_404();
            return;
        }
        $this->load->model('Whatsapp_hook_model','bot');
        try {
            $status = $this->bot->receive((int)$branch, $this->input->raw_input_stream,
                (string)$this->input->get_request_header('X-KK-WABA-Webhook-Id'),
                (string)$this->input->get_request_header('X-KK-WABA-Signature'));
        } catch (Throwable $e) {
            $status = 503;
        }
        $this->output->set_status_header($status)->set_output($status === 200 ? 'ok' : 'rejected');
    }

    public function worker($mode='run')
    {
        if (!is_cli()) {
            show_404();
            return;
        }
        $this->load->model('Whatsapp_hook_model','bot');
        if ($mode === 'check') {
            echo "Worker loaded. Readable webhook keys: ".$this->bot->checkWorker().". No messages processed.\n";
            return;
        }
        if ($mode === 'listen') {
            set_time_limit(0);
            $this->db->save_queries = false;
            $stop = false;
            if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
                pcntl_async_signals(true);
                foreach ([SIGTERM, SIGINT] as $signal) {
                    pcntl_signal($signal, function () use (&$stop) { $stop = true; });
                }
            }
            $this->bot->listen(function () use (&$stop) { return $stop; });
            return;
        }
        $this->bot->work();
    }
}
