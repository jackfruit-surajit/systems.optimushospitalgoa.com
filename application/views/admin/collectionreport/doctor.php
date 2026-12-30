<?php
$currency = $currency_symbol;
$totals   = $report['totals'];
$summary  = $report['summary'];
$details  = $report['details'];
?>
<div class="row">
    <div class="col-12">
        <?php $this->load->view('admin/collectionreport/_header', array('active_tab' => 'doctor')); ?>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h3 class="card-title mb-0"><i class="fas fa-user-md me-1"></i> Doctor Collection Report</h3>
                    <small class="text-muted">OPD Consultation: 80% Doctor / 20% Hospital &bull; Permanent Doctors (Dr. Preetam &amp; Dr. Amit): 100% OPD &bull; Echo/USG: 50% / 50% &bull; IPD Consultation: 100% Doctor</small>
                </div>
                <span class="badge bg-light text-dark border">
                    <?php echo html_escape($from_date); ?> to <?php echo html_escape($to_date); ?>
                </span>
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo site_url('admin/collectionreport/doctor'); ?>" class="row g-2 align-items-end mb-3 cr-no-print">
                    <div class="col-md-2">
                        <label class="form-label mb-1">Period</label>
                        <select name="preset" class="form-select form-select-sm" onchange="toggleCustomDates(this)">
                            <option value="today" <?php echo $preset === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="yesterday" <?php echo $preset === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                            <option value="this_week" <?php echo $preset === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="this_month" <?php echo $preset === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="last_month" <?php echo $preset === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                            <option value="custom" <?php echo $preset === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">From Date</label>
                        <input type="date" name="from_date" id="cr_from_date" value="<?php echo html_escape($from_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">To Date</label>
                        <input type="date" name="to_date" id="cr_to_date" value="<?php echo html_escape($to_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Doctor</label>
                        <select name="doctor_id" class="form-select form-select-sm">
                            <option value="">All Doctors</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo (int) $doc['id']; ?>" <?php echo ((string) $doctor_id === (string) $doc['id']) ? 'selected' : ''; ?>>
                                    <?php echo html_escape($doc['full_name']); ?><?php echo in_array((int) $doc['id'], $permanent_ids, true) ? ' (Permanent)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Category</label>
                        <select name="visit_type" class="form-select form-select-sm">
                            <option value="all" <?php echo $visit_type === 'all' ? 'selected' : ''; ?>>All (OPD + IPD + Echo/USG)</option>
                            <option value="opd" <?php echo $visit_type === 'opd' ? 'selected' : ''; ?>>OPD Only</option>
                            <option value="ipd" <?php echo $visit_type === 'ipd' ? 'selected' : ''; ?>>IPD Only</option>
                            <option value="echo_usg" <?php echo $visit_type === 'echo_usg' ? 'selected' : ''; ?>>Echo / USG Only</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                    </div>
                </form>

                <!-- KPI Summary -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Collection</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($totals['total_amount'], 2); ?></div>
                            <div class="cr-kpi-sub"><?php echo (int) $totals['total_count']; ?> billing entries</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-success">
                            <div class="cr-kpi-label text-success">Total Doctor Share</div>
                            <div class="cr-kpi-value text-success"><?php echo $currency . number_format($totals['total_doc_share'], 2); ?></div>
                            <div class="cr-kpi-sub">OPD + IPD + 50% Echo/USG</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-primary">
                            <div class="cr-kpi-label text-primary">Total Hospital Share</div>
                            <div class="cr-kpi-value text-primary"><?php echo $currency . number_format($totals['total_hosp_share'], 2); ?></div>
                            <div class="cr-kpi-sub">20% OPD + 50% Echo/USG</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Echo / USG Pool</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($totals['echo_usg_amt'], 2); ?></div>
                            <div class="cr-kpi-sub">Split: <?php echo $currency . number_format($totals['echo_doc_share'], 2); ?> / <?php echo $currency . number_format($totals['echo_hosp_share'], 2); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Summary Table -->
                <h5 class="mb-2">Doctor-wise Summary &amp; Revenue Sharing</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-striped table-bordered table-hover align-middle" id="cr_doctor_summary">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Doctor Name</th>
                                <th class="text-center">Type</th>
                                <th class="text-end">OPD Consult</th>
                                <th class="text-end">IPD Consult (100%)</th>
                                <th class="text-end">Echo / USG (50/50)</th>
                                <th class="text-end">Total Collection</th>
                                <th class="text-end text-success">Doctor Share</th>
                                <th class="text-end text-primary">Hospital Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($summary as $row): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td class="fw-semibold"><?php echo html_escape($row['doctor_name']); ?></td>
                                    <td class="text-center">
                                        <?php if (!empty($row['is_permanent'])): ?>
                                            <span class="cr-rule-pill bg-success-subtle text-success">Permanent</span>
                                        <?php else: ?>
                                            <span class="cr-rule-pill bg-secondary-subtle text-secondary">Contractual</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php echo $currency . number_format($row['opd_amount'], 2); ?>
                                        <div class="small text-muted"><?php echo (int) $row['opd_count']; ?> visits</div>
                                    </td>
                                    <td class="text-end">
                                        <?php echo $currency . number_format($row['ipd_amount'], 2); ?>
                                        <div class="small text-muted"><?php echo (int) $row['ipd_count']; ?> entries</div>
                                    </td>
                                    <td class="text-end">
                                        <?php echo $currency . number_format($row['echo_usg_amount'], 2); ?>
                                        <div class="small text-muted"><?php echo (int) $row['echo_usg_count']; ?> scans</div>
                                    </td>
                                    <td class="text-end fw-semibold"><?php echo $currency . number_format($row['total_amount'], 2); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo $currency . number_format($row['doctor_share'], 2); ?></td>
                                    <td class="text-end fw-bold text-primary"><?php echo $currency . number_format($row['hospital_share'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">Grand Total</td>
                                <td class="text-end"><?php echo $currency . number_format($totals['opd_amount'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['ipd_amount'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['echo_usg_amt'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['total_amount'], 2); ?></td>
                                <td class="text-end text-success"><?php echo $currency . number_format($totals['total_doc_share'], 2); ?></td>
                                <td class="text-end text-primary"><?php echo $currency . number_format($totals['total_hosp_share'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Detailed Entries Table -->
                <h5 class="mb-2">Detailed Entries</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm align-middle" id="cr_doctor_details">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Ref</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Charge / Service</th>
                                <th>Rule</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end text-success">Doctor Share</th>
                                <th class="text-end text-primary">Hospital Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d', strtotime($d['date'])); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo html_escape($d['ref_no']); ?></span></td>
                                    <td><?php echo html_escape($d['patient_name']); ?></td>
                                    <td><?php echo html_escape($d['doctor_name']); ?></td>
                                    <td><?php echo html_escape($d['charge_name']); ?></td>
                                    <td><span class="small text-muted"><?php echo html_escape($d['rule_label']); ?></span></td>
                                    <td class="text-end"><?php echo $currency . number_format($d['amount'], 2); ?></td>
                                    <td class="text-end text-success"><?php echo $currency . number_format($d['doctor_share'], 2); ?></td>
                                    <td class="text-end text-primary"><?php echo $currency . number_format($d['hospital_share'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCustomDates(sel) {
    if (sel.value !== 'custom') {
        sel.form.submit();
    }
}
$(function() {
    if ($.fn.DataTable) {
        $('#cr_doctor_summary').DataTable({
            pageLength: 25,
            order: [[6, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
        $('#cr_doctor_details').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'print']
        });
    }
});
</script>
