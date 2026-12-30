<?php
include(APPPATH . 'views/admin/shared/_print_css.php');

$has_print_header = false;
$header_img_src = '';
if (!empty($print_details[0]['print_header'])) {
    if (file_exists(FCPATH . $print_details[0]['print_header'])) {
        $has_print_header = true;
        $header_img_src = $this->media_storage->getImageURL($print_details[0]['print_header']);
    } elseif (!empty($print_details[0]['id']) && file_exists(FCPATH . 'uploads/printing/' . $print_details[0]['id'] . '.jpg')) {
        $has_print_header = true;
        $header_img_src = base_url('uploads/printing/' . $print_details[0]['id'] . '.jpg');
    }
}
?>

<?php if ($has_print_header) { ?>
<div class="fixed-print-header">
    <img src="<?php echo $header_img_src; ?>" class="img-fluid sh-avatar-cover" >
</div>
<?php } ?>

<table class="table-print-full" width="100%">
    <thead>
        <tr><td>
            <?php if ($has_print_header) { ?>
                <div class="header-space">&nbsp;</div>
            <?php } ?>
        </td></tr>
    </thead>
    <tbody>
        <tr><td>
            <div class="content-body sh-px-12" >
            <div class="print-area">

                <!-- ① Document title -->
                <div class="sh-print-title"><?php echo $this->lang->line('pathology_report'); ?></div>

                <!-- ② Patient / report info block -->
                <div class="sh-print-info-block">
                    <div class="sh-flex-gap18">
                        <table class="sh-print-info-table has-colon-col w-50">
                            <colgroup><col style="width:30%"><col style="width:4%"><col style="width:66%"></colgroup>
                            <tr>
                                <th><?php echo $this->lang->line('bill_no'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo $this->customlib->getSessionPrefixByType('pathology_billing') . ($result->bill_no ?: '-'); ?></td>
                            </tr>
                            <tr>
                                <th><?php echo $this->lang->line('case_id'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo ($result->case_reference_id ?: '-'); ?></td>
                            </tr>
                            <tr>
                                <th><?php echo $this->lang->line('patient'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo (($result->patient_name || $result->patient_id) ? composePatientName($result->patient_name, $result->patient_id) : '-'); ?></td>
                            </tr>
                            <tr>
                                <th><?php echo $this->lang->line('age'); ?> / <?php echo $this->lang->line('gender'); ?></th>
                                <td class="sh-colon">:</td>
                                <td>
                                    <?php 
                                    $patient_age = $this->customlib->get_patient_current_age($result->patient_id);
                                    $patient_gender = isset($result->gender) ? $this->lang->line(strtolower($result->gender)) : '';
                                    if ($patient_age && $patient_gender) {
                                        echo html_escape($patient_age) . ' / ' . html_escape($patient_gender);
                                    } elseif ($patient_age) {
                                        echo html_escape($patient_age);
                                    } elseif ($patient_gender) {
                                        echo html_escape($patient_gender);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            </tr>
                        </table>
                        <table class="sh-print-info-table has-colon-col w-50">
                            <colgroup><col style="width:34%"><col style="width:4%"><col style="width:62%"></colgroup>
                            <tr>
                                <th><?php echo $this->lang->line('doctor_name'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo ($result->doctor_name ?: '-'); ?></td>
                            </tr>
                            <?php if ($result->reporting_date) { ?>
                            <tr>
                                <th><?php echo $this->lang->line('expected_date'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo $this->customlib->YYYYMMDDTodateFormat($result->reporting_date); ?></td>
                            </tr>
                            <?php } ?>
                            <?php if ($result->collection_date) { ?>
                            <tr>
                                <th><?php echo $this->lang->line('sample_collection_date'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo $this->customlib->YYYYMMDDTodateFormat($result->collection_date); ?></td>
                            </tr>
                            <?php } ?>
                            <?php if ($result->parameter_update) { ?>
                            <tr>
                                <th><?php echo $this->lang->line('approve_date'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo $this->customlib->YYYYMMDDTodateFormat($result->parameter_update); ?></td>
                            </tr>
                            <?php } ?>
                            <tr>
                                <th><?php echo $this->lang->line('pathology_center'); ?></th>
                                <td class="sh-colon">:</td>
                                <td><?php echo ($result->pathology_center ?: '-'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Divider for clarity -->
                <div class="sh-section-divider"></div>

                <!-- ③ Test name as section title -->
                <div class="sh-print-section-title"><?php echo html_escape($result->test_name) . ' (' . html_escape($result->short_name) . ')'; ?></div>

                <!-- ④ Parameters table -->
                <table class="sh-print-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:6%;">#</th>
                            <th style="width:48%;"><?php echo $this->lang->line('test_parameter_name'); ?></th>
                            <th class="text-center" style="width:23%;"><?php echo $this->lang->line('report_value'); ?></th>
                            <th class="text-center" style="width:23%;"><?php echo $this->lang->line('reference_range'); ?></th>
                            
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $row_counter = 1;
                        foreach ($result->pathology_parameter as $parameter_key => $parameter_value) {
                            $level_exceeded = check_report_level_exceed($parameter_value->reference_range, $parameter_value->range_from, $parameter_value->range_to, $parameter_value->pathology_report_value);
                        ?>
                        <tr <?php if ($level_exceeded) echo 'style="font-weight:700;"'; ?>>
                            <td class="text-center"><?php echo $row_counter; ?></td>
                            <td>
                                <div><?php echo html_escape($parameter_value->parameter_name); ?></div>
                                <?php if ($parameter_value->description != '') { ?>
                                <div class="sh-caption-xs text-muted"><?php echo $this->lang->line('description') . ': ' . html_escape($parameter_value->description); ?></div>
                                <?php } ?>
                            </td>

                            <td class="text-center">
                                <?php 
                                if ($parameter_value->pathology_report_value === '' || $parameter_value->pathology_report_value === null) {
                                    echo '<span style="color:#94a3b8;">-</span>';
                                } elseif ($level_exceeded) {
                                    echo "<span style='color:#dc2626; font-weight:700;'>" . html_escape($parameter_value->pathology_report_value) . ' ' . html_escape($parameter_value->unit_name) . "</span>";
                                } else {
                                    echo "<span style='font-weight:600;'>" . html_escape($parameter_value->pathology_report_value) . ' ' . html_escape($parameter_value->unit_name) . "</span>";
                                }
                                ?>
                            </td>
                            
                            <td class="text-center">
                                <?php echo ($parameter_value->reference_range != '') ? (html_escape($parameter_value->reference_range) . ' ' . html_escape($parameter_value->unit_name)) : '-'; ?>
                            </td>

                            
                        </tr>
                        <?php $row_counter++; } ?>
                    </tbody>
                </table>

                <!-- ⑤ Result text -->
                <?php if ($result->pathology_result != '') { ?>
                <div class="sh-note-box">
                    <span class="fw-semibold"><?php echo $this->lang->line('result'); ?>: </span><?php echo nl2br(html_escape($result->pathology_result)); ?>
                </div>
                <?php } ?>

            </div>
            </div>
        </td></tr>
    </tbody>
    <tfoot>
        <tr><td>
            <?php if (!empty($print_details[0]['print_footer'])) { ?>
                <div class="footer-space">&nbsp;</div>
            <?php } ?>
        </td></tr>
    </tfoot>
</table>

<?php if (!empty($print_details[0]['print_footer'])) { ?>
<div class="footer-fixed">
    <?php echo $print_details[0]['print_footer']; ?>
</div>
<?php } ?>
