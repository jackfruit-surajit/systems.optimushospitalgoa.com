<?php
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

$discharge_arr = is_object($discharge) ? (array) $discharge : (is_array($discharge) ? $discharge : array());
$bill_no       = !empty($discharge_arr['id']) ? $discharge_arr['id'] : $id;
$bill_date_str = !empty($created_date) ? date('d-m-Y', strtotime($created_date)) : date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>IPD Final Bill #<?php echo htmlspecialchars($bill_no); ?></title>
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
</head>
<body>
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
      <td>Bill #<?php echo htmlspecialchars($bill_no); ?></td>
      <td style="text-align:right;">Date : <?php echo htmlspecialchars($bill_date_str); ?></td>
    </tr>
  </table>

  <table class="patient-band">
    <tr>
      <td>
        <div class="prow"><b>Name</b> &nbsp; <?php echo composePatientName($result['patient_name'], $result['patient_id']); ?></div>
        <div class="prow"><b>IPD No</b> &nbsp; <?php echo $this->customlib->getSessionPrefixByType('ipd_no') . $ipdid; ?></div>
        <div class="prow"><b>Patient Id</b> &nbsp; <?php echo isset($patient['patient_id']) ? $patient['patient_id'] : $result['patient_id']; ?></div>
        <div class="prow"><b>Admission Date</b> &nbsp; <?php echo !empty($result['date']) ? date('d/m/Y h:i A', strtotime($result['date'])) : ''; ?></div>
        <div class="prow"><b>Billing Person</b> &nbsp; <?php echo htmlspecialchars($billing_person_name); ?></div>
      </td>
      <td>
        <div class="prow"><b>Doctor</b> &nbsp; DR. <?php echo trim(($result['name'] ?? '') . ' ' . ($result['surname'] ?? '')) . (!empty($result['employee_id']) ? ' (' . $result['employee_id'] . ')' : ''); ?></div>
        <div class="prow"><b>TPA</b> &nbsp; <?php if (isset($result['organisation_name'])) { echo htmlspecialchars($result['organisation_name']); } ?></div>
        <div class="prow"><b>Patient Age</b> &nbsp; <?php echo $this->customlib->get_patient_current_age($result['patient_id']); ?></div>
        <?php
            $discharge_display = '';
            if (!empty($discharge_date) && strtotime($discharge_date) !== false) {
                $has_time = (bool) preg_match('/\d{1,2}:\d{2}/', (string) $discharge_date);
                $discharge_display = date($has_time ? 'd/m/Y h:i A' : 'd/m/Y', strtotime($discharge_date));
            }
        ?>
        <div class="prow"><b>Discharged Date</b> &nbsp; <?php echo $discharge_display; ?></div>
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
        $total = 0;
        if (!empty($charges) && is_array($charges)) {
            usort($charges, function ($a, $b) {
                $idA = is_array($a) ? ($a['id'] ?? 0) : (isset($a->id) ? $a->id : 0);
                $idB = is_array($b) ? ($b['id'] ?? 0) : (isset($b->id) ? $b->id : 0);
                return $idA <=> $idB;
            });
            foreach ($charges as $charge) {
                $amt = isset($charge['amount']) ? (float) $charge['amount'] : 0;
    ?>
      <tr class="odd">
          <td><?php echo htmlspecialchars($charge['name'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($charge['charge_category_name'] ?? ''); ?></td>
          <td class="r"><?php echo htmlspecialchars($charge['standard_charge'] ?? '0.00'); ?></td>
          <td class="r"><?php echo htmlspecialchars($charge['qty'] ?? '1'); ?></td>
          <td class="r"><?php echo number_format($amt, 2); ?></td>
      </tr>
    <?php
                $total += $amt;
            }
        }
    ?>
      <tr class="total-row">
        <td colspan="3"></td>
        <td class="r">Total :</td>
        <td class="r">&#8377;<?php echo number_format($total, 2); ?></td>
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
            foreach ($payment_details as $payment) {
                $p_amt = isset($payment['amount']) ? (float) $payment['amount'] : 0;
    ?>
      <tr class="odd">
          <td style="font-size:13px;"><?php echo ucfirst($payment['type'] ?? ''); ?></td>
          <td style="font-size:13px;"><?php echo htmlspecialchars($payment['payment_mode'] ?? ''); ?></td>
          <td style="font-size:13px;"><?php echo !empty($payment['payment_date']) ? date('d-m-Y H:i A', strtotime($payment['payment_date'])) : ''; ?></td>
          <td class="r" style="font-size:13px;"><?php echo number_format($p_amt, 2); ?></td>
      </tr>
    <?php
                if (($payment['type'] ?? '') == 'refund') {
                    $pay_total -= $p_amt;
                } else {
                    $pay_total += $p_amt;
                }
            }
        }
    ?>
      <tr class="total-row">
        <td colspan="2"></td>
        <td class="r">Total :</td>
        <td class="r">&#8377;<?php echo number_format($pay_total, 2); ?></td>
      </tr>
    </tbody>
  </table>

  <?php
        $discount_val = !empty($final_discount) ? (float) $final_discount : 0;
        $gross_amount = $total - $discount_val;
  ?>

  <table class="summary-table">
    <tr><td class="lbl">Total Charges (&#8377;)</td><td class="val"><?php echo number_format($total, 2); ?></td></tr>
    <tr><td class="lbl">Other Charges (&#8377;)</td><td class="val">0.00</td></tr>
    <tr><td class="lbl">Discount (&#8377;)</td><td class="val"><?php echo number_format($discount_val, 2); ?></td></tr>
    <tr><td class="lbl">Tax (&#8377;)</td><td class="val">0.00</td></tr>
    <tr class="sep"><td class="lbl"></td><td class="val"></td></tr>
    <tr class="gap"><td class="lbl">Gross Total (&#8377;)</td><td class="val"><?php echo number_format($gross_amount, 2); ?></td></tr>
    <tr><td class="lbl">Total Payment (&#8377;)</td><td class="val"><?php echo number_format($pay_total, 2); ?></td></tr>
    <tr class="sep"><td class="lbl"></td><td class="val"></td></tr>
    <tr class="gap total-bg"><td class="lbl">Net Payable Amount (Paid)</td><td class="val"><?php echo number_format($pay_total, 2); ?></td></tr>
    <tr class="total-bg"><td class="lbl">Bill Remarks</td><td class="val">0.00</td></tr>
  </table>

  <table style="width: 100%; margin: 28px 0 10px 0; border-collapse: collapse;">
    <tr>
      <td style="text-align: left; font-size: 12px; color: #03254c; vertical-align: bottom;">
        <b>Billing Person:</b> &nbsp; <?php echo htmlspecialchars($billing_person_name); ?>
      </td>
      <td style="text-align: right; font-size: 12px; color: #03254c; vertical-align: bottom;">
        <b>Authorized Signature</b>
      </td>
    </tr>
  </table>

  <div class="bottom-bar"></div>

</div>
</body>
</html>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
$(document).ready(function(){
    window.print();
});
</script>
