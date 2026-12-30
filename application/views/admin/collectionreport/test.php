<?php
$currency = $currency_symbol;
$totals   = $report['totals'];
$periods  = $report['periods'];
$details  = $report['details'];
?>
<style>
.cr-table-panel {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.cr-table-panel-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 12px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.cr-table-panel-title {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.cr-table-panel-body {
    padding: 14px 16px;
}
.cr-modern-table {
    width: 100% !important;
    margin: 0 !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}
.cr-modern-table thead th {
    background: #f1f5f9;
    color: #334155;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    padding: 9px 10px;
    border-top: 1px solid #e2e8f0;
    border-bottom: 1px solid #cbd5e1;
    border-right: 1px solid #e2e8f0;
    vertical-align: middle;
    white-space: nowrap;
}
.cr-modern-table thead th:last-child {
    border-right: none;
}
.cr-modern-table thead tr.cr-group-row th {
    padding: 6px 10px;
    font-size: 11px;
    letter-spacing: 0.6px;
    border-bottom: 1px solid #cbd5e1;
}
.cr-modern-table thead th.cr-grp-count {
    background: #eff6ff;
    color: #1d4ed8;
}
.cr-modern-table thead th.cr-grp-amount {
    background: #ecfdf5;
    color: #047857;
}
.cr-modern-table tbody td {
    padding: 9px 10px;
    border-bottom: 1px solid #f1f5f9;
    border-right: 1px solid #f1f5f9;
    color: #1e293b;
    vertical-align: middle;
    white-space: nowrap;
}
.cr-modern-table tbody td:last-child {
    border-right: none;
}
.cr-modern-table tbody tr:hover td {
    background: #f8fafc !important;
}
.cr-modern-table tbody td.cr-num,
.cr-modern-table tfoot td.cr-num {
    font-variant-numeric: tabular-nums;
}
.cr-modern-table tbody td.cr-col-total-cnt {
    background: #f8fafc;
    font-weight: 700;
    color: #0f172a;
}
.cr-modern-table tbody td.cr-col-collected {
    background: rgba(16, 185, 129, 0.06);
    font-weight: 700;
    color: #047857;
}
.cr-modern-table tbody td.cr-col-pending {
    background: rgba(245, 158, 11, 0.06);
    color: #b45309;
    font-weight: 600;
}
.cr-modern-table tfoot td {
    background: #f1f5f9;
    color: #0f172a;
    font-weight: 700;
    padding: 10px;
    border-top: 2px solid #cbd5e1;
    border-right: 1px solid #e2e8f0;
    white-space: nowrap;
}
.cr-modern-table tfoot td:last-child {
    border-right: none;
}
.cr-modern-table td.cr-wrap {
    white-space: normal;
    min-width: 190px;
}
.cr-ref-badge {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11.5px;
    padding: 2px 7px;
    border-radius: 5px;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    font-weight: 600;
}
.cr-src-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.cr-src-opd { background: #eff6ff; color: #1d4ed8; }
.cr-src-ipd { background: #f3e8ff; color: #7e22ce; }
.cr-src-lab { background: #ecfeff; color: #0e7490; }
.cr-count-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    padding: 2px 7px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #334155;
    font-weight: 600;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
}
</style>

<div class="row">
    <div class="col-12">
        <?php $this->load->view('admin/collectionreport/_header', array('active_tab' => 'test')); ?>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h3 class="card-title mb-0"><i class="fas fa-vials me-1"></i> Test Collect Report</h3>
                    <small class="text-muted">Daily &amp; Monthly test counts (OPD + IPD) and collections. All test charges go 100% to Hospital. Discharged IPD test invoices are marked Paid on Discharge.</small>
                </div>
                <span class="badge bg-light text-dark border px-3 py-2">
                    <i class="far fa-calendar-alt me-1"></i> <?php echo html_escape($from_date); ?> to <?php echo html_escape($to_date); ?> &bull; <?php echo ucfirst($group_by); ?>
                </span>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="get" action="<?php echo site_url('admin/collectionreport/test'); ?>" class="row g-2 align-items-end mb-4 p-3 rounded border bg-light cr-no-print">
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label mb-1 fw-semibold small">Period</label>
                        <select name="preset" class="form-select form-select-sm" onchange="if(this.value!=='custom'){this.form.submit();}">
                            <option value="today" <?php echo $preset === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="yesterday" <?php echo $preset === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                            <option value="this_week" <?php echo $preset === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="this_month" <?php echo $preset === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="last_month" <?php echo $preset === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                            <option value="custom" <?php echo $preset === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label mb-1 fw-semibold small">From Date</label>
                        <input type="date" name="from_date" value="<?php echo html_escape($from_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label mb-1 fw-semibold small">To Date</label>
                        <input type="date" name="to_date" value="<?php echo html_escape($to_date); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label mb-1 fw-semibold small">Group By</label>
                        <select name="group_by" class="form-select form-select-sm">
                            <option value="daily" <?php echo $group_by === 'daily' ? 'selected' : ''; ?>>Daily</option>
                            <option value="monthly" <?php echo $group_by === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label mb-1 fw-semibold small">Source</label>
                        <select name="source_filter" class="form-select form-select-sm">
                            <option value="all" <?php echo $source_filter === 'all' ? 'selected' : ''; ?>>All (OPD + IPD + Lab)</option>
                            <option value="opd" <?php echo $source_filter === 'opd' ? 'selected' : ''; ?>>OPD Only</option>
                            <option value="ipd" <?php echo $source_filter === 'ipd' ? 'selected' : ''; ?>>IPD Only</option>
                            <option value="direct" <?php echo $source_filter === 'direct' ? 'selected' : ''; ?>>Direct Lab Bill Only</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                    </div>
                </form>

                <!-- KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="cr-kpi-card">
                            <div class="cr-kpi-label">Total Tests Done</div>
                            <div class="cr-kpi-value"><?php echo number_format((int) $totals['total_test_count']); ?></div>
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

                <!-- Panel 1: Daily / Monthly Summary -->
                <div class="cr-table-panel mb-4">
                    <div class="cr-table-panel-header">
                        <h5 class="cr-table-panel-title">
                            <i class="fas fa-calendar-check text-primary"></i>
                            <?php echo ucfirst($group_by); ?> Test Count &amp; Collection Summary
                        </h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                            <?php echo count($periods); ?> <?php echo $group_by === 'monthly' ? 'Month(s)' : 'Day(s)'; ?>
                        </span>
                    </div>
                    <div class="cr-table-panel-body">
                        <table class="table cr-modern-table align-middle" id="cr_test_summary">
                            <thead>
                                <tr class="cr-group-row">
                                    <th rowspan="2"><?php echo $group_by === 'monthly' ? 'Month' : 'Date'; ?></th>
                                    <th colspan="4" class="text-center cr-grp-count">Test Count</th>
                                    <th colspan="6" class="text-center cr-grp-amount">Billing &amp; Collection (<?php echo trim($currency); ?>)</th>
                                </tr>
                                <tr>
                                    <th class="text-center cr-grp-count">OPD</th>
                                    <th class="text-center cr-grp-count">IPD</th>
                                    <th class="text-center cr-grp-count">Direct Lab</th>
                                    <th class="text-center cr-grp-count">Total</th>
                                    <th class="text-end cr-grp-amount">Pathology</th>
                                    <th class="text-end cr-grp-amount">Radiology</th>
                                    <th class="text-end cr-grp-amount">Lab Bill</th>
                                    <th class="text-end cr-grp-amount">Total Billed</th>
                                    <th class="text-end cr-grp-amount">Collected</th>
                                    <th class="text-end cr-grp-amount">IPD Pending</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($periods as $p): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <i class="far fa-calendar text-muted me-1"></i>
                                            <?php echo html_escape($p['period']); ?>
                                        </td>
                                        <td class="text-center cr-num"><?php echo (int) $p['opd_tests']; ?></td>
                                        <td class="text-center cr-num"><?php echo (int) $p['ipd_tests']; ?></td>
                                        <td class="text-center cr-num"><?php echo (int) $p['direct_lab_tests']; ?></td>
                                        <td class="text-center cr-num cr-col-total-cnt">
                                            <span class="cr-count-badge"><?php echo (int) $p['total_tests']; ?></span>
                                        </td>
                                        <td class="text-end cr-num"><?php echo $currency . number_format($p['pathology_amount'], 2); ?></td>
                                        <td class="text-end cr-num"><?php echo $currency . number_format($p['radiology_amount'], 2); ?></td>
                                        <td class="text-end cr-num"><?php echo $currency . number_format($p['direct_lab_amount'], 2); ?></td>
                                        <td class="text-end cr-num fw-semibold"><?php echo $currency . number_format($p['total_billed'], 2); ?></td>
                                        <td class="text-end cr-num cr-col-collected"><?php echo $currency . number_format($p['paid_collected'], 2); ?></td>
                                        <td class="text-end cr-num <?php echo $p['ipd_pending'] > 0 ? 'cr-col-pending' : 'text-muted'; ?>">
                                            <?php echo $currency . number_format($p['ipd_pending'], 2); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>Grand Total</td>
                                    <td class="text-center cr-num"><?php echo (int) $totals['opd_test_count']; ?></td>
                                    <td class="text-center cr-num"><?php echo (int) $totals['ipd_test_count']; ?></td>
                                    <td class="text-center cr-num"><?php echo (int) $totals['lab_bill_tests']; ?></td>
                                    <td class="text-center cr-num"><?php echo (int) $totals['total_test_count']; ?></td>
                                    <td class="text-end cr-num"><?php echo $currency . number_format($totals['pathology_amt'], 2); ?></td>
                                    <td class="text-end cr-num"><?php echo $currency . number_format($totals['radiology_amt'], 2); ?></td>
                                    <td class="text-end cr-num"><?php echo $currency . number_format($totals['lab_bill_amt'], 2); ?></td>
                                    <td class="text-end cr-num"><?php echo $currency . number_format($totals['total_billed'], 2); ?></td>
                                    <td class="text-end cr-num text-success"><?php echo $currency . number_format($totals['total_collected'], 2); ?></td>
                                    <td class="text-end cr-num text-warning"><?php echo $currency . number_format($totals['pending_ipd'], 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Panel 2: Detailed Test Records -->
                <div class="cr-table-panel">
                    <div class="cr-table-panel-header">
                        <h5 class="cr-table-panel-title">
                            <i class="fas fa-list-alt text-success"></i>
                            Detailed Test Records
                        </h5>
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                            <?php echo count($details); ?> Record(s)
                        </span>
                    </div>
                    <div class="cr-table-panel-body">
                        <table class="table cr-modern-table align-middle" id="cr_test_details">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th class="text-center">Source</th>
                                    <th>Ref No</th>
                                    <th>Patient</th>
                                    <th>Test Name &amp; Department</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Billed</th>
                                    <th class="text-end">Collected</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($details as $d): ?>
                                    <?php
                                    $src_class = 'cr-src-opd';
                                    if ($d['source'] === 'IPD') {
                                        $src_class = 'cr-src-ipd';
                                    } elseif ($d['source'] === 'Direct Lab') {
                                        $src_class = 'cr-src-lab';
                                    }

                                    $badge = 'bg-success-subtle text-success';
                                    $icon  = 'fa-check-circle';
                                    if (strpos($d['status'], 'Pending') !== false || strpos($d['status'], 'Unpaid') !== false) {
                                        $badge = 'bg-warning-subtle text-warning';
                                        $icon  = 'fa-clock';
                                    } elseif (strpos($d['status'], 'Partial') !== false) {
                                        $badge = 'bg-info-subtle text-info';
                                        $icon  = 'fa-adjust';
                                    }
                                    ?>
                                    <tr>
                                        <td class="cr-num"><?php echo date('Y-m-d', strtotime($d['date'])); ?></td>
                                        <td class="text-center">
                                            <span class="cr-src-pill <?php echo $src_class; ?>"><?php echo html_escape($d['source']); ?></span>
                                        </td>
                                        <td><span class="cr-ref-badge"><?php echo html_escape($d['ref_no']); ?></span></td>
                                        <td class="fw-semibold"><?php echo html_escape($d['patient_name']); ?></td>
                                        <td class="cr-wrap">
                                            <div class="fw-semibold text-dark"><?php echo html_escape($d['test_name']); ?></div>
                                            <div class="small text-muted"><?php echo html_escape($d['department']); ?><?php echo !empty($d['category_name']) ? ' &bull; ' . html_escape($d['category_name']) : ''; ?></div>
                                        </td>
                                        <td class="text-center cr-num">
                                            <span class="cr-count-badge"><?php echo (int) $d['qty']; ?></span>
                                        </td>
                                        <td class="text-end cr-num"><?php echo $currency . number_format($d['billed_amount'], 2); ?></td>
                                        <td class="text-end cr-num cr-col-collected"><?php echo $currency . number_format($d['paid_amount'], 2); ?></td>
                                        <td class="text-center">
                                            <span class="cr-rule-pill <?php echo $badge; ?>">
                                                <i class="fas <?php echo $icon; ?> me-1"></i><?php echo html_escape($d['status']); ?>
                                            </span>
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
</div>

<script>
$(function() {
    window.crInitTable('#cr_test_summary', {
        order: [[0, 'desc']],
        pageLength: 10
    });
    window.crInitTable('#cr_test_details', {
        order: [[0, 'desc']],
        pageLength: 10
    });
});
</script>
