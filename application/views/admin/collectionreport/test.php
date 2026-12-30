<?php
$currency = $currency_symbol;
$totals   = $report['totals'];
$periods  = $report['periods'];
$details  = $report['details'];
?>
<div class="row">
    <div class="col-12">
        <?php $this->load->view('admin/collectionreport/_header', array('active_tab' => 'test')); ?>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h3 class="card-title mb-0"><i class="fas fa-vials me-1"></i> Test Collect Report</h3>
                    <small class="text-muted">Daily &amp; Monthly test counts (OPD + IPD) and collections. All test charges go 100% to Hospital. Discharged IPD test invoices are marked Paid on Discharge.</small>
                </div>
                <span class="badge bg-light text-dark border">
                    <?php echo html_escape($from_date); ?> to <?php echo html_escape($to_date); ?> (<?php echo ucfirst($group_by); ?>)
                </span>
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo site_url('admin/collectionreport/test'); ?>" class="row g-2 align-items-end mb-3 cr-no-print">
                    <div class="col-md-2">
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
                    <div class="col-md-2">
                        <label class="form-label mb-1">From Date</label>
                        <input type="date" name="from_date" value="<?php echo html_escape($from_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">To Date</label>
                        <input type="date" name="to_date" value="<?php echo html_escape($to_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Group By</label>
                        <select name="group_by" class="form-select form-select-sm">
                            <option value="daily" <?php echo $group_by === 'daily' ? 'selected' : ''; ?>>Daily</option>
                            <option value="monthly" <?php echo $group_by === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Source</label>
                        <select name="source_filter" class="form-select form-select-sm">
                            <option value="all" <?php echo $source_filter === 'all' ? 'selected' : ''; ?>>All (OPD + IPD + Lab)</option>
                            <option value="opd" <?php echo $source_filter === 'opd' ? 'selected' : ''; ?>>OPD Only</option>
                            <option value="ipd" <?php echo $source_filter === 'ipd' ? 'selected' : ''; ?>>IPD Only</option>
                            <option value="direct" <?php echo $source_filter === 'direct' ? 'selected' : ''; ?>>Direct Lab Bill Only</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                    </div>
                </form>

                <!-- KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Tests Done</div>
                            <div class="cr-kpi-value"><?php echo (int) $totals['total_test_count']; ?></div>
                            <div class="cr-kpi-sub">OPD: <?php echo (int) $totals['opd_test_count']; ?> &bull; IPD: <?php echo (int) $totals['ipd_test_count']; ?> &bull; Lab: <?php echo (int) $totals['lab_bill_tests']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Billed</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($totals['total_billed'], 2); ?></div>
                            <div class="cr-kpi-sub">Path: <?php echo $currency . number_format($totals['pathology_amt'] + $totals['lab_bill_amt'], 2); ?> &bull; Rad: <?php echo $currency . number_format($totals['radiology_amt'], 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-success">
                            <div class="cr-kpi-label text-success">Total Collected (Hospital 100%)</div>
                            <div class="cr-kpi-value text-success"><?php echo $currency . number_format($totals['total_collected'], 2); ?></div>
                            <div class="cr-kpi-sub">Includes Paid on Discharge: <?php echo $currency . number_format($totals['paid_on_discharge'], 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-warning">
                            <div class="cr-kpi-label text-warning">Pending (Admitted IPD)</div>
                            <div class="cr-kpi-value text-warning"><?php echo $currency . number_format($totals['pending_ipd'], 2); ?></div>
                            <div class="cr-kpi-sub">Marked paid automatically on discharge</div>
                        </div>
                    </div>
                </div>

                <!-- Period Summary -->
                <h5 class="mb-2"><?php echo ucfirst($group_by); ?> Test Count &amp; Collection Summary</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-striped table-bordered table-hover align-middle" id="cr_test_summary">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo $group_by === 'monthly' ? 'Month' : 'Date'; ?></th>
                                <th class="text-center">OPD Tests</th>
                                <th class="text-center">IPD Tests</th>
                                <th class="text-center">Direct Lab</th>
                                <th class="text-center">Total Tests</th>
                                <th class="text-end">Pathology</th>
                                <th class="text-end">Radiology</th>
                                <th class="text-end">Direct Lab Bill</th>
                                <th class="text-end">Total Billed</th>
                                <th class="text-end text-success">Collected</th>
                                <th class="text-end text-warning">IPD Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periods as $p): ?>
                                <tr>
                                    <td class="fw-semibold"><?php echo html_escape($p['period']); ?></td>
                                    <td class="text-center"><?php echo (int) $p['opd_tests']; ?></td>
                                    <td class="text-center"><?php echo (int) $p['ipd_tests']; ?></td>
                                    <td class="text-center"><?php echo (int) $p['direct_lab_tests']; ?></td>
                                    <td class="text-center fw-bold"><?php echo (int) $p['total_tests']; ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($p['pathology_amount'], 2); ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($p['radiology_amount'], 2); ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($p['direct_lab_amount'], 2); ?></td>
                                    <td class="text-end fw-semibold"><?php echo $currency . number_format($p['total_billed'], 2); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo $currency . number_format($p['paid_collected'], 2); ?></td>
                                    <td class="text-end text-warning"><?php echo $currency . number_format($p['ipd_pending'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>Grand Total</td>
                                <td class="text-center"><?php echo (int) $totals['opd_test_count']; ?></td>
                                <td class="text-center"><?php echo (int) $totals['ipd_test_count']; ?></td>
                                <td class="text-center"><?php echo (int) $totals['lab_bill_tests']; ?></td>
                                <td class="text-center"><?php echo (int) $totals['total_test_count']; ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['pathology_amt'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['radiology_amt'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['lab_bill_amt'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['total_billed'], 2); ?></td>
                                <td class="text-end text-success"><?php echo $currency . number_format($totals['total_collected'], 2); ?></td>
                                <td class="text-end text-warning"><?php echo $currency . number_format($totals['pending_ipd'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Detailed Test List -->
                <h5 class="mb-2">Detailed Test Records</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm align-middle" id="cr_test_details">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Source</th>
                                <th>Ref</th>
                                <th>Patient</th>
                                <th>Department</th>
                                <th>Test Name</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Billed</th>
                                <th class="text-end">Collected</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d', strtotime($d['date'])); ?></td>
                                    <td><?php echo html_escape($d['source']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo html_escape($d['ref_no']); ?></span></td>
                                    <td><?php echo html_escape($d['patient_name']); ?></td>
                                    <td><?php echo html_escape($d['department']); ?></td>
                                    <td><?php echo html_escape($d['test_name']); ?></td>
                                    <td class="text-center"><?php echo (int) $d['qty']; ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($d['billed_amount'], 2); ?></td>
                                    <td class="text-end fw-semibold"><?php echo $currency . number_format($d['paid_amount'], 2); ?></td>
                                    <td class="text-center">
                                        <?php
                                        $badge = 'bg-success-subtle text-success';
                                        if (strpos($d['status'], 'Pending') !== false || strpos($d['status'], 'Unpaid') !== false) {
                                            $badge = 'bg-warning-subtle text-warning';
                                        } elseif (strpos($d['status'], 'Partial') !== false) {
                                            $badge = 'bg-info-subtle text-info';
                                        }
                                        ?>
                                        <span class="cr-rule-pill <?php echo $badge; ?>"><?php echo html_escape($d['status']); ?></span>
                                    </td>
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
$(function() {
    if ($.fn.DataTable) {
        $('#cr_test_summary').DataTable({
            pageLength: 31,
            order: [[0, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
        $('#cr_test_details').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'print']
        });
    }
});
</script>
