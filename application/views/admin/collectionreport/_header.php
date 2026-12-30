<?php
$active_tab = isset($active_tab) ? $active_tab : 'doctor';
?>
<style>
.cr-kpi-card {
    border: 1px solid rgba(15, 23, 42, 0.08);
    border-radius: 10px;
    padding: 14px 16px;
    background: #fff;
    height: 100%;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}
.cr-kpi-label {
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
    font-weight: 600;
}
.cr-kpi-value {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
}
.cr-kpi-sub {
    font-size: 11px;
    color: #64748b;
    margin-top: 3px;
}
.cr-rule-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}
.cr-nav-pills .nav-link {
    font-weight: 600;
    font-size: 13px;
    border-radius: 8px;
    padding: 7px 14px;
}
@media print {
    .cr-no-print, .sh-sidebar, .sh-topbar, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dt-buttons {
        display: none !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<div class="card border-0 mb-3 cr-no-print">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <ul class="nav nav-pills cr-nav-pills gap-1 mb-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'doctor' ? 'active' : ''; ?>" href="<?php echo site_url('admin/collectionreport/doctor'); ?>">
                        <i class="fas fa-user-md me-1"></i> Doctor Collection Report
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'test' ? 'active' : ''; ?>" href="<?php echo site_url('admin/collectionreport/test'); ?>">
                        <i class="fas fa-vials me-1"></i> Test Collect Report
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'department' ? 'active' : ''; ?>" href="<?php echo site_url('admin/collectionreport/department'); ?>">
                        <i class="fas fa-sitemap me-1"></i> Department Collection Report
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'staff' ? 'active' : ''; ?>" href="<?php echo site_url('admin/collectionreport/staff'); ?>">
                        <i class="fas fa-user-check me-1"></i> Staff Daily Collection Report
                    </a>
                </li>
            </ul>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
    </div>
</div>
