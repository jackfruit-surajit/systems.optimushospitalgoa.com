<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Collectionreport extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('collection_report_model');
    }

    /**
     * Resolve safe from/to date range from GET/POST params with sensible defaults.
     */
    private function resolveDateRange($default_preset = 'today')
    {
        $preset    = $this->input->get_post('preset');
        $from_date = trim((string) $this->input->get_post('from_date'));
        $to_date   = trim((string) $this->input->get_post('to_date'));

        if ($preset === null && $from_date === '' && $to_date === '') {
            $preset = $default_preset;
        }

        $today = date('Y-m-d');
        switch ($preset) {
            case 'today':
                $from_date = $today;
                $to_date   = $today;
                break;
            case 'yesterday':
                $y         = date('Y-m-d', strtotime('-1 day'));
                $from_date = $y;
                $to_date   = $y;
                break;
            case 'this_week':
                $from_date = date('Y-m-d', strtotime('monday this week'));
                $to_date   = $today;
                break;
            case 'this_month':
                $from_date = date('Y-m-01');
                $to_date   = $today;
                break;
            case 'last_month':
                $from_date = date('Y-m-01', strtotime('first day of last month'));
                $to_date   = date('Y-m-t', strtotime('last month'));
                break;
            case 'custom':
            default:
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                    $from_date = date('Y-m-01');
                }
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                    $to_date = $today;
                }
                $preset = 'custom';
                break;
        }

        if ($from_date > $to_date) {
            $tmp       = $from_date;
            $from_date = $to_date;
            $to_date   = $tmp;
        }

        return array(
            'preset'    => $preset,
            'from_date' => $from_date,
            'to_date'   => $to_date,
        );
    }

    /**
     * Check if logged-in user is Super Admin / Admin / Accountant (can view all staff reports).
     */
    private function canViewAllStaff()
    {
        $admin = $this->session->userdata('hospitaladmin');
        if (empty($admin['roles'])) {
            return false;
        }
        foreach ($admin['roles'] as $role_name => $role_id) {
            $r = strtolower($role_name);
            if ($r === 'super admin' || $r === 'admin' || $r === 'accountant' || (int) $role_id === 7) {
                return true;
            }
        }
        return false;
    }

    public function index()
    {
        redirect('admin/collectionreport/doctor');
    }

    /**
     * 1. Doctor Collection Report
     */
    public function doctor()
    {
        $this->session->set_userdata('top_menu', 'collection_report');
        $this->session->set_userdata('sub_menu', 'collectionreport/doctor');
        $this->session->set_userdata('subsub_menu', '');

        $dates      = $this->resolveDateRange('this_month');
        $doctor_id  = $this->input->get_post('doctor_id');
        $visit_type = $this->input->get_post('visit_type') ?: 'all';

        $data = array();
        $data['title']      = 'Doctor Collection Report';
        $data['preset']     = $dates['preset'];
        $data['from_date']  = $dates['from_date'];
        $data['to_date']    = $dates['to_date'];
        $data['doctor_id']  = $doctor_id;
        $data['visit_type'] = $visit_type;
        $data['doctors']    = $this->collection_report_model->getDoctors();
        $data['permanent_ids'] = Collection_report_model::PERMANENT_DOCTOR_IDS;
        $data['report']     = $this->collection_report_model->getDoctorCollectionReport(
            $dates['from_date'],
            $dates['to_date'],
            $doctor_id,
            $visit_type
        );
        $data['currency_symbol'] = $this->customlib->getHospitalCurrencyFormat();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/collectionreport/doctor', $data);
        $this->load->view('layout/footer', $data);
    }

    /**
     * 2. Test Collect Report
     */
    public function test()
    {
        $this->session->set_userdata('top_menu', 'collection_report');
        $this->session->set_userdata('sub_menu', 'collectionreport/test');
        $this->session->set_userdata('subsub_menu', '');

        $dates         = $this->resolveDateRange('this_month');
        $group_by      = $this->input->get_post('group_by') === 'monthly' ? 'monthly' : 'daily';
        $source_filter = $this->input->get_post('source_filter') ?: 'all';

        $data = array();
        $data['title']         = 'Test Collect Report';
        $data['preset']        = $dates['preset'];
        $data['from_date']     = $dates['from_date'];
        $data['to_date']       = $dates['to_date'];
        $data['group_by']      = $group_by;
        $data['source_filter'] = $source_filter;
        $data['report']        = $this->collection_report_model->getTestCollectReport(
            $dates['from_date'],
            $dates['to_date'],
            $group_by,
            $source_filter
        );
        $data['currency_symbol'] = $this->customlib->getHospitalCurrencyFormat();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/collectionreport/test', $data);
        $this->load->view('layout/footer', $data);
    }

    /**
     * 3. Department Collection Report
     */
    public function department()
    {
        $this->session->set_userdata('top_menu', 'collection_report');
        $this->session->set_userdata('sub_menu', 'collectionreport/department');
        $this->session->set_userdata('subsub_menu', '');

        $dates = $this->resolveDateRange('this_month');

        $data = array();
        $data['title']           = 'Department Collection Report';
        $data['preset']          = $dates['preset'];
        $data['from_date']       = $dates['from_date'];
        $data['to_date']         = $dates['to_date'];
        $data['report']          = $this->collection_report_model->getDepartmentCollectionReport(
            $dates['from_date'],
            $dates['to_date']
        );
        $data['currency_symbol'] = $this->customlib->getHospitalCurrencyFormat();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/collectionreport/department', $data);
        $this->load->view('layout/footer', $data);
    }

    /**
     * 4. Staff Daily Collection Report
     */
    public function staff()
    {
        $this->session->set_userdata('top_menu', 'collection_report');
        $this->session->set_userdata('sub_menu', 'collectionreport/staff');
        $this->session->set_userdata('subsub_menu', '');

        $dates        = $this->resolveDateRange('today');
        $can_view_all = $this->canViewAllStaff();
        $current_id   = (int) $this->customlib->getStaffID();
        $staff_id     = $this->input->get_post('staff_id');
        $payment_mode = trim((string) $this->input->get_post('payment_mode'));

        // Non-admin staff can only view their own daily collection report
        if (!$can_view_all) {
            $staff_id = $current_id;
        }

        $data = array();
        $data['title']           = 'Staff Daily Collection Report';
        $data['preset']          = $dates['preset'];
        $data['from_date']       = $dates['from_date'];
        $data['to_date']         = $dates['to_date'];
        $data['can_view_all']    = $can_view_all;
        $data['staff_id']        = $staff_id;
        $data['payment_mode']    = $payment_mode;
        $data['staff_list']      = $this->collection_report_model->getCollectionStaff();
        $data['report']          = $this->collection_report_model->getStaffDailyCollectionReport(
            $dates['from_date'],
            $dates['to_date'],
            $staff_id,
            $payment_mode
        );
        $data['currency_symbol'] = $this->customlib->getHospitalCurrencyFormat();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/collectionreport/staff', $data);
        $this->load->view('layout/footer', $data);
    }
}
