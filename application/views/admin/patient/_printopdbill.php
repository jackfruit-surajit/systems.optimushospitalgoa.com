<?php
$currency_symbol = $this->customlib->getHospitalCurrencyFormat();

$admin_session = $this->session->userdata('hospitaladmin');
$billing_person_name = '';
if (!empty($billing_person)) {
    $billing_person_name = $billing_person;
} elseif (!empty($admin_session['id'])) {
    $staff_data = $this->staff_model->get($admin_session['id']);
    if (!empty($staff_data)) {
        $billing_person_name = trim($staff_data['name'] . ' ' . $staff_data['surname']) . (!empty($staff_data['employee_id']) ? ' (' . $staff_data['employee_id'] . ')' : '');
    } else {
        $billing_person_name = !empty($admin_session['username']) ? $admin_session['username'] : '';
    }
} elseif (!empty($admin_session['username'])) {
    $billing_person_name = $admin_session['username'];
}
?>
<style>
  @page {
    size: auto;
    margin: 0mm;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: Arial, sans-serif;
    font-size: 12px;
    color: #222;
    background: #fff;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  @media print {
    * {
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
      color-adjust: exact !important;
    }
    html, body {
      margin: 0 !important;
      padding: 0 !important;
      background: #fff;
    }
    .page {
      margin: 0 auto !important;
      padding: 8mm 12mm !important;
      width: 100% !important;
      box-sizing: border-box !important;
    }
  }

  .page {
    width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    padding: 8mm 12mm;
    background: #fff;
    box-sizing: border-box;
  }

  .accent-bar {
    height: 7px;
    background-color: #03254c !important;
    width: 100%;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .header-table {
    margin: 0 0 10px 0;
    width: 100%;
    border-collapse: collapse;
    border-bottom: 2px solid #008b8b;
  }
  .header-table td { padding: 0; vertical-align: middle; }

  .hospital-addr {
    font-size: 13px;
    color: #444;
    line-height: 1.7;
    text-align: right;
  }

  .bill-date { width: 100%; border-collapse: collapse; padding: 14px 14px 0; }
  .bill-date td { padding: 4px 14px; font-size: 13px; font-weight: bold; color: #03254c; }

  .patient-band {
    width: 100%;
    border-collapse: collapse;
    background-color: #f0fdfa !important;
    border: 1px solid #008b8b;
    margin: 10px 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .patient-band td { padding: 6px 14px; font-size: 12px; vertical-align: top; width: 50%; }
  .patient-band td b { color: #03254c; }
  .prow { line-height: 2; }

  .data-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #03254c;
    margin: 0 0 12px 0;
  }
  .data-table th {
    background-color: #03254c !important;
    color: #fff !important;
    font-size: 12px;
    font-weight: bold;
    padding: 6px 8px;
    text-align: left;
    border-right: 1px solid #0a3a70;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .data-table th:last-child { border-right: none; }
  .data-table th.r { text-align: right; }
  .data-table td {
    font-size: 12px;
    padding: 4px 8px;
    border-bottom: 1px solid #dbeafe;
    border-right: 1px solid #dbeafe;
    vertical-align: top;
  }
  .data-table td:last-child { border-right: none; }
  .data-table tr:last-child td { border-bottom: none; }
  .data-table td.r { text-align: right; }
  .data-table tbody tr.even td { background-color: #f8fafc !important; }
  .data-table tr.total-row td {
    border-top: 1px solid #008b8b;
    font-size: 12px;
    font-weight: bold;
    background-color: #e6f6f7 !important;
    border-bottom: none;
    color: #03254c;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .summary-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #008b8b;
    margin-top: 6px;
  }
  .summary-table td { font-size: 13px; padding: 4px 8px; vertical-align: middle; }
  .summary-table td.lbl { font-weight: bold; width: 60%; color: #03254c; }
  .summary-table td.val { text-align: right; }
  .summary-table tr.sep td { border-bottom: 1px solid #b2e2e2; padding-bottom: 5px; }
  .summary-table tr.gap td { padding-top: 5px; }
  .summary-table tr.total-bg td {
    background-color: #e6f6f7 !important;
    font-weight: bold;
    color: #03254c;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .bottom-bar {
    height: 7px;
    background-color: #008b8b !important;
    width: 100%;
    margin-top: 14px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
</style>

<div class="page" id="printArea">

  <div class="accent-bar"></div>

  <table class="header-table">
    <tr>
      <td style="width:62%; padding:8px 6px 8px 14px; vertical-align:middle;">
        <table width="100%" border="0" cellpadding="0" cellspacing="0">
          <tr>
            <td style="vertical-align:middle;">
              <table border="0" cellpadding="0" cellspacing="0">
                <tr>
                  <td>
                    <img src="https://optimus.besthr.in/uploads/logo/op.jpg" width="100%" alt="Optimus Hospital" style="margin: 0 0 6px -5px; height: 60px; object-fit: contain;">
                  </td>
                </tr>
              </table>
              <div style="font-size:12px; color:#444; margin-top:3px; font-weight:600; line-height:1.4;">
                Next to Bougainvillea Bungalow, Near Mapusa District and Sessions Court Junction.<br>
                MAPUSA - BARDEZ - GOA - INDIA PIN NO. 403507
              </div>
            </td>
          </tr>
        </table>
      </td>
      <td style="width:38%; padding:8px 14px 8px 8px; vertical-align:middle;">
        <div class="hospital-addr">
          <b style="color: #008b8b;">E-mail :</b> info@optimushospitalgoa.com<br>
          <b style="color: #03254c;">Contact No :</b> +91 91122 11007
        </div>
      </td>
    </tr>
  </table>

  <table class="bill-date">
    <tr>
      <td><?php echo $this->lang->line('opd_bill'); ?> #<?php echo ($opd_prefix . ($result['opd_details_id'] ?: $result['id'] ?: '')); ?></td>
      <td style="text-align:right;">Date : <?php echo date('d-m-Y'); ?></td>
    </tr>
  </table>

  <table class="patient-band">
    <tr>
      <td>
        <div class="prow"><b>Name</b> &nbsp; <?php echo composePatientName($result['patient_name'], $result['patient_id']); ?></div>
        <div class="prow"><b>OPD No</b> &nbsp; <?php echo $opd_prefix . ($result['opd_details_id'] ?: $result['id'] ?: '-'); ?></div>
        <div class="prow"><b>Patient Id</b> &nbsp; <?php echo $result['patient_id'] ?: '-'; ?></div>
        <div class="prow"><b>Appointment Date</b> &nbsp; <?php echo ($result['appointment_date'] ? date('d/m/Y h:i A', strtotime($result['appointment_date'])) : '-'); ?></div>
        <div class="prow"><b>Billing Person</b> &nbsp; <?php echo $billing_person_name; ?></div>
      </td>
      <td>
        <div class="prow"><b>Doctor</b> &nbsp; <?php echo !empty($result['name']) ? ('DR. ' . trim($result['name'] . ' ' . $result['surname']) . (!empty($result['employee_id']) ? ' (' . $result['employee_id'] . ')' : '')) : '-'; ?></div>
        <div class="prow"><b>TPA</b> &nbsp; <?php echo !empty($result['organisation_name']) ? $result['organisation_name'] : ''; ?></div>
        <div class="prow"><b>Patient Age</b> &nbsp; <?php echo ($this->customlib->get_patient_current_age($result['patient_id']) ?: '-'); ?></div>
        <?php if (!empty($result['department_name'])) { ?>
        <div class="prow"><b>Department</b> &nbsp; <?php echo $result['department_name']; ?></div>
        <?php } ?>
      </td>
    </tr>
  </table>

  <table class="data-table">
    <thead>
      <tr>
        <th>Services</th>
        <th>Category</th>
        <th class="r">Charges</th>
        <th class="r">Qty</th>
        <th class="r">Amount (&#8377;)</th>
      </tr>
    </thead>
    <tbody>
    <?php
        $total_charges  = 0;
        $total_discount = 0;
        $total_tax      = 0;
        if (!empty($charge) && is_array($charge)) {
            $row_idx = 0;
            foreach ($charge as $ch) {
                $qty        = !empty($ch['qty']) ? floatval($ch['qty']) : 1;
                $rate       = !empty($ch['standard_charge']) ? floatval($ch['standard_charge']) : (!empty($ch['apply_charge']) ? floatval($ch['apply_charge']) : 0);
                $apply_amt  = isset($ch['apply_charge']) ? floatval($ch['apply_charge']) : (isset($ch['amount']) ? floatval($ch['amount']) : ($rate * $qty));
                $dis_per    = !empty($ch['discount_percentage']) ? floatval($ch['discount_percentage']) : 0;
                $dis_val    = ($apply_amt * $dis_per) / 100;
                $tax_per    = !empty($ch['tax']) ? floatval($ch['tax']) : 0;
                $tax_val    = ($tax_per > 0) ? (($apply_amt - $dis_val) * $tax_per) / 100 : 0;

                $total_charges  += $apply_amt;
                $total_discount += $dis_val;
                $total_tax      += $tax_val;
                $row_class       = ($row_idx % 2 == 0) ? 'odd' : 'even';
                $row_idx++;
    ?>
      <tr class="<?php echo $row_class; ?>">
          <td>
            <?php echo $ch['name']; ?>
            <?php if (!empty($ch['note'])) { ?><div style="font-size:10px; color:#666;"><?php echo $ch['note']; ?></div><?php } ?>
          </td>
          <td><?php echo !empty($ch['charge_category_name']) ? $ch['charge_category_name'] : (!empty($ch['charge_type']) ? $ch['charge_type'] : 'OPD Charges'); ?></td>
          <td class="r"><?php echo number_format($rate, 2); ?></td>
          <td class="r"><?php echo $qty; ?></td>
          <td class="r"><?php echo number_format($apply_amt, 2); ?></td>
      </tr>
    <?php
            }
        }
    ?>
      <tr class="total-row">
        <td colspan="3"></td>
        <td class="r">Total :</td>
        <td class="r">&#8377;<?php echo number_format($total_charges, 2); ?></td>
      </tr>
    </tbody>
  </table>

  <table class="data-table">
    <thead>
      <tr>
        <th>Payment Type</th>
        <th>Payment Mode</th>
        <th>Payment Date</th>
        <th class="r">Paid Amount (&#8377;)</th>
      </tr>
    </thead>
    <tbody>
    <?php
        $pay_total = 0;
        if (!empty($payment_details) && is_array($payment_details)) {
            $prow_idx = 0;
            foreach ($payment_details as $payment) {
                $p_amt = floatval($payment['amount']);
                if (isset($payment['type']) && strtolower($payment['type']) == 'refund') {
                    $pay_total -= $p_amt;
                } else {
                    $pay_total += $p_amt;
                }
                $p_class = ($prow_idx % 2 == 0) ? 'odd' : 'even';
                $prow_idx++;
    ?>
      <tr class="<?php echo $p_class; ?>">
          <td style="font-size:13px;"><?php echo ucfirst(!empty($payment['type']) ? $payment['type'] : 'Payment'); ?></td>
          <td style="font-size:13px;"><?php echo !empty($payment['payment_mode']) ? $payment['payment_mode'] : 'Cash'; ?></td>
          <td style="font-size:13px;"><?php echo !empty($payment['payment_date']) ? date('d-m-Y H:i A', strtotime($payment['payment_date'])) : '-'; ?></td>
          <td class="r" style="font-size:13px;"><?php echo number_format($p_amt, 2); ?></td>
      </tr>
    <?php
            }
        }
    ?>
      <tr class="total-row">
        <td></td>
        <td class="r">Total :</td>
        <td class="r">&#8377;<?php echo number_format($pay_total, 2); ?></td>
      </tr>
    </tbody>
  </table>

  <?php 
        $gross_amount = $total_charges - $total_discount;
        $net_payable  = ($pay_total > 0) ? $pay_total : ($gross_amount + $total_tax);
  ?>

  <table class="summary-table">
    <tr><td class="lbl">Total Charges (&#8377;)</td><td class="val"><?php echo ($total_charges == intval($total_charges)) ? intval($total_charges) : number_format($total_charges, 2); ?></td></tr>
    <tr><td class="lbl">Other Charges (&#8377;)</td><td class="val">0</td></tr>
    <tr><td class="lbl">Discount (&#8377;)</td><td class="val"><?php echo ($total_discount > 0) ? (($total_discount == intval($total_discount)) ? intval($total_discount) : number_format($total_discount, 2)) : '0'; ?></td></tr>
    <tr><td class="lbl">Tax (&#8377;)</td><td class="val"><?php echo number_format($total_tax, 2); ?></td></tr>
    <tr class="sep"><td class="lbl"></td><td class="val"></td></tr>
    <tr class="gap"><td class="lbl">Gross Total (&#8377;)</td><td class="val"><?php echo ($gross_amount == intval($gross_amount)) ? intval($gross_amount) : number_format($gross_amount, 2); ?></td></tr>
    <tr><td class="lbl">Total Payment (&#8377;)</td><td class="val"><?php echo ($pay_total == intval($pay_total)) ? intval($pay_total) : number_format($pay_total, 2); ?></td></tr>
    <tr class="sep"><td class="lbl"></td><td class="val"></td></tr>
    <tr class="gap total-bg"><td class="lbl">Net Payable Amount (Paid)</td><td class="val"><?php echo ($net_payable == intval($net_payable)) ? intval($net_payable) : number_format($net_payable, 2); ?></td></tr>
  </table>

  <table style="width: 100%; margin: 28px 0 10px 0; border-collapse: collapse;">
    <tr>
      <td style="text-align: left; font-size: 12px; color: #03254c; vertical-align: bottom;">
        <b>Billing Person:</b> &nbsp; <?php echo $billing_person_name; ?>
      </td>
      <td style="text-align: right; font-size: 12px; color: #03254c; vertical-align: bottom;">
        <b>Authorized Signature</b>
      </td>
    </tr>
  </table>

  <div class="bottom-bar"></div>

</div>
