<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Collection_report_model
 *
 * Implements hospital accounting & revenue-sharing reports:
 *  - Doctor Collection Report (OPD 80/20, Permanent doctors 100/0, Echo/USG 50/50, IPD consultation 100/0)
 *  - Test Collect Report (Daily & Monthly test counts + collections for OPD + IPD, 100% Hospital share)
 *  - Department Collection Report (Department-wise summary + RBSL/Dressing/USG/X-Ray/Echo/ECG breakdown)
 *  - Staff Daily Collection Report (Total, GPay/UPI, Cash, Other, Refunds, Net Cash Handover)
 */
class Collection_report_model extends MY_Model
{
    /**
     * Staff IDs of permanent doctors who receive 100% of OPD consultation fees.
     *  - 24: Preetam Kalangutkar
     *  - 28: Amit Kalangutkar
     */
    const PERMANENT_DOCTOR_IDS = array(24, 28);

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Check if a staff ID belongs to a permanent doctor.
     */
    public function isPermanentDoctor($staff_id)
    {
        return in_array((int) $staff_id, self::PERMANENT_DOCTOR_IDS, true);
    }

    /**
     * Fetch active doctors (role = Doctor or permanent doctor IDs).
     */
    public function getDoctors()
    {
        $sql = "SELECT DISTINCT s.id, s.employee_id,
                       TRIM(CONCAT(COALESCE(s.name, ''), ' ', COALESCE(s.surname, ''))) AS full_name
                FROM staff s
                LEFT JOIN staff_roles sr ON sr.staff_id = s.id
                LEFT JOIN roles r ON r.id = sr.role_id
                WHERE s.is_active = 1
                  AND (LOWER(r.name) LIKE '%doctor%' OR s.id IN (" . implode(',', self::PERMANENT_DOCTOR_IDS) . "))
                  AND LOWER(TRIM(s.name)) NOT IN ('self', 'rmo', 'physiotherapy')
                ORDER BY s.name ASC, s.surname ASC";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Fetch staff members who have received payments or are active reception/admin/billing staff.
     */
    public function getCollectionStaff()
    {
        $sql = "SELECT DISTINCT s.id, s.employee_id,
                       TRIM(CONCAT(COALESCE(s.name, ''), ' ', COALESCE(s.surname, ''))) AS full_name,
                       COALESCE(r.name, '') AS role_name
                FROM staff s
                LEFT JOIN staff_roles sr ON sr.staff_id = s.id
                LEFT JOIN roles r ON r.id = sr.role_id
                LEFT JOIN transactions t ON t.received_by = s.id
                WHERE t.id IS NOT NULL
                   OR (s.is_active = 1 AND LOWER(r.name) IN ('super admin', 'admin', 'accountant', 'receptionist'))
                ORDER BY s.name ASC, s.surname ASC";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Attempt to extract a doctor name from a charge description such as:
     *   "Dr. Jessica Pereira - Day visit"
     *   "Abdomen and Pelvis USG by Dr. Kalpit Tendulkar"
     *   "Echocardiogram (2D Echo) by Dr. Michelle Veigas Parab"
     *
     * Returns ['staff_id' => int|null, 'name' => string] or null if no doctor found.
     */
    private function extractDoctorFromChargeName($charge_name, $doctors_by_id)
    {
        $name = trim((string) $charge_name);
        if ($name === '') {
            return null;
        }

        // First try matching against known staff doctors (longest full name first)
        $lower_charge = strtolower($name);
        foreach ($doctors_by_id as $doc_id => $doc_info) {
            $doc_clean = strtolower(trim(preg_replace('/^dr\.?\s*/i', '', $doc_info['full_name'])));
            if (strlen($doc_clean) >= 4 && strpos($lower_charge, $doc_clean) !== false) {
                return array(
                    'staff_id' => (int) $doc_id,
                    'name'     => $doc_info['display_name'],
                );
            }
        }

        // Try extracting "by Dr. ..." or "Dr. ..." pattern for visiting/external doctors
        if (preg_match('/(?:by\s+|-\s*|^)(Dr\.?\s+[A-Z][a-zA-Z]+(?:\s+[A-Z][a-zA-Z]+){0,3})/', $name, $m)) {
            $extracted = trim(preg_replace('/\s+/', ' ', $m[1]));
            // Trim trailing noise words
            $extracted = preg_replace('/\s+(Day|Night|Visit|Evening|Morning|Consultant|Radiologist|MBBS|MD|Charges).*$/i', '', $extracted);
            $extracted = trim($extracted, " -.,()");
            if (strlen($extracted) >= 5) {
                return array(
                    'staff_id' => null,
                    'name'     => $extracted,
                );
            }
        }

        return null;
    }

    /**
     * Format doctor display name cleanly with "Dr." prefix.
     */
    private function formatDoctorName($full_name)
    {
        $full_name = trim(preg_replace('/\s+/', ' ', (string) $full_name));
        if ($full_name === '') {
            return 'Unassigned / Other';
        }
        if (stripos($full_name, 'dr.') === 0 || stripos($full_name, 'dr ') === 0) {
            return $full_name;
        }
        return 'Dr. ' . $full_name;
    }

    /**
     * Build map of all active doctors keyed by staff ID, sorted longest-name-first.
     */
    private function getDoctorsLookupMap()
    {
        $rows = $this->getDoctors();
        $map  = array();
        foreach ($rows as $r) {
            $map[(int) $r['id']] = array(
                'id'           => (int) $r['id'],
                'full_name'    => $r['full_name'],
                'display_name' => $this->formatDoctorName($r['full_name']),
                'is_permanent' => $this->isPermanentDoctor($r['id']),
            );
        }
        uasort($map, function ($a, $b) {
            return strlen($b['full_name']) - strlen($a['full_name']);
        });
        return $map;
    }

    /**
     * 1. DOCTOR COLLECTION REPORT (with Revenue Sharing Rules from Hospital Accounting)
     *
     * Rules:
     *  - OPD Consultation (Permanent: Dr. Preetam & Dr. Amit): 100% Doctor / 0% Hospital
     *  - OPD Consultation (Other / Contractual doctors):       80% Doctor / 20% Hospital
     *  - Echo / USG:                                           50% Doctor / 50% Hospital
     *  - IPD Doctor Consultation (All doctors):               100% Doctor / 0% Hospital
     *  - All other tests (Lab/Pathology/etc.):                  0% Doctor / 100% Hospital
     */
    public function getDoctorCollectionReport($from_date, $to_date, $doctor_id = null, $visit_type = 'all')
    {
        $from_dt = $from_date . ' 00:00:00';
        $to_dt   = $to_date . ' 23:59:59';

        $doctors_map = $this->getDoctorsLookupMap();
        $filter_doc_name = null;
        if (!empty($doctor_id) && isset($doctors_map[(int) $doctor_id])) {
            $filter_doc_name = $doctors_map[(int) $doctor_id]['display_name'];
        }

        // Fetch relevant patient_charges:
        //  - OPD Consultation: charge_category_id = 131 OR name/cat LIKE '%consult%' (OPD)
        //  - IPD Consultation: charge_category_id = 55  OR name/cat LIKE '%consult%' (IPD)
        //  - Echo / USG: charge_category_id IN (111, 112, 146, 167) or name matches Echo/USG/Ultrasound/Sonography (excluding pure machine charges)
        $sql = "SELECT pc.id, pc.date, pc.opd_id, pc.ipd_id, pc.qty, pc.amount,
                       c.id AS charge_id, c.name AS charge_name, c.charge_category_id,
                       cc.name AS category_name,
                       ctm.charge_type,
                       COALESCE(opd.patient_id, ipd.patient_id) AS patient_id,
                       p.patient_name,
                       COALESCE(vd_pc.cons_doctor, vd_opd.cons_doctor) AS opd_doctor_id,
                       ipd.cons_doctor AS ipd_doctor_id,
                       ipd.discharged AS ipd_discharged
                FROM patient_charges pc
                JOIN charges c ON c.id = pc.charge_id
                LEFT JOIN charge_categories cc ON cc.id = c.charge_category_id
                LEFT JOIN charge_type_master ctm ON ctm.id = cc.charge_type_id
                LEFT JOIN opd_details opd ON opd.id = pc.opd_id
                LEFT JOIN ipd_details ipd ON ipd.id = pc.ipd_id
                LEFT JOIN patients p ON p.id = COALESCE(opd.patient_id, ipd.patient_id)
                LEFT JOIN visit_details vd_pc ON vd_pc.patient_charge_id = pc.id
                LEFT JOIN (
                    SELECT opd_details_id, MIN(cons_doctor) AS cons_doctor
                    FROM visit_details
                    GROUP BY opd_details_id
                ) vd_opd ON vd_opd.opd_details_id = pc.opd_id
                WHERE pc.date >= ? AND pc.date <= ?
                  AND (
                      c.charge_category_id IN (131, 55, 111, 112, 146, 167)
                      OR LOWER(cc.name) LIKE '%consult%'
                      OR LOWER(cc.name) LIKE '%ultrasound%'
                      OR LOWER(cc.name) LIKE '%usg%'
                      OR LOWER(cc.name) LIKE '%echo%'
                      OR LOWER(c.name) LIKE '%echo%'
                      OR LOWER(c.name) LIKE '%usg%'
                      OR LOWER(c.name) LIKE '%ultrasound%'
                      OR LOWER(c.name) LIKE '%sonography%'
                  )
                ORDER BY pc.date DESC, pc.id DESC";

        $rows = $this->db->query($sql, array($from_dt, $to_dt))->result_array();

        $summary = array(); // keyed by doctor_key
        $details = array();
        $totals  = array(
            'opd_amount'     => 0.0,
            'opd_doc_share'  => 0.0,
            'opd_hosp_share' => 0.0,
            'ipd_amount'     => 0.0,
            'ipd_doc_share'  => 0.0,
            'ipd_hosp_share' => 0.0,
            'echo_usg_amt'   => 0.0,
            'echo_doc_share' => 0.0,
            'echo_hosp_share'=> 0.0,
            'total_amount'   => 0.0,
            'total_doc_share'=> 0.0,
            'total_hosp_share'=> 0.0,
            'total_count'    => 0,
        );

        foreach ($rows as $row) {
            $amt       = (float) $row['amount'];
            $cat_id    = (int) $row['charge_category_id'];
            $cat_low   = strtolower((string) $row['category_name']);
            $name_low  = strtolower((string) $row['charge_name']);

            // Skip pure equipment/machine rental charges from doctor share
            if (strpos($name_low, 'machine') !== false && (strpos($name_low, 'usg') !== false || strpos($name_low, 'ultrasound') !== false)) {
                continue;
            }

            // Classify bucket: echo_usg, ipd_consult, or opd_consult
            $is_echo_usg = (
                in_array($cat_id, array(111, 112, 146, 167), true) ||
                strpos($cat_low, 'ultrasound') !== false ||
                strpos($cat_low, 'usg') !== false ||
                strpos($cat_low, 'echo') !== false ||
                strpos($name_low, 'echo') !== false ||
                strpos($name_low, 'usg') !== false ||
                strpos($name_low, 'ultrasound') !== false ||
                strpos($name_low, 'sonography') !== false
            );

            $bucket = '';
            $source = !empty($row['ipd_id']) ? 'IPD' : 'OPD';

            if ($is_echo_usg) {
                $bucket = 'echo_usg';
            } elseif ($source === 'IPD' && ($cat_id === 55 || strpos($cat_low, 'consult') !== false)) {
                $bucket = 'ipd_consult';
            } elseif ($source === 'OPD' && ($cat_id === 131 || strpos($cat_low, 'consult') !== false)) {
                $bucket = 'opd_consult';
            } else {
                continue;
            }

            // Apply visit_type filter
            if ($visit_type === 'opd' && $source !== 'OPD') {
                continue;
            }
            if ($visit_type === 'ipd' && $source !== 'IPD') {
                continue;
            }
            if ($visit_type === 'echo_usg' && $bucket !== 'echo_usg') {
                continue;
            }

            // Resolve Doctor attribution
            $doc_staff_id = null;
            $doc_name     = '';

            $extracted = $this->extractDoctorFromChargeName($row['charge_name'], $doctors_map);
            if ($extracted !== null) {
                $doc_staff_id = $extracted['staff_id'];
                $doc_name     = $extracted['name'];
            }

            if ($doc_name === '') {
                $fallback_id = ($source === 'IPD') ? (int) $row['ipd_doctor_id'] : (int) $row['opd_doctor_id'];
                if ($fallback_id > 0 && isset($doctors_map[$fallback_id])) {
                    $doc_staff_id = $fallback_id;
                    $doc_name     = $doctors_map[$fallback_id]['display_name'];
                } elseif ($fallback_id > 0) {
                    $doc_staff_id = $fallback_id;
                    $doc_name     = 'Doctor #' . $fallback_id;
                } else {
                    $doc_name = 'Unassigned / Other';
                }
            }

            // Apply doctor filter
            if (!empty($doctor_id)) {
                $matched = ($doc_staff_id !== null && (int) $doc_staff_id === (int) $doctor_id)
                        || ($filter_doc_name !== null && strcasecmp($doc_name, $filter_doc_name) === 0);
                if (!$matched) {
                    continue;
                }
            }

            $is_permanent = ($doc_staff_id !== null && $this->isPermanentDoctor($doc_staff_id));

            // Calculate Revenue Sharing
            if ($bucket === 'echo_usg') {
                $doc_pct    = 50;
                $hosp_pct   = 50;
                $rule_label = 'Echo/USG (50/50)';
            } elseif ($bucket === 'ipd_consult') {
                $doc_pct    = 100;
                $hosp_pct   = 0;
                $rule_label = 'IPD Consult (100/0)';
            } else {
                if ($is_permanent) {
                    $doc_pct    = 100;
                    $hosp_pct   = 0;
                    $rule_label = 'OPD Permanent (100/0)';
                } else {
                    $doc_pct    = 80;
                    $hosp_pct   = 20;
                    $rule_label = 'OPD Consult (80/20)';
                }
            }

            $doc_share  = round($amt * $doc_pct / 100, 2);
            $hosp_share = round($amt - $doc_share, 2);

            $doc_key = $doc_staff_id ? 'id_' . $doc_staff_id : 'name_' . md5(strtolower($doc_name));
            if (!isset($summary[$doc_key])) {
                $summary[$doc_key] = array(
                    'doctor_id'       => $doc_staff_id,
                    'doctor_name'     => $doc_name,
                    'is_permanent'    => $is_permanent,
                    'opd_count'       => 0,
                    'opd_amount'      => 0.0,
                    'opd_doc_share'   => 0.0,
                    'opd_hosp_share'  => 0.0,
                    'ipd_count'       => 0,
                    'ipd_amount'      => 0.0,
                    'ipd_doc_share'   => 0.0,
                    'ipd_hosp_share'  => 0.0,
                    'echo_usg_count'  => 0,
                    'echo_usg_amount' => 0.0,
                    'echo_doc_share'  => 0.0,
                    'echo_hosp_share' => 0.0,
                    'total_count'     => 0,
                    'total_amount'    => 0.0,
                    'doctor_share'    => 0.0,
                    'hospital_share'  => 0.0,
                );
            }

            $summary[$doc_key]['total_count']    += 1;
            $summary[$doc_key]['total_amount']   += $amt;
            $summary[$doc_key]['doctor_share']   += $doc_share;
            $summary[$doc_key]['hospital_share'] += $hosp_share;

            $totals['total_count']      += 1;
            $totals['total_amount']     += $amt;
            $totals['total_doc_share']  += $doc_share;
            $totals['total_hosp_share'] += $hosp_share;

            if ($bucket === 'opd_consult') {
                $summary[$doc_key]['opd_count']      += 1;
                $summary[$doc_key]['opd_amount']     += $amt;
                $summary[$doc_key]['opd_doc_share']  += $doc_share;
                $summary[$doc_key]['opd_hosp_share'] += $hosp_share;
                $totals['opd_amount']                += $amt;
                $totals['opd_doc_share']             += $doc_share;
                $totals['opd_hosp_share']            += $hosp_share;
            } elseif ($bucket === 'ipd_consult') {
                $summary[$doc_key]['ipd_count']      += 1;
                $summary[$doc_key]['ipd_amount']     += $amt;
                $summary[$doc_key]['ipd_doc_share']  += $doc_share;
                $summary[$doc_key]['ipd_hosp_share'] += $hosp_share;
                $totals['ipd_amount']                += $amt;
                $totals['ipd_doc_share']             += $doc_share;
                $totals['ipd_hosp_share']            += $hosp_share;
            } else {
                $summary[$doc_key]['echo_usg_count']  += 1;
                $summary[$doc_key]['echo_usg_amount'] += $amt;
                $summary[$doc_key]['echo_doc_share']  += $doc_share;
                $summary[$doc_key]['echo_hosp_share'] += $hosp_share;
                $totals['echo_usg_amt']               += $amt;
                $totals['echo_doc_share']             += $doc_share;
                $totals['echo_hosp_share']            += $hosp_share;
            }

            $details[] = array(
                'date'           => $row['date'],
                'source'         => $source,
                'ref_no'         => $source === 'IPD' ? ('IPDN' . $row['ipd_id']) : ('OPDN' . $row['opd_id']),
                'patient_name'   => $row['patient_name'],
                'doctor_name'    => $doc_name,
                'is_permanent'   => $is_permanent,
                'charge_name'    => $row['charge_name'],
                'category_name'  => $row['category_name'],
                'qty'            => (int) $row['qty'],
                'amount'         => $amt,
                'rule_label'     => $rule_label,
                'doc_pct'        => $doc_pct,
                'hosp_pct'       => $hosp_pct,
                'doctor_share'   => $doc_share,
                'hospital_share' => $hosp_share,
            );
        }

        // Sort summary by total_amount desc
        usort($summary, function ($a, $b) {
            return $b['total_amount'] <=> $a['total_amount'];
        });

        return array(
            'summary' => array_values($summary),
            'details' => $details,
            'totals'  => $totals,
        );
    }

    /**
     * 2. TEST COLLECT REPORT (Daily & Monthly test counts + collections, OPD + IPD)
     *
     * Rules from PDF:
     *  - All test amount charges go 100% to Hospital (Echo/USG flagged separately as 50/50 if shown).
     *  - Daily & Monthly counts of how many tests are done (OPD + IPD).
     *  - Daily & Monthly amount collected from tests.
     *  - For IPD patients, discharged cases are treated as Paid on Discharge.
     */
    public function getTestCollectReport($from_date, $to_date, $group_by = 'daily', $source_filter = 'all')
    {
        $from_dt = $from_date . ' 00:00:00';
        $to_dt   = $to_date . ' 23:59:59';

        $date_expr_pc = ($group_by === 'monthly') ? "DATE_FORMAT(pc.date, '%Y-%m')" : "DATE(pc.date)";
        $date_expr_pb = ($group_by === 'monthly') ? "DATE_FORMAT(pb.date, '%Y-%m')" : "DATE(pb.date)";
        $date_expr_pr = ($group_by === 'monthly') ? "DATE_FORMAT(pr.reporting_date, '%Y-%m')" : "DATE(pr.reporting_date)";

        // A. Test charges recorded in patient_charges (Pathology = 4, Radiology = 5)
        $pc_where_source = '';
        if ($source_filter === 'opd') {
            $pc_where_source = ' AND pc.opd_id IS NOT NULL';
        } elseif ($source_filter === 'ipd') {
            $pc_where_source = ' AND pc.ipd_id IS NOT NULL';
        }

        $sql_pc = "SELECT pc.id, pc.date, $date_expr_pc AS period_key,
                          pc.opd_id, pc.ipd_id, pc.qty, pc.amount,
                          c.name AS test_name, cc.name AS category_name,
                          ctm.id AS charge_type_id, ctm.charge_type,
                          p.patient_name,
                          ipd.discharged AS ipd_discharged
                   FROM patient_charges pc
                   JOIN charges c ON c.id = pc.charge_id
                   LEFT JOIN charge_categories cc ON cc.id = c.charge_category_id
                   LEFT JOIN charge_type_master ctm ON ctm.id = cc.charge_type_id
                   LEFT JOIN opd_details opd ON opd.id = pc.opd_id
                   LEFT JOIN ipd_details ipd ON ipd.id = pc.ipd_id
                   LEFT JOIN patients p ON p.id = COALESCE(opd.patient_id, ipd.patient_id)
                   WHERE pc.date >= ? AND pc.date <= ?
                     AND ctm.id IN (4, 5)
                     $pc_where_source
                   ORDER BY pc.date DESC, pc.id DESC";

        $pc_rows = $this->db->query($sql_pc, array($from_dt, $to_dt))->result_array();

        // B. Direct Pathology Billing (walk-in / lab bills)
        $pb_rows = array();
        if ($source_filter === 'all' || $source_filter === 'direct') {
            $sql_pb = "SELECT pb.id, pb.date, $date_expr_pb AS period_key,
                              pb.total, pb.discount, pb.tax, pb.net_amount,
                              p.patient_name,
                              (SELECT COUNT(*) FROM pathology_report pr WHERE pr.pathology_bill_id = pb.id) AS test_cnt,
                              (SELECT COALESCE(SUM(t.amount), 0) FROM transactions t WHERE t.pathology_billing_id = pb.id AND t.type = 'payment') AS paid_amount
                       FROM pathology_billing pb
                       LEFT JOIN patients p ON p.id = pb.patient_id
                       WHERE pb.date >= ? AND pb.date <= ?
                       ORDER BY pb.date DESC, pb.id DESC";
            $pb_rows = $this->db->query($sql_pb, array($from_dt, $to_dt))->result_array();
        }

        // C. Pathology Report actual test counts by period (from pathology_report table)
        $lab_done_by_period = array();
        $sql_pr = "SELECT $date_expr_pr AS period_key, COUNT(*) AS done_cnt
                   FROM pathology_report pr
                   WHERE pr.reporting_date >= ? AND pr.reporting_date <= ?
                   GROUP BY period_key";
        $pr_rows = $this->db->query($sql_pr, array($from_date, $to_date))->result_array();
        foreach ($pr_rows as $r) {
            if (!empty($r['period_key'])) {
                $lab_done_by_period[$r['period_key']] = (int) $r['done_cnt'];
            }
        }

        // Aggregate period summary
        $periods = array();
        $details = array();
        $totals  = array(
            'opd_test_count'   => 0,
            'ipd_test_count'   => 0,
            'lab_bill_tests'   => 0,
            'total_test_count' => 0,
            'pathology_amt'    => 0.0,
            'radiology_amt'    => 0.0,
            'lab_bill_amt'     => 0.0,
            'paid_on_discharge'=> 0.0,
            'total_billed'     => 0.0,
            'total_collected'  => 0.0,
            'pending_ipd'      => 0.0,
            'hospital_share'   => 0.0,
        );

        $ensure_period = function ($key) use (&$periods, $lab_done_by_period) {
            if (!isset($periods[$key])) {
                $periods[$key] = array(
                    'period'            => $key,
                    'opd_tests'         => 0,
                    'ipd_tests'         => 0,
                    'direct_lab_tests'  => 0,
                    'total_tests'       => 0,
                    'lab_reports_done'  => isset($lab_done_by_period[$key]) ? $lab_done_by_period[$key] : 0,
                    'pathology_amount'  => 0.0,
                    'radiology_amount'  => 0.0,
                    'direct_lab_amount' => 0.0,
                    'total_billed'      => 0.0,
                    'paid_collected'    => 0.0,
                    'ipd_pending'       => 0.0,
                    'hospital_share'    => 0.0,
                );
            }
        };

        foreach ($pc_rows as $r) {
            $key    = $r['period_key'];
            $amt    = (float) $r['amount'];
            $qty    = max(1, (int) $r['qty']);
            $is_ipd = !empty($r['ipd_id']);
            $src    = $is_ipd ? 'IPD' : 'OPD';
            $is_path = ((int) $r['charge_type_id'] === 4);

            // IPD discharged patients are marked Paid on Discharge per PDF requirement #7
            if ($is_ipd) {
                $status = ($r['ipd_discharged'] === 'yes') ? 'Paid (Discharged)' : 'Pending (Admitted)';
                $collected = ($r['ipd_discharged'] === 'yes') ? $amt : 0.0;
                $pending   = ($r['ipd_discharged'] === 'yes') ? 0.0 : $amt;
            } else {
                $status    = 'Paid (OPD)';
                $collected = $amt;
                $pending   = 0.0;
            }

            $ensure_period($key);
            $periods[$key]['total_tests']    += $qty;
            $periods[$key]['total_billed']   += $amt;
            $periods[$key]['paid_collected'] += $collected;
            $periods[$key]['ipd_pending']    += $pending;
            $periods[$key]['hospital_share'] += $amt;

            if ($is_ipd) {
                $periods[$key]['ipd_tests'] += $qty;
                $totals['ipd_test_count']   += $qty;
                if ($r['ipd_discharged'] === 'yes') {
                    $totals['paid_on_discharge'] += $amt;
                } else {
                    $totals['pending_ipd'] += $amt;
                }
            } else {
                $periods[$key]['opd_tests'] += $qty;
                $totals['opd_test_count']   += $qty;
            }

            if ($is_path) {
                $periods[$key]['pathology_amount'] += $amt;
                $totals['pathology_amt']           += $amt;
            } else {
                $periods[$key]['radiology_amount'] += $amt;
                $totals['radiology_amt']           += $amt;
            }

            $totals['total_test_count'] += $qty;
            $totals['total_billed']     += $amt;
            $totals['total_collected']  += $collected;
            $totals['hospital_share']   += $amt;

            $details[] = array(
                'date'          => $r['date'],
                'source'        => $src,
                'ref_no'        => $is_ipd ? ('IPDN' . $r['ipd_id']) : ('OPDN' . $r['opd_id']),
                'patient_name'  => $r['patient_name'],
                'department'    => $r['charge_type'],
                'category_name' => $r['category_name'],
                'test_name'     => $r['test_name'],
                'qty'           => $qty,
                'billed_amount' => $amt,
                'paid_amount'   => $collected,
                'status'        => $status,
                'hospital_share'=> $amt,
            );
        }

        foreach ($pb_rows as $r) {
            $key  = $r['period_key'];
            $amt  = (float) $r['total'];
            $paid = (float) $r['paid_amount'];
            $cnt  = max(1, (int) $r['test_cnt']);

            $ensure_period($key);
            $periods[$key]['direct_lab_tests']  += $cnt;
            $periods[$key]['total_tests']       += $cnt;
            $periods[$key]['direct_lab_amount'] += $amt;
            $periods[$key]['total_billed']      += $amt;
            $periods[$key]['paid_collected']    += $paid;
            $periods[$key]['hospital_share']    += $paid;

            $totals['lab_bill_tests']   += $cnt;
            $totals['total_test_count'] += $cnt;
            $totals['lab_bill_amt']     += $amt;
            $totals['total_billed']     += $amt;
            $totals['total_collected']  += $paid;
            $totals['hospital_share']   += $paid;

            $status = ($paid >= $amt && $amt > 0) ? 'Paid (Lab Bill)' : (($paid > 0) ? 'Partial (Lab Bill)' : 'Unpaid (Lab Bill)');

            $details[] = array(
                'date'          => $r['date'],
                'source'        => 'Direct Lab',
                'ref_no'        => 'PATHB' . $r['id'],
                'patient_name'  => $r['patient_name'],
                'department'    => 'Pathology (Lab Bill)',
                'category_name' => 'Direct Lab Billing',
                'test_name'     => $cnt . ' test(s) in bill #' . $r['id'],
                'qty'           => $cnt,
                'billed_amount' => $amt,
                'paid_amount'   => $paid,
                'status'        => $status,
                'hospital_share'=> $paid,
            );
        }

        // Sort periods descending (newest first)
        krsort($periods);

        // Sort details by date descending
        usort($details, function ($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        return array(
            'periods' => array_values($periods),
            'details' => $details,
            'totals'  => $totals,
        );
    }

    /**
     * 3. DEPARTMENT COLLECTION REPORT
     *
     * Part A: Department-wise collection summary (charge_type_master: Pathology/Lab, Radiology, OPD, IPD, Operations, Procedures, Others...)
     * Part B: Specific Service & Procedure Report (RBSL, Dressing, USG, X-Ray, Echo, ECG)
     *         showing OPD count, IPD count, total qty, and total collection.
     */
    public function getDepartmentCollectionReport($from_date, $to_date)
    {
        $from_dt = $from_date . ' 00:00:00';
        $to_dt   = $to_date . ' 23:59:59';

        // Part A: Department-wise from patient_charges
        $sql_dept = "SELECT COALESCE(ctm.id, 0) AS dept_id,
                            COALESCE(ctm.charge_type, 'Uncategorized') AS department_name,
                            COUNT(pc.id) AS entry_count,
                            COALESCE(SUM(pc.qty), 0) AS total_qty,
                            COALESCE(SUM(CASE WHEN pc.opd_id IS NOT NULL THEN pc.amount ELSE 0 END), 0) AS opd_amount,
                            COALESCE(SUM(CASE WHEN pc.ipd_id IS NOT NULL THEN pc.amount ELSE 0 END), 0) AS ipd_amount,
                            COALESCE(SUM(pc.amount), 0) AS total_amount
                     FROM patient_charges pc
                     LEFT JOIN charges c ON c.id = pc.charge_id
                     LEFT JOIN charge_categories cc ON cc.id = c.charge_category_id
                     LEFT JOIN charge_type_master ctm ON ctm.id = cc.charge_type_id
                     WHERE pc.date >= ? AND pc.date <= ?
                     GROUP BY ctm.id, ctm.charge_type
                     ORDER BY total_amount DESC";
        $departments = $this->db->query($sql_dept, array($from_dt, $to_dt))->result_array();

        // Include direct pathology_billing collections in Pathology department
        $sql_pb = "SELECT COUNT(pb.id) AS cnt,
                          COALESCE(SUM(pb.total), 0) AS billed,
                          COALESCE((
                              SELECT SUM(t.amount) FROM transactions t
                              WHERE t.section = 'Pathology' AND t.type = 'payment'
                                AND t.payment_date >= ? AND t.payment_date <= ?
                          ), 0) AS collected
                   FROM pathology_billing pb
                   WHERE pb.date >= ? AND pb.date <= ?";
        $pb_summary = $this->db->query($sql_pb, array($from_dt, $to_dt, $from_dt, $to_dt))->row_array();

        $dept_totals = array(
            'entry_count'  => 0,
            'total_qty'    => 0,
            'opd_amount'   => 0.0,
            'ipd_amount'   => 0.0,
            'total_amount' => 0.0,
        );
        foreach ($departments as $d) {
            $dept_totals['entry_count']  += (int) $d['entry_count'];
            $dept_totals['total_qty']    += (int) $d['total_qty'];
            $dept_totals['opd_amount']   += (float) $d['opd_amount'];
            $dept_totals['ipd_amount']   += (float) $d['ipd_amount'];
            $dept_totals['total_amount'] += (float) $d['total_amount'];
        }

        // Part B: Specific Services & Procedures (RBSL, Dressing, USG, X-Ray, Echo, ECG)
        $service_defs = array(
            'RBSL'     => array('label' => 'RBSL',     'dept' => 'Laboratory / Biochemistry', 'match' => "LOWER(c.name) LIKE '%rbsl%' OR LOWER(c.name) LIKE '%random blood sugar%'"),
            'Dressing' => array('label' => 'Dressing', 'dept' => 'Procedures / Wound Care',   'match' => "LOWER(c.name) LIKE '%dressing%' OR LOWER(cc.name) LIKE '%dressing%'"),
            'USG'      => array('label' => 'USG',      'dept' => 'Radiology',                 'match' => "(LOWER(cc.name) LIKE '%ultrasound%' OR LOWER(cc.name) LIKE '%usg%' OR LOWER(c.name) LIKE '%usg%' OR LOWER(c.name) LIKE '%ultrasound%' OR LOWER(c.name) LIKE '%sonography%') AND LOWER(c.name) NOT LIKE '%machine%'"),
            'X-Ray'    => array('label' => 'X-Ray',    'dept' => 'Radiology',                 'match' => "LOWER(cc.name) LIKE '%x-ray%' OR LOWER(cc.name) LIKE '%xray%' OR LOWER(c.name) LIKE '%x-ray%' OR LOWER(c.name) LIKE '%xray%' OR LOWER(c.name) LIKE '%x ray%'"),
            'Echo'     => array('label' => 'Echo',     'dept' => 'Radiology / Cardiology',    'match' => "LOWER(cc.name) LIKE '%echo%' OR LOWER(c.name) LIKE '%echo%'"),
            'ECG'      => array('label' => 'ECG',      'dept' => 'Radiology / Cardiology',    'match' => "LOWER(cc.name) LIKE '%ecg%' OR LOWER(c.name) LIKE '%ecg%'"),
        );

        $services = array();
        $service_totals = array(
            'opd_count'    => 0,
            'ipd_count'    => 0,
            'total_count'  => 0,
            'total_qty'    => 0,
            'opd_amount'   => 0.0,
            'ipd_amount'   => 0.0,
            'total_amount' => 0.0,
        );

        foreach ($service_defs as $key => $def) {
            $sql_svc = "SELECT COUNT(pc.id) AS total_count,
                               COALESCE(SUM(pc.qty), 0) AS total_qty,
                               COALESCE(SUM(CASE WHEN pc.opd_id IS NOT NULL THEN 1 ELSE 0 END), 0) AS opd_count,
                               COALESCE(SUM(CASE WHEN pc.ipd_id IS NOT NULL THEN 1 ELSE 0 END), 0) AS ipd_count,
                               COALESCE(SUM(CASE WHEN pc.opd_id IS NOT NULL THEN pc.amount ELSE 0 END), 0) AS opd_amount,
                               COALESCE(SUM(CASE WHEN pc.ipd_id IS NOT NULL THEN pc.amount ELSE 0 END), 0) AS ipd_amount,
                               COALESCE(SUM(pc.amount), 0) AS total_amount
                        FROM patient_charges pc
                        JOIN charges c ON c.id = pc.charge_id
                        LEFT JOIN charge_categories cc ON cc.id = c.charge_category_id
                        WHERE pc.date >= ? AND pc.date <= ?
                          AND (" . $def['match'] . ")";
            $r = $this->db->query($sql_svc, array($from_dt, $to_dt))->row_array();

            $row_data = array(
                'service_name' => $def['label'],
                'department'   => $def['dept'],
                'opd_count'    => (int) $r['opd_count'],
                'ipd_count'    => (int) $r['ipd_count'],
                'total_count'  => (int) $r['total_count'],
                'total_qty'    => (int) $r['total_qty'],
                'opd_amount'   => (float) $r['opd_amount'],
                'ipd_amount'   => (float) $r['ipd_amount'],
                'total_amount' => (float) $r['total_amount'],
            );
            $services[] = $row_data;

            $service_totals['opd_count']    += $row_data['opd_count'];
            $service_totals['ipd_count']    += $row_data['ipd_count'];
            $service_totals['total_count']  += $row_data['total_count'];
            $service_totals['total_qty']    += $row_data['total_qty'];
            $service_totals['opd_amount']   += $row_data['opd_amount'];
            $service_totals['ipd_amount']   += $row_data['ipd_amount'];
            $service_totals['total_amount'] += $row_data['total_amount'];
        }

        // Actual collected transactions by section (OPD / IPD / Pathology / etc.)
        $sql_txn_sec = "SELECT COALESCE(section, 'Other') AS section,
                               COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0) AS payments,
                               COALESCE(SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END), 0) AS refunds,
                               COUNT(id) AS txn_count
                        FROM transactions
                        WHERE payment_date >= ? AND payment_date <= ?
                        GROUP BY section
                        ORDER BY payments DESC";
        $txn_sections = $this->db->query($sql_txn_sec, array($from_dt, $to_dt))->result_array();

        return array(
            'departments'    => $departments,
            'dept_totals'    => $dept_totals,
            'pb_summary'     => $pb_summary,
            'services'       => $services,
            'service_totals' => $service_totals,
            'txn_sections'   => $txn_sections,
        );
    }

    /**
     * 4. STAFF DAILY COLLECTION REPORT
     *
     * Shows per-staff:
     *  - Total Collection (gross payments)
     *  - Total GPay / UPI Collection
     *  - Total Cash Collection
     *  - Other Digital / Card / Online / Bank / Cheque Collection
     *  - Cash Refunds (and Total Refunds)
     *  - Net Cash Payable for Handover = Cash Collection - Cash Refunds
     */
    public function getStaffDailyCollectionReport($from_date, $to_date, $staff_id = null, $payment_mode = '')
    {
        $from_dt = $from_date . ' 00:00:00';
        $to_dt   = $to_date . ' 23:59:59';

        $params = array($from_dt, $to_dt);
        $where  = "t.payment_date >= ? AND t.payment_date <= ?";

        if (!empty($staff_id)) {
            $where   .= " AND t.received_by = ?";
            $params[] = (int) $staff_id;
        }
        if ($payment_mode !== '') {
            $where   .= " AND LOWER(COALESCE(t.payment_mode, '')) = ?";
            $params[] = strtolower($payment_mode);
        }

        // Staff-wise summary
        $sql_sum = "SELECT COALESCE(t.received_by, 0) AS staff_id,
                           COALESCE(NULLIF(TRIM(CONCAT(COALESCE(s.name, ''), ' ', COALESCE(s.surname, ''))), ''), 'Unassigned') AS staff_name,
                           COALESCE(s.employee_id, '') AS employee_id,
                           COUNT(t.id) AS txn_count,
                           COALESCE(SUM(CASE WHEN t.type = 'payment' THEN t.amount ELSE 0 END), 0) AS total_collection,
                           COALESCE(SUM(CASE WHEN t.type = 'payment' AND (LOWER(COALESCE(t.payment_mode, '')) LIKE '%upi%' OR LOWER(COALESCE(t.payment_mode, '')) LIKE '%gpay%') THEN t.amount ELSE 0 END), 0) AS upi_collection,
                           COALESCE(SUM(CASE WHEN t.type = 'payment' AND LOWER(COALESCE(t.payment_mode, '')) = 'cash' THEN t.amount ELSE 0 END), 0) AS cash_collection,
                           COALESCE(SUM(CASE WHEN t.type = 'payment' AND LOWER(COALESCE(t.payment_mode, '')) NOT IN ('cash') AND LOWER(COALESCE(t.payment_mode, '')) NOT LIKE '%upi%' AND LOWER(COALESCE(t.payment_mode, '')) NOT LIKE '%gpay%' THEN t.amount ELSE 0 END), 0) AS other_collection,
                           COALESCE(SUM(CASE WHEN t.type = 'refund' AND LOWER(COALESCE(t.payment_mode, '')) = 'cash' THEN t.amount ELSE 0 END), 0) AS cash_refund,
                           COALESCE(SUM(CASE WHEN t.type = 'refund' THEN t.amount ELSE 0 END), 0) AS total_refund
                    FROM transactions t
                    LEFT JOIN staff s ON s.id = t.received_by
                    WHERE $where
                    GROUP BY t.received_by, s.name, s.surname, s.employee_id
                    ORDER BY total_collection DESC";

        $summary = $this->db->query($sql_sum, $params)->result_array();

        $totals = array(
            'txn_count'        => 0,
            'total_collection' => 0.0,
            'upi_collection'   => 0.0,
            'cash_collection'  => 0.0,
            'other_collection' => 0.0,
            'cash_refund'      => 0.0,
            'total_refund'     => 0.0,
            'net_cash_handover'=> 0.0,
            'net_total'        => 0.0,
        );

        foreach ($summary as &$row) {
            $row['total_collection']  = (float) $row['total_collection'];
            $row['upi_collection']    = (float) $row['upi_collection'];
            $row['cash_collection']   = (float) $row['cash_collection'];
            $row['other_collection']  = (float) $row['other_collection'];
            $row['cash_refund']       = (float) $row['cash_refund'];
            $row['total_refund']      = (float) $row['total_refund'];
            $row['net_cash_handover'] = $row['cash_collection'] - $row['cash_refund'];
            $row['net_total']         = $row['total_collection'] - $row['total_refund'];

            $totals['txn_count']         += (int) $row['txn_count'];
            $totals['total_collection']  += $row['total_collection'];
            $totals['upi_collection']    += $row['upi_collection'];
            $totals['cash_collection']   += $row['cash_collection'];
            $totals['other_collection']  += $row['other_collection'];
            $totals['cash_refund']       += $row['cash_refund'];
            $totals['total_refund']      += $row['total_refund'];
            $totals['net_cash_handover'] += $row['net_cash_handover'];
            $totals['net_total']         += $row['net_total'];
        }
        unset($row);

        // Detailed transactions list
        $sql_det = "SELECT t.id, t.payment_date, t.section, t.type, t.payment_mode, t.amount, t.note,
                           t.opd_id, t.ipd_id, t.pathology_billing_id,
                           COALESCE(p.patient_name, 'N/A') AS patient_name,
                           COALESCE(NULLIF(TRIM(CONCAT(COALESCE(s.name, ''), ' ', COALESCE(s.surname, ''))), ''), 'Unassigned') AS staff_name
                    FROM transactions t
                    LEFT JOIN patients p ON p.id = t.patient_id
                    LEFT JOIN staff s ON s.id = t.received_by
                    WHERE $where
                    ORDER BY t.payment_date DESC, t.id DESC";
        $details = $this->db->query($sql_det, $params)->result_array();

        return array(
            'summary' => $summary,
            'details' => $details,
            'totals'  => $totals,
        );
    }
}
