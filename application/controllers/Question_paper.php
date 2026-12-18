<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Question_paper extends Admin_Controller
{
    public function index()
    {
        if (!get_permission('exam', 'is_add')) {
            access_denied();
        }

        if (!is_superadmin_loggedin()) {
            $this->db->where('id', get_loggedin_branch_id());
        }
        $branches = $this->db->select('id, name, school_name')->order_by('name')->get('branch')->result_array();
        $branchId = (int) (is_superadmin_loggedin() ? $this->input->get('branch_id') : get_loggedin_branch_id());
        if (!$branchId && count($branches) === 1) {
            $branchId = $branches[0]['id'];
        }

        $school = '';
        $classes = array();
        foreach ($branches as $branch) {
            if ((string) $branch['id'] !== (string) $branchId) {
                continue;
            }
            $school = trim($branch['school_name']) ?: $branch['name'];
            foreach ($this->app_lib->getClass($branch['id'], false) as $id => $name) {
                $sections = $this->app_lib->getSections($id);
                unset($sections['']);
                if ($sections) {
                    $classes[$id] = array('name' => $name, 'sections' => $sections);
                }
            }
            break;
        }
        $this->data['canSave'] = $classes && $this->db->table_exists('question_papers');
        $this->data['papers'] = array();
        $this->data['selectedPaper'] = null;
        if ($this->data['canSave']) {
            $scope = array('branch_id' => $branchId, 'session_id' => get_session_id(), 'staff_id' => get_loggedin_user_id());
            if ($this->input->method() === 'post') {
                $this->saveCopy($scope, $classes);
            }
            $papers = $this->db->select('id, class_id, section_id, exam_title, subject, created_at')
                ->where($scope)->order_by('id', 'DESC')->get('question_papers')->result_array();
            $selectedId = (int) $this->input->get('paper_id');
            foreach ($papers as $paper) {
                if (!isset($classes[$paper['class_id']]['sections'][$paper['section_id']])) {
                    continue;
                }
                $this->data['papers'][] = $paper;
                if ((int) $paper['id'] === $selectedId) {
                    $this->data['selectedPaper'] = $this->db->where($scope)->where('id', $paper['id'])
                        ->get('question_papers')->row_array();
                }
            }
        }
        $this->data['branches'] = $branches;
        $this->data['branch_id'] = $branchId;
        $this->data['school'] = $school;
        $this->data['classes'] = $classes;
        $this->data['title'] = 'Question Paper';
        $this->data['main_menu'] = 'question_paper';
        $this->data['sub_page'] = 'exam/question_paper';
        $this->load->view('layout/index', $this->data);
    }

    private function saveCopy($scope, $classes)
    {
        $group = $this->input->post('paper_group');
        $title = $this->input->post('exam_title');
        $subject = $this->input->post('subject');
        $json = $this->input->post('questions', false);
        $questions = is_string($json) ? json_decode($json, true) : null;
        if (!is_string($group) || !preg_match('/^(\d+)-(\d+)$/D', $group, $ids)
            || !isset($classes[$ids[1]]['sections'][$ids[2]])
            || !is_string($title) || !is_string($subject) || trim($title) === '' || trim($subject) === ''
            || mb_strlen($title) > 200 || mb_strlen($subject) > 200
            || !is_array($questions) || !$questions || strlen($json) > 2000000) {
            show_error('Check the paper details and questions. The paper must be under 2 MB.', 400);
        }
        $rows = array();
        foreach ($questions as $question) {
            $marks = $question['marks'] ?? null;
            if (!is_string($question['text'] ?? null) || trim($question['text']) === ''
                || !is_string($marks) || ($marks !== '' && (!is_numeric($marks)
                    || $marks < 0 || $marks > 1000 || floor($marks * 2) != $marks * 2))) {
                show_error('Check the question text and marks.', 400);
            }
            $rows[] = array('text' => $question['text'], 'marks' => $marks);
        }
        $saved = $this->db->insert('question_papers', $scope + array(
            'class_id' => $ids[1], 'section_id' => $ids[2],
            'exam_title' => trim($title), 'subject' => trim($subject),
            'questions' => json_encode($rows),
        ));
        if (!$saved) {
            show_error('Unable to save the question paper.');
        }
        $id = $this->db->insert_id();
        set_alert('success', 'Question paper saved.');
        redirect('question_paper?branch_id=' . $scope['branch_id'] . '&paper_id=' . $id);
    }
}
