<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_exam_model extends CI_Model
{
    private const TYPES = [
        'unit1'=>'Unit 1', 'unit2'=>'Unit 2', 'half_yearly'=>'Half-Yearly',
        'annual'=>'Annual', 'final_weighted'=>'Final Weighted Result',
    ];

    private const COPY = [
        'en'=>[
            'child'=>'Student', 'exam'=>'Examination', 'type'=>'Result type',
            'choose'=>'Reply with the option number.', 'none'=>'No examination is available for your class.',
            'restart'=>'Please send *Exam* to start again.', 'unpublished'=>'This result has not been published yet.',
            'due'=>'Please clear your fees first to see the result.', 'overall'=>'Overall percentage',
        ],
        'hinglish'=>[
            'child'=>'Student', 'exam'=>'Examination', 'type'=>'Result type',
            'choose'=>'Option ka number bhejein.', 'none'=>'Abhi aapki class ke liye koi exam available nahi hai.',
            'restart'=>'Dobara shuru karne ke liye *Exam* bhejein.', 'unpublished'=>'Yeh result abhi publish nahi hua hai.',
            'due'=>'Result dekhne ke liye pehle apni fees clear karein.', 'overall'=>'Overall percentage',
        ],
        'hi'=>[
            'child'=>'विद्यार्थी', 'exam'=>'परीक्षा', 'type'=>'परिणाम का प्रकार',
            'choose'=>'विकल्प का नंबर भेजें।', 'none'=>'आपकी कक्षा के लिए अभी कोई परीक्षा उपलब्ध नहीं है।',
            'restart'=>'दोबारा शुरू करने के लिए *Exam* भेजें।', 'unpublished'=>'यह परिणाम अभी प्रकाशित नहीं हुआ है।',
            'due'=>'परिणाम देखने के लिए पहले अपनी बकाया फीस जमा करें।', 'overall'=>'कुल प्रतिशत',
        ],
        'bn'=>[
            'child'=>'শিক্ষার্থী', 'exam'=>'পরীক্ষা', 'type'=>'ফলাফলের ধরন',
            'choose'=>'বিকল্পের নম্বর পাঠান।', 'none'=>'আপনার ক্লাসের জন্য এখন কোনো পরীক্ষা নেই।',
            'restart'=>'আবার শুরু করতে *Exam* পাঠান।', 'unpublished'=>'এই ফলাফল এখনও প্রকাশিত হয়নি।',
            'due'=>'ফলাফল দেখতে আগে বকেয়া ফি মিটিয়ে দিন।', 'overall'=>'মোট শতাংশ',
        ],
    ];

    private function menu($key, $state, $step, $options, $heading='')
    {
        $copy = self::COPY[$state['lang']];
        $state['step'] = $step;
        // Persist the exact numbering shown, never names, marks or message text.
        $state['ids'] = array_keys($options);
        if (!$this->db->query('REPLACE INTO wa_ai_exam_menu (chat_key,selection,expires_at)
            VALUES (?,?,NOW() + INTERVAL 10 MINUTE)',[$key,json_encode($state)])) {
            throw new RuntimeException('Exam menu unavailable');
        }
        $lines = [$heading.'*'.$copy[$step].'*'];
        foreach (array_values($options) as $i=>$label) $lines[] = ($i+1).'. '.$label;
        $lines[] = $copy['choose'];
        return implode("\n",$lines);
    }

    public function respond($key, $branch, $children, $lang, $choice)
    {
        $this->db->query('DELETE FROM wa_ai_exam_menu WHERE expires_at <= NOW()');
        $state = ['lang'=>$lang];
        $selected = null;
        if ($choice !== null) {
            $row = $this->db->query('SELECT selection FROM wa_ai_exam_menu WHERE chat_key=? AND expires_at>NOW()',[$key])->row_array();
            if (!$row) return self::COPY[$lang]['restart'];
            $state = json_decode($row['selection'],true,512,JSON_THROW_ON_ERROR);
            $selected = $state['ids'][$choice-1] ?? null;
            if ($selected===null) return self::COPY[$state['lang']]['choose'];
            if ($state['step']==='child') $state['enroll']=$selected;
            if ($state['step']==='exam') $state['exam']=$selected;
        }
        $this->db->delete('wa_ai_exam_menu',['chat_key'=>$key]);
        $copy = self::COPY[$state['lang']];
        if (!isset($state['enroll'])) {
            if (count($children)>1) return $this->menu($key,$state,'child',$children);
            $state['enroll'] = array_key_first($children);
        }
        $enroll = (int)$state['enroll'];
        if (!isset($children[$enroll])) return $copy['restart'];
        $session = (int)get_global_setting('session_id');
        $student = $this->db->get_where('enroll',['id'=>$enroll,'branch_id'=>$branch,'session_id'=>$session])->row_array();
        if (!$student) return $copy['restart'];
        $class = (int)$student['class_id'];
        $section = (int)$student['section_id'];
        $rows = $this->db->select('w.id,w.name,w.status')->from('weighted_exams w')
            ->join('weighted_exam_classes c','c.exam_id=w.id')
            ->where(['w.branch_id'=>$branch,'w.session_id'=>$session,'c.class_id'=>$class,'c.section_id'=>$section])
            ->where_in('w.status',['active','finalized','published'])->order_by('w.id','DESC')->get()->result_array();
        $exams = array_column($rows,'name','id');
        if (!$exams) return $copy['none'];
        if (!isset($state['exam'])) {
            if (count($exams)>1) return $this->menu($key,$state,'exam',$exams);
            $state['exam'] = array_key_first($exams);
        }
        $exam = (int)$state['exam'];
        if (!isset($exams[$exam])) return $copy['restart'];
        $heading = $children[$enroll].' • '.$exams[$exam]."\n";
        if (($state['step'] ?? '')!=='type') return $this->menu($key,$state,'type',self::TYPES,$heading);
        if (!isset(self::TYPES[$selected])) return $copy['restart'];

        // Check live balances only after the student has chosen a result type.
        $this->load->model('Whatsapp_broadcast_model','fee_reader');
        if ($this->fee_reader->pending($enroll)>0) return $copy['due'];
        $this->load->model('Weighted_exam_model','weighted_exam_model');
        $blocked = $this->weighted_exam_model->resultFeeBlockedEnrollments($branch,$exam,$class,$section);
        if (isset($blocked[$enroll])) return $copy['due'];

        $final = $selected==='final_weighted';
        $table = $final ? 'weighted_exam_results' : 'weighted_exam_individual_results';
        $this->db->select('r.overall_percentage,r.snapshot')->from($table.' r')
            ->join('weighted_exams w','w.id=r.exam_id')
            ->where(['r.exam_id'=>$exam,'r.enroll_id'=>$enroll,'w.branch_id'=>$branch,'w.session_id'=>$session]);
        if ($final) $this->db->where('w.status','published');
        else $this->db->where(['r.component'=>$selected,'r.publication_status'=>'published']);
        $result = $this->db->get()->row_array();
        if (!$result) return $copy['unpublished'];
        $subjects = json_decode($result['snapshot'],true)['subjects'] ?? [];
        if (!$subjects || !is_numeric($result['overall_percentage'])) return $copy['restart'];
        $lines = [$heading.'*'.self::TYPES[$selected].'*'];
        foreach ($subjects as $subject) {
            $marks = $subject['result'][$final ? 'display_score' : 'obtained'] ?? null;
            $lines[] = $subject['name'].' — '.(is_numeric($marks) ? rtrim(rtrim(number_format($marks,2,'.',''),'0'),'.') : '—');
        }
        $lines[] = "\n*".$copy['overall'].' • '.number_format($result['overall_percentage'],2).'%*';
        return implode("\n",$lines);
    }
}
