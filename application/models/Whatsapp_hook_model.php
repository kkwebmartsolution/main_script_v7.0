<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'models/Whatsapp_ai_model.php';

class Whatsapp_hook_model extends Whatsapp_ai_model
{
    const SITE = 'https://schools.kkwebmart.in/';
    const EVENT = 'message.received';

    public function callbackUrl($branch)
    {
        return self::SITE.'whatsapp_ai/webhook/'.(int)$branch;
    }

    private function hook($branch)
    {
        if (!$this->db->table_exists('wa_ai_hooks')) return [];
        return $this->db->get_where('wa_ai_hooks', ['branch_id'=>$branch])->row_array() ?: [];
    }

    public function summary($branch)
    {
        $logs = $this->db->table_exists('wa_ai_inbox') ? $this->db->select('created_at,status,phone_tail')
            ->order_by('id','DESC')->limit(20)->get_where('wa_ai_inbox',['branch_id'=>$branch])->result_array() : [];
        return ['url'=>$this->callbackUrl($branch), 'linked'=>(bool)$this->hook($branch), 'logs'=>$logs,
            'live'=>base_url() === self::SITE];
    }

    protected function request($key, $path, $method='GET', $body=null)
    {
        $url = $path === 'responses' ? 'https://api.openai.com/v1/responses' : self::URL.$path;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4,
            CURLOPT_TIMEOUT=>15, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json','Accept: application/json']
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_errno($ch);
        curl_close($ch);
        $json = json_decode((string)$response,true);
        $result = $path === 'responses' ? $json : ($json['data'] ?? null);
        if ($error || $code < 200 || $code >= 300 || !is_array($result)) {
            $provider = $path === 'responses' ? 'OpenAI' : 'WhatsApp';
            throw new RuntimeException($provider.($error ? ' cURL '.$error : ' HTTP '.$code), $code);
        }
        return $result;
    }

    public function manage($branch,$action)
    {
        if (!$this->db->query('SELECT GET_LOCK(?, 0) AS acquired',['ramom-wa-hook'])->row()->acquired) {
            throw new RuntimeException('Another webhook update is running.');
        }
        try {
            return $this->changeHook($branch,$action);
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)',['ramom-wa-hook']);
        }
    }

    private function changeHook($branch,$action)
    {
        $row = $this->row($branch);
        if (empty($row['wa_key'])) throw new RuntimeException('Save the WhatsApp key first.');
        $key = $this->open($row['wa_key'],$branch.':wa_key');
        $me = $this->request($key,'/me');
        $account = $me['account']['id'] ?? '';
        if (!$account || !in_array('webhooks:manage',$me['key']['scopes'] ?? [],true)) {
            throw new RuntimeException('Saved key needs webhooks:manage.');
        }
        $link = $this->hook($branch);
        if ($link && $link['account_id'] !== $account) throw new RuntimeException('Restore the original WhatsApp account key.');
        $url = $this->callbackUrl($branch);
        $remote = null;
        foreach ($this->request($key,'/webhooks') as $item) {
            if (($item['url'] ?? '') === $url) {
                if ($remote) throw new RuntimeException('Duplicate endpoints. Review them in the SaaS first.');
                $remote = $item;
            }
        }
        if ($remote && (!$link || $remote['id'] !== $link['hook_id'])) {
            throw new RuntimeException('Endpoint exists without a matching local secret. Check backup or SaaS.');
        }
        if ($action === 'status') {
            if (!$remote) return $link ? 'Remote endpoint missing. Disconnect to clear the local link.' : 'Not registered.';
            return $remote['is_active'] && in_array(self::EVENT,$remote['events'],true)
                ? 'Active on WhatsApp. Check the logs for delivery.' : 'Inactive. Disconnect and register again.';
        }
        if (base_url() !== self::SITE) throw new RuntimeException('Manage webhooks on the live school domain.');
        if ($action === 'disconnect' && $link) {
            if ($remote) {
                $deleted = $this->request($key,'/webhooks/'.rawurlencode($link['hook_id']),'DELETE');
                if (empty($deleted['deleted'])) throw new RuntimeException('Disconnect not confirmed.');
            } else {
                foreach ($this->request($key,'/webhooks') as $item) {
                    if ($item['id'] === $link['hook_id']) throw new RuntimeException('Remote URL changed. Review it in the SaaS.');
                }
            }
            $this->db->delete('wa_ai_hooks',['branch_id'=>$branch]);
            $this->db->where(['branch_id'=>$branch,'status'=>'queued'])->update('wa_ai_inbox',['status'=>'disconnected','payload'=>null]);
            return 'Webhook disconnected.';
        }
        if ($action !== 'register' || $link) throw new RuntimeException('Check the current registration first.');
        if (array_diff(['contacts:read','messages:send'],$me['key']['scopes'])) throw new RuntimeException('Enable contacts:read and messages:send.');
        $this->install();
        if ($this->db->get_where('wa_ai_hooks',['account_id'=>$account])->num_rows()) {
            throw new RuntimeException('This account is already linked to another branch.');
        }
        $created = $this->request($key,'/webhooks','POST',['url'=>$url,'events'=>[self::EVENT]]);
        if (empty($created['secret']) || empty($created['id'])) throw new RuntimeException('Missing webhook ID or secret. Check SaaS.');
        $record = ['branch_id'=>$branch,'hook_id'=>$created['id'],'account_id'=>$account,
            'signing_key'=>$this->seal($created['secret'],$branch.':hook')];
        if (!$this->db->insert('wa_ai_hooks',$record)) {
            $this->request($key,'/webhooks/'.rawurlencode($created['id']),'DELETE');
            throw new RuntimeException('Could not store registration.');
        }
        return 'Webhook registered. Keep the CLI worker running.';
    }

    public function receive($branch,$raw,$id,$signature)
    {
        if (strlen($raw)>262144 || !preg_match('/^t=(\d{10}),v1=([a-f0-9]{64})$/iD',$signature,$m) ||
            abs(time()-(int)$m[1])>300) return 403;
        $hook = $this->hook($branch);
        if (!$hook || $hook['hook_id'] !== $id) return 403;
        $secret = $this->open($hook['signing_key'],$branch.':hook');
        if (!hash_equals(hash_hmac('sha256',$m[1].'.'.$raw,$secret),strtolower($m[2]))) return 403;
        $event = json_decode($raw,true);
        $data = $event['data'] ?? [];
        if (($event['account_id'] ?? '') !== $hook['account_id'] || ($event['event'] ?? '') !== self::EVENT ||
            empty($data['whatsapp_message_id']) || empty($data['contact_id'])) return 400;
        $row = $this->row($branch);
        $hash = hash('sha256',$data['whatsapp_message_id']);
        $text = trim((string)($data['text'] ?? ''));
        $status = 'queued';
        if (empty($row['auto_reply'])) $status = 'auto reply off';
        elseif (($data['content_type'] ?? '') !== 'text' || $text === '' || strlen($text)>2048) {
            $status = 'unsupported message';
        }
        $payload = $status === 'queued' ? $this->seal(json_encode([
            $data['contact_id'], $text, self::phone($data['sender_phone'] ?? '')
        ]),$branch.':'.$hash) : null;
        $ok = $this->db->query('INSERT INTO wa_ai_inbox (branch_id,hook_id,message_hash,payload,status)
            VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',[$branch,$id,$hash,$payload,$status]);
        return $ok ? 200 : 503;
    }

    public static function phone($value)
    {
        $digits = preg_replace('/[\s().-]/','',(string)$value);
        return preg_match('/^(?:\+?91|0)?([6-9][0-9]{9})$/D',$digits,$m) ? '+91'.$m[1] : '';
    }

    // Only current enrolments linked to the verified phone can reach the fee model.
    private function identity($branch,$phone)
    {
        $session = (int)get_global_setting('session_id');
        if (!$phone || !$session) return [];
        $rows = $this->db->select('e.id, s.first_name, s.mobileno, p.id AS guardian_id, p.mobileno AS guardian')->from('enroll e')
            ->join('student s','s.id=e.student_id')
            ->join('parent p','p.id=s.parent_id AND p.branch_id=e.branch_id AND p.active=1','left')
            ->where(['e.branch_id'=>$branch,'e.session_id'=>$session,'s.active'=>1])
            ->order_by('e.id')->get()->result_array();
        $students = $children = $parents = [];
        foreach ($rows as $row) {
            if (self::phone($row['mobileno']) === $phone) $students[$row['id']] = $row['first_name'];
            if (self::phone($row['guardian']) === $phone) {
                $children[$row['id']] = $row['first_name'];
                $parents[$row['guardian_id']] = true;
            }
        }
        if (!$children && !$students) return [];
        // One guardian may have several children. Never combine unrelated families.
        if (count($parents)>1 || ($children && array_diff_key($students,$children)) ||
            (!$children && count($students)>1)) return ['role'=>'ambiguous'];
        return ['role'=>$children?'guardian':'student','enrollments'=>$children ?: $students];
    }

    private function feeReply($identity)
    {
        $this->load->model('Whatsapp_broadcast_model','fee_reader');
        $balances = [];
        foreach ($identity['enrollments'] as $enroll=>$name) {
            $amount = $this->fee_reader->pending((int)$enroll);
            $label = $identity['role']==='student' ? 'Aapki pending fees' : $name;
            $balances[] = $label.': ₹'.number_format($amount,2);
        }
        return "*Current session • Pending fees*\n".implode("\n",$balances).
            "\n\nTransport included. Fine alag hai. Isme aage ki unpaid instalments bhi shamil ho sakti hain.";
    }

    private function schoolReply($identity,$text,$sender,$row,$branch)
    {
        if ($identity['role']==='ambiguous') return 'Is number par multiple records hain. Verification ke liye school office se contact karein.';
        if (preg_match('/\b(?:fees?|fis|dues?|pending|outstanding|balance|baki|baaki|bakaya|paisa|paise|payment|install?ments?)\b|फीस|फ़ीस|बकाया|बाकी|शुल्क|বকেয়া|ফি/iu',$text)) {
            if (!$sender) return 'Sender verification pending hai. School office se contact karein.';
            return $this->feeReply($identity);
        }
        $help = 'Current session ki pending fees dekhne ke liye *Fees* likhein. Baaki sawaalon ke liye school office se contact karein.';
        if (!preg_match('/^(?:hi+|hey|hello|help|namaste|namaskar|नमस्ते|हेलो|नमस्कार|hello sir|good (?:morning|afternoon|evening))[\s!.?🙏👋]*$/iuD',$text)) return $help;
        $greeting = 'Namaste! School WhatsApp desk par aapka swagat hai.';
        try {
            $ai = $this->open($row['ai_key'],$branch.':ai_key');
            $answer = $this->request($ai,'responses','POST',[
                'model'=>$row['model'], 'store'=>false, 'max_output_tokens'=>60,
                'instructions'=>'Welcome a school '.$identity['role'].' to the school WhatsApp desk in one short Hinglish sentence. Only greet. No names, links, numbers, capabilities, questions or bookings.',
                'input'=>$text
            ]);
            foreach ($answer['output'] ?? [] as $output) {
                foreach ($output['content'] ?? [] as $part) {
                    $line = trim($part['text'] ?? '');
                    if (($part['type'] ?? '')==='output_text' && ($answer['status'] ?? '')==='completed' &&
                        $line!=='' && strlen($line)<240 && !preg_match('~https?://|www\.|\d|booking~i',$line)) $greeting=$line;
                }
            }
        } catch (RuntimeException $e) {
            // A provider outage must not prevent access to the local fees command.
        }
        return $greeting."\n\n".$help;
    }

    private function reply($job, &$tail)
    {
        $branch = $job['branch_id'];
        $row = $this->row($branch);
        $link = $this->hook($branch);
        if (empty($row['auto_reply']) || ($link['hook_id'] ?? '') !== $job['hook_id']) return 'paused';
        $wa = $this->open($row['wa_key'],$branch.':wa_key');
        $me = $this->request($wa,'/me');
        if (($me['account']['id'] ?? '') !== $link['account_id']) return 'wrong account';
        $payload = json_decode($this->open($job['payload'],$branch.':'.$job['message_hash']),true);
        [$contact,$text] = $payload;
        $sender = $payload[2] ?? '';
        $person = $this->request($wa,'/contacts/'.rawurlencode($contact));
        if (($person['id'] ?? '') !== $contact) return 'invalid contact';
        $phone = self::phone($person['phone'] ?? '');
        if ($sender && $sender !== $phone) return 'sender mismatch';
        $identity = $this->identity($branch,$phone);
        if (!$identity) return 'unregistered';
        $tail = substr($phone,-4);
        $reply = $this->schoolReply($identity,$text,$sender,$row,$branch);
        $current = $this->row($branch);
        if (empty($current['auto_reply']) || ($this->hook($branch)['hook_id'] ?? '') !== $job['hook_id']) return 'paused';
        $sent = $this->request($wa,'/messages','POST',['type'=>'text','to'=>$phone,'text'=>$reply]);
        return !empty($sent['message_id']) ? 'send accepted' : 'check delivery';
    }

    public function checkWorker()
    {
        if (!function_exists('curl_init')) throw new RuntimeException('Enable PHP cURL for CLI.');
        if (!$this->db->table_exists('wa_ai_hooks')) return 0;
        $hooks = $this->db->get('wa_ai_hooks')->result_array();
        foreach ($hooks as $hook) {
            $this->open($hook['signing_key'],$hook['branch_id'].':hook');
        }
        return count($hooks);
    }

    public function listen(callable $stopping)
    {
        $this->checkWorker();
        if (!$this->db->table_exists('wa_ai_inbox')) {
            throw new RuntimeException('Save WhatsApp AI settings or import application/whatsapp_ai.sql first.');
        }
        $maintenance = 0;
        while (!$stopping()) {
            $due = time() >= $maintenance;
            if ($due) $maintenance = time() + 60;
            if (!$this->work($due, 1)) sleep(1);
        }
    }

    public function work($maintenance=true, $limit=20)
    {
        if (!$this->db->table_exists('wa_ai_inbox')) return 0;
        if ($maintenance) {
            $this->db->query("DELETE FROM wa_ai_inbox WHERE created_at < NOW() - INTERVAL 30 DAY");
            $this->db->query("UPDATE wa_ai_inbox SET payload=NULL,status='expired' WHERE status IN ('queued','processing') AND created_at < NOW() - INTERVAL 15 MINUTE");
        }
        $query = $this->db->where('created_at >= NOW() - INTERVAL 15 MINUTE', null, false)
            ->order_by('id')->limit($limit)->get_where('wa_ai_inbox',['status'=>'queued']);
        if (!$query) throw new RuntimeException('WhatsApp inbox unavailable.');
        $jobs = $query->result_array();
        if ($jobs) $this->checkWorker();
        foreach ($jobs as $job) {
            $this->db->where(['id'=>$job['id'],'status'=>'queued'])->update('wa_ai_inbox',['status'=>'processing','payload'=>null]);
            if (!$this->db->affected_rows()) continue;
            $tail = null;
            try {
                $status = $this->reply($job,$tail);
            } catch (RuntimeException $e) {
                $status = preg_match('/^(WhatsApp|OpenAI) (HTTP|cURL) \d+$/D',$e->getMessage()) ? $e->getMessage() : 'check stored keys';
            }
            $this->db->where('id',$job['id'])->update('wa_ai_inbox',['status'=>$status,'phone_tail'=>$tail]);
        }
        return count($jobs);
    }
}
