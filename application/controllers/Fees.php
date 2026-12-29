<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @package : Ramom school management system
 * @version : 7.0
 * @developed by : RamomCoder
 * @support : ramomcoder@yahoo.com
 * @author url : http://codecanyon.net/user/RamomCoder
 * @filename : Fees.php
 * @copyright : Reserved RamomCoder Team
 */

class Fees extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model('fees_model');
        if (file_exists(APPPATH . 'models/Whatsapp_model.php') || file_exists(APPPATH . 'models/whatsapp_model.php')) {
            $this->load->model('whatsapp_model');
        }
        $this->load->library('datatables');
        if (!moduleIsEnabled('student_accounting')) {
            access_denied();
        }
    }

    public function index()
    {
        redirect(base_url('fees/type'));
    }

    /* fees type form validation rules */
    protected function type_validation()
    {
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
        }
        $this->form_validation->set_rules('type_name', translate('name'), 'trim|required|callback_unique_type');
    }

    /* fees type control */
    public function type()
    {
        if (!get_permission('fees_type', 'is_view')) {
            access_denied();
        }
        if ($_POST) {
            if (!get_permission('fees_type', 'is_add')) {
                ajax_access_denied();
            }
            $this->type_validation();
            if ($this->form_validation->run() !== false) {
                $post = $this->input->post();
                $this->fees_model->typeSave($post);
                set_alert('success', translate('information_has_been_saved_successfully'));
                $array = array('status' => 'success');
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['categorylist'] = $this->app_lib->getTable('fees_type', array('system' => 0));
        $this->data['title'] = translate('fees_type');
        $this->data['sub_page'] = 'fees/type';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function type_edit($id = '')
    {
        if (!get_permission('fees_type', 'is_edit')) {
            access_denied();
        }

        if ($_POST) {
            $this->type_validation();
            if ($this->form_validation->run() !== false) {
                $post = $this->input->post();
                $this->fees_model->typeSave($post);
                set_alert('success', translate('information_has_been_updated_successfully'));
                $url = base_url('fees/type');
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['category'] = $this->app_lib->getTable('fees_type', array('t.id' => $id), true);
        $this->data['title'] = translate('fees_type');
        $this->data['sub_page'] = 'fees/type_edit';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function type_delete($id = '')
    {
        if (get_permission('fees_type', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('system', 0);
            $this->db->where('id', $id);
            $this->db->delete('fees_type');
            if ($this->db->affected_rows() > 0) {
                $this->db->where('fee_type_id', $id);
                $this->db->delete('fee_groups_details');
            }
        }
    }

    /* fees type bulk delete */
    public function type_bulk_delete()
    {
        $status = 'error';
        $message = translate('access_denied');
        if ($_POST) {
            if (get_permission('fees_type', 'is_delete')) {
                $arrayID = $this->input->post('array_id');
                if (!empty($arrayID) && is_array($arrayID)) {
                    if (!is_superadmin_loggedin()) {
                        $this->db->where('branch_id', get_loggedin_branch_id());
                    }
                    $this->db->where('system', 0);
                    $this->db->where_in('id', $arrayID);
                    $this->db->delete('fees_type');
                    if ($this->db->affected_rows() > 0) {
                        $this->db->where_in('fee_type_id', $arrayID);
                        $this->db->delete('fee_groups_details');
                    }
                    $status = 'success';
                    $message = translate('information_deleted');
                } else {
                    $status = 'error';
                    $message = translate('no_selection');
                }
            }
            echo json_encode(array('status' => $status, 'message' => $message));
        }
    }

    public function unique_type($name)
    {
        $branchID = $this->application_model->get_branch_id();
        $typeID = $this->input->post('type_id');
        if (!empty($typeID)) {
            $this->db->where_not_in('id', $typeID);
        }
        $this->db->where(array('name' => $name, 'branch_id' => $branchID));
        $uniform_row = $this->db->get('fees_type')->num_rows();
        if ($uniform_row == 0) {
            return true;
        } else {
            $this->form_validation->set_message("unique_type", translate('already_taken'));
            return false;
        }
    }

    public function group($branch_id = '')
    {
        if (!get_permission('fees_group', 'is_view')) {
            access_denied();
        }
        if ($_POST) {
            if (!get_permission('fees_group', 'is_add')) {
                ajax_access_denied();
            }
            if (is_superadmin_loggedin()) {
                $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
            }
            $this->form_validation->set_rules('name', translate('group_name'), 'trim|required');
            $elems = $this->input->post('elem');
            $sel = 0;
            if (count($elems)) {
                foreach ($elems as $key => $value) {
                    if (isset($value['fees_type_id'])) {
                        $sel++;
                        $this->form_validation->set_rules('elem[' . $key . '][due_date]', translate('due_date'), 'trim|required');
                        $this->form_validation->set_rules('elem[' . $key . '][amount]', translate('amount'), 'trim|required|greater_than[0]');
                    }
                }
            }
            if ($this->form_validation->run() !== false) {
                if ($sel != 0) {
                    $arrayGroup = array(
                        'name' => $this->input->post('name'),
                        'description' => $this->input->post('description'),
                        'session_id' => get_session_id(),
                        'branch_id' => $this->application_model->get_branch_id(),
                    );
                    $this->db->insert('fee_groups', $arrayGroup);
                    $groupID = $this->db->insert_id();
                    foreach ($elems as $key => $row) {
                        if (isset($row['fees_type_id'])) {
                            $arrayData = array(
                                'fee_groups_id' => $groupID,
                                'fee_type_id' => $row['fees_type_id'],
                                'due_date' => date("Y-m-d", strtotime($row['due_date'])),
                                'amount' => $row['amount'],
                            );
                            $this->db->where(array('fee_groups_id' => $groupID, 'fee_type_id' => $row['fees_type_id']));
                            $query = $this->db->get("fee_groups_details");
                            if ($query->num_rows() == 0) {
                                $this->db->insert('fee_groups_details', $arrayData);
                            }
                        }
                    }
                    set_alert('success', translate('information_has_been_saved_successfully'));
                } else {
                    set_alert('error', 'At least one type has to be selected.');
                }
                $url = base_url('fees/group');
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['branch_id'] = $branch_id;
        $this->data['categorylist'] = $this->app_lib->getTable('fee_groups', array('t.session_id' => get_session_id(), 't.system' => 0));
        $this->data['title'] = translate('fees_group');
        $this->data['sub_page'] = 'fees/group';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function group_copy($id = '')
    {
        if (!get_permission('fees_group', 'is_view') || !get_permission('fees_group', 'is_add')) {
            access_denied();
            return;
        }
        if ($this->input->method() !== 'post') {
            show_error('Method not allowed.', 405);
            return;
        }
        if (!ctype_digit((string) $id) || (int) $id < 1) {
            show_404();
            return;
        }
        $this->db->where(array('id' => $id, 'session_id' => get_session_id(), 'system' => 0));
        if (!is_superadmin_loggedin()) {
            $this->db->where('branch_id', get_loggedin_branch_id());
        }
        $group = $this->db->get('fee_groups')->row_array();
        if (empty($group)) {
            show_404();
            return;
        }

        $groupID = $this->fees_model->copyGroup($group);
        if ($groupID === false) {
            set_alert('error', 'Unable to copy the fees group. Please try again.');
        } else {
            set_alert('success', 'Fees group copied successfully.');
        }
        redirect(base_url('fees/group'));
    }

    public function group_edit($id = '')
    {
        if (!get_permission('fees_group', 'is_edit')) {
            access_denied();
        }
        if ($_POST) {
            $this->form_validation->set_rules('name', translate('group_name'), 'trim|required');
            $elems = $this->input->post('elem');
            $sel = array();
            if (count($elems)) {
                foreach ($elems as $key => $value) {
                    if (isset($value['fees_type_id'])) {
                        $sel[] = $value['fees_type_id'];
                        $this->form_validation->set_rules('elem[' . $key . '][due_date]', translate('due_date'), 'trim|required');
                        $this->form_validation->set_rules('elem[' . $key . '][amount]', translate('amount'), 'trim|required|greater_than[0]');
                    }
                }
            }
            if ($this->form_validation->run() !== false) {
                if (count($sel)) {
                    $groupID = $this->input->post('group_id');
                    $arrayGroup = array(
                        'name' => $this->input->post('name'),
                        'description' => $this->input->post('description'),
                    );
                    $this->db->where('id', $groupID);
                    $this->db->update('fee_groups', $arrayGroup);
                    foreach ($elems as $key => $row) {
                        if (isset($row['fees_type_id'])) {
                            $arrayData = array(
                                'fee_groups_id' => $groupID,
                                'fee_type_id' => $row['fees_type_id'],
                                'due_date' => date("Y-m-d", strtotime($row['due_date'])),
                                'amount' => $row['amount'],
                            );
                            $this->db->where(array('fee_groups_id' => $groupID, 'fee_type_id' => $row['fees_type_id']));
                            $query = $this->db->get("fee_groups_details");
                            if ($query->num_rows() == 0) {
                                $this->db->insert('fee_groups_details', $arrayData);
                            } else {
                                $this->db->where('id', $query->row()->id);
                                $this->db->update('fee_groups_details', $arrayData);
                            }
                        }
                    }
                    $this->db->where_not_in('fee_type_id', $sel);
                    $this->db->where('fee_groups_id', $groupID);
                    $this->db->delete('fee_groups_details');
                    set_alert('success', translate('information_has_been_updated_successfully'));
                } else {
                    set_alert('error', 'At least one type has to be selected.');
                }
                $url = base_url('fees/group');
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['group'] = $this->app_lib->getTable('fee_groups', array('t.id' => $id), true);
        $this->data['title'] = translate('fees_group');
        $this->data['sub_page'] = 'fees/group_edit';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function group_delete($id)
    {
        if (get_permission('fees_group', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('id', $id);
            $this->db->delete('fee_groups');
            if ($this->db->affected_rows() > 0) {
                $this->db->where('fee_groups_id', $id);
                $this->db->delete('fee_groups_details');
            }
        }
    }

    /* fees type form validation rules */
    protected function fine_validation()
    {
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
        }
        $this->form_validation->set_rules('group_id', translate('group_name'), 'trim|required');
        $this->form_validation->set_rules('fine_type_id', translate('fees_type'), 'trim|required|callback_check_feetype');
        $this->form_validation->set_rules('fine_type', translate('fine_type'), 'trim|required');
        $this->form_validation->set_rules('fine_value', translate('fine') . " " . translate('value'), 'trim|required|numeric|greater_than[0]');
        $this->form_validation->set_rules('fee_frequency', translate('late_fee_frequency'), 'trim|required');
    }

    public function fine_setup()
    {
        if (!get_permission('fees_fine_setup', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($_POST) {
            if (!get_permission('fees_fine_setup', 'is_add')) {
                ajax_access_denied();
            }
            $this->fine_validation();
            if ($this->form_validation->run() !== false) {
                $insertData = array(
                    'group_id' => $this->input->post('group_id'),
                    'type_id' => $this->input->post('fine_type_id'),
                    'fine_value' => $this->input->post('fine_value'),
                    'fine_type' => $this->input->post('fine_type'),
                    'fee_frequency' => $this->input->post('fee_frequency'),
                    'branch_id' => $branchID,
                    'session_id' => get_session_id(),
                );
                $this->db->insert('fee_fine', $insertData);
                set_alert('success', translate('information_has_been_saved_successfully'));
                $array = array('status' => 'success');
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['finelist'] = $this->app_lib->getTable('fee_fine');
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('fine_setup');
        $this->data['main_menu'] = 'fees';
        $this->data['sub_page'] = 'fees/fine_setup';
        $this->load->view('layout/index', $this->data);
    }

    public function fine_setup_edit($id = '')
    {
        if (!get_permission('fees_fine_setup', 'is_edit')) {
            access_denied();
        }

        if ($_POST) {
            $branchID = $this->application_model->get_branch_id();
            $this->fine_validation();
            if ($this->form_validation->run() !== false) {
                $insertData = array(
                    'group_id' => $this->input->post('group_id'),
                    'type_id' => $this->input->post('fine_type_id'),
                    'fine_value' => $this->input->post('fine_value'),
                    'fine_type' => $this->input->post('fine_type'),
                    'fee_frequency' => $this->input->post('fee_frequency'),
                    'branch_id' => $branchID,
                    'session_id' => get_session_id(),
                );
                $this->db->where('id', $id);
                $this->db->update('fee_fine', $insertData);
                set_alert('success', translate('information_has_been_updated_successfully'));
                $url = base_url('fees/fine_setup');
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['fine'] = $this->app_lib->getTable('fee_fine', array('t.id' => $id), true);
        $this->data['title'] = translate('fine_setup');
        $this->data['sub_page'] = 'fees/fine_setup_edit';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function check_feetype($id)
    {
        $groupID = $this->input->post('group_id');
        $fineID = $this->input->post('fine_id');
        if (!empty($fineID)) {
            $this->db->where_not_in('id', $fineID);
        }
        $this->db->where('group_id', $groupID);
        $this->db->where('type_id', $id);
        $query = $this->db->get('fee_fine');
        if ($query->num_rows() > 0) {
            $this->form_validation->set_message("check_feetype", translate('already_taken'));
            return false;
        } else {
            return true;
        }
    }

    public function fine_delete($id)
    {
        if (get_permission('fees_fine_setup', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('id', $id);
            $this->db->delete('fee_fine');
        }
    }

    public function allocation()
    {
        if (!get_permission('fees_allocation', 'is_add')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['search'])) {
            $this->data['class_id'] = $this->input->post('class_id');
            $this->data['section_id'] = $this->input->post('section_id');
            $this->data['fee_group_id'] = $this->input->post('fee_group_id');
            $this->data['branch_id'] = $branchID;
            $this->data['studentlist'] = $this->fees_model->getStudentAllocationList($this->data['class_id'], $this->data['section_id'], $this->data['fee_group_id'], $branchID);
        }
        if (isset($_POST['save'])) {
            $student_array = $this->input->post('stu_operations');
            $student_ids = $this->input->post('student_ids');
            $student_sel_array = isset($student_array) ? $student_array : array();
            $delStudent = array_diff($student_ids, $student_sel_array);
            $fee_groupID = $this->input->post('fee_group_id');
            foreach ($student_array as $key => $value) {
                $arrayData = array(
                    'student_id' => $value,
                    'group_id' => $fee_groupID,
                    'session_id' => get_session_id(),
                    'branch_id' => $branchID,
                );
                $this->db->where($arrayData);
                $q = $this->db->get('fee_allocation');
                if ($q->num_rows() == 0) {
                    $this->db->insert('fee_allocation', $arrayData);
                }
            }
            if (!empty($delStudent)) {
                $this->db->where_in('student_id', $delStudent);
                $this->db->where('group_id', $fee_groupID);
                $this->db->where('session_id', get_session_id());
                $this->db->delete('fee_allocation');
            }
            set_alert('success', translate('information_has_been_saved_successfully'));
            redirect(base_url('fees/allocation'));
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('fees_allocation');
        $this->data['sub_page'] = 'fees/allocation';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function allocation_save()
    {
        if (!get_permission('fees_allocation', 'is_add')) {
            access_denied();
        }
        if ($_POST) {
            $branchID = $this->application_model->get_branch_id();
            $student_array = $this->input->post('stu_operations');
            $student_ids = $this->input->post('student_ids');
            $student_sel_array = isset($student_array) ? $student_array : array();
            $delStudent = array_diff($student_ids, $student_sel_array);
            $fee_groupID = $this->input->post('fee_group_id');
            if (!empty($student_sel_array)) {
                foreach ($student_array as $key => $value) {
                    $arrayData = array(
                        'student_id' => $value,
                        'group_id' => $fee_groupID,
                        'session_id' => get_session_id(),
                        'branch_id' => $branchID,
                    );
                    $this->db->where($arrayData);
                    $q = $this->db->get('fee_allocation');
                    if ($q->num_rows() == 0) {
                        $this->db->insert('fee_allocation', $arrayData);
                    }
                }
            }
            if (!empty($delStudent)) {
                $this->db->where_in('student_id', $delStudent);
                $this->db->where('group_id', $fee_groupID);
                $this->db->where('session_id', get_session_id());
                $this->db->delete('fee_allocation');
            }

            $message = translate('information_has_been_saved_successfully');
            $array = array('status' => 'success', 'message' => $message);
            echo json_encode($array);
        }
    }

    /* student fees invoice search user interface */
    public function invoice_list()
    {
        try {
            if (!get_permission('invoice', 'is_view')) {
                access_denied();
            }
            $branchID = $this->application_model->get_branch_id();
            if ($_POST) {
                if (is_superadmin_loggedin()) {
                    $this->form_validation->set_rules('branch_id', translate('branch'), 'trim|required');
                }
                $this->form_validation->set_rules('class_id', translate('class'), 'trim');
                $this->form_validation->set_rules('section_id', translate('section'), 'trim');
                if ($this->form_validation->run() == true) {
                    $export_title = get_type_name_by_id('branch', $branchID) . ' - ' . translate('invoice_list');
                    $array = array('status' => 'success', 'export_title' => $export_title,'error' => '');
                } else {
                    $error = $this->form_validation->error_array();
                    $array = array('status' => 'fail','error' => $error);
                }
                echo json_encode($array);
                exit();
            }
            $this->data['branch_id'] = $branchID;
            $this->data['title'] = translate('payments_history');
            $this->data['sub_page'] = 'fees/invoice_list';
            $this->data['main_menu'] = 'fees';
            $this->load->view('layout/index', $this->data);
        } catch (Throwable $e) {
            log_message('error', 'Invoice List Fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            echo "<div style='margin:20px;padding:20px;background:#fff0f0;border:2px solid #e11d48;border-radius:8px;font-family:sans-serif;'>";
            echo "<h2 style='color:#e11d48;margin-top:0;'>Invoice List Diagnostic</h2>";
            echo "<p style='font-size:16px;'><b>Message:</b> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><b>File:</b> " . htmlspecialchars($e->getFile()) . " (Line: " . $e->getLine() . ")</p>";
            echo "<details><summary style='cursor:pointer;font-weight:bold;'>View Stack Trace</summary><pre style='background:#f8f9fa;padding:12px;border:1px solid #ccc;overflow:auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
            echo "</div>";
            exit();
        }
    }

    public function getInvoiceListDT()
    {
        try {
            if ($_POST) {
                if (get_permission('invoice', 'is_view')) {
                    $submit_btn = $this->input->post('submit_btn');
                    if (empty($submit_btn)) {
                        $json_data = array(
                            "draw"                => intval(0),
                            "recordsTotal"        => intval(0),
                            "recordsFiltered"     => intval(0),
                            "data"                => [],
                        );
                        echo json_encode($json_data);
                    } else {
                        echo $this->fees_model->getInvoiceList();
                    }
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'getInvoiceListDT Fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            echo json_encode(array(
                "draw" => intval($this->input->post('draw')),
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => [],
                "error" => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
            ));
            exit();
        }
    }

    public function invoice_delete($enrollID = '')
    {
        if (!get_permission('invoice', 'is_delete')) {
            access_denied();
        }

        if (!is_superadmin_loggedin()) {
            $this->db->where('branch_id', get_loggedin_branch_id());
        }
        $this->db->where('student_id', $enrollID);
        $result = $this->db->get('fee_allocation')->result_array();
        foreach ($result as $key => $value) {
            $this->db->where('allocation_id', $value['id']);
            $this->db->delete('fee_payment_history');
        }

        if (!is_superadmin_loggedin()) {
            $this->db->where('branch_id', get_loggedin_branch_id());
        }
        $this->db->where('student_id', $enrollID);
        $this->db->delete('fee_allocation');
    }

    /* invoice user interface with information are controlled here */
    public function invoice($enrollID = '')
    {
        try {
            if (!get_permission('invoice', 'is_view')) {
                access_denied();
            }
            $basic = $this->fees_model->getInvoiceBasic($enrollID);
            if (empty($basic)) {
                set_alert('error', translate('no_information_found'));
                redirect(base_url('fees/invoice_list'));
                exit();
            }

            if (moduleIsEnabled('transport')) {
                $stoppage_point_id = isset($basic['stoppage_point_id']) ? $basic['stoppage_point_id'] : 0;
                $this->data['transport_fees'] = $this->fees_model->getStudentTransportFees($enrollID, $stoppage_point_id);
            }
            $student_id = isset($basic['student_id']) ? $basic['student_id'] : (isset($basic['id']) ? $basic['id'] : 0);
            $this->data['previous_due_info'] = $this->fees_model->getStudentPreviousSessionDues($student_id, get_session_id(), $basic['branch_id']);
            $this->data['carry_allocation'] = $this->fees_model->getStudentCarryFeesAllocation($enrollID, get_session_id());
            $this->data['invoice'] = $this->fees_model->getInvoiceStatus($enrollID);
            $this->data['basic'] = $basic;
            $this->data['title'] = translate('invoice_history');
            $this->data['main_menu'] = 'fees';
            $this->data['sub_page'] = 'fees/collect';
            $this->load->view('layout/index', $this->data);
        } catch (Throwable $e) {
            log_message('error', 'Invoice page fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            echo "<div style='margin:20px;padding:20px;background:#fff0f0;border:2px solid #e11d48;border-radius:8px;font-family:sans-serif;'>";
            echo "<h3 style='color:#e11d48;margin-top:0;'>Invoice Fees Page Error</h3>";
            echo "<p><b>Message:</b> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><b>File:</b> " . htmlspecialchars($e->getFile()) . " (Line: " . $e->getLine() . ")</p>";
            echo "<details><summary style='cursor:pointer;font-weight:bold;'>View Stack Trace</summary><pre style='background:#f8f9fa;padding:12px;border:1px solid #ccc;overflow:auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
            echo "</div>";
            exit();
        }
    }

    public function receipt_signature($enrollID = '')
    {
        if (!get_permission('invoice', 'is_view') || !get_permission('collect_fees', 'is_add')) {
            access_denied();
            return;
        }
        $basic = $this->fees_model->getInvoiceBasic($enrollID);
        if (empty($basic) || (!is_superadmin_loggedin() && (int) $basic['branch_id'] !== (int) get_loggedin_branch_id())) {
            access_denied();
            return;
        }
        $url = base_url('fees/invoice/' . (int) $enrollID);
        if ($this->input->method() !== 'post') {
            redirect($url);
            return;
        }
        $file = isset($_FILES['receipt_signature']) ? $_FILES['receipt_signature'] : array();
        $error = 'Please upload a PNG or JPG signature (maximum 2 MB and 2000 x 2000 pixels).';
        if (isset($file['error'], $file['tmp_name'], $file['size']) && $file['error'] === UPLOAD_ERR_OK
            && $file['size'] <= 2 * 1024 * 1024 && is_uploaded_file($file['tmp_name'])) {
            $info = @getimagesize($file['tmp_name']);
            if ($info && in_array($info[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG), true)
                && $info[0] <= 2000 && $info[1] <= 2000 && function_exists('imagecreatefromstring')) {
                $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));
                if ($image !== false) {
                    imagesavealpha($image, true);
                    $directory = FCPATH . 'uploads/receipt_signatures/';
                    if (is_dir($directory) || @mkdir($directory, 0755, true)) {
                        // Encode as PNG to preserve transparency and discard uploaded file content.
                        $temporary = tempnam($directory, 'signature_');
                        if ($temporary !== false) {
                            $saved = imagepng($image, $temporary)
                                && rename($temporary, $directory . 'branch_' . (int) $basic['branch_id'] . '.png');
                            if (is_file($temporary)) {
                                unlink($temporary);
                            }
                            if ($saved) {
                                $error = '';
                            }
                        }
                    }
                    imagedestroy($image);
                    if ($error !== '') {
                        $error = 'Unable to save the signature. Please check upload folder permissions.';
                    }
                }
            }
        }
        set_alert($error === '' ? 'success' : 'error', $error === '' ? 'Receipt signature saved successfully.' : $error);
        redirect($url);
    }

    public function carry_fees_save()
    {
        if (!get_permission('collect_fees', 'is_add')) {
            ajax_access_denied();
        }
        $this->form_validation->set_rules('student_id', translate('student'), 'trim|required|numeric');
        $this->form_validation->set_rules('date', translate('date'), 'trim|required');
        $this->form_validation->set_rules('amount', translate('amount'), 'trim|required|numeric|greater_than[0]');
        if ($this->form_validation->run() !== false) {
            $student_id = $this->input->post('student_id');
            $basic = $this->fees_model->getInvoiceBasic($student_id);
            if (empty($basic)) {
                ajax_access_denied();
            }

            $arrayCarry = array(
                'branch_id' => $basic['branch_id'],
                'session_id' => get_session_id(),
                'student_id' => $student_id,
                'amount' => $this->input->post('amount'),
                'due_date' => $this->input->post('date'),
            );
            $this->fees_model->saveStudentCarryFees($arrayCarry);

            set_alert('success', translate('information_has_been_saved_successfully'));
            $url = base_url('fees/invoice/' . $student_id);
            $array = array('status' => 'success', 'url' => $url);
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail', 'error' => $error);
        }
        echo json_encode($array);
        exit();
    }

    public function invoicePrint()
    {
        if (!get_permission('invoice', 'is_view')) {
            access_denied();
        }
        if ($_POST) {
            $this->data['student_array'] = $this->input->post('student_id');
            echo $this->load->view('fees/invoicePrint', $this->data, true);
        }
    }

    public function invoicePDFdownload()
    {
        if (!get_permission('invoice', 'is_view')) {
            access_denied();
        }
        if ($_POST) {
            $this->data['student_array'] = $this->input->post('student_id');
            $html = $this->load->view('fees/invoicePDFdownload', $this->data, true);

            $this->load->library('html2pdf');
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/vendor/bootstrap/css/bootstrap.min.css')), 1);
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/css/custom-style.css')), 1);
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/css/ramom.css')), 1);
            $this->html2pdf->mpdf->WriteHTML($html);
            $this->html2pdf->mpdf->SetDisplayMode('fullpage');
            $this->html2pdf->mpdf->baseScript        = 1;
            $this->html2pdf->mpdf->autoScriptToLang  = true;
            $this->html2pdf->mpdf->autoLangToFont    = true;
            header("Content-Type: application/pdf");
            echo $this->html2pdf->mpdf->Output('', "S");
        }
    }

    public function pdf_sendByemail()
    {
        if (!get_permission('invoice', 'is_view')) {
            access_denied();
        }
        if ($_POST) {
            $this->data['student_array'] = [$this->input->post('enrollID')];
            $html = $this->load->view('fees/invoicePDFdownload', $this->data, true);
            $this->load->library('html2pdf');
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/vendor/bootstrap/css/bootstrap.min.css')), 1);
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/css/custom-style.css')), 1);
            $this->html2pdf->mpdf->WriteHTML(file_get_contents(base_url('assets/css/ramom.css')), 1);
            $this->html2pdf->mpdf->WriteHTML($html);
            $this->html2pdf->mpdf->SetDisplayMode('fullpage');
            $this->html2pdf->mpdf->autoScriptToLang  = true;
            $this->html2pdf->mpdf->baseScript        = 1;
            $this->html2pdf->mpdf->autoLangToFont    = true;

            $file = $this->html2pdf->mpdf->Output(time() . '.pdf', "S");
            $data['file'] = $file;
            $data['enroll_id'] = $this->input->post('enrollID');
            $response = $this->email_model->emailPDF_Fee_invoice($data);
            if ($response == true) {
                $array = array('status' => 'success', 'message' => translate('mail_sent_successfully'));
            } else {
                $array = array('status' => 'error', 'message' => translate('something_went_wrong'));

            }
            echo json_encode($array);
        }
    }

    public function due_invoice()
    {
        if (!get_permission('due_invoice', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($_POST) {
                if (is_superadmin_loggedin()) {
                    $this->form_validation->set_rules('branch_id', translate('branch'), 'trim|required');
                }
                $this->form_validation->set_rules('class_id', translate('class'), 'trim|required');
                $this->form_validation->set_rules('section_id', translate('section'), 'trim|required');
                $this->form_validation->set_rules('fees_type', translate('fees_type'), 'trim|required');
                if ($this->form_validation->run() == true) {
                    $export_title = get_type_name_by_id('branch', $branchID) . ' - ' . translate('due_invoice') . " " . translate('list');
                    $array = array('status' => 'success', 'export_title' => $export_title,'error' => '');
                } else {
                    $error = $this->form_validation->error_array();
                    $array = array('status' => 'fail','error' => $error);
                }
                echo json_encode($array);
                exit();
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('payments_history');
        $this->data['sub_page'] = 'fees/due_invoice';
        $this->data['main_menu'] = 'fees';
        $this->load->view('layout/index', $this->data);
    }

    public function getDueInvoiceListDT()
    {
        if ($_POST) {
            if (get_permission('due_invoice', 'is_view')) {
                $branchID = $this->application_model->get_branch_id();
                $class_id = $this->input->post('class_id');
                $section_id = $this->input->post('section_id');
                $submit_btn = $this->input->post('submit_btn');

                if (empty($submit_btn)) {
                    $json_data = array(
                        "draw"                => intval(0),
                        "recordsTotal"        => intval(0),
                        "recordsFiltered"     => intval(0),
                        "data"                => [],
                    );
                    echo json_encode($json_data);
                } else {
                    $fees_type_post = (string)$this->input->post('fees_type');
                    $feegroup = explode("|", $fees_type_post);
                    $feegroup_id = isset($feegroup[0]) ? $feegroup[0] : '';
                    $fee_feetype_id = isset($feegroup[1]) ? $feegroup[1] : '';

                    $results = $this->fees_model->getDueInvoiceDT_list($class_id, $section_id, $feegroup_id, $fee_feetype_id);
                    $records = array();
                    $records = json_decode($results);
                    $dt_data = array();
                    foreach ($records->data as $key => $record) {

                        $paid = $record->total_amount + $record->total_discount;
                        $prev_due = empty($record->prev_due) ? 0 : $record->prev_due;
                        if ((float)($record->full_amount + $prev_due) <= (float)$paid) {

                        } else {
                            // actions btn
                            $actions = "";
                            if (get_permission('collect_fees', 'is_add')) {
                                $actions .= '<a href="' . base_url('fees/invoice/' . $record->enroll_id) . '" class="btn btn-default btn-circle"><i class="far fa-arrow-alt-circle-right"></i> ' . translate('collect') . '</a>';
                            }
                            if (get_permission('invoice', 'is_delete')) {
                                $actions .=  btn_delete('fees/invoice_delete/' . $record->enroll_id);
                            }

                            // getting fees group list
                            $feegroup = $this->fees_model->getfeeGroup($record->enroll_id);
                            $groupList = '';
                            foreach ($feegroup as $key => $value) {
                                $groupList .= "- " . $value['name'] . "<br>";
                            }

                            // dt-data array 
                            $row   = array();
                            $row[] = '<div class="checked-area"><div class="checkbox-replace"><label class="i-checks"><input type="checkbox" name="student_id[]" value="' . $record->enroll_id  . '"><i></i></label></div></div>';
                            $row[] = $record->first_name . ' ' . $record->last_name;
                            $row[] = $record->register_no;
                            $row[] = $record->roll;
                            $row[] = $record->mobileno;
                            $row[] = $groupList;
                            $row[] = _d($record->due_date);
                            $row[] = currencyFormat($record->full_amount);
                            $row[] = currencyFormat($record->total_amount);
                            $row[] = currencyFormat($record->total_discount);
                            $row[] = currencyFormat($record->full_amount - $paid);
                            $row[] = $actions;
                            $dt_data[] = $row;
                        }
                    }
                    $json_data = array(
                        "draw"                => intval($records->draw),
                        "recordsTotal"        => intval($records->recordsTotal),
                        "recordsFiltered"     => intval($records->recordsFiltered),
                        "data"                => $dt_data,
                    );
                    echo json_encode($json_data);
                }
            }
        }
    }

    public function fee_add()
    {
        if (!get_permission('collect_fees', 'is_add')) {
            ajax_access_denied();
        }
        $this->form_validation->set_rules('fees_type', translate('fees_type'), 'trim|required');
        $this->form_validation->set_rules('date', translate('date'), 'trim|required');
        $this->form_validation->set_rules('amount', translate('amount'), array('trim', 'required', 'numeric', 'greater_than[0]', array('deposit_verify', array($this->fees_model, 'depositAmountVerify'))));
        $this->form_validation->set_rules('discount_amount', translate('discount'), array('trim', 'numeric', array('deposit_verify', array($this->fees_model, 'depositAmountVerify'))));
        $this->form_validation->set_rules('pay_via', translate('payment_method'), 'trim|required');
        if ($this->form_validation->run() !== false) {
            $feesType = explode("|", $this->input->post('fees_type'));
            $amount = $this->input->post('amount');
            $fineAmount = $this->input->post('fine_amount');
            $discountAmount = $this->input->post('discount_amount');
            $date = $this->input->post('date');
            $payVia = $this->input->post('pay_via');
            $arrayFees = array(
                'allocation_id' => $feesType[0],
                'type_id' => $feesType[1],
                'collect_by' => get_loggedin_user_id(),
                'amount' => ($amount - $discountAmount),
                'discount' => $discountAmount,
                'fine' => $fineAmount,
                'pay_via' => $payVia,
                'remarks' => $this->input->post('remarks'),
                'date' => $date,
            );
            // transport fees data processing
            if ($feesType[0] == 'transport') {
                $arrayFees['allocation_id'] = NULL;
                $arrayFees['type_id'] = NULL;
                $arrayFees['transport_fee_details_id'] = $feesType[1];
            }
            $this->db->insert('fee_payment_history', $arrayFees);
            $payment_historyID = $this->db->insert_id();

            // transaction voucher save function
            if (isset($_POST['account_id'])) {
                $arrayTransaction = array(
                    'account_id' => $this->input->post('account_id'),
                    'amount' => ($amount + $fineAmount) - $discountAmount,
                    'date' => $date,
                );
                $this->fees_model->saveTransaction($arrayTransaction, $payment_historyID);
            }

            // send payment confirmation sms
            if (isset($_POST['guardian_sms'])) {
                $arrayData = array(
                    'student_id' => $this->input->post('student_id'),
                    'amount' => ($amount + $fineAmount) - $discountAmount,
                    'paid_date' => _d($date),
                );
                $this->sms_model->send_sms($arrayData, 2);
            }

            // send automatic whatsapp template message
            $netPaidAmount = ($amount + $fineAmount) - $discountAmount;
            if ($feesType[0] == 'transport') {
                $month = get_type_name_by_id('transport_fee_details', $feesType[1], 'month');
                $feeDescription = translate('transport_fees') . ' (' . $this->app_lib->getMonthslist($month) . ')';
            } else {
                $feeTypeName = get_type_name_by_id('fees_type', $feesType[1]);
                $feeDescription = !empty($feeTypeName) ? $feeTypeName : translate('fees');
            }
            $studentEnrollID = $this->input->post('student_id');
            $invoice = $this->fees_model->getInvoiceStatus($studentEnrollID);
            $receiptNo = !empty($invoice['invoice_no']) ? ('#' . $invoice['invoice_no']) : ('#' . $payment_historyID);

            set_alert('success', translate('information_has_been_saved_successfully'));
            $print_now = $this->input->post('print_now');
            $array = array(
                'status' => 'success',
                'student_id' => $this->input->post('student_id')
            );
            if (!empty($print_now)) {
                $array['payment_id'] = json_encode(array(array('payment_id' => $payment_historyID)));
                $array['print'] = true;
            }

            // Immediately flush response to browser so receipt dialog opens instantly (< 5ms)
            $this->whatsapp_model->finish_request_fast($array);

            // Send WhatsApp message in background
            $this->whatsapp_model->send_fee_payment_notification($studentEnrollID, $netPaidAmount, $feeDescription, $date, $receiptNo);
            exit();
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail', 'url' => '', 'error' => $error);
            echo json_encode($array);
        }
    }

    public function getBalanceByType()
    {
        $input = $this->input->post('typeID');
        if (empty($input)) {
            $balance = 0;
            $fine = 0;
        } else {
            $feesType = explode("|", $input);
            if ($feesType[0] == 'transport') {
                $fine = $this->fees_model->transportFeeFineCalculation($feesType[1], $feesType[2]);
                $b = $this->fees_model->getTransportBalance($feesType[1]);
                $balance = $b['balance'];
                $fine = abs($fine - $b['fine']);
            } else {
                $fine = $this->fees_model->feeFineCalculation($feesType[0], $feesType[1]);
                $b = $this->fees_model->getBalance($feesType[0], $feesType[1]);
                $balance = $b['balance'];
                $fine = abs($fine - $b['fine']);
            }
        }
        echo json_encode(array('balance' => $balance, 'fine' => $fine));
    }

    public function getTypeByBranch()
    {
        $html = "";
        $branchID = $this->application_model->get_branch_id();
        $typeID = (isset($_POST['type_id']) ? $_POST['type_id'] : 0);
        if (!empty($branchID)) {
            $this->db->where('session_id', get_session_id());
            $this->db->where('branch_id', $branchID);
            $result = $this->db->get('fee_groups')->result_array();

            if (moduleIsEnabled('transport')) {
                $this->db->where('branch_id', $branchID);
                $this->db->where('session_id', get_session_id());
                $this->db->order_by('month', 'asc');
                $transport_results = $this->db->get('transport_fee_fine')->result();
            }
            if (count($result)) {
                $html .= "<option value=''>" . translate('select') . "</option>";
                foreach ($result as $row) {
                    $html .= '<optgroup label="' . $row['name'] . '">';
                    $this->db->where('fee_groups_id', $row['id']);
                    $resultdetails = $this->db->get('fee_groups_details')->result_array();
                    foreach ($resultdetails as $t) {
                        $sel = ($t['fee_groups_id'] . "|" . $t['fee_type_id'] == $typeID ? ' selected ' : '');
                        $html .= '<option value="' . $t['fee_groups_id'] . "|" . $t['fee_type_id'] . '"' . $sel . '>' . get_type_name_by_id('fees_type', $t['fee_type_id']) . '</option>';
                    }
                    $html .= '</optgroup>';
                }
                if (!empty($transport_results)) {
                    $getMonths = $this->app_lib->getMonthslist();
                    $html .= '<optgroup label="' . translate('transport_fees') . '">';
                    foreach ($transport_results as $t_key => $t_value) {
                        $sel = ("transport|" . $t_value->id == $typeID ? ' selected ' : '');
                        $html .= '<option value="' . "transport|" . $t_value->id . '"' . $sel . '>' . translate('transport_fees') ." - ". $getMonths[$t_value->month] . '</option>';
                    }
                }
            } else {
                $html .= '<option value="">' . translate('no_information_available') . '</option>';
            }
        } else {
            $html .= '<option value="">' . translate('select_branch_first') . '</option>';
        }
        echo $html;
    }

    public function getGroupByBranch()
    {
        $html = "";
        $branch_id = $this->application_model->get_branch_id();
        if (!empty($branch_id)) {
            $result = $this->db->select('id,name')
                ->where(array('branch_id' => $branch_id, 'session_id' => get_session_id(), 'system' => 0))
                ->get('fee_groups')->result_array();
            if (count($result)) {
                $html .= "<option value=''>" . translate('select') . "</option>";
                foreach ($result as $row) {
                    $html .= '<option value="' . $row['id'] . '">' . $row['name'] . '</option>';
                }
            } else {
                $html .= '<option value="">' . translate('no_information_available') . '</option>';
            }
        } else {
            $html .= '<option value="">' . translate('select_branch_first') . '</option>';
        }
        echo $html;
    }

    public function getTypeByGroup()
    {
        $html = "";
        $groupID = $this->input->post('group_id');
        $typeID = (isset($_POST['type_id']) ? $_POST['type_id'] : 0);
        if (!empty($groupID)) {
            $this->db->select('t.id,t.name');
            $this->db->from('fee_groups_details as gd');
            $this->db->join('fees_type as t', 't.id = gd.fee_type_id', 'left');
            $this->db->where('gd.fee_groups_id', $groupID);
            $result = $this->db->get()->result_array();
            if (count($result)) {
                $html .= "<option value=''>" . translate('select') . "</option>";
                foreach ($result as $row) {
                    $sel = ($row['id'] == $typeID ? 'selected' : '');
                    $html .= '<option value="' . $row['id'] . '" ' . $sel . '>' . $row['name'] . '</option>';
                }
            } else {
                $html .= '<option value="">' . translate('no_information_available') . '</option>';
            }
        } else {
            $html .= '<option value="">' . translate('first_select_the_group') . '</option>';
        }
        echo $html;
    }

    protected function reminder_validation()
    {
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
        }
        $this->form_validation->set_rules('frequency', translate('frequency'), 'trim|required');
        $this->form_validation->set_rules('days', translate('days'), 'trim|required|numeric');
        $this->form_validation->set_rules('message', translate('message'), 'trim|required');
    }

    public function reminder()
    {
        if (!get_permission('fees_reminder', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($_POST) {
            if (!get_permission('fees_reminder', 'is_add')) {
                ajax_access_denied();
            }
            $this->reminder_validation();
            if ($this->form_validation->run() !== false) {
                $post = $this->input->post();
                $post['branch_id'] = $branchID;
                $this->fees_model->reminderSave($post);
                set_alert('success', translate('information_has_been_saved_successfully'));
                $array = array('status' => 'success');
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['branch_id'] = $branchID;
        $this->data['reminderlist'] = $this->app_lib->getTable('fees_reminder');
        $this->data['title'] = translate('fees_reminder');
        $this->data['main_menu'] = 'fees';
        $this->data['sub_page'] = 'fees/reminder';
        $this->load->view('layout/index', $this->data);
    }

    public function edit_reminder($id = '')
    {
        if (!get_permission('fees_reminder', 'is_edit')) {
            ajax_access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($_POST) {
            $this->reminder_validation();
            if ($this->form_validation->run() !== false) {
                $post = $this->input->post();
                $post['branch_id'] = $branchID;
                $this->fees_model->reminderSave($post);
                $url = base_url('fees/reminder');
                set_alert('success', translate('information_has_been_updated_successfully'));
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
            exit();
        }
        $this->data['reminder'] = $this->app_lib->getTable('fees_reminder', array('t.id' => $id), true);
        $this->data['title'] = translate('fees_reminder');
        $this->data['main_menu'] = 'fees';
        $this->data['sub_page'] = 'fees/edit_reminder';
        $this->load->view('layout/index', $this->data);
    }

    public function reminder_delete($id = '')
    {
        if (get_permission('fees_reminder', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('id', $id);
            $this->db->delete('fees_reminder');
        }
    }

    public function class_fee_summary()
    {
        if (!get_permission('fees_reports', 'is_view')) {
            access_denied();
        }
        $branch = (int) $this->application_model->get_branch_id();
        $class = (int) $this->input->post('class_id');
        $classes = $this->app_lib->getClass($branch);
        $section = (string) $this->input->post('section_id');
        $byType = $this->input->post('report_view') !== 'summary';
        $requireSection = is_array($this->app_lib->getClassTeacher());
        $sections = array();
        if ($this->input->post('search')) {
            if (!$branch || !$class || !isset($classes[$class])) {
                access_denied();
            }
            $sections = $this->app_lib->getSections($class, true);
            if (!$requireSection) {
                $sections['all'] = translate('all_sections');
            }
            if ($section === '') {
                $section = 'all';
            }
            if (!isset($sections[$section])) {
                access_denied();
            }
            $this->data['students'] = $this->fees_model->getClassFeeSummary($branch, $class, $section, $byType);
            $this->data['reportTitle'] = get_type_name_by_id('branch', $branch) . ' - ' .
                get_type_name_by_id('schoolyear', get_session_id(), 'school_year') . ' - ' .
                $classes[$class] . ' / ' . $sections[$section];
        }
        $this->data += compact('branch', 'class', 'classes', 'section', 'sections', 'requireSection', 'byType');
        $this->data['title'] = 'Class-wise Paid & Unpaid Fees';
        $this->data['sub_page'] = 'fees/class_fee_summary';
        $this->data['main_menu'] = 'fees_repots';
        $this->load->view('layout/index', $this->data);
    }

    public function due_report()
    {
        if (!get_permission('fees_reports', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($this->input->post('search')) {
            $this->data['class_id'] = $this->input->post('class_id');
            $this->data['section_id'] = $this->input->post('section_id');
            $this->data['invoicelist'] = $this->fees_model->getDueReport($this->data['class_id'], $this->data['section_id']);
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('due_fees_report');
        $this->data['sub_page'] = 'fees/due_report';
        $this->data['main_menu'] = 'fees_repots';
        $this->load->view('layout/index', $this->data);
    }

    public function payment_history()
    {
        if (!get_permission('fees_reports', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($this->input->post('search')) {
            $classID = $this->input->post('class_id');
            $paymentVia = $this->input->post('payment_via');
            $daterange = explode(' - ', $this->input->post('daterange'));
            $start = date("Y-m-d", strtotime($daterange[0]));
            $end = date("Y-m-d", strtotime($daterange[1]));
            $byType = $this->input->post('report_view') === 'type';
            $rows = $this->fees_model->getStuPaymentHistory($classID, "", $paymentVia === 'online' ? 'online' : 'all', $start, $end, $branchID);
            $this->load->library('fee_collection_report');
            $this->data['report'] = $this->fee_collection_report->build($rows, $paymentVia, $byType, $this->app_lib->getMonthslist());
            $this->data['invoicelist'] = $this->data['report']['details'];
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('fees_payment_history');
        $this->data['sub_page'] = 'fees/payment_history';
        $this->data['main_menu'] = 'fees_repots';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/daterangepicker/daterangepicker.css',
            ),
            'js' => array(
                'vendor/moment/moment.js',
                'vendor/daterangepicker/daterangepicker.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    public function student_fees_report()
    {
        if (!get_permission('fees_reports', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($this->input->post('search')) {
            $classID = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $enroll_id = $this->input->post('enroll_id');
            $typeID = $this->input->post('fees_type');
            $daterange = explode(' - ', $this->input->post('daterange'));
            $start = date("Y-m-d", strtotime($daterange[0]));
            $end = date("Y-m-d", strtotime($daterange[1]));
            $this->data['invoicelist'] = $this->fees_model->getStuPaymentReport($classID, $sectionID, $enroll_id, $typeID, $start, $end, $branchID);
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('student_fees_report');
        $this->data['sub_page'] = 'fees/student_fees_report';
        $this->data['main_menu'] = 'fees_repots';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/daterangepicker/daterangepicker.css',
            ),
            'js' => array(
                'vendor/moment/moment.js',
                'vendor/daterangepicker/daterangepicker.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    public function fine_report()
    {
        if (!get_permission('fees_reports', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if ($this->input->post('search')) {
            $classID = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $paymentVia = $this->input->post('payment_via');
            $daterange = explode(' - ', $this->input->post('daterange'));
            $start = date("Y-m-d", strtotime($daterange[0]));
            $end = date("Y-m-d", strtotime($daterange[1]));
            $this->data['invoicelist'] = $this->fees_model->getStuPaymentHistory($classID, $sectionID, $paymentVia, $start, $end, $branchID, true);
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('fees_fine_reports');
        $this->data['sub_page'] = 'fees/fine_report';
        $this->data['main_menu'] = 'fees_repots';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/daterangepicker/daterangepicker.css',
            ),
            'js' => array(
                'vendor/moment/moment.js',
                'vendor/daterangepicker/daterangepicker.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* Send SMS verification OTP for fee revert */
    public function send_revert_otp()
    {
        if (!get_permission('fees_revert', 'is_delete')) {
            $array = array('status' => 'error', 'message' => translate('access_denied'));
            echo json_encode($array);
            exit();
        }

        $enrollID = $this->input->post('enroll_id');
        $paymentIDs = $this->input->post('payment_ids');

        if (empty($paymentIDs) || !is_array($paymentIDs)) {
            echo json_encode(array('status' => 'error', 'message' => 'Please select at least one fee payment to revert.'));
            exit();
        }

        // Get basic details to find student branch
        $basic = $this->fees_model->getInvoiceBasic($enrollID);
        if (empty($basic)) {
            echo json_encode(array('status' => 'error', 'message' => translate('no_information_found')));
            exit();
        }

        $branchID = $basic['branch_id'];
        $branch = $this->db->get_where('branch', array('id' => $branchID))->row_array();
        if (empty($branch)) {
            echo json_encode(array('status' => 'error', 'message' => 'School/Branch not found.'));
            exit();
        }

        $adminMobile = !empty($branch['mobileno']) ? trim($branch['mobileno']) : '';
        if (empty($adminMobile)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Admin mobile number is not configured in School Settings for ' . $branch['school_name'] . '. Please update School Settings first.'
            ));
            exit();
        }

        $previousOtp = $this->session->userdata('fee_revert_otp');
        if (!empty($previousOtp['sent_at']) && time() - $previousOtp['sent_at'] < 60) {
            echo json_encode(array('status' => 'error', 'message' => 'Please wait 60 seconds before requesting another OTP.'));
            exit();
        }
        // Invalidate the previous challenge before attempting a new delivery.
        $this->session->unset_userdata('fee_revert_otp');
        $otp = (string) random_int(100000, 999999);
        $maskedMobile = '******' . substr(preg_replace('/[^0-9]/', '', $adminMobile), -4);
        $this->load->library('fast2sms_otp');
        $sendRes = $this->fast2sms_otp->send($adminMobile, $otp);
        if ($sendRes['status'] === true) {
            $this->session->set_userdata('fee_revert_otp', array(
                'otp_hash' => hash('sha256', $otp),
                'expires_at' => time() + 300,
                'sent_at' => time(),
                'attempts' => 0,
                'branch_id' => $branchID,
                'enroll_id' => $enrollID,
                'payment_ids' => array_values(array_unique(array_map('strval', $paymentIDs))),
            ));
            $res = array(
                'status' => 'success',
                'message' => 'A 6-digit verification OTP has been sent via SMS to Admin mobile: +91 ' . $maskedMobile,
                'masked_mobile' => $maskedMobile,
                'branch_id' => $branchID
            );
        } else {
            $res = array('status' => 'error', 'message' => $sendRes['message']);
        }

        echo json_encode($res);
        exit();
    }

    public function paymentRevert()
    {
        if (!get_permission('fees_revert', 'is_delete')) {
            $array = array('status' => 'error', 'message' => translate('access_denied'));
            echo json_encode($array);
            exit();
        }

        // Check SMS OTP verification
        $sessionOtp = $this->session->userdata('fee_revert_otp');
        if (empty($sessionOtp) || empty($sessionOtp['otp_hash'])) {
            $array = array('status' => 'error', 'message' => 'OTP verification is required. Please request an OTP before reverting fees.');
            echo json_encode($array);
            exit();
        }

        if (time() > $sessionOtp['expires_at']) {
            $this->session->unset_userdata('fee_revert_otp');
            $array = array('status' => 'error', 'message' => 'OTP has expired (valid for 5 minutes). Please click Resend OTP.');
            echo json_encode($array);
            exit();
        }

        $ids = $this->input->post('id');
        $selectedIDs = is_array($ids) ? array_values(array_unique(array_map('strval', $ids))) : array();
        $authorizedIDs = $sessionOtp['payment_ids'];
        sort($selectedIDs);
        sort($authorizedIDs);
        if (empty($selectedIDs) || $selectedIDs !== $authorizedIDs || (string) $this->input->post('enroll_id') !== (string) $sessionOtp['enroll_id']) {
            echo json_encode(array('status' => 'error', 'message' => 'Payment selection has changed. Please request a new OTP for the selected payments.'));
            exit();
        }
        $inputOtp = trim((string) $this->input->post('otp'));
        if (!preg_match('/^[0-9]{6}$/', $inputOtp) || !hash_equals($sessionOtp['otp_hash'], hash('sha256', $inputOtp))) {
            $sessionOtp['attempts']++;
            if ($sessionOtp['attempts'] >= 5) {
                $this->session->unset_userdata('fee_revert_otp');
                $message = 'Too many incorrect attempts. Please request a new SMS OTP.';
            } else {
                $this->session->set_userdata('fee_revert_otp', $sessionOtp);
                $message = 'Invalid OTP code. Please enter the correct 6-digit OTP sent via SMS to the admin mobile.';
            }
            echo json_encode(array('status' => 'error', 'message' => $message));
            exit();
        }

        // Valid OTP -> clear session OTP
        $this->session->unset_userdata('fee_revert_otp');

        $array = array('status' => 'success', 'message' => translate('information_deleted'));
        $ids = $selectedIDs;
        if (!empty($ids) && is_array($ids)) {
            foreach ($ids as $key => $value) {

                $feeDetails = $this->db->select('id,amount,fine')->where('id', $value)->get('fee_payment_history')->row();
                if (!empty($feeDetails)) {

                    $amount = ($feeDetails->amount + $feeDetails->fine);

                    $sql = "SELECT `transactions`.`account_id`, `transactions_links_details`.`transactions_id` FROM `transactions_links_details` INNER JOIN `transactions` ON `transactions`.`id` = `transactions_links_details`.`transactions_id` WHERE `transactions_links_details`.`payment_id` = " . $this->db->escape($value);
                    $transactionsDetails = $this->db->query($sql)->row();
                    if (!empty($transactionsDetails)) {

                        $sql = "UPDATE `transactions` SET `amount` = `amount` - $amount, `cr` = `cr` - $amount, `bal` = `bal` - $amount WHERE `id` = " . $this->db->escape($transactionsDetails->transactions_id);
                        $this->db->query($sql);

                        $sql = "UPDATE `accounts` SET `balance` = `balance` - $amount WHERE `id` = " . $this->db->escape($transactionsDetails->account_id);
                        $this->db->query($sql);
                    }
                    $this->db->where('id', $value);
                    $this->db->delete('fee_payment_history');
                }
            }
        }
        echo json_encode($array);
    }

    public function fee_fully_paid()
    {
        if (!get_permission('collect_fees', 'is_add')) {
            ajax_access_denied();
        }
        $this->form_validation->set_rules('date', translate('date'), 'trim|required');
        $this->form_validation->set_rules('pay_via', translate('payment_method'), 'trim|required');
        if ($this->form_validation->run() !== false) {
            $date = $this->input->post('date');
            $payVia = $this->input->post('pay_via');
            $invoiceID = $this->input->post('invoice_id');
            $basic = $this->fees_model->getInvoiceBasic($invoiceID);
            if (empty($basic))
                ajax_access_denied();

            $payment_history_ids = array();
            $allocations = $this->fees_model->getInvoiceDetails($invoiceID);
            $totalBalance = 0;
            $totalFine = 0;
            $paidFeeTypeNames = array();

            foreach ($allocations as $row) {
                $fine = $this->fees_model->feeFineCalculation($row['allocation_id'], $row['fee_type_id']);
                $b = $this->fees_model->getBalance($row['allocation_id'], $row['fee_type_id']);
                $fine = abs($fine - $b['fine']);
                if ($b['balance'] != 0) {
                    $totalBalance += $b['balance'];
                    $totalFine += $fine;
                    $tName = get_type_name_by_id('fees_type', $row['fee_type_id']);
                    if (!empty($tName)) {
                        $paidFeeTypeNames[] = $tName;
                    }
                    $arrayFees = array(
                        'allocation_id' => $row['allocation_id'],
                        'type_id' => $row['fee_type_id'],
                        'collect_by' => get_loggedin_user_id(),
                        'amount' => $b['balance'],
                        'discount' => 0,
                        'fine' => $fine,
                        'pay_via' => $payVia,
                        'remarks' => $this->input->post('remarks'),
                        'date' => $date,
                    );
                    $this->db->insert('fee_payment_history', $arrayFees);
                    $payment_history_ids[] = array('payment_id' => $this->db->insert_id());
                }
            }

            if (moduleIsEnabled('transport')) {
                $transport_fees = $this->fees_model->getStudentTransportFees($invoiceID, $basic['stoppage_point_id']);
                foreach ($transport_fees as $key => $value) {
                    $fine = $this->fees_model->transportFeeFineCalculation($value->id);
                    $b = $this->fees_model->getTransportBalance($value->id);
                    $balance = $b['balance'];
                    $fine = abs($fine - $b['fine']);
                
                    if ($b['balance'] != 0) {
                        $totalBalance += $b['balance'];
                        $totalFine += $fine;
                        $month = get_type_name_by_id('transport_fee_details', $value->id, 'month');
                        $paidFeeTypeNames[] = translate('transport_fees') . ' (' . $this->app_lib->getMonthslist($month) . ')';
                        $arrayFees = array(
                            'allocation_id' => NULL,
                            'type_id' => NULL,
                            'transport_fee_details_id' => $value->id,
                            'collect_by' => get_loggedin_user_id(),
                            'amount' => $b['balance'],
                            'discount' => 0,
                            'fine' => $fine,
                            'pay_via' => $payVia,
                            'remarks' => $this->input->post('remarks'),
                            'date' => $date,
                        );
                        $this->db->insert('fee_payment_history', $arrayFees);
                        $payment_history_ids[] = array('payment_id' => $this->db->insert_id());
                    }
                }
            }

            // transaction voucher save function
            if (isset($_POST['account_id'])) {
                $arrayTransaction = array(
                    'account_id' => $this->input->post('account_id'),
                    'amount' => ($totalBalance + $totalFine),
                    'date' => $date,
                );
                $this->fees_model->saveTransaction($arrayTransaction);
            }

            // send payment confirmation sms
            if (isset($_POST['guardian_sms'])) {
                $arrayData = array(
                    'student_id' => $this->input->post('student_id'),
                    'amount' => ($totalBalance + $totalFine),
                    'paid_date' => $date,
                );
                $this->sms_model->send_sms($arrayData, 2);
            }

            // send automatic consolidated whatsapp template message
            $combinedFeeDesc = implode(', ', array_unique($paidFeeTypeNames));
            if (empty($combinedFeeDesc)) {
                $combinedFeeDesc = translate('fully_paid');
            }
            $studentEnrollID = $this->input->post('student_id');
            $invoice = $this->fees_model->getInvoiceStatus($studentEnrollID);
            $receiptNo = !empty($invoice['invoice_no']) ? ('#' . $invoice['invoice_no']) : ('#' . (isset($payment_history_ids[0]['payment_id']) ? $payment_history_ids[0]['payment_id'] : '0'));

            set_alert('success', translate('information_has_been_saved_successfully'));
            $print_now = $this->input->post('print_now');
            $array = array(
                'status' => 'success',
                'student_id' => $this->input->post('student_id')
            );
            if (!empty($print_now)) {
                $array['payment_id'] = json_encode($payment_history_ids);
                $array['print'] = true;
            }

            // Immediately flush response to browser so receipt dialog opens instantly (< 5ms)
            $this->whatsapp_model->finish_request_fast($array);

            // Send WhatsApp message in background
            $this->whatsapp_model->send_fee_payment_notification($studentEnrollID, ($totalBalance + $totalFine), $combinedFeeDesc, $date, $receiptNo);
            exit();
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail', 'url' => '', 'error' => $error);
            echo json_encode($array);
        }
    }

    public function printFeesPaymentHistory()
    {
        if ($_POST) {
            $record = $this->input->post('data');
            $record_array = json_decode($record, true);
            $this->db->where_in('id', array_column($record_array, 'payment_id'));
            $paymentHistory = $this->db->select("sum(amount) as total_amount,sum(discount) as total_discount,sum(fine) as total_fine")->get('fee_payment_history')->row_array();
            $this->data['total_paid'] = $paymentHistory['total_amount'];
            $this->data['total_discount'] = $paymentHistory['total_discount'];
            $this->data['total_fine'] = $paymentHistory['total_fine'];
            $this->load->view('fees/printFeesPaymentHistory', $this->data);
        }
    }

    public function printFeesInvoice()
    {
        if ($_POST) {
            $record = $this->input->post('data');
            $record_array = json_decode($record);
            $total_fine = 0;
            $total_discount = 0;
            $total_paid = 0;
            $total_balance = 0;
            $total_amount = 0;
            foreach ($record_array as $key => $value) {
                if ($value->feeType == 'general') {
                    $deposit = $this->fees_model->getStudentFeeDeposit($value->allocationID, $value->feeTypeID);
                } elseif ($value->feeType == 'transport') {
                    $deposit = $this->fees_model->getStudentTransportFeeDeposit($value->trans_fd_id);
                }
                $full_amount = $value->feeAmount;
                $type_discount = $deposit['total_discount'];
                $type_fine = $deposit['total_fine'];
                $type_amount = $deposit['total_amount'];
                $balance = $full_amount - ($type_amount + $type_discount);
                $total_discount += $type_discount;
                $total_fine += $type_fine;
                $total_paid += $type_amount;
                $total_balance += $balance;
                $total_amount += $full_amount;
            }
            $this->data['total_amount'] = $total_amount;
            $this->data['total_paid'] = $total_paid;
            $this->data['total_discount'] = $total_discount;
            $this->data['total_fine'] = $total_fine;
            $this->data['total_balance'] = $total_balance;
            $this->load->view('fees/printFeesInvoice', $this->data);
        }
    }

    public function payReceiptPrint()
    {
        if ($_POST || $_GET) {
            if (!get_permission('collect_fees', 'is_add')) {
                ajax_access_denied();
            }
            $studentID = $this->input->post('student_id');
            if (empty($studentID)) {
                $studentID = $this->input->get('student_id');
            }
            $record = $this->input->post('data');
            if (empty($record)) {
                $record = $this->input->get('data');
            }
            $copyType = $this->input->post('copy_type');
            if (empty($copyType)) {
                $copyType = $this->input->get('copy_type');
            }
            if (empty($copyType)) {
                $copyType = $this->input->post('modal_receipt_copy');
            }
            if (empty($copyType)) {
                $copyType = $this->input->post('receipt_copy');
            }
            if (empty($copyType)) {
                $copyType = $this->input->get('receipt_copy');
            }
            $copyType = strtolower(trim((string)$copyType));
            $this->data['receiptLayout'] = in_array($copyType, array('student_a5', 'student_right', 'student_third', 'student_198', 'student_99'), true) ? $copyType : '';
            if (in_array($copyType, array('student', 'student_only', 'student_copy', 'student copy'))) {
                $copyType = 'student';
            } elseif (in_array($copyType, array('office', 'office_only', 'office_copy', 'office copy'))) {
                $copyType = 'office';
            } else {
                $copyType = $copyType === 'both' ? 'both' : 'student';
            }
            $this->data['studentID'] = $studentID;
            $this->data['record'] = $record;
            $this->data['copyType'] = $copyType;
            $this->load->view('fees/paySlipPrint', $this->data);
        }
    }

    public function selectedFeesPay()
    {
        if (!get_permission('collect_fees', 'is_add')) {
            ajax_access_denied();
        }

        $items = $this->input->post('collect_fees');
        foreach ($items as $key => $value) {
            $this->form_validation->set_rules('collect_fees[' . $key . '][date]', translate('date'), 'trim|required');
            $this->form_validation->set_rules('collect_fees[' . $key . '][pay_via]', translate('payment_method'), 'trim|required');
            $this->form_validation->set_rules('collect_fees[' . $key . '][amount]', translate('amount'), 'trim|required|numeric|greater_than[0]');
            $this->form_validation->set_rules('collect_fees[' . $key . '][discount_amount]', translate('discount'), 'trim|numeric');
            $this->form_validation->set_rules('collect_fees[' . $key . '][fine_amount]', translate('fine'), 'trim|numeric');
            if (isset($value['account_id'])) {
                $this->form_validation->set_rules('collect_fees[' . $key . '][account_id]', translate('account'), 'trim|required');
            }

            if ($value['fee_type'] == 'general') {
                $remainAmount = $this->fees_model->getBalance($value['allocation_id'], $value['type_id']);
                if ($remainAmount['balance'] < $value['amount']) {
                    $error = array('collect_fees[' . $key . '][amount]' => 'Amount cannot be greater than the remaining.');
                    $array = array('status' => 'fail', 'error' => $error);
                    echo json_encode($array);
                    exit;
                }

                $remainAmount = $this->fees_model->getBalance($value['allocation_id'], $value['type_id']);
                if ($remainAmount['balance'] < $value['discount_amount']) {
                    $error = array('collect_fees[' . $key . '][discount_amount]' => 'Amount cannot be greater than the remaining.');
                    $array = array('status' => 'fail', 'error' => $error);
                    echo json_encode($array);
                    exit;
                }
            } elseif($value['fee_type'] == 'transport') {
                // transport fees data processing
                $remainAmount = $this->fees_model->getTransportBalance($value['trans_fd_id']);
                if ($remainAmount['balance'] < $value['amount']) {
                    $error = array('collect_fees[' . $key . '][amount]' => 'Amount cannot be greater than the remaining.');
                    $array = array('status' => 'fail', 'error' => $error);
                    echo json_encode($array);
                    exit;
                }

                $remainAmount = $this->fees_model->getTransportBalance($value['trans_fd_id']);
                if ($remainAmount['balance'] < $value['discount_amount']) {
                    $error = array('collect_fees[' . $key . '][discount_amount]' => 'Amount cannot be greater than the remaining.');
                    $array = array('status' => 'fail', 'error' => $error);
                    echo json_encode($array);
                    exit;
                }  
            }
        }

        if ($this->form_validation->run() !== false) {
            $studentID = $this->input->post('student_id');
            $payment_history_ids = array();
            $totalConsolidatedAmount = 0;
            $paidFeeTypeNames = array();
            $lastPaymentDate = date('Y-m-d');

            foreach ($items as $key => $value) {
                $amount = $value['amount'];
                $fineAmount = $value['fine_amount'];
                $discountAmount = $value['discount_amount'];
                $date = $value['date'];
                $lastPaymentDate = $date;
                $payVia = $value['pay_via'];
                $netPaidItem = ($amount + $fineAmount) - $discountAmount;
                $totalConsolidatedAmount += $netPaidItem;

                // Collect fee type / month name
                if ($value['fee_type'] == 'transport') {
                    $month = get_type_name_by_id('transport_fee_details', $value['trans_fd_id'], 'month');
                    $paidFeeTypeNames[] = translate('transport_fees') . ' (' . $this->app_lib->getMonthslist($month) . ')';
                } else {
                    $tName = get_type_name_by_id('fees_type', $value['type_id']);
                    if (!empty($tName)) {
                        $paidFeeTypeNames[] = $tName;
                    }
                }

                $arrayFees = array(
                    'allocation_id' => $value['allocation_id'],
                    'type_id' => $value['type_id'],
                    'collect_by' => get_loggedin_user_id(),
                    'amount' => ($amount - $discountAmount),
                    'discount' => $discountAmount,
                    'fine' => $fineAmount,
                    'pay_via' => $payVia,
                    'remarks' => $value['remarks'],
                    'date' => $date,
                );
                // transport fees data processing
                if ($value['fee_type'] == 'transport') {
                    $arrayFees['allocation_id'] = NULL;
                    $arrayFees['type_id'] = NULL;
                    $arrayFees['transport_fee_details_id'] = $value['trans_fd_id'];
                }
                $this->db->insert('fee_payment_history', $arrayFees);
                $payment_history_ids[] = array('payment_id' => $this->db->insert_id());

                // transaction voucher save function
                if (isset($value['account_id'])) {
                    $arrayTransaction = array(
                        'account_id' => $value['account_id'],
                        'amount' => ($amount + $fineAmount) - $discountAmount,
                        'date' => $date,
                    );
                    $this->fees_model->saveTransaction($arrayTransaction);
                }
                // send payment confirmation sms
                $arrayData = array(
                    'student_id' => $studentID,
                    'amount' => ($amount + $fineAmount) - $discountAmount,
                    'paid_date' => _d($date),
                );
                $this->sms_model->send_sms($arrayData, 2);
            }

            // send automatic consolidated whatsapp template message (SINGLE message for total bill)
            $combinedFeeDesc = implode(', ', array_unique($paidFeeTypeNames));
            if (empty($combinedFeeDesc)) {
                $combinedFeeDesc = translate('fees');
            }
            $invoice = $this->fees_model->getInvoiceStatus($studentID);
            $receiptNo = !empty($invoice['invoice_no']) ? ('#' . $invoice['invoice_no']) : ('#' . (isset($payment_history_ids[0]['payment_id']) ? $payment_history_ids[0]['payment_id'] : '0'));

            set_alert('success', translate('information_has_been_saved_successfully'));
            $print_now = $this->input->post('print_now');
            $copy_type = $this->input->post('modal_receipt_copy');
            if (empty($copy_type)) {
                $copy_type = $this->input->post('receipt_copy');
            }
            if (empty($copy_type)) {
                $copy_type = $this->input->post('copy_type');
            }
            if (empty($copy_type)) {
                $copy_type = 'student';
            }
            $array = array(
                'status' => 'success',
                'student_id' => $studentID,
                'copy_type' => $copy_type
            );
            if (!empty($print_now)) {
                $array['payment_id'] = json_encode($payment_history_ids);
                $array['print'] = true;
            }

            // Immediately flush response to browser so receipt dialog opens instantly (< 5ms)
            $this->whatsapp_model->finish_request_fast($array);

            // Send WhatsApp message in background
            $this->whatsapp_model->send_fee_payment_notification($studentID, $totalConsolidatedAmount, $combinedFeeDesc, $lastPaymentDate, $receiptNo);
            exit();
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail', 'error' => $error);
            echo json_encode($array);
        }
    }

    public function selectedFeesCollect()
    {
        if ($_POST) {
            $record = $this->input->post('data');
            $record_array = json_decode($record);
            $this->data['student_id'] = $this->input->post('student_id');
            $this->data['branch_id'] = $this->application_model->get_branch_id();
            $this->data['record_array'] = $record_array;
            $this->load->view('fees/selectedFeesCollect', $this->data);
        }
    }
}
