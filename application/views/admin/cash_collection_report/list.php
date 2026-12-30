<?php
$currency_symbol = $this->customlib->getHospitalCurrencyFormat();
$genderList      = $this->customlib->getGender_Patient();

$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d');
$to_date   = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">

            <div class="card-header">
                <h3 class="card-header">
                    Daily Payment Collection Report
                </h3>
            </div>

            <!-- Date Filter -->
            <div class="card-body">
                <form method="GET" action="" class="date-filter">
                    <div class="row align-items-end">

                        <div class="col-md-3">
                            <label for="from_date">From Date</label>
                            <input 
                                type="date" 
                                name="from_date" 
                                id="from_date"
                                class="form-control"
                                value="<?php echo htmlspecialchars($from_date); ?>"
                            >
                        </div>

                        <div class="col-md-3">
                            <label for="to_date">To Date</label>
                            <input 
                                type="date" 
                                name="to_date" 
                                id="to_date"
                                class="form-control"
                                value="<?php echo htmlspecialchars($to_date); ?>"
                            >
                        </div>

                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-filter"></i> Filter
                            </button>

                            <a href="<?php echo current_url(); ?>" class="btn btn-secondary">
                                <i class="fa fa-refresh"></i> Reset
                            </a>
                        </div>

                    </div>
                </form>
            </div>

            <div class="tab-content">
                <div class="tab-pane show active" id="tab_1">

                    <div class="card-body">

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover ajaxlist_todays">

                                <thead>
                                    <tr>
                                        <th width="20px">#</th>
                                        <th width="120px">Date</th>
                                        <th width="120px">Staff Name</th>
                                        <th width="120px">Total Collection (Rs)</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (!empty($results)) { ?>

                                        <?php foreach($results as $key => $val) { ?>

                                            <tr>
                                                <td><?php echo $key + 1; ?></td>

                                                <td>
                                                    <?php 
                                                    echo date('d-m-Y', strtotime($val->collection_date ?? $from_date)); 
                                                    ?>
                                                </td>

                                                <td>
                                                    <?php echo htmlspecialchars($val->staff_name); ?>
                                                </td>

                                                <td>
                                                    <?php echo number_format((float) ($val->total_collection ?? $val->net_total ?? 0), 2); ?>
                                                </td>
                                            </tr>

                                        <?php } ?>

                                    <?php } else { ?>

                                        <tr>
                                            <td colspan="4" class="text-center">
                                                No payment collection found for the selected date range.
                                            </td>
                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
    .date-filter {
        background: #f8f9fa;
        border: 1px solid #e3e6ea;
        border-radius: 6px;
        padding: 20px;
        margin-bottom: 10px;
    }

    .date-filter label {
        font-weight: 600;
        margin-bottom: 7px;
        display: block;
    }

    .date-filter .form-control {
        height: 40px;
        border-radius: 5px;
    }

    .date-filter .btn {
        height: 40px;
        padding: 8px 18px;
        margin-right: 5px;
    }

    .ajaxlist_todays th {
        white-space: nowrap;
    }
</style>