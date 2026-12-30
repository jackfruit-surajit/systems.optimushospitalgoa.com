<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Charge_model extends MY_Model
{

    public function add($data, $organisation_charges)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================

        $id = null;
        if (isset($data['id']) && $data['id'] != null) {
            $this->db->where('id', $data['id']);
            $this->db->update('charges', $data);
            $id = $data['id']; 

            $message = UPDATE_RECORD_CONSTANT . " On Charges id " .$id;
            $action = "Update";
            $record_id = $data['id'];
            $this->log($message, $record_id, $action);

        } else {
            unset($data["id"]);
            $this->db->insert('charges', $data);
            $insert_id = $this->db->insert_id();
            $id = $insert_id;   

            $insert_id = $this->db->insert_id();
            $message = INSERT_RECORD_CONSTANT . " On Charges id " . $insert_id;
            $action = "Insert";
            $record_id = $insert_id;
            $this->log($message, $record_id, $action);        
        }

        if (!empty($organisation_charges)) {
            foreach ($organisation_charges as $org_chg_key => $org_chg_value) {
                $org_chg_value['charge_id'] = $id;
                $this->db->where('charge_id', $org_chg_value['charge_id']);
                $this->db->where('org_id', $org_chg_value['org_id']);
                $q = $this->db->get('organisations_charges');               
              
                if ($q->num_rows() > 0) {
                    $update_id = $q->row()->id;
                    $this->db->where('id', $update_id);
                    $this->db->update('organisations_charges', $org_chg_value); 
                } else {
                    $this->db->insert('organisations_charges', $org_chg_value);                    
                }
            }
        }

        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function addconsultcharges($data)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $this->db->insert("consult_charges", $data);
        $insert_id = $this->db->insert_id();
        $message   = INSERT_RECORD_CONSTANT . " On Consult Charges id " . $insert_id;
        $action    = "Insert";
        $record_id = $insert_id;
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            
        }
        return $insert_id;
    }

    public function add_schedule_charge($data)
    {
        $this->db->insert_batch("schedule_charges", $data);
    }

    public function getChargeCategory($charge_type)
    {
        $this->db->select('charge_categories.*,charge_type_master.charge_type');
        $this->db->where("charge_categories.charge_type_id", $charge_type);
        $this->db->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id');
        $query = $this->db->get("charge_categories");
        return $query->result_array();
    }

    public function searchFullText()
    {
        $this->db->select('charges.*,charge_type_master.charge_type as `charge_type_name`,charge_categories.name as `charge_category_name`,charge_units.unit');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner');
        $this->db->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id', 'left');
        $this->db->order_by('id', 'desc');
        $query = $this->db->get('charges');
        return $query->result_array();
    }

    public function getDatatableAllRecord()
    {
        $this->datatables
            ->select('charges.*,charge_type_master.charge_type as `charge_type_name`,charge_categories.name as `charge_category_name`,charge_units.unit,tax_category.percentage')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join("tax_category", 'tax_category.id = charges.tax_category_id', 'left')
            ->join('charge_units', 'charge_units.id = charges.charge_unit_id')
            
            ->searchable('charges.name,charge_categories.name,charge_type_master.charge_type,charge_units.unit,tax_category.percentage,charges.standard_charge')
            ->orderable('charges.name,charge_categories.name,charge_type_master.charge_type,charge_units.unit,tax_category.percentage,charges.standard_charge')
            
            ->sort('charges.id', 'desc')
            ->from('charges');
        return $this->datatables->generate('json');
    }

    public function getDetails($id, $organisation = "")
    {
        $this->db->select('charges.*,charge_type_master.id as `charge_type_master_id`,charge_type_master.charge_type as `charge_type_name`,charge_categories.name as `charge_category_name`,charge_units.unit,charge_units.id as `charge_unit_id`,tax_category.percentage');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner');
        $this->db->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id');
        $this->db->join("tax_category", 'charges.tax_category_id = tax_category.id', 'left');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id');
        $this->db->where('charges.id', $id);
        $query = $this->db->get('charges');
        if ($query->num_rows() > 0) {
            $result                           = $query->row();
            $result->{'organisation_charges'} = $this->getOrganisationCharges($result->id);
            return $result;
        }
    }

    public function getDetailsTpadoctor($id, $organisation = "")
    {
        $this->db->select('consult_charges.*,tpa_doctorcharges.org_charge,staff.name,staff.surname');
        $this->db->join('tpa_doctorcharges', 'consult_charges.id = tpa_doctorcharges.charge_id ', 'left');
        $this->db->join('staff', 'staff.id = consult_charges.doctor', "inner");
        $this->db->where('consult_charges.id', $id);
        if (!empty($organisation)) {
            $this->db->where('tpa_doctorcharges.org_id', $organisation);
        }
        $query = $this->db->get('consult_charges');
        return $query->row_array();
    }

    public function get_chargedoctorfee()
    {
        $this->db->order_by('id', 'desc');
        $this->db->select('consult_charges.*,staff.name,staff.surname');
        $this->db->join('staff', 'consult_charges.doctor = staff.id ', 'INNER');
        $query = $this->db->get("consult_charges");
        return $query->result_array();
    }

    public function getScheduleChargeBatch($charges_id)
    {
        $query = $this->db->where('id', $charges_id)->get('charges');
        return $query->row_array();
    }

    public function getScheduleChargeBatchTpadoctor($charges_id)
    {
        $query = $this->db->where('id', $charges_id)->get('consult_charges');
        return $query->row_array();
    }

    public function getAllScheduleCharges($charges_id)
    {
        $query = $this->db->select('schedule_charges.* , schedule_charge_category.id as schid, schedule_charge_category.schedule')
            ->join('schedule_charges', 'schedule_charge_category.id = schedule_charges.schedule_charge_id', 'left')
            ->get('schedule_charge_category');
        return $query->result_array();
    }

    public function getOrganisationCharges($charge_id)
    {
        $sql   = "SELECT organisations_charges.id,organisations_charges.org_charge,organisations_charges.org_charge,organisation.organisation_name,organisation.id as org_id FROM organisations_charges RIGHT OUTER JOIN organisation ON organisations_charges.org_id = organisation.id AND organisations_charges.charge_id = " . $charge_id . " ORDER BY organisation.id";
        $query = $this->db->query($sql);
        return $query->result();
    }

    public function getpatientchargesbycaseid($case_id)
    {
        $sql   = "select patient_charges.*,charge_type_master.id as `charge_type_master_id`,charge_categories.name as charge_category_name,charges.charge_category_id,charges.name as `charge_name`,charge_units.unit from patient_charges inner JOIN charges on charges.id=patient_charges.charge_id INNER JOIN charge_categories on charge_categories.id=charges.charge_category_id INNER join charge_type_master on charge_type_master.id=charge_categories.charge_type_id  INNER join charge_units on charge_units.id =charges.charge_unit_id WHERE patient_charges.id in (select patient_charges.id from patient_charges INNER JOIN opd_details on opd_details.id=patient_charges.opd_id WHERE opd_details.case_reference_id=" . $this->db->escape($case_id) . " UNION select patient_charges.id from patient_charges INNER JOIN ipd_details on ipd_details.id=patient_charges.ipd_id WHERE ipd_details.case_reference_id=" . $this->db->escape($case_id) . ") order by patient_charges.id asc";
        $query = $this->db->query($sql);
        return $query->result();
    }

    public function getOrganisationChargesTpadoctor($charge_id)
    {
        $query = $this->db->query("SELECT tpa_doctorcharges.id,tpa_doctorcharges.org_charge,organisation.organisation_name,organisation.id as org_id FROM tpa_doctorcharges RIGHT OUTER JOIN organisation ON tpa_doctorcharges.org_id = organisation.id AND tpa_doctorcharges.charge_id = '$charge_id' ORDER BY organisation.id");
        return $query->result_array();
    }

    public function delete($id)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $id)
            ->delete('charges');

        $message   = DELETE_RECORD_CONSTANT . " On Charges id " . $id;
        $action    = "Delete";
        $record_id = $id;
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function deletedoctorcharge($id)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $queery = $this->db->where('id', $id)
            ->delete('consult_charges');

        $message   = DELETE_RECORD_CONSTANT . " On Consult Charges id " . $id;
        $action    = "Delete";
        $record_id = $id;
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function update_charges($data)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $data['id'])
            ->update('charges', $data);

        $message   = UPDATE_RECORD_CONSTANT . " On Charges id " . $data['id'];
        $action    = "Update";
        $record_id = $data['id'];
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function update_consultcharges($data)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $data['id'])
            ->update('consult_charges', $data);

        $message   = UPDATE_RECORD_CONSTANT . " On Consult Charges id " . $data['id'];
        $action    = "Update";
        $record_id = $data['id'];
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function update_schedule_charge($schedule_data)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $schedule_data['id'])
            ->update('schedule_charges', $schedule_data);

        $message   = UPDATE_RECORD_CONSTANT . " On Schedule Charges id " . $schedule_data['id'];
        $action    = "Update";
        $record_id = $schedule_data['id'];
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function add_charges($data)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        if (isset($data['id']) && $data['id'] > 0) {

            $query = $this->db->where('id', $data['id'])
                ->update('patient_charges', $data);

            $message   = UPDATE_RECORD_CONSTANT . " On Patient Charges id " . $data['id'];
            $action    = "Update";
            $record_id = $data['id'];
            $this->log($message, $record_id, $action);
        } else {
            $this->db->insert("patient_charges", $data);
            $insert_id = $this->db->insert_id();
            $message   = INSERT_RECORD_CONSTANT . " On Patient Charges id " . $insert_id;
            $action    = "Insert";
            $record_id = $insert_id;
            $this->log($message, $record_id, $action);
        }
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            
        }
        return $record_id;
    }

    public function getChargeById($id)  
    {   
        $query = $this->db->select('patient_charges.*,charge_categories.name as charge_category_name,charges.charge_category_id,charges.standard_charge,charges.name as `charge_name`,charge_units.unit,charge_type_master.id as `charge_type_master_id`,ipd_details.patient_id as `ipd_patient_id`,ipd_patient.patient_name as `ipd_patient_name`,opd_details.patient_id as `opd_patient_id`,opd_patient.patient_name as `opd_patient_name`,opd_details.case_reference_id as `opd_case_reference_id`,ipd_details.case_reference_id as `ipd_case_reference_id`,tax_category.name as apply_tax,tax_category.percentage,staff.employee_id')
            ->join('opd_details', 'patient_charges.opd_id = opd_details.id', 'left')
            ->join('patients as opd_patient', 'opd_details.patient_id = opd_patient.id', 'left')
            ->join('ipd_details', 'patient_charges.ipd_id = ipd_details.id', 'left')
            ->join('patients as ipd_patient', 'ipd_details.patient_id = ipd_patient.id', 'left')
            ->join('charges', 'patient_charges.charge_id = charges.id', 'inner')
            ->join('tax_category', 'charges.tax_category_id = tax_category.id', 'left')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->join('visit_details', 'opd_details.id = visit_details.opd_details_id',"left")
            ->join('staff', 'staff.id = visit_details.cons_doctor',"left")
            ->where('patient_charges.id', $id)
            ->get('patient_charges');

        return $query->row();
    }

    public function getCharges($ipdid, $second_arg = null)
    {
        if ($second_arg !== null && !empty($second_arg)) {
            $ipdid = $second_arg;
        }

        $query = $this->db->select('patient_charges.*,ipd_details.patient_id,charge_categories.name as charge_category_name,charge_type_master.charge_type,charges.charge_category_id,charges.standard_charge,charge_units.unit,charges.name')
            ->join('ipd_details', 'patient_charges.ipd_id = ipd_details.id')
            ->join('patients', 'ipd_details.patient_id = patients.id')
            ->join('charges', 'patient_charges.charge_id = charges.id', 'inner')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->where('patient_charges.ipd_id', $ipdid)
            ->order_by('patient_charges.id', 'asc')			
            ->get('patient_charges');
        $charges = $query->result_array();

        // Include Pathology Tests prescribed in IPD prescriptions
        $pres_tests = $this->getPrescriptionPathologyCharges($ipdid);
        if (!empty($pres_tests)) {
            foreach ($pres_tests as $test) {
                $apply_charge = (!empty($test['org_charge']) && (float)$test['org_charge'] > 0) ? (float)$test['org_charge'] : (float)$test['standard_charge'];
                $tax_percent = !empty($test['tax']) ? (float)$test['tax'] : 0.00;
                $tax_amount = ($apply_charge * $tax_percent) / 100;
                $net_amount = $apply_charge + $tax_amount;

                $doctor_full_name = trim(($test['doctor_name'] ?? '') . ' ' . ($test['doctor_surname'] ?? ''));
                $note_text = 'Prescription #' . $test['prescription_id'] . ($doctor_full_name !== '' ? ' (Dr. ' . $doctor_full_name . ')' : '');

                $charges[] = array(
                    'id'                   => 'pres_' . $test['prescription_test_id'],
                    'date'                 => !empty($test['test_created_at']) ? $test['test_created_at'] : ($test['prescription_date'] . ' 00:00:00'),
                    'ipd_id'               => $ipdid,
                    'opd_id'               => null,
                    'qty'                  => 1,
                    'charge_id'            => $test['charge_id'],
                    'standard_charge'      => number_format((float)$test['standard_charge'], 2, '.', ''),
                    'tpa_charge'           => !empty($test['org_charge']) ? number_format((float)$test['org_charge'], 2, '.', '') : '0.00',
                    'discount_percentage'  => '0.00',
                    'tax'                  => number_format($tax_percent, 2, '.', ''),
                    'apply_charge'         => $apply_charge,
                    'amount'               => $net_amount,
                    'note'                 => $note_text,
                    'name'                 => $test['test_name'] . (!empty($test['short_name']) ? ' (' . $test['short_name'] . ')' : ''),
                    'charge_category_name' => !empty($test['charge_category_name']) ? $test['charge_category_name'] : 'Biochemistry',
                    'charge_type'          => !empty($test['charge_type']) ? $test['charge_type'] : 'Pathology',
                    'patient_id'           => $test['patient_id'],
                    'unit'                 => !empty($test['unit']) ? $test['unit'] : 'Per Test',
                    'is_prescription'      => 1,
                    'prescription_id'      => $test['prescription_id'],
                    'prescription_test_id' => $test['prescription_test_id'],
                    'pathology_id'         => $test['pathology_id']
                );
            }
        }

        // Include direct Pathology Bills for this IPD admission (unpaid at pathology, to be settled in IPD)
        $direct_patho_tests = $this->getDirectPathologyCharges($ipdid);
        if (!empty($direct_patho_tests)) {
            foreach ($direct_patho_tests as $d_test) {
                $apply_charge = (float)$d_test['apply_charge'];
                $tax_percent = !empty($d_test['tax_percentage']) ? (float)$d_test['tax_percentage'] : 0.00;
                $tax_amount = ($apply_charge * $tax_percent) / 100;
                $net_amount = $apply_charge + $tax_amount;

                $doctor_name = trim($d_test['doctor_name'] ?? '');
                $note_text = 'Pathology Bill #' . $d_test['bill_id'] . ($doctor_name !== '' ? ' (Dr. ' . $doctor_name . ')' : '');

                $charges[] = array(
                    'id'                   => 'patho_bill_' . $d_test['report_id'],
                    'date'                 => !empty($d_test['reporting_date']) ? ($d_test['reporting_date'] . ' 00:00:00') : $d_test['bill_date'],
                    'ipd_id'               => $ipdid,
                    'opd_id'               => null,
                    'qty'                  => 1,
                    'charge_id'            => $d_test['charge_id'],
                    'standard_charge'      => number_format((float)$d_test['standard_charge'], 2, '.', ''),
                    'tpa_charge'           => '0.00',
                    'discount_percentage'  => '0.00',
                    'tax'                  => number_format($tax_percent, 2, '.', ''),
                    'apply_charge'         => $apply_charge,
                    'amount'               => $net_amount,
                    'note'                 => $note_text,
                    'name'                 => $d_test['test_name'] . (!empty($d_test['short_name']) ? ' (' . $d_test['short_name'] . ')' : ''),
                    'charge_category_name' => !empty($d_test['charge_category_name']) ? $d_test['charge_category_name'] : 'Pathology',
                    'charge_type'          => !empty($d_test['charge_type']) ? $d_test['charge_type'] : 'Pathology',
                    'patient_id'           => $d_test['patient_id'],
                    'unit'                 => !empty($d_test['unit']) ? $d_test['unit'] : 'Per Test',
                    'is_prescription'      => 0,
                    'is_direct_pathology'  => 1,
                    'pathology_bill_id'    => $d_test['bill_id'],
                    'pathology_report_id'  => $d_test['report_id'],
                    'pathology_id'         => $d_test['pathology_id']
                );
            }
        }

        // Include Radiology Tests prescribed in IPD prescriptions
        $pres_radio_tests = $this->getPrescriptionRadiologyCharges($ipdid);
        if (!empty($pres_radio_tests)) {
            foreach ($pres_radio_tests as $test) {
                $apply_charge = (!empty($test['org_charge']) && (float)$test['org_charge'] > 0) ? (float)$test['org_charge'] : (float)$test['standard_charge'];
                $tax_percent = !empty($test['tax']) ? (float)$test['tax'] : 0.00;
                $tax_amount = ($apply_charge * $tax_percent) / 100;
                $net_amount = $apply_charge + $tax_amount;

                $doctor_full_name = trim(($test['doctor_name'] ?? '') . ' ' . ($test['doctor_surname'] ?? ''));
                $note_text = 'Prescription #' . $test['prescription_id'] . ($doctor_full_name !== '' ? ' (Dr. ' . $doctor_full_name . ')' : '');

                $charges[] = array(
                    'id'                   => 'pres_radio_' . $test['prescription_test_id'],
                    'date'                 => !empty($test['test_created_at']) ? $test['test_created_at'] : ($test['prescription_date'] . ' 00:00:00'),
                    'ipd_id'               => $ipdid,
                    'opd_id'               => null,
                    'qty'                  => 1,
                    'charge_id'            => $test['charge_id'],
                    'standard_charge'      => number_format((float)$test['standard_charge'], 2, '.', ''),
                    'tpa_charge'           => !empty($test['org_charge']) ? number_format((float)$test['org_charge'], 2, '.', '') : '0.00',
                    'discount_percentage'  => '0.00',
                    'tax'                  => number_format($tax_percent, 2, '.', ''),
                    'apply_charge'         => $apply_charge,
                    'amount'               => $net_amount,
                    'note'                 => $note_text,
                    'name'                 => $test['test_name'] . (!empty($test['short_name']) ? ' (' . $test['short_name'] . ')' : ''),
                    'charge_category_name' => !empty($test['charge_category_name']) ? $test['charge_category_name'] : 'Radiology',
                    'charge_type'          => !empty($test['charge_type']) ? $test['charge_type'] : 'Radiology',
                    'patient_id'           => $test['patient_id'],
                    'unit'                 => !empty($test['unit']) ? $test['unit'] : 'Per Test',
                    'is_prescription'      => 1,
                    'prescription_id'      => $test['prescription_id'],
                    'prescription_test_id' => $test['prescription_test_id'],
                    'radiology_id'         => $test['radiology_id']
                );
            }
        }

        // Include direct Radiology Bills for this IPD admission (unpaid at radiology, to be settled in IPD)
        $direct_radio_tests = $this->getDirectRadiologyCharges($ipdid);
        if (!empty($direct_radio_tests)) {
            foreach ($direct_radio_tests as $d_test) {
                $apply_charge = (float)$d_test['apply_charge'];
                $tax_percent = !empty($d_test['tax_percentage']) ? (float)$d_test['tax_percentage'] : 0.00;
                $tax_amount = ($apply_charge * $tax_percent) / 100;
                $net_amount = $apply_charge + $tax_amount;

                $doctor_name = trim($d_test['doctor_name'] ?? '');
                $note_text = 'Radiology Bill #' . $d_test['bill_id'] . ($doctor_name !== '' ? ' (Dr. ' . $doctor_name . ')' : '');

                $charges[] = array(
                    'id'                   => 'radio_bill_' . $d_test['report_id'],
                    'date'                 => !empty($d_test['reporting_date']) ? ($d_test['reporting_date'] . ' 00:00:00') : $d_test['bill_date'],
                    'ipd_id'               => $ipdid,
                    'opd_id'               => null,
                    'qty'                  => 1,
                    'charge_id'            => $d_test['charge_id'],
                    'standard_charge'      => number_format((float)$d_test['standard_charge'], 2, '.', ''),
                    'tpa_charge'           => '0.00',
                    'discount_percentage'  => '0.00',
                    'tax'                  => number_format($tax_percent, 2, '.', ''),
                    'apply_charge'         => $apply_charge,
                    'amount'               => $net_amount,
                    'note'                 => $note_text,
                    'name'                 => $d_test['test_name'] . (!empty($d_test['short_name']) ? ' (' . $d_test['short_name'] . ')' : ''),
                    'charge_category_name' => !empty($d_test['charge_category_name']) ? $d_test['charge_category_name'] : 'Radiology',
                    'charge_type'          => !empty($d_test['charge_type']) ? $d_test['charge_type'] : 'Radiology',
                    'patient_id'           => $d_test['patient_id'],
                    'unit'                 => !empty($d_test['unit']) ? $d_test['unit'] : 'Per Test',
                    'is_prescription'      => 0,
                    'is_direct_radiology'  => 1,
                    'radiology_bill_id'    => $d_test['bill_id'],
                    'radiology_report_id'  => $d_test['report_id'],
                    'radiology_id'         => $d_test['radiology_id']
                );
            }
        }

        return $charges;
    }

    public function getDirectPathologyCharges($ipdid)
    {
        $this->db->select('
            pb.id as bill_id,
            pb.date as bill_date,
            pb.doctor_name,
            pr.id as report_id,
            pr.reporting_date,
            pr.apply_charge,
            pr.tax_percentage,
            p.id as pathology_id,
            p.test_name,
            p.short_name,
            p.charge_id,
            charges.name as charge_name,
            charges.standard_charge,
            charge_categories.name as charge_category_name,
            charge_type_master.charge_type,
            charge_units.unit,
            ipd_details.patient_id
        ');
        $this->db->from('pathology_billing pb');
        $this->db->join('ipd_details', '(pb.case_reference_id = ipd_details.case_reference_id OR (pb.patient_id = ipd_details.patient_id AND (pb.case_reference_id IS NULL OR pb.case_reference_id = 0)))');
        $this->db->join('pathology_report pr', 'pr.pathology_bill_id = pb.id');
        $this->db->join('pathology p', 'p.id = pr.pathology_id');
        $this->db->join('charges', 'charges.id = p.charge_id', 'left');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'left');
        $this->db->join('charge_type_master', 'charge_type_master.id = charge_categories.charge_type_id', 'left');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id', 'left');
        $this->db->where('ipd_details.id', $ipdid);
        $this->db->group_start();
        $this->db->where('pb.ipd_prescription_basic_id IS NULL');
        $this->db->or_where('pb.ipd_prescription_basic_id', 0);
        $this->db->or_where('pb.ipd_prescription_basic_id', '');
        $this->db->group_end();
        // Only include bills that have NOT been paid at pathology counter (to be settled in IPD)
        $this->db->where('(SELECT IFNULL(SUM(transactions.amount),0) FROM transactions WHERE transactions.pathology_billing_id = pb.id) = 0');
        $this->db->order_by('pr.id', 'asc');
        $query = $this->db->get();
        return $query->result_array();
    }

    public function getPrescriptionPathologyCharges($ipdid)
    {
        $this->db->select('
            ipd_prescription_test.id as prescription_test_id,
            ipd_prescription_basic.id as prescription_id,
            ipd_prescription_basic.date as prescription_date,
            ipd_prescription_test.created_at as test_created_at,
            pathology.id as pathology_id,
            pathology.test_name,
            pathology.short_name,
            pathology.charge_id,
            charges.name as charge_name,
            charges.standard_charge,
            charges.charge_category_id,
            charge_categories.name as charge_category_name,
            charge_type_master.charge_type,
            charge_units.unit,
            tax_category.percentage as tax,
            organisations_charges.org_charge,
            ipd_details.patient_id,
            staff.name as doctor_name,
            staff.surname as doctor_surname
        ');
        $this->db->from('ipd_prescription_test');
        $this->db->join('ipd_prescription_basic', 'ipd_prescription_basic.id = ipd_prescription_test.ipd_prescription_basic_id');
        $this->db->join('ipd_details', 'ipd_details.id = ipd_prescription_basic.ipd_id');
        $this->db->join('patients', 'patients.id = ipd_details.patient_id', 'left');
        $this->db->join('pathology', 'pathology.id = ipd_prescription_test.pathology_id');
        $this->db->join('charges', 'charges.id = pathology.charge_id');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'left');
        $this->db->join('charge_type_master', 'charge_type_master.id = charge_categories.charge_type_id', 'left');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id', 'left');
        $this->db->join('tax_category', 'tax_category.id = charges.tax_category_id', 'left');
        $this->db->join('organisations_charges', 'organisations_charges.charge_id = charges.id and patients.organisation_id = organisations_charges.org_id', 'left');
        $this->db->join('staff', 'staff.id = ipd_prescription_basic.prescribe_by', 'left');
        $this->db->where('ipd_prescription_basic.ipd_id', $ipdid);
        $this->db->where('ipd_prescription_test.pathology_id IS NOT NULL');
        $this->db->order_by('ipd_prescription_test.id', 'asc');
        $query = $this->db->get();
        return $query->result_array();
    }

    public function getDirectRadiologyCharges($ipdid)
    {
        $this->db->select('
            rb.id as bill_id,
            rb.date as bill_date,
            rb.doctor_name,
            rr.id as report_id,
            rr.reporting_date,
            rr.apply_charge,
            rr.tax_percentage,
            r.id as radiology_id,
            r.test_name,
            r.short_name,
            r.charge_id,
            charges.name as charge_name,
            charges.standard_charge,
            charge_categories.name as charge_category_name,
            charge_type_master.charge_type,
            charge_units.unit,
            ipd_details.patient_id
        ');
        $this->db->from('radiology_billing rb');
        $this->db->join('ipd_details', '(rb.case_reference_id = ipd_details.case_reference_id OR (rb.patient_id = ipd_details.patient_id AND (rb.case_reference_id IS NULL OR rb.case_reference_id = 0)))');
        $this->db->join('radiology_report rr', 'rr.radiology_bill_id = rb.id');
        $this->db->join('radio r', 'r.id = rr.radiology_id');
        $this->db->join('charges', 'charges.id = r.charge_id', 'left');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'left');
        $this->db->join('charge_type_master', 'charge_type_master.id = charge_categories.charge_type_id', 'left');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id', 'left');
        $this->db->where('ipd_details.id', $ipdid);
        $this->db->group_start();
        $this->db->where('rb.ipd_prescription_basic_id IS NULL');
        $this->db->or_where('rb.ipd_prescription_basic_id', 0);
        $this->db->or_where('rb.ipd_prescription_basic_id', '');
        $this->db->group_end();
        // Only include bills that have NOT been paid at radiology counter (to be settled in IPD)
        $this->db->where('(SELECT IFNULL(SUM(transactions.amount),0) FROM transactions WHERE transactions.radiology_billing_id = rb.id) = 0');
        $this->db->order_by('rr.id', 'asc');
        $query = $this->db->get();
        return $query->result_array();
    }

    public function getPrescriptionRadiologyCharges($ipdid)
    {
        $this->db->select('
            ipd_prescription_test.id as prescription_test_id,
            ipd_prescription_basic.id as prescription_id,
            ipd_prescription_basic.date as prescription_date,
            ipd_prescription_test.created_at as test_created_at,
            radio.id as radiology_id,
            radio.test_name,
            radio.short_name,
            radio.charge_id,
            charges.name as charge_name,
            charges.standard_charge,
            charges.charge_category_id,
            charge_categories.name as charge_category_name,
            charge_type_master.charge_type,
            charge_units.unit,
            tax_category.percentage as tax,
            organisations_charges.org_charge,
            ipd_details.patient_id,
            staff.name as doctor_name,
            staff.surname as doctor_surname
        ');
        $this->db->from('ipd_prescription_test');
        $this->db->join('ipd_prescription_basic', 'ipd_prescription_basic.id = ipd_prescription_test.ipd_prescription_basic_id');
        $this->db->join('ipd_details', 'ipd_details.id = ipd_prescription_basic.ipd_id');
        $this->db->join('patients', 'patients.id = ipd_details.patient_id', 'left');
        $this->db->join('radio', 'radio.id = ipd_prescription_test.radiology_id');
        $this->db->join('charges', 'charges.id = radio.charge_id');
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'left');
        $this->db->join('charge_type_master', 'charge_type_master.id = charge_categories.charge_type_id', 'left');
        $this->db->join('charge_units', 'charge_units.id = charges.charge_unit_id', 'left');
        $this->db->join('tax_category', 'tax_category.id = charges.tax_category_id', 'left');
        $this->db->join('organisations_charges', 'organisations_charges.charge_id = charges.id and patients.organisation_id = organisations_charges.org_id', 'left');
        $this->db->join('staff', 'staff.id = ipd_prescription_basic.prescribe_by', 'left');
        $this->db->where('ipd_prescription_basic.ipd_id', $ipdid);
        $this->db->where('ipd_prescription_test.radiology_id IS NOT NULL');
        $this->db->where('ipd_prescription_test.radiology_id >', 0);
        $this->db->order_by('ipd_prescription_test.id', 'asc');
        $query = $this->db->get();
        return $query->result_array();
    }

    public function getopdCharges($opdid)
    {
        $query = $this->db->select('patient_charges.*,charge_categories.name as charge_category_name,charge_type_master.charge_type,charges.charge_category_id,charges.standard_charge,charge_units.unit,charges.name,organisations_charges.org_charge,opd_details.patient_id')
            ->join('opd_details', 'patient_charges.opd_id = opd_details.id')
            ->join('patients', 'opd_details.patient_id = patients.id')
            ->join('charges', 'patient_charges.charge_id = charges.id')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->join('visit_details', 'visit_details.opd_details_id = opd_details.id', "left")
            ->join('organisations_charges', 'organisations_charges.charge_id = charges.id and patients.organisation_id=organisations_charges.org_id', "left")
            ->where('patient_charges.opd_id', $opdid)
            ->group_by('patient_charges.id')
            ->order_by('patient_charges.id','asc')
            ->get('patient_charges');
        return $query->result_array();
    }

    public function getopdChargesbyCaseId($case_id)
    {
        $query = $this->db->select('patient_charges.*,charge_categories.name as charge_category_name,charge_type_master.charge_type,charges.charge_category_id,charges.standard_charge,organisations_charges.id as oid,organisations_charges.org_charge,charge_units.unit,charges.name,opd_details.id as opd_id,opd_details.case_reference_id')
            ->join('opd_details', 'patient_charges.opd_id = opd_details.id')
            ->join('visit_details', 'visit_details.opd_details_id = opd_details.id')
            ->join('patients', 'opd_details.patient_id = patients.id')
            ->join('charges', 'patient_charges.charge_id = charges.id')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->join('organisations_charges', 'visit_details.organisation_id = organisations_charges.id', 'left')
            ->where('opd_details.case_reference_id', $case_id)
			->group_by('patient_charges.id')
            ->get('patient_charges');
        return $query->result_array();
    }

    public function getipdChargesbyCaseId($case_id)
    {
        $query = $this->db->select('patient_charges.*,ipd_details.patient_id,charge_categories.name as charge_category_name,charge_type_master.charge_type,charges.charge_category_id,charges.standard_charge,organisations_charges.id as oid,organisations_charges.org_charge,charge_units.unit,charges.name,ipd_details.id as ipd_id,ipd_details.case_reference_id')
            ->join('ipd_details', 'patient_charges.ipd_id = ipd_details.id')
            ->join('patients', 'ipd_details.patient_id = patients.id')
            ->join('charges', 'patient_charges.charge_id = charges.id', 'inner')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->join('organisations_charges', 'ipd_details.organisation_id = organisations_charges.id', 'left')
            ->where('ipd_details.case_reference_id', $case_id)
            ->get('patient_charges');
        return $query->result_array();
    }

    public function getipdDischargeChargesbyCaseId($case_id)
    {
        $query = $this->db->select('patient_charges.*')
            ->join('ipd_details', 'patient_charges.ipd_id = ipd_details.id')
            ->join('patients', 'ipd_details.patient_id = patients.id')
            ->join('charges', 'patient_charges.charge_id = charges.id', 'inner')
            ->join('charge_categories', 'charge_categories.id = charges.charge_category_id', 'inner')
            ->join("charge_type_master", 'charge_categories.charge_type_id = charge_type_master.id')
            ->join('charge_units', 'charges.charge_unit_id = charge_units.id', 'left')
            ->join('organisations_charges', 'ipd_details.organisation_id = organisations_charges.id', 'left')
            ->where('ipd_details.case_reference_id', $case_id)
            ->get('patient_charges');
        return $query->result_array();
    }

    public function getAllchargesRecord($id, $visitid)
    {
        $this->datatables
            ->select('opd_patient_charges.*,patients.id as pid,charges.charge_type,charges.charge_category,charges.standard_charge,organisations_charges.id as oid,organisations_charges.org_charge')
            ->join('patients', 'opd_patient_charges.patient_id = patients.id', 'inner')
            ->join('charges', 'opd_patient_charges.charge_id = charges.id', 'inner')
            ->join('organisations_charges', 'opd_patient_charges.org_charge_id = organisations_charges.id', 'left')
            ->searchable('opd_patient_charges.date,charges.charge_type,charges.charge_category,charges.standard_charge,organisations_charges.org_charge')
            ->orderable('opd_patient_charges.date,charges.charge_type,charges.charge_category,charges.standard_charge,organisations_charges.org_charge')
            ->sort("organisations_charges.id", "desc")
            ->where('opd_patient_charges.patient_id', $id)
            ->where('opd_patient_charges.opd_details_id', $visitid)
            ->from('opd_patient_charges');
        $result = $this->datatables->generate('json');
        return $result;
    }

    public function deleteIpdPatientCharge($id)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $id)
            ->delete('patient_charges');
        $message   = DELETE_RECORD_CONSTANT . " On Patient Charges id " . $id;
        $action    = "Delete";
        $record_id = $id;
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function getchargeDetails($charge_category)
    {
        $this->db->select('charges.*,charge_categories.name as `charge_category_name`');
        $this->db->where("charge_category_id", $charge_category);
        $this->db->join('charge_categories', 'charge_categories.id = charges.charge_category_id');
        $this->db->join('tax_category', 'tax_category.id = charges.tax_category_id', 'left');
        $query = $this->db->get("charges");
        return $query->result_array();
    }

    public function check_data_exists($standard_charge, $id, $staff_id)
    {
        if ($staff_id != 0) {
            $data  = array('id != ' => $staff_id, 'doctor' => $id);
            $query = $this->db->where($data)->get('consult_charges');
            if ($query->num_rows() > 0) {
                return true;
            } else {
                return false;
            }
        } else {
            $this->db->where('doctor', $id);
            $query = $this->db->get('consult_charges');
            if ($query->num_rows() > 0) {
                return true;
            } else {
                return false;
            }
        }
    }

    public function valid_doctor_id($str)
    {
        $standard_charge = $this->input->post('standard_charge');
        $id              = $this->input->post('doctor');
        $staff_id        = $this->input->post('editid');
        if (!isset($id)) {
            $id = 0;
        }
        if (!isset($staff_id)) {
            $staff_id = 0;
        }
        if ($this->check_data_exists($standard_charge, $id, $staff_id)) {
            $this->form_validation->set_message('check_exists', 'Record already exists');
            return false;
        } else {
            return true;
        }
    }

    public function deleteOpdPatientCharge($id)
    {
        $this->db->trans_start(); # Starting Transaction
        $this->db->trans_strict(false); # See Note 01. If you wish can remove as well
        //=======================Code Start===========================
        $query = $this->db->where('id', $id)
            ->delete('patient_charges');
        $message   = DELETE_RECORD_CONSTANT . " On Patient Charges id " . $id;
        $action    = "Delete";
        $record_id = $id;
        $this->log($message, $record_id, $action);
        //======================Code End==============================

        $this->db->trans_complete(); # Completing transaction
        /* Optional */

        if ($this->db->trans_status() === false) {
            # Something went wrong.
            $this->db->trans_rollback();
            return false;
        } else {
            return $record_id;
        }
    }

    public function getChargeByChargeId($id)
    {
        return $this->db->select('charges.*,tax_category.percentage')
            ->from('charges')
            ->join('tax_category', 'tax_category.id=charges.tax_category_id')
            ->where('charges.id', $id)
            ->get()->row_array();
    }

    public function getChargeDetailsById($id)
    {
        $result = $this->db->select("charges.standard_charge,tax_category.percentage")
            ->join('tax_category', 'tax_category.id = charges.tax_category_id', 'LEFT')
            ->where("charges.id", $id)
            ->get("charges")
            ->row();
        return $result;
    }
}
