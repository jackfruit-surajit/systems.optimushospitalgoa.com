<?php
$currency       = $currency_symbol;
$departments    = $report['departments'];
$dept_totals    = $report['dept_totals'];
$pb_summary     = $report['pb_summary'];
$services       = $report['services'];
$service_totals = $report['service_totals'];
$txn_sections   = $report['txn_sections'];
?>
<div class="row">
    <div class="col-12">
        <?php $this->load->view('admin/collectionreport/_header', array('active_tab' => 'department')); ?>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h3 class="card-title mb-0"><i class="fas fa-sitemap me-1"></i> Department Collection Report</h3>
                    <small class="text-muted">Department-wise collections (Laboratory, Radiology, OPD, IPD, Operations, Procedures) &amp; Service/Procedure counts (RBSL, Dressing, USG, X-Ray, Echo, ECG).</small>
                </div>
                <span class="badge bg-light text-dark border">
                    <?php echo html_escape($from_date); ?> to <?php echo html_escape($to_date); ?>
                </span>
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo site_url('admin/collectionreport/department'); ?>" class="row g-2 align-items-end mb-3 cr-no-print">
                    <div class="col-md-3">
                        <label class="form-label mb-1">Period</label>
                        <select name="preset" class="form-select form-select-sm" onchange="if(this.value!=='custom'){this.form.submit();}">
                            <option value="today" <?php echo $preset === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="yesterday" <?php echo $preset === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                            <option value="this_week" <?php echo $preset === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="this_month" <?php echo $preset === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="last_month" <?php echo $preset === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                            <option value="custom" <?php echo $preset === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">From Date</label>
                        <input type="date" name="from_date" value="<?php echo html_escape($from_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">To Date</label>
                        <input type="date" name="to_date" value="<?php echo html_escape($to_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                    </div>
                </form>

                <!-- KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Dept Charges</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($dept_totals['total_amount'], 2); ?></div>
                            <div class="cr-kpi-sub"><?php echo (int) $dept_totals['entry_count']; ?> entries across all departments</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">OPD Dept Charges</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($dept_totals['opd_amount'], 2); ?></div>
                            <div class="cr-kpi-sub">Direct Lab Collected: <?php echo $currency . number_format((float) $pb_summary['collected'], 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">IPD Dept Charges</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($dept_totals['ipd_amount'], 2); ?></div>
                            <div class="cr-kpi-sub">Includes room, OT, consults, tests</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-primary">
                            <div class="cr-kpi-label text-primary">Key Services Total</div>
                            <div class="cr-kpi-value text-primary"><?php echo $currency . number_format($service_totals['total_amount'], 2); ?></div>
                            <div class="cr-kpi-sub"><?php echo (int) $service_totals['total_count']; ?> services (RBSL/Dressing/USG/X-Ray/Echo/ECG)</div>
                        </div>
                    </div>
                </div>

                <!-- Part 1: Specific Service & Procedure Breakdown -->
                <h5 class="mb-2"><i class="fas fa-notes-medical me-1 text-primary"></i> Key Service &amp; Procedure Report (RBSL, Dressing, USG, X-Ray, Echo, ECG)</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-striped table-bordered table-hover align-middle" id="cr_service_table">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Service / Procedure</th>
                                <th>Department</th>
                                <th class="text-center">OPD Count</th>
                                <th class="text-center">IPD Count</th>
                                <th class="text-center">Total Count</th>
                                <th class="text-center">Total Qty</th>
                                <th class="text-end">OPD Amount</th>
                                <th class="text-end">IPD Amount</th>
                                <th class="text-end">Total Collection</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($services as $s): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td class="fw-bold"><?php echo html_escape($s['service_name']); ?></td>
                                    <td><span class="text-muted small"><?php echo html_escape($s['department']); ?></span></td>
                                    <td class="text-center"><?php echo (int) $s['opd_count']; ?></td>
                                    <td class="text-center"><?php echo (int) $s['ipd_count']; ?></td>
                                    <td class="text-center fw-semibold"><?php echo (int) $s['total_count']; ?></td>
                                    <td class="text-center"><?php echo (int) $s['total_qty']; ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($s['opd_amount'], 2); ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($s['ipd_amount'], 2); ?></td>
                                    <td class="text-end fw-bold text-primary"><?php echo $currency . number_format($s['total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">Grand Total</td>
                                <td class="text-center"><?php echo (int) $service_totals['opd_count']; ?></td>
                                <td class="text-center"><?php echo (int) $service_totals['ipd_count']; ?></td>
                                <td class="text-center"><?php echo (int) $service_totals['total_count']; ?></td>
                                <td class="text-center"><?php echo (int) $service_totals['total_qty']; ?></td>
                                <td class="text-end"><?php echo $currency . number_format($service_totals['opd_amount'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($service_totals['ipd_amount'], 2); ?></td>
                                <td class="text-end text-primary"><?php echo $currency . number_format($service_totals['total_amount'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Part 2: Department-wise Summary -->
                <div class="row g-3">
                    <div class="col-lg-8">
                        <h5 class="mb-2"><i class="fas fa-hospital-alt me-1"></i> Department-wise Charges Summary</h5>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover align-middle" id="cr_dept_table">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Department</th>
                                        <th class="text-center">Entries</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">OPD</th>
                                        <th class="text-end">IPD</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $j = 1; foreach ($departments as $d): ?>
                                        <tr>
                                            <td><?php echo $j++; ?></td>
                                            <td class="fw-semibold"><?php echo html_escape($d['department_name']); ?></td>
                                            <td class="text-center"><?php echo (int) $d['entry_count']; ?></td>
                                            <td class="text-center"><?php echo (int) $d['total_qty']; ?></td>
                                            <td class="text-end"><?php echo $currency . number_format($d['opd_amount'], 2); ?></td>
                                            <td class="text-end"><?php echo $currency . number_format($d['ipd_amount'], 2); ?></td>
                                            <td class="text-end fw-bold"><?php echo $currency . number_format($d['total_amount'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ((float) $pb_summary['billed'] > 0): ?>
                                        <tr>
                                            <td><?php echo $j++; ?></td>
                                            <td class="fw-semibold">Direct Pathology Billing <span class="badge bg-info-subtle text-info ms-1">Walk-in</span></td>
                                            <td class="text-center"><?php echo (int) $pb_summary['cnt']; ?></td>
                                            <td class="text-center">-</td>
                                            <td class="text-end"><?php echo $currency . number_format($pb_summary['billed'], 2); ?></td>
                                            <td class="text-end"><?php echo $currency; ?>0.00</td>
                                            <td class="text-end fw-bold"><?php echo $currency . number_format($pb_summary['billed'], 2); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="2" class="text-end">Grand Total</td>
                                        <td class="text-center"><?php echo (int) $dept_totals['entry_count'] + (int) $pb_summary['cnt']; ?></td>
                                        <td class="text-center"><?php echo (int) $dept_totals['total_qty']; ?></td>
                                        <td class="text-end"><?php echo $currency . number_format($dept_totals['opd_amount'] + (float) $pb_summary['billed'], 2); ?></td>
                                        <td class="text-end"><?php echo $currency . number_format($dept_totals['ipd_amount'], 2); ?></td>
                                        <td class="text-end"><?php echo $currency . number_format($dept_totals['total_amount'] + (float) $pb_summary['billed'], 2); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <h5 class="mb-2"><i class="fas fa-cash-register me-1"></i> Actual Receipts by Section</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Section</th>
                                        <th class="text-center">Txns</th>
                                        <th class="text-end">Payments</th>
                                        <th class="text-end text-danger">Refunds</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $t_pay = 0; $t_ref = 0; $t_cnt = 0;
                                    foreach ($txn_sections as $ts):
                                        $t_pay += (float) $ts['payments'];
                                        $t_ref += (float) $ts['refunds'];
                                        $t_cnt += (int) $ts['txn_count'];
                                    ?>
                                        <tr>
                                            <td class="fw-semibold"><?php echo html_escape($ts['section']); ?></td>
                                            <td class="text-center"><?php echo (int) $ts['txn_count']; ?></td>
                                            <td class="text-end text-success"><?php echo $currency . number_format($ts['payments'], 2); ?></td>
                                            <td class="text-end text-danger"><?php echo $currency . number_format($ts['refunds'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td>Total</td>
                                        <td class="text-center"><?php echo $t_cnt; ?></td>
                                        <td class="text-end text-success"><?php echo $currency . number_format($t_pay, 2); ?></td>
                                        <td class="text-end text-danger"><?php echo $currency . number_format($t_ref, 2); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    if ($.fn.DataTable) {
        $('#cr_service_table').DataTable({
            paging: false,
            searching: false,
            info: false,
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'print']
        });
        $('#cr_dept_table').DataTable({
            pageLength: 25,
            order: [[6, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
    }
});
</script>
