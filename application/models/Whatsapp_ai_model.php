<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_ai_model extends CI_Model
{
    const URL = 'https://waba.kkwebmart.in/api/v1';
    const MODELS = ['gpt-4.1-mini', 'gpt-4.1', 'gpt-4o-mini'];
    const DEFAULT_BRANCH = 0;

    protected function row($branch)
    {
        if (!$this->db->table_exists('wa_ai_settings')) return [];
        return $this->db->get_where('wa_ai_settings', ['branch_id' => $branch])->row_array() ?: [];
    }

    protected function keySource($branch, $type)
    {
        $field = $type . '_key';
        $row = $this->row($branch);
        if (!empty($row[$field])) return 'custom';
        if ((int)$branch !== self::DEFAULT_BRANCH) {
            $global = $this->row(self::DEFAULT_BRANCH);
            if (!empty($global[$field])) return 'default';
        }
        return 'none';
    }

    protected function resolveKey($branch, $type)
    {
        $field = $type . '_key';
        $row = $this->row($branch);
        if (!empty($row[$field])) {
            return ['key' => $this->open($row[$field], $branch . ':' . $field), 'source' => 'custom'];
        }
        if ((int)$branch !== self::DEFAULT_BRANCH) {
            $global = $this->row(self::DEFAULT_BRANCH);
            if (!empty($global[$field])) {
                return ['key' => $this->open($global[$field], self::DEFAULT_BRANCH . ':' . $field), 'source' => 'default'];
            }
        }
        return ['key' => '', 'source' => 'none'];
    }

    protected function resolveModel($branch)
    {
        $row = $this->row($branch);
        if (!empty($row['model']) && in_array($row['model'], self::MODELS, true)) return $row['model'];
        if ((int)$branch !== self::DEFAULT_BRANCH) {
            $global = $this->row(self::DEFAULT_BRANCH);
            if (!empty($global['model']) && in_array($global['model'], self::MODELS, true)) return $global['model'];
        }
        return self::MODELS[0];
    }

    public function settings($branch)
    {
        $row = $this->row($branch);
        $waSource = $this->keySource($branch, 'wa');
        $aiSource = $this->keySource($branch, 'ai');
        return [
            'url' => self::URL,
            'model' => $this->resolveModel($branch),
            'auto_reply' => !empty($row['auto_reply']),
            'wa' => $waSource !== 'none',
            'ai' => $aiSource !== 'none',
            'wa_source' => $waSource,
            'ai_source' => $aiSource,
        ];
    }

    private function master()
    {
        $key = getenv('SCHOOL_AI_MASTER_KEY');
        if (!$key && DIRECTORY_SEPARATOR === '/' && is_readable('/home/schoolskw/.school-ai/ramom-ai.key')) {
            $key = file_get_contents('/home/schoolskw/.school-ai/ramom-ai.key');
        }
        if (!$key && DIRECTORY_SEPARATOR === '\\' && is_file('C:/xampp/private/ramom-ai.key')) {
            $key = file_get_contents('C:/xampp/private/ramom-ai.key');
        }
        $bytes = base64_decode(trim((string)$key), true);
        if (!$bytes || strlen($bytes) !== 32) throw new RuntimeException('Server key missing. Configure SCHOOL_AI_MASTER_KEY.');
        return $bytes;
    }

    protected function seal($value, $context)
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($value, 'aes-256-gcm', $this->master(), OPENSSL_RAW_DATA, $iv, $tag, $context);
        if ($cipher === false) throw new RuntimeException('Could not protect API key.');
        return base64_encode($iv . $tag . $cipher);
    }

    protected function open($value, $context)
    {
        $raw = base64_decode($value, true);
        if (!$raw || strlen($raw) <= 28) throw new RuntimeException('Please replace the damaged API key.');
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->master(), OPENSSL_RAW_DATA,
            substr($raw, 0, 12), substr($raw, 12, 16), $context);
        if ($plain === false) throw new RuntimeException('Restore the original server key or re-enter the API key.');
        return $plain;
    }

    public function apply($branch, $input, $isSuperadmin = true)
    {
        $branch = (int)$branch;
        $isDefault = $branch === self::DEFAULT_BRANCH;
        $action = $input['action'] ?? '';
        if (!in_array($action, ['wa','ai','save'], true)) {
            throw new RuntimeException('Invalid action.');
        }
        if ($isDefault && !$isSuperadmin) {
            throw new RuntimeException('Only superadmin can manage default API keys.');
        }
        if (!$isSuperadmin) {
            if ($action !== 'save' || !empty($input['wa_key']) || !empty($input['ai_key'])
                || !empty($input['clear_wa']) || !empty($input['clear_ai'])) {
                throw new RuntimeException('Only superadmin can manage API keys.');
            }
            $row = $this->row($branch);
            $autoReply = empty($input['auto_reply']) ? 0 : 1;
            $hasWa = $this->keySource($branch, 'wa') !== 'none';
            $hasAi = $this->keySource($branch, 'ai') !== 'none';
            if ($autoReply && (!$hasWa || !$hasAi)) {
                throw new RuntimeException('API keys are not configured yet. Please contact the superadmin.');
            }
            $data = [
                'branch_id' => $branch,
                'model' => $this->resolveModel($branch),
                'wa_key' => $row['wa_key'] ?? '',
                'ai_key' => $row['ai_key'] ?? '',
                'auto_reply' => $autoReply,
            ];
            $this->install();
            if (!$this->db->replace('wa_ai_settings', $data)) throw new RuntimeException('Could not save settings.');
            return 'Settings saved.';
        }
        $model = $input['model'] ?? '';
        if (!in_array($model, self::MODELS, true)) {
            throw new RuntimeException('Invalid action or model.');
        }
        $row = $this->row($branch);
        $data = [
            'branch_id' => $branch,
            'model' => $model,
            'auto_reply' => $isDefault ? 0 : (empty($input['auto_reply']) ? 0 : 1),
        ];
        foreach (['wa','ai'] as $type) {
            if ($action !== 'save' && $action !== $type) continue;
            $field = $type . '_key';
            $clearField = 'clear_' . $type;
            $key = $input[$field] ?? '';
            if (!is_string($key) || !preg_match('/^[!-~]{0,1024}$/D', $key)) throw new RuntimeException('Check the API key for spaces or invalid characters.');
            $saved = $row[$field] ?? '';
            $context = $branch . ':' . $field;
            if ($action === $type) {
                $effective = $key !== '' ? $key : $this->resolveKey($branch, $type)['key'];
                if ($effective === '') throw new RuntimeException('Enter an API key first.');
                return $this->probe($type, $effective, $model);
            }
            if (!$isDefault && !empty($input[$clearField])) {
                $data[$field] = '';
            } else {
                $data[$field] = $key !== '' ? $this->seal($key, $context) : $saved;
            }
        }
        if (!$isDefault && $data['auto_reply']) {
            $global = $this->row(self::DEFAULT_BRANCH);
            $hasWa = !empty($data['wa_key']) || !empty($global['wa_key']);
            $hasAi = !empty($data['ai_key']) || !empty($global['ai_key']);
            if (!$hasWa || !$hasAi) {
                throw new RuntimeException('Configure both default or custom keys before enabling auto reply.');
            }
        }
        $this->install();
        if (!$this->db->replace('wa_ai_settings', $data)) throw new RuntimeException('Could not save settings.');
        return $isDefault ? 'Default API settings saved.' : 'Settings saved.';
    }

    public function install()
    {
        $required = ['wa_ai_settings','wa_ai_hooks','wa_ai_inbox','wa_ai_exam_menu',
            'wa_ai_wallet','wa_ai_transactions','wa_ai_cashfree','wa_ai_payu'];
        $missing = false;
        foreach ($required as $table) {
            if (!$this->db->table_exists($table)) {
                $missing = true;
                break;
            }
        }
        if (!$missing) return;
        if (!is_readable(APPPATH.'whatsapp_ai.sql')) throw new RuntimeException('Deploy application/whatsapp_ai.sql first.');
        foreach (explode(';', file_get_contents(APPPATH.'whatsapp_ai.sql')) as $sql) {
            if (preg_match('/CREATE TABLE IF NOT EXISTS (wa_ai_\w+)/', $sql, $m) && !$this->db->table_exists($m[1])) {
                if (!$this->db->query($sql)) throw new RuntimeException('Import application/whatsapp_ai.sql first.');
                unset($this->db->data_cache['table_names']);
            }
        }
    }

    private function probe($type, $key, $model)
    {
        $url = $type === 'wa' ? self::URL . '/me' : 'https://api.openai.com/v1/models/' . $model;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_errno($ch);
        curl_close($ch);
        if ($error) throw new RuntimeException('Connection failed. Check server internet and TLS settings (cURL ' . $error . ').');
        $json = json_decode($body, true);
        if ($status !== 200 || empty($json) || !is_array($json) || !empty($json['error']) ||
            ($json['success'] ?? true) === false || ($json['ok'] ?? true) === false ||
            ($type === 'ai' && ($json['id'] ?? '') !== $model)) {
            throw new RuntimeException('Test failed (HTTP ' . $status . '). Check key, permissions and service availability.');
        }
        return $type === 'wa' ? 'WhatsApp account verified. Sending permissions were not tested.' : 'OpenAI model accessible. Generation and billing were not tested.';
    }
}
