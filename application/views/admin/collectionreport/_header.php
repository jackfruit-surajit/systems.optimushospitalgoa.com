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

/* Collection Report DataTables toolbar & pagination polish */
.cr-dt-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.cr-dt-toolbar-right {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.cr-dt-toolbar .dataTables_filter {
    float: none !important;
    text-align: left !important;
    margin: 0 !important;
}
.cr-dt-toolbar .dataTables_filter label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-size: 13px;
    font-weight: 500;
}
.cr-dt-toolbar .dataTables_filter input {
    margin: 0 !important;
    padding: 4px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    min-width: 190px;
}
.cr-dt-toolbar .dataTables_length {
    float: none !important;
    margin: 0 !important;
}
.cr-dt-toolbar .dataTables_length label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-size: 13px;
}
.cr-dt-toolbar .dataTables_length select {
    padding: 4px 26px 4px 8px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    width: auto !important;
    display: inline-block !important;
}
.cr-dt-toolbar .dt-buttons {
    float: none !important;
    margin: 0 !important;
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.cr-dt-toolbar .dt-button {
    padding: 4px 10px !important;
    font-size: 12px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    background: #fff !important;
    color: #334155 !important;
    margin: 0 !important;
    background-image: none !important;
}
.cr-dt-toolbar .dt-button:hover {
    background: #f1f5f9 !important;
    border-color: #94a3b8 !important;
}
.cr-dt-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px solid #e2e8f0;
}
.cr-dt-footer .dataTables_info {
    float: none !important;
    padding: 0 !important;
    font-size: 12.5px;
    color: #475569;
}
.cr-dt-footer .dataTables_paginate {
    float: none !important;
    padding: 0 !important;
    margin: 0 !important;
}
.cr-dt-footer .dataTables_paginate .pagination {
    margin: 0 !important;
    gap: 3px;
}
.cr-dt-footer .dataTables_paginate .paginate_button {
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    background: none !important;
}
.cr-dt-footer .dataTables_paginate .paginate_button:hover {
    background: none !important;
    border: none !important;
}
.cr-dt-footer .dataTables_paginate .page-link {
    border-radius: 6px !important;
    padding: 4px 10px !important;
    font-size: 12.5px !important;
    color: #334155;
    border: 1px solid #cbd5e1;
    line-height: 1.4;
}
.cr-dt-footer .dataTables_paginate .page-item.active .page-link {
    background-color: var(--bs-primary, #00B5AD);
    border-color: var(--bs-primary, #00B5AD);
    color: #fff;
    font-weight: 600;
}
.cr-dt-footer .dataTables_paginate .page-item.disabled .page-link {
    color: #94a3b8;
    background-color: #f8fafc;
    border-color: #e2e8f0;
}
@media print {
    .cr-no-print, .sh-sidebar, .sh-topbar, .cr-dt-toolbar, .cr-dt-footer, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_info, .dt-buttons {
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

<script>
window.crInitTable = function(selector, customOpts) {
    if (!window.jQuery || !$.fn.DataTable) {
        return null;
    }
    var $tbl = $(selector);
    if (!$tbl.length || $.fn.DataTable.isDataTable(selector)) {
        return null;
    }
    var defaults = {
        paging: true,
        pagingType: 'simple_numbers',
        info: true,
        searching: true,
        autoWidth: false,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
        dom: '<"cr-dt-toolbar"f<"cr-dt-toolbar-right"lB>><"table-responsive"rt><"cr-dt-footer"ip>',
        buttons: [
            { extend: 'copyHtml5',  text: '<i class="fa fa-files-o"></i> Copy',       titleAttr: 'Copy' },
            { extend: 'csvHtml5',   text: '<i class="fa fa-file-text-o"></i> CSV',    titleAttr: 'CSV' },
            { extend: 'excelHtml5', text: '<i class="fa fa-file-excel-o"></i> Excel', titleAttr: 'Excel' },
            { extend: 'pdfHtml5',   text: '<i class="fa fa-file-pdf-o"></i> PDF',     titleAttr: 'PDF' },
            { extend: 'print',      text: '<i class="fa fa-print"></i> Print',        titleAttr: 'Print' }
        ],
        language: {
            search: 'Search:',
            lengthMenu: 'Show _MENU_',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'Showing 0 to 0 of 0 entries',
            emptyTable: 'No records found for selected period',
            paginate: {
                previous: 'Previous',
                next: 'Next'
            }
        }
    };
    return $tbl.DataTable($.extend(true, {}, defaults, customOpts || {}));
};
</script>
