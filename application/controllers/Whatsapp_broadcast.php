<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_broadcast extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!moduleIsEnabled('bulk_sms_and_email') || !get_permission('sendsmsmail', 'is_add')) access_denied();
        $this->load->model('whatsapp_broadcast_model', 'broadcast');
        $this->load->model('whatsapp_model');
        $this->load->model('Whatsapp_wallet_model', 'waWallet');
    }

    private function reply($data, $code = 200)
    {
        $this->output->set_status_header($code)->set_content_type('application/json')->set_output(json_encode($data));
    }

    private function branch()
    {
        $id = is_superadmin_loggedin() ? (int) $this->input->post('branch_id') : (int) get_loggedin_branch_id();
        $branch = $this->db->get_where('branch', array('id' => $id))->row_array();
        if (!$branch) throw new RuntimeException('Select a valid branch.');
        return $branch;
    }

    private function wallet($branch)
    {
        return ['balance' => $this->waWallet->balance($branch)];
    }

    private function checkSettings($branch, $template)
    {
        if (!$template['name'] || !$template['language']) {
            throw new RuntimeException('The approved template name and language must be configured before sending.');
        }
        if (empty($branch['whatsapp_status']) || !trim((string) $branch['whatsapp_api_key'])) {
            throw new RuntimeException('Enable WhatsApp and save the API key under Fee Payment Alerts.');
        }
    }

    private function due_date()
    {
        $date = $this->input->post('due_date');
        if (!is_string($date) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
            || !checkdate((int) substr($date, 5), (int) substr($date, 8), (int) substr($date, 0, 4))) {
            throw new RuntimeException('Select a valid date.');
        }
        return $date;
    }

    private function announcementFields()
    {
        $fields = [];
        foreach (['notice', 'details'] as $key) {
            $value = $this->input->post($key);
            $value = is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value)) : '';
            if ($value === '') throw new RuntimeException('Enter both notice and details.');
            $fields[$key] = $value;
        }
        return $fields;
    }

    public function index()
    {
        $this->data['branches'] = is_superadmin_loggedin() ? $this->db->select('id,name')->get('branch')->result_array() : array();
        $this->data['branch_id'] = is_superadmin_loggedin() ? '' : get_loggedin_branch_id();
        $this->data['title'] = 'WhatsApp Template Message Send';
        $this->data['sub_page'] = 'sendsmsmail/whatsapp';
        $this->data['main_menu'] = 'sendsmsmail';
        $this->load->view('layout/index', $this->data);
    }

    public function action()
    {
        if ($this->input->method() !== 'post') { $this->reply(array('error' => 'POST required.'), 405); return; }
        try {
            $branch = $this->branch();
            $templates = $this->broadcast->templates();
            $action = $this->input->post('action');
            if ($action === 'load') {
                $job = $this->session->userdata('wa_broadcast_job');
                if ($job && $job['template'] !== ($templates[$job['template']['id']] ?? null)) {
                    $this->session->unset_userdata('wa_broadcast_job');
                    $job = null;
                }
                $this->reply(array('templates' => array_values($templates), 'wallet' => $this->wallet($branch['id']),
                    'configured' => !empty($branch['whatsapp_status']) && !empty($branch['whatsapp_api_key']),
                    'classes' => $this->db->select('id,name')->get_where('class', array('branch_id' => $branch['id']))->result_array(),
                    'job' => $job && $job['branch_id'] == $branch['id'] ? $this->progress($job) : null));
            } elseif ($action === 'students') {
                $this->reply(array('students' => $this->broadcast->students($branch['id'], (int) $this->input->post('class_id'))));
            } elseif ($action === 'preview' || $action === 'start') {
                $id = $this->input->post('template_id');
                if (!is_string($id) || !isset($templates[$id])) throw new RuntimeException('Select an approved template.');
                $template = $templates[$id];
                $announcement = $id === 'school_announcement' ? $this->announcementFields() : null;
                $date = $this->due_date();
                $mode = $this->input->post('student_mode');
                if (!in_array($mode, array('all', 'selected'), true)) throw new RuntimeException('Choose all or selected students.');
                $ids = $this->input->post('students');
                $ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : array();
                if ($mode === 'selected' && !$ids) throw new RuntimeException('Select at least one student.');
                $class = (int) $this->input->post('class_id');
                $students = $this->broadcast->students($branch['id'], $class, $mode === 'selected' ? $ids : array());
                if (!$students || ($mode === 'selected' && count($students) !== count($ids))) throw new RuntimeException('Select valid students from this class and current session.');
                if ($action === 'preview') {
                    $values = $this->broadcast->values($students[0], $branch, $date, $announcement);
                    $body = preg_replace_callback('/\{\{\s*(\d+)\s*\}\}/', function ($m) use ($values) { return $values['parameters'][(int) $m[1] - 1]; }, $template['body']);
                    $this->reply(array('body' => $template['header'] . "\n\n" . $body, 'pending' => $values['pending'], 'student' => $students[0]['student_name'], 'count' => count($students)));
                    return;
                }
                $this->checkSettings($branch, $template);
                if ($this->waWallet->balance($branch['id']) < $template['price']) {
                    throw new RuntimeException('Insufficient WhatsApp wallet balance. Top up before sending.');
                }
                $target = $this->input->post('recipient');
                if (!in_array($target, array('student', 'parent'), true)) throw new RuntimeException('Choose a recipient type.');
                $old = $this->session->userdata('wa_broadcast_job');
                if ($old && $old['next'] < count($old['ids'])) throw new RuntimeException('Resume the existing broadcast before starting another.');
                $job = array('token' => bin2hex(random_bytes(16)), 'branch_id' => $branch['id'], 'session_id' => get_session_id(), 'class_id' => $class,
                    'template' => $template, 'announcement' => $announcement, 'date' => $date, 'recipient' => $target, 'ids' => array_column($students, 'id'), 'next' => 0,
                    'accepted' => 0, 'failed' => 0, 'skipped' => 0, 'last' => '');
                $this->session->set_userdata('wa_broadcast_job', $job);
                $this->reply($this->progress($job));
            } elseif ($action === 'step') {
                $this->step($branch);
            } elseif ($action === 'cancel') {
                $job = $this->session->userdata('wa_broadcast_job');
                if (!$job || $job['branch_id'] != $branch['id'] || !hash_equals($job['token'], (string) $this->input->post('token'))) throw new RuntimeException('Broadcast session expired.');
                $this->session->unset_userdata('wa_broadcast_job');
                $this->reply(array('cancelled' => true));
            } else throw new RuntimeException('Invalid action.');
        } catch (RuntimeException $e) {
            $this->reply(array('error' => $e->getMessage()), 422);
        }
    }

    private function progress($job)
    {
        return array_intersect_key($job, array_flip(array('token', 'next', 'accepted', 'failed', 'skipped', 'last'))) + array('template_id' => $job['template']['id'], 'total' => count($job['ids']), 'wallet' => $this->wallet($job['branch_id']));
    }

    private function step($branch)
    {
        // The CI session lock serializes requests; the expected index prevents replay sends.
        $job = $this->session->userdata('wa_broadcast_job');
        if (!$job || $job['branch_id'] != $branch['id'] || !hash_equals($job['token'], (string) $this->input->post('token'))) throw new RuntimeException('Broadcast session expired. Reload the page.');
        if ($job['session_id'] != get_session_id()) throw new RuntimeException('Return to the academic session in which this broadcast was started.');
        if ($job['template'] !== ($this->broadcast->templates()[$job['template']['id']] ?? null)) throw new RuntimeException('Template changed. Reload the page.');
        $this->checkSettings($branch, $job['template']);
        if ((int) $this->input->post('next') !== $job['next'] || $job['next'] >= count($job['ids'])) { $this->reply($this->progress($job)); return; }
        $students = $this->broadcast->students($branch['id'], $job['class_id'], array($job['ids'][$job['next']]));
        $status = 'skipped';
        $message = 'Student no longer active in this class.';
        if ($students) {
            $s = $students[0];
            $values = $this->broadcast->values($s, $branch, $job['date'], $job['announcement'] ?? null);
            $phone = $this->whatsapp_model->format_number($job['recipient'] === 'parent' ? $s['parent_mobile'] : $s['mobileno']);
            $message = $s['student_name'] . ': ';
            if ($values['pending'] !== null && $values['pending'] <= 0) $message .= 'Skipped — no pending fees.';
            elseif (!$phone) $message .= 'Skipped — missing or invalid mobile number.';
            elseif (in_array('', $values['parameters'], true)) $message .= 'Skipped — a required database value is missing.';
            else {
                $ref = 'broadcast_' . $job['token'] . '_' . $job['next'];
                if (!$this->waWallet->reserve($branch['id'], $ref, $job['template']['price'])) {
                    throw new RuntimeException('Broadcast paused. Check your wallet balance and resume after topping up.');
                }
                $r = null;
                try {
                    $url = trim((string) $branch['whatsapp_api_url']) ?: 'https://waba.kkwebmart.in/api/v1';
                    $r = $this->whatsapp_model->send_direct($url, trim($branch['whatsapp_api_key']), $phone,
                        $job['template']['name'], $values['parameters'], $branch['id'], $job['template']['language']);
                } catch (Throwable $e) {
                    log_message('error', 'WhatsApp broadcast request failed for ' . $ref);
                    $r = ['status' => false, 'http_code' => 0, 'queue_id' => 0];
                } finally {
                    if (!$this->waWallet->finishSend($branch['id'], $ref, !empty($r['status']))) {
                        log_message('error', 'WhatsApp broadcast wallet settlement failed for ' . $ref);
                    }
                }
                $status = $r['status'] ? 'accepted' : 'failed';
                $message .= $r['status'] ? 'Accepted by WhatsApp provider.' : 'Not confirmed by provider (HTTP ' . $r['http_code'] . ', log #' . $r['queue_id'] . ').';
            }
        }
        $job[$status]++;
        $job['next']++;
        $job['last'] = $message;
        $this->session->set_userdata('wa_broadcast_job', $job);
        $this->reply($this->progress($job));
    }
}
