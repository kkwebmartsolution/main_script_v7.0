<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_ai extends CI_Controller
{
    public function webhook($branch='')
    {
        if ($this->input->method() !== 'post' || !preg_match('/^[1-9][0-9]{0,8}$/D',$branch)) {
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
        $this->bot->work();
    }
}
