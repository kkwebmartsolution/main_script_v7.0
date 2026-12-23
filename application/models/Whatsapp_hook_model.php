<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'models/Whatsapp_ai_model.php';
require_once APPPATH.'models/Whatsapp_wallet_model.php';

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
        $logs = $this->db->table_exists('wa_ai_inbox') ? $this->db->select('UNIX_TIMESTAMP(created_at) AS received,status,phone_tail',false)
            ->order_by('id','DESC')->limit(20)->get_where('wa_ai_inbox',['branch_id'=>$branch])->result_array() : [];
        $ist = new DateTimeZone('Asia/Kolkata');
        foreach ($logs as $i=>$log) {
            $logs[$i]['created_at'] = (new DateTimeImmutable('@'.$log['received']))->setTimezone($ist)->format('Y-m-d H:i:s');
        }
        return ['url'=>$this->callbackUrl($branch), 'linked'=>(bool)$this->hook($branch),
            'shared_linked'=>(int)$branch===0 ? (bool)$this->hook(0) : (bool)$this->hook(0),
            'using_custom_wa'=>(int)$branch>0 && $this->keySource($branch,'wa')==='custom',
            'logs'=>$logs, 'live'=>base_url() === self::SITE];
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
        $branch = (int)$branch;
        if ($branch > 0 && $action === 'register' && $this->keySource($branch,'wa') !== 'custom') {
            throw new RuntimeException('This school uses the global default WhatsApp number via the Shared Global Webhook (/webhook/0). Add a custom WhatsApp API key to register a separate webhook.');
        }
        $waResolved = $this->resolveKey($branch,'wa');
        if ($waResolved['key'] === '') throw new RuntimeException($branch === 0 ? 'Save the default WhatsApp key first.' : 'Save the custom WhatsApp key first.');
        $key = $waResolved['key'];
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
            $this->db->where('branch_id',$branch)->where_in('status',['queued','processing','recovering'])
                ->update('wa_ai_inbox',['status'=>'disconnected','payload'=>null]);
            return $branch === 0 ? 'Shared webhook disconnected.' : 'Webhook disconnected.';
        }
        if ($action !== 'register' || $link) throw new RuntimeException('Check the current registration first.');
        if (array_diff(['contacts:read','messages:send'],$me['key']['scopes'])) throw new RuntimeException('Enable contacts:read and messages:send.');
        $this->install();
        if ($this->db->get_where('wa_ai_hooks',['account_id'=>$account])->num_rows()) {
            throw new RuntimeException('This account is already linked to another webhook.');
        }
        $created = $this->request($key,'/webhooks','POST',['url'=>$url,'events'=>[self::EVENT]]);
        if (empty($created['secret']) || empty($created['id'])) throw new RuntimeException('Missing webhook ID or secret. Check SaaS.');
        $record = ['branch_id'=>$branch,'hook_id'=>$created['id'],'account_id'=>$account,
            'signing_key'=>$this->seal($created['secret'],$branch.':hook')];
        if (!$this->db->insert('wa_ai_hooks',$record)) {
            $this->request($key,'/webhooks/'.rawurlencode($created['id']),'DELETE');
            throw new RuntimeException('Could not store registration.');
        }
        return $branch === 0 ? 'Shared global webhook registered. Keep the CLI worker running.' : 'Webhook registered. Keep the CLI worker running.';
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
        $branch = (int)$branch;
        $row = $this->row($branch);
        $hash = hash('sha256',$data['whatsapp_message_id']);
        $text = trim((string)($data['text'] ?? ''));
        $status = 'queued';
        // Shared global webhook (branch 0) checks auto_reply per resolved school inside the worker.
        if ($branch > 0 && empty($row['auto_reply'])) $status = 'auto reply off';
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
            ->order_by('e.id')->get();
        $students = $children = $parents = [];
        while ($row = $rows->unbuffered_row('array')) {
            if (self::phone($row['mobileno']) === $phone) $students[$row['id']] = $row['first_name'];
            if (self::phone($row['guardian']) === $phone) {
                $children[$row['id']] = $row['first_name'];
                $parents[$row['guardian_id']] = true;
            }
        }
        $rows->free_result();
        if (!$children && !$students) return [];
        // One guardian may have several children. Never combine unrelated families.
        if (count($parents)>1 || ($children && array_diff_key($students,$children)) ||
            (!$children && count($students)>1)) return ['role'=>'ambiguous'];
        return ['role'=>$children?'guardian':'student','enrollments'=>$children ?: $students];
    }

    private function replyLanguage($text)
    {
        if (preg_match('/\p{Bengali}|\b(amar|amaar|koto|kotojon|ache|achhe|baki ache|din toh|nomoskar)\b/iu',$text)) return 'bn';
        if (preg_match('/\p{Devanagari}/u',$text)) return 'hi';
        if (preg_match('/\b(namaste|namaskar|dhanyavaad|dhanyawad|shukriya|thik|theek|alvida|madad|meri|mera|mere|mujhe|humara|hamari|kitn[aei]|kitnee|kya|bata|bta|btao|dikha|bhej|chahiye|chahie|kaise|karein|pata|btaana|bhugtan|hamara|apna|apni|apne|hindi|kaun|konsa|konsi|batao|bataye|bataiye|dikhao|bhejo|hai|hain|h[uo]a|hui|ki|ka|kaa|jamaa?|bhari|bhara|baaki|baki|bakaya|paisa|paise|fis|nahi|karo)\b/i',$text)) return 'hinglish';
        return 'en';
    }

    private function replyCopy($lang)
    {
        $messages = [
            'en'=>[
                'title'=>'Current session fees', 'pending'=>'Pending', 'paid'=>'Paid', 'transport'=>'Transport',
                'greeting'=>'Hello! Welcome to the school WhatsApp desk.',
                'help'=>'Type *Fees* for paid and pending fees or *Exam* for published results.',
                'ambiguous'=>'This number matches multiple records. Please contact the school office for verification.',
                'verify'=>'Sender verification is pending. Please contact the school office.',
                'error'=>'Fee details are unavailable right now. Please type *Fees* again later or contact the school office.',
            ],
            'hinglish'=>[
                'title'=>'Is session ki fees', 'pending'=>'Baaki fees', 'paid'=>'Jama fees', 'transport'=>'Transport',
                'greeting'=>'Namaste! School WhatsApp desk par aapka swagat hai.',
                'help'=>'Jama aur baaki fees ke liye *Fees* aur result ke liye *Exam* likhein.',
                'ambiguous'=>'Is number par multiple records hain. Verification ke liye school office se contact karein.',
                'verify'=>'Sender verification pending hai. School office se contact karein.',
                'error'=>'Abhi fees ki details nahi mil pa rahi hain. Thodi der baad *Fees* dobara likhein ya school office se contact karein.',
            ],
            'hi'=>[
                'title'=>'इस सत्र की फीस', 'pending'=>'बकाया फीस', 'paid'=>'जमा फीस', 'transport'=>'परिवहन',
                'greeting'=>'नमस्ते! स्कूल के व्हाट्सऐप पर आपका स्वागत है।',
                'help'=>'जमा और बकाया फीस के लिए *फीस* और परिणाम के लिए *परीक्षा* लिखें।',
                'ambiguous'=>'यह नंबर कई रिकॉर्ड से जुड़ा है। सत्यापन के लिए स्कूल कार्यालय से संपर्क करें।',
                'verify'=>'आपके नंबर का सत्यापन बाकी है। स्कूल कार्यालय से संपर्क करें।',
                'error'=>'अभी फीस का विवरण उपलब्ध नहीं है। थोड़ी देर बाद *फीस* लिखें या स्कूल कार्यालय से संपर्क करें।',
            ],
            'bn'=>[
                'title'=>'চলতি শিক্ষাবর্ষের ফি', 'pending'=>'বকেয়া ফি', 'paid'=>'জমা ফি', 'transport'=>'পরিবহন',
                'greeting'=>'নমস্কার! স্কুলের হোয়াটসঅ্যাপে স্বাগতম।',
                'help'=>'জমা ও বকেয়া ফি জানতে *ফি* এবং ফলাফল দেখতে *পরীক্ষা* লিখুন।',
                'ambiguous'=>'এই নম্বরটি একাধিক রেকর্ডের সঙ্গে যুক্ত। যাচাইয়ের জন্য স্কুল অফিসে যোগাযোগ করুন।',
                'verify'=>'আপনার নম্বর এখনও যাচাই করা হয়নি। স্কুল অফিসে যোগাযোগ করুন।',
                'error'=>'এখন ফি-এর বিবরণ পাওয়া যাচ্ছে না। কিছুক্ষণ পরে *ফি* লিখুন বা স্কুল অফিসে যোগাযোগ করুন।',
            ],
        ];
        return $messages[$lang];
    }

    private function feeReply($identity,$copy)
    {
        $this->load->model('Whatsapp_broadcast_model','fee_reader');
        $title = '*'.$copy['title'].'*';
        $page = $title;
        $pages = [];
        foreach ($identity['enrollments'] as $enroll=>$name) {
            $child = $identity['role']==='guardian' ? "\n\n*".$name.'*' : '';
            $prefix = $child;
            $summary = $this->fee_reader->feeBreakdown((int)$enroll,$copy['transport']);
            foreach ($summary as $section=>$types) {
                $heading = "\n\n*".$copy[$section].' • ₹'.number_format(array_sum($types),2).'*';
                $prefix .= $heading;
                $items = [];
                foreach ($types as $type=>$amount) {
                    if (round($amount,2)!=0) $items[] = "\n• ".$type.' — ₹'.number_format($amount,2);
                }
                foreach ($items ?: [''] as $item) {
                    if (strlen($page.$prefix.$item)>3900) {
                        $pages[] = $page;
                        $page = $title.$child.$heading;
                    } else {
                        $page .= $prefix;
                    }
                    $page .= $item;
                    $prefix = '';
                }
            }
        }
        $pages[] = $page;
        return $pages;
    }

    // Only whole, recognized social messages can reach the language model.
    private function smallTalk($text,$lang,$copy,$row,$branch)
    {
        $clean = trim(preg_replace('/[\p{P}\p{S}\x{FE0F}\x{200D}\s]+/u',' ',$text));
        if ($clean==='') return null;
        $patterns = [
            'thanks'=>'(?:(?:ok(?:ay)?|many|a big|bahut|bohot|बहुत|অনেক) )?(?:thank(?:s+| ?you+| u+|s a lot)|thx|tnx|ty|shukriya|dhanyavaad|dhanyawad|धन्यवाद|शुक्रिया|ধন্যবাদ)(?: so much| very much| a lot| for (?:the )?(?:help|info|details|fee details|fees update))?(?: sir| ma am| mam| bro| ji)?',
            'ack'=>'ok+(?:ay)?|got it|understood|sure|great|perfect|theek(?: hai)?|thik(?: hai)?|ठीक(?: है)?|ठीक है जी|ঠিক আছে',
            'bye'=>'bye+|good ?bye|good night|see you|alvida|शुभ रात्रि|अलविदा|বিদায়|শুভ রাত্রি',
            'well'=>'(?:hi |hello )?how are you(?: doing)?|kaise ho|aap kaise hain|आप कैसे हैं|कैसे हो|কেমন আছেন',
            'hello'=>'hi+|hey+|hello+|namaste|namaskar|নমস্কার|হ্যালো|नमस्कार|नमस्ते|हेलो|hello sir|good (?:morning|afternoon|evening)',
        ];
        foreach ($patterns as $intent=>$pattern) {
            if (!preg_match('~^(?:'.$pattern.')$~iuD',$clean)) continue;
            $fallback = [
                'thanks'=>['en'=>'You’re welcome! Glad I could help. 😊','hinglish'=>'Aapka swagat hai! Madad karke khushi hui. 😊','hi'=>'आपकी मदद करके खुशी हुई! 😊','bn'=>'আপনাকে সাহায্য করতে পেরে ভালো লাগল! 😊'],
                'ack'=>['en'=>'All right! 👍','hinglish'=>'Theek hai! 👍','hi'=>'ठीक है! 👍','bn'=>'ঠিক আছে! 👍'],
                'bye'=>['en'=>'Take care! 👋','hinglish'=>'Apna khayal rakhein! 👋','hi'=>'अपना ख्याल रखिए! 👋','bn'=>'ভালো থাকবেন! 👋'],
                'well'=>['en'=>'I’m doing well, thanks for asking!','hinglish'=>'Main theek hoon, shukriya!','hi'=>'मैं ठीक हूँ, पूछने के लिए धन्यवाद!','bn'=>'ভালো আছি, ধন্যবাদ!'],
            ];
            $line = $fallback[$intent][$lang] ?? $copy['greeting'];
            $language = ['en'=>'English','hi'=>'Hindi in Devanagari','hinglish'=>'Hinglish in Latin script','bn'=>'Bengali'][$lang];
            try {
                $ai = $this->resolveKey($branch,'ai')['key'];
                if ($ai === '') throw new RuntimeException('AI key missing');
                $answer = $this->request($ai,'responses','POST',[
                    'model'=>$this->resolveModel($branch), 'store'=>false, 'max_output_tokens'=>60,
                    'instructions'=>'You are a warm school WhatsApp receptionist. Respond in '.$language.' to this social message in one short natural sentence. At most one emoji. For gratitude, acknowledge warmly. For OK, acknowledge briefly. For farewell, wish them well. Only greet on a greeting. No follow-up questions, advice, fees, school facts, promises, names, links or numbers.',
                    'input'=>$clean
                ]);
                foreach ($answer['output'] ?? [] as $output) {
                    foreach ($output['content'] ?? [] as $part) {
                        $candidate = trim($part['text'] ?? '');
                        if (($part['type'] ?? '')==='output_text' && ($answer['status'] ?? '')==='completed' &&
                            $candidate!=='' && strlen($candidate)<240 &&
                            !preg_match('~[\r\n?@₹]|\p{N}|https?://|www\.|booking|fees?|फीस|ফি~iu',$candidate)) $line=$candidate;
                    }
                }
            } catch (Throwable $e) {
                // Keep the matching local reply if the provider is unavailable.
            }
            return $intent==='hello' ? $line."\n\n".$copy['help'] : $line;
        }
        return null;
    }

    private function resolveSharedBranch($phone)
    {
        if (!$this->db->table_exists('wa_ai_settings')) return null;
        $candidates = $this->db->select('branch_id,wa_key')->from('wa_ai_settings')
            ->where('branch_id >',0)->where('auto_reply',1)->get()->result_array();
        $matches = [];
        foreach ($candidates as $cand) {
            $candBranch = (int)$cand['branch_id'];
            // Schools with their own registered custom webhook stay isolated on their own number.
            if ($this->hook($candBranch)) continue;
            $id = $this->identity($candBranch,$phone);
            if ($id) $matches[] = ['branch'=>$candBranch,'identity'=>$id];
        }
        if (!$matches) return null;
        if (count($matches) > 1) return ['ambiguous'=>true];
        return $matches[0];
    }

    private function schoolReply($identity,$text,$sender,$row,$branch,&$feeFailed,$hookId='')
    {
        $lang = $this->replyLanguage($text);
        $copy = $this->replyCopy($lang);
        if ($identity['role']==='ambiguous') return $copy['ambiguous'];
        $number = preg_match('/^[0-9]{1,4}$/D',$text);
        if ($number || preg_match('/^(?:exam(?:ination)?s?(?: results?)?|results?|report card|marks|mera result|result dikhao|परीक्षा|परिणाम|रिजल्ट|परीक्षा परिणाम|পরীক্ষা|ফলাফল)[\s.!?]*$/iuD',$text)) {
            if (!$sender) return $copy['verify'];
            try {
                if (!$this->db->table_exists('wa_ai_exam_menu')) $this->install();
                $this->load->model('Whatsapp_exam_model','exam_chat');
                $activeHook = $hookId !== '' ? $hookId : ($this->hook($branch)['hook_id'] ?? '');
                $key = hash('sha256',$branch.':'.$activeHook.':'.$sender);
                return $this->exam_chat->respond($key,$branch,$identity['enrollments'],$lang,$number ? (int)$text : null);
            } catch (Throwable $e) {
                error_log('WhatsApp exam lookup failed: '.get_class($e).' in '.basename($e->getFile()).':'.$e->getLine());
                return 'Results are temporarily unavailable. Please send *Exam* again later.';
            }
        }
        $social = $this->smallTalk($text,$lang,$copy,$row,$branch);
        if ($social!==null) return $social;
        $feeCommand = preg_match('/^\s*(?:pending|paid|balance|dues?|payment|transport|discount|outstanding|unpaid)\s*[.!?]*$/iuD',$text);
        if ($feeCommand || preg_match('/\b(?:fees?|fis|tuition|dues|bakaya|install?ments?|(?:paid|pending|outstanding|unpaid) (?:balance|amount)|payment history|how much (?:have i paid|do i owe|is pending|is due)|kitn[ai] (?:baaki|baki|jama|pending)|(?:meri|mera|kitna|kitni) (?:balance|pending|paid|payment|jama|baaki|baki)|(?:my|school) (?:balance|payment|discount))\b|फीस|फ़ीस|बकाया|बाकी|शुल्क|जमा|भुगतान|पैसे|बक़ाया|বকেয়া|বকেয়া|বাকি|জমা|ফি/iu',$text)) {
            if (!$sender) return $copy['verify'];
            // CI's debug page would terminate the entire Supervisor listener.
            $debug = $this->db->db_debug;
            $this->db->db_debug = false;
            try {
                return $this->feeReply($identity,$copy);
            } catch (Throwable $e) {
                $feeFailed = true;
                error_log('WhatsApp fee lookup failed: '.get_class($e).' in '.basename($e->getFile()).':'.$e->getLine().' DB '.(int)$this->db->error()['code']);
                return $copy['error'];
            } finally {
                $this->db->db_debug = $debug;
            }
        }
        if (preg_match('/^\s*(?:help|what can you do|madad|मदद|সাহায্য)[\s!.?]*$/iuD',$text)) return $copy['help'];
        return [
            'en'=>'I can only help with *Fees* and *Exam* results here. For other school questions, please contact the office.',
            'hinglish'=>'Main sirf *Fees* aur *Exam* results mein madad kar sakta hoon. Baaki sawaalon ke liye school office se contact karein.',
            'hi'=>'यहाँ सिर्फ़ *फीस* और *परीक्षा* के परिणाम उपलब्ध हैं। अन्य सवालों के लिए स्कूल कार्यालय से संपर्क करें।',
            'bn'=>'এখানে শুধু *ফি* ও *পরীক্ষা*র ফলাফল জানা যায়। অন্য বিষয়ে স্কুল অফিসে যোগাযোগ করুন।',
        ][$lang];
    }

    private function reply($job, &$tail)
    {
        $hookBranch = (int)$job['branch_id'];
        $isShared = $hookBranch === 0;
        $link = $this->hook($hookBranch);
        if (($link['hook_id'] ?? '') !== $job['hook_id']) return 'paused';
        if (!$isShared) {
            $row = $this->row($hookBranch);
            if (empty($row['auto_reply'])) return 'paused';
        }
        $wa = $this->resolveKey($hookBranch,'wa')['key'];
        if ($wa === '') return 'missing key';
        $me = $this->request($wa,'/me');
        if (($me['account']['id'] ?? '') !== $link['account_id']) return 'wrong account';
        $payload = json_decode($this->open($job['payload'],$hookBranch.':'.$job['message_hash']),true);
        [$contact,$text] = $payload;
        $sender = $payload[2] ?? '';
        $person = $this->request($wa,'/contacts/'.rawurlencode($contact));
        if (($person['id'] ?? '') !== $contact) return 'invalid contact';
        $phone = self::phone($person['phone'] ?? '');
        if ($sender && $sender !== $phone) return 'sender mismatch';
        if ($isShared) {
            $resolved = $this->resolveSharedBranch($phone);
            if (!$resolved) return 'unregistered';
            if (!empty($resolved['ambiguous'])) {
                $tail = substr($phone,-4);
                return 'multiple schools';
            }
            $branch = (int)$resolved['branch'];
            $identity = $resolved['identity'];
            $row = $this->row($branch);
            if (empty($row['auto_reply'])) return 'paused';
        } else {
            $branch = $hookBranch;
            $identity = $this->identity($branch,$phone);
            if (!$identity) return 'unregistered';
        }
        $tail = substr($phone,-4);
        $wallet = new Whatsapp_wallet_model();
        if ($wallet->balance($branch)<Whatsapp_wallet_model::PRICE) {
            if ($isShared) {
                $this->db->where(['id'=>$job['id'],'status'=>$job['status']])
                    ->update('wa_ai_inbox',['branch_id'=>$branch,'phone_tail'=>$tail]);
            }
            return 'low balance';
        }
        $feeFailed = false;
        $reply = $this->schoolReply($identity,$text,$sender,$row,$branch,$feeFailed,$job['hook_id']);
        $current = $this->row($branch);
        if (empty($current['auto_reply']) || ($this->hook($hookBranch)['hook_id'] ?? '') !== $job['hook_id']) return 'paused';
        // Commit the send boundary first. Never replay a possibly accepted POST.
        // For shared webhook messages, assign branch_id as payload is cleared so the school sees its own log.
        $update = ['status'=>'sending','payload'=>null,'phone_tail'=>$tail];
        if ($isShared) $update['branch_id'] = $branch;
        $ok = $this->db->where(['id'=>$job['id'],'status'=>$job['status']])
            ->where('created_at >= NOW() - INTERVAL 15 MINUTE',null,false)
            ->update('wa_ai_inbox',$update);
        if (!$ok || $this->db->affected_rows()!==1) return 'send cancelled';
        foreach ((array)$reply as $index=>$page) {
            $ref = 'reply_'.$job['id'].'_'.$index;
            if (!$wallet->reserve($branch,$ref)) return 'low balance';
            $sent = null;
            try {
                $cta = null;
                if (class_exists('Whatsapp_exam_model',false) || is_file(APPPATH.'models/Whatsapp_exam_model.php')) {
                    require_once APPPATH.'models/Whatsapp_exam_model.php';
                    $cta = Whatsapp_exam_model::extractMarksheetCta($page);
                }
                if ($cta !== null) {
                    try {
                        $sent = $this->request($wa,'/messages','POST',[
                            'type'=>'cta_url','to'=>$phone,'text'=>$cta['body'],
                            'button_label'=>$cta['button_label'],'url'=>$cta['url'],
                        ]);
                    } catch (RuntimeException $e) {
                        // Fall back cleanly to plain text + clickable link if wacrm hasn't deployed cta_url yet.
                        if ($e->getCode() !== 400) throw $e;
                        $sent = $this->request($wa,'/messages','POST',['type'=>'text','to'=>$phone,'text'=>$page]);
                    }
                } else {
                    $sent = $this->request($wa,'/messages','POST',['type'=>'text','to'=>$phone,'text'=>$page]);
                }
            } finally {
                $wallet->finishSend($branch,$ref,!empty($sent['message_id']));
            }
            if (empty($sent['message_id'])) break;
        }
        if ($feeFailed) return !empty($sent['message_id']) ? 'fee lookup failed - fallback accepted' : 'fee lookup failed - check delivery';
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
            $this->db->query("UPDATE wa_ai_inbox SET payload=NULL,status=IF(status='sending','check delivery','expired') WHERE status IN ('queued','processing','recovering','sending') AND created_at < NOW() - INTERVAL 15 MINUTE");
        }
        $query = $this->db->where('created_at >= NOW() - INTERVAL 15 MINUTE', null, false)
            ->where_in('status',['queued','processing','recovering'])->where('payload IS NOT NULL',null,false)
            ->order_by('id')->limit($limit)->get('wa_ai_inbox');
        if (!$query) throw new RuntimeException('WhatsApp inbox unavailable.');
        $jobs = $query->result_array();
        if ($jobs) $this->checkWorker();
        $claimed = 0;
        foreach ($jobs as $job) {
            $lock = 'wa-ai-'.md5($this->db->database).'-'.$job['id'];
            if (!$this->db->query('SELECT GET_LOCK(?,0) AS acquired',[$lock])->row()->acquired) continue;
            $debug = $this->db->db_debug;
            try {
                $this->db->db_debug = false;
                $next = ['queued'=>'processing','processing'=>'recovering','recovering'=>'worker interrupted'][$job['status']];
                $claim = ['status'=>$next];
                if ($next==='worker interrupted') $claim['payload']=null;
                if (!$this->db->where(['id'=>$job['id'],'status'=>$job['status']])->update('wa_ai_inbox',$claim)
                    || $this->db->affected_rows()!==1 || $next==='worker interrupted') continue;
                $claimed++;
                $job['status']=$next;
                $tail = null;
                try {
                    $status = $this->reply($job,$tail);
                } catch (Throwable $e) {
                    $status = 'worker error';
                    if (preg_match('/^(WhatsApp|OpenAI) (HTTP|cURL) \d+$/D',$e->getMessage())) $status=$e->getMessage();
                    elseif ($e instanceof RuntimeException && stripos($e->getMessage(),'key')!==false) $status='check stored keys';
                    error_log('WhatsApp job '.(int)$job['id'].' '.$status.' '.get_class($e).' in '.basename($e->getFile()).':'.$e->getLine());
                }
                if (!$this->db->where('id',$job['id'])->update('wa_ai_inbox',['status'=>$status,'phone_tail'=>$tail,'payload'=>null])) {
                    throw new RuntimeException('Cannot save WhatsApp job status.');
                }
            } finally {
                $this->db->db_debug = $debug;
                $this->db->query('SELECT RELEASE_LOCK(?)',[$lock]);
            }
        }
        return $claimed;
    }
}
