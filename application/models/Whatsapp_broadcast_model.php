<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Whatsapp_broadcast_model extends CI_Model
{
    public function reminder()
    {
        return [
            'id' => 'pending_fees',
            'price' => Whatsapp_wallet_model::PRICE,
            'header' => 'Fee Payment Reminder',
            'name' => 'fees_reminder',
            'language' => getenv('WA_FEE_REMINDER_LANGUAGE') ?: 'en_US',
            'body' => "Dear {{1}},\n\nThis is a gentle reminder that the fee payment for your ward is still pending.\n\n💰 Pending Amount: ₹{{2}}\n📅 Payment Due Date: {{3}}\n\nWe kindly request you to clear the outstanding fees at the earliest.\n\nThank you for your cooperation.\n\nRegards,\n{{4}},\n\n@kkwebmart",
        ];
    }

    public function templates()
    {
        $reminder = $this->reminder();
        $announcement = [
            'id' => 'school_announcement',
            'name' => 'school_announcement',
            'price' => Whatsapp_wallet_model::ANNOUNCEMENT_PRICE,
            'language' => getenv('WA_ANNOUNCEMENT_LANGUAGE') ?: 'en_US',
            'header' => 'IMPORTANT SCHOOL ANNOUNCEMENT',
            'body' => "Dear Parents,\n\nThis is to inform you that the school has an important update:\n\n📌 Notice: {{1}}\n\n📝 Details: {{2}}\n\n📅 Date: {{3}}\n\nWe request all parents and students to kindly take note of this announcement and follow the necessary instructions.\n\nThank you for your cooperation.\n\nRegards,\n🏫 {{4}},\n\n@kkwebmart",
        ];
        return [$reminder['id'] => $reminder, $announcement['id'] => $announcement];
    }

    public function students($branch, $class, $ids = array())
    {
        $this->db->select("e.id, s.register_no, s.mobileno, CONCAT_WS(' ', s.first_name, s.last_name) AS student_name, p.name AS parent_name, p.mobileno AS parent_mobile, c.name AS class_name, sec.name AS section_name");
        $this->db->from('enroll e');
        $this->db->join('student s', 's.id=e.student_id');
        $this->db->join('login_credential l', "l.user_id=s.id AND l.role=7 AND l.active=1");
        $this->db->join('parent p', 'p.id=s.parent_id AND p.branch_id=e.branch_id', 'left');
        $this->db->join('class c', 'c.id=e.class_id');
        $this->db->join('section sec', 'sec.id=e.section_id', 'left');
        $this->db->where(array('s.active' => 1, 'e.branch_id' => $branch, 'e.session_id' => get_session_id(), 'e.class_id' => $class));
        if ($ids) $this->db->where_in('e.id', $ids);
        return $this->db->order_by('s.first_name')->get()->result_array();
    }

    public function pending($enroll)
    {
        return round(array_sum($this->feeBreakdown($enroll)['pending']), 2);
    }

    public function feeBreakdown($enroll, $transportLabel = 'Transport')
    {
        $this->load->model('fees_model');
        $result = ['pending'=>[], 'paid'=>[]];
        $add = static function ($label, $balance) use (&$result) {
            if (!isset($balance['paid'], $balance['balance'])) throw new RuntimeException('Incomplete fee data');
            foreach (['pending'=>max(0, $balance['balance']), 'paid'=>$balance['paid']] as $section=>$value) {
                $result[$section][$label] = ($result[$section][$label] ?? 0) + $value;
            }
        };
        $seen = [];
        foreach ($this->fees_model->getInvoiceDetails($enroll) as $fee) {
            if (!$fee['fee_type_id'] || isset($seen[$fee['allocation_id']][$fee['fee_type_id']])) continue;
            $seen[$fee['allocation_id']][$fee['fee_type_id']] = true;
            $b = $this->fees_model->getBalance($fee['allocation_id'], $fee['fee_type_id']);
            $label = trim(preg_replace('/\s+/u', ' ', (string)$fee['name']));
            $add($label !== '' ? $label : 'Fee #'.$fee['fee_type_id'], $b);
        }
        $transport = $this->db->select('t.id')->from('transport_fee_details t')
            ->join('transport_stoppage_point p', 'p.id=t.stoppage_point_id')
            ->where('t.enroll_id', $enroll)->get()->result_array();
        foreach ($transport as $fee) {
            $b = $this->fees_model->getTransportBalance($fee['id']);
            $add($transportLabel, $b);
        }
        return $result;
    }

    public function values($student, $branch, $date, $announcement = null)
    {
        $school = trim((string) ($branch['school_name'] ?? ''));
        if ($school === '') $school = trim($branch['name']);
        $formattedDate = date('d-m-Y', strtotime($date));
        if ($announcement !== null) {
            return ['parameters' => [$announcement['notice'], $announcement['details'], $formattedDate, $school], 'pending' => null];
        }
        $amount = $this->pending($student['id']);
        return [
            'parameters' => [
                trim($student['student_name']),
                number_format($amount, 2, '.', ''),
                $formattedDate,
                $school,
            ],
            'pending' => $amount,
        ];
    }
}
