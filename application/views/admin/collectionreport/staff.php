<?php
$currency = $currency_symbol;
$totals   = $report['totals'];
$summary  = $report['summary'];
$details  = $report['details'];
?>
<div class="row">
    <div class="col-12">
        <?php $this->load->view('admin/collectionreport/_header', array('active_tab' => 'staff')); ?>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h3 class="card-title mb-0"><i class="fas fa-user-check me-1"></i> Staff Daily Collection Report</h3>
                    <small class="text-muted">Shows Total Collection, GPay/UPI, Cash, Other modes, Refunds, and Net Cash Payable for Handover.</small>
                </div>
                <span class="badge bg-light text-dark border">
                    <?php echo html_escape($from_date); ?> to <?php echo html_escape($to_date); ?>
                </span>
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo site_url('admin/collectionreport/staff'); ?>" class="row g-2 align-items-end mb-3 cr-no-print">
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
                        <label class="form-label mb-1">Staff Member</label>
                        <?php if (!empty($can_view_all)): ?>
                            <select name="staff_id" class="form-select form-select-sm">
                                <option value="">All Staff</option>
                                <?php foreach ($staff_list as $st): ?>
                                    <option value="<?php echo (int) $st['id']; ?>" <?php echo ((string) $staff_id === (string) $st['id']) ? 'selected' : ''; ?>>
                                        <?php echo html_escape($st['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" class="form-control form-control-sm" value="My Collections Only" disabled>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Payment Mode</label>
                        <select name="payment_mode" class="form-select form-select-sm">
                            <option value="" <?php echo $payment_mode === '' ? 'selected' : ''; ?>>All Modes</option>
                            <option value="Cash" <?php echo strcasecmp($payment_mode, 'Cash') === 0 ? 'selected' : ''; ?>>Cash</option>
                            <option value="UPI" <?php echo strcasecmp($payment_mode, 'UPI') === 0 ? 'selected' : ''; ?>>GPay / UPI</option>
                            <option value="Online" <?php echo strcasecmp($payment_mode, 'Online') === 0 ? 'selected' : ''; ?>>Online</option>
                            <option value="Cheque" <?php echo strcasecmp($payment_mode, 'Cheque') === 0 ? 'selected' : ''; ?>>Cheque</option>
                            <option value="transfer_to_bank_account" <?php echo strcasecmp($payment_mode, 'transfer_to_bank_account') === 0 ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="Other" <?php echo strcasecmp($payment_mode, 'Other') === 0 ? 'selected' : ''; ?>>Other / Card</option>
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
                            <div class="cr-kpi-label">Total Collection</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($totals['total_collection'], 2); ?></div>
                            <div class="cr-kpi-sub"><?php echo (int) $totals['txn_count']; ?> transactions</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-info">
                            <div class="cr-kpi-label text-info">Total GPay / UPI</div>
                            <div class="cr-kpi-value text-info"><?php echo $currency . number_format($totals['upi_collection'], 2); ?></div>
                            <div class="cr-kpi-sub">Other/Card/Bank: <?php echo $currency . number_format($totals['other_collection'], 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Cash Collected</div>
                            <div class="cr-kpi-value"><?php echo $currency . number_format($totals['cash_collection'], 2); ?></div>
                            <div class="cr-kpi-sub text-danger">Cash Refunds: -<?php echo $currency . number_format($totals['cash_refund'], 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card border-success bg-success-subtle">
                            <div class="cr-kpi-label text-success">Net Cash for Handover</div>
                            <div class="cr-kpi-value text-success"><?php echo $currency . number_format($totals['net_cash_handover'], 2); ?></div>
                            <div class="cr-kpi-sub">Cash Collected &minus; Cash Refunds</div>
                        </div>
                    </div>
                </div>

                <!-- Staff Summary Table -->
                <h5 class="mb-2">Staff-wise Collection &amp; Cash Handover Summary</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-striped table-bordered table-hover align-middle" id="cr_staff_summary">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Staff Name</th>
                                <th class="text-center">Txns</th>
                                <th class="text-end">Total Collection</th>
                                <th class="text-end text-info">GPay / UPI</th>
                                <th class="text-end">Other / Card / Bank</th>
                                <th class="text-end">Cash Collected</th>
                                <th class="text-end text-danger">Cash Refund</th>
                                <th class="text-end text-success">Net Cash Handover</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($summary as $row): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td class="fw-semibold">
                                        <?php echo html_escape($row['staff_name']); ?>
                                        <?php if (!empty($row['employee_id'])): ?>
                                            <div class="small text-muted">ID: <?php echo html_escape($row['employee_id']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo (int) $row['txn_count']; ?></td>
                                    <td class="text-end fw-semibold"><?php echo $currency . number_format($row['total_collection'], 2); ?></td>
                                    <td class="text-end text-info"><?php echo $currency . number_format($row['upi_collection'], 2); ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($row['other_collection'], 2); ?></td>
                                    <td class="text-end"><?php echo $currency . number_format($row['cash_collection'], 2); ?></td>
                                    <td class="text-end text-danger"><?php echo $currency . number_format($row['cash_refund'], 2); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo $currency . number_format($row['net_cash_handover'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Grand Total</td>
                                <td class="text-center"><?php echo (int) $totals['txn_count']; ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['total_collection'], 2); ?></td>
                                <td class="text-end text-info"><?php echo $currency . number_format($totals['upi_collection'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['other_collection'], 2); ?></td>
                                <td class="text-end"><?php echo $currency . number_format($totals['cash_collection'], 2); ?></td>
                                <td class="text-end text-danger"><?php echo $currency . number_format($totals['cash_refund'], 2); ?></td>
                                <td class="text-end text-success"><?php echo $currency . number_format($totals['net_cash_handover'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Transaction Details -->
                <h5 class="mb-2">Transaction Details</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm align-middle" id="cr_staff_details">
                        <thead class="table-light">
                            <tr>
                                <th>Txn ID</th>
                                <th>Date &amp; Time</th>
                                <th>Patient</th>
                                <th>Section</th>
                                <th>Type</th>
                                <th>Payment Mode</th>
                                <th>Received By</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                                <?php $is_refund = (strtolower($d['type']) === 'refund'); ?>
                                <tr>
                                    <td>#<?php echo (int) $d['id']; ?></td>
                                    <td><?php echo date('Y-m-d H:i', strtotime($d['payment_date'])); ?></td>
                                    <td><?php echo html_escape($d['patient_name']); ?></td>
                                    <td><?php echo html_escape($d['section']); ?></td>
                                    <td>
                                        <span class="cr-rule-pill <?php echo $is_refund ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'; ?>">
                                            <?php echo ucfirst(html_escape($d['type'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo html_escape($d['payment_mode'] ?: 'N/A'); ?></td>
                                    <td><?php echo html_escape($d['staff_name']); ?></td>
                                    <td class="text-end fw-semibold <?php echo $is_refund ? 'text-danger' : ''; ?>">
                                        <?php echo ($is_refund ? '-' : '') . $currency . number_format((float) $d['amount'], 2); ?>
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
        $('#cr_staff_summary').DataTable({
            pageLength: 25,
            order: [[3, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
        $('#cr_staff_details').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'print']
        });
    }
});
</script>
