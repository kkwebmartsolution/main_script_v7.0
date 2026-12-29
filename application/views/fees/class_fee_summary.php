<section class="panel">
    <header class="panel-heading"><h4 class="panel-title">Class-wise Paid &amp; Unpaid Fees</h4></header>
    <?= form_open('fees/class_fee_summary') ?>
    <div class="panel-body">
        <div class="row">
            <?php if (is_superadmin_loggedin()): ?>
            <div class="col-md-3">
                <label for="feeBranch"><?= translate('branch') ?></label>
                <?= form_dropdown('branch_id', $this->app_lib->getSelectList('branch'), $branch,
                    'id="feeBranch" class="form-control" required data-plugin-selectTwo data-width="100%" onchange="getClassByBranch(this.value)"') ?>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <label for="class_id"><?= translate('class') ?></label>
                <?= form_dropdown('class_id', $classes, $class,
                    'id="class_id" class="form-control" required data-plugin-selectTwo data-width="100%" onchange="getSectionByClass(this.value,1)"') ?>
            </div>
            <div class="col-md-3">
                <label for="section_id"><?= translate('section') ?></label>
                <?= form_dropdown('section_id', $sections ?: array('' => translate('select_class_first')), $section,
                    'id="section_id" class="form-control" data-plugin-selectTwo data-width="100%"' . ($requireSection ? ' required' : '')) ?>
            </div>
            <div class="col-md-2">
                <label for="reportView">Report view</label>
                <?= form_dropdown('report_view', array('types' => 'Student + Paid Fee Type', 'summary' => 'Student Summary'),
                    $byType ? 'types' : 'summary', 'id="reportView" class="form-control"') ?>
            </div>
            <div class="col-md-2 mt-lg">
                <button class="btn btn-primary btn-block" name="search" value="1"><?= translate('filter') ?></button>
            </div>
        </div>
    </div>
    <?= form_close() ?>
</section>
<?php if (isset($students)): ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title" id="feeReportTitle"><?= html_escape($reportTitle) ?></h4></header>
    <div class="panel-body">
        <p><?= $byType ? 'Only fee types with a payment are included in these totals.' : 'Full session totals for all students. Only paid fee types are listed.' ?> (<?= html_escape($global_config['currency_symbol']) ?>). Unpaid = Total fees minus discount and paid fees. Negative unpaid amounts are credits. Fines are excluded.</p>
        <table id="classFeeSummary" class="table table-bordered table-hover table-condensed" width="100%">
            <thead>
                <tr>
                    <th>Roll</th><th>Register No.</th><th>Student</th><th>Section</th><th>Paid Fee Type</th>
                    <th>Total fees</th><th>Discount</th><th>Paid</th><th>Unpaid (- credit)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $student): ?>
                <tr data-enrollment="<?= (int) $student['id'] ?>">
                    <td><?= (int) $student['roll'] ?></td>
                    <td><?= html_escape($student['register_no']) ?></td>
                    <td><?= html_escape($student['student_name']) ?></td>
                    <td><?= html_escape($student['section_name']) ?></td>
                    <td style="max-width:240px;white-space:normal"><?= html_escape($student['fee_type']) ?></td>
                    <?php foreach (array('total', 'discount', 'paid', 'unpaid') as $key): ?>
                    <td class="text-right <?= $key === 'paid' ? 'text-success' : ($key === 'unpaid' && $student[$key] > 0 ? 'text-danger' : '') ?>"><?= number_format($student[$key], 2, '.', '') ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th></th><th></th><th>Total</th><th></th><th></th>
                    <th class="text-right"></th><th class="text-right"></th><th class="text-right"></th><th class="text-right"></th>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
<script>
$(function () {
    var title = 'Paid and Unpaid Fees - <?= $byType ? 'By Paid Fee Type' : 'Student Summary' ?> - ' + $('#feeReportTitle').text();
    var filename = title.replace(/[\\/:*?"<>|]/g, '-');
    $('#classFeeSummary').DataTable({
        dom: '<"row"<"col-sm-6"B><"col-sm-6"f>><"table-responsive"t>ip',
        order: [],
        pageLength: 25,
        buttons: [
            {extend: 'excelHtml5', text: 'Excel', title: title, filename: filename, footer: true,
                customize: function (xlsx) {
                    // Older DataTables versions leave Excel's second default fill empty.
                    var styles = xlsx.xl['styles.xml'];
                    var fill = styles.getElementsByTagName('fill')[1];
                    if (fill && !fill.firstChild) {
                        var pattern = styles.createElementNS(fill.namespaceURI, 'patternFill');
                        pattern.setAttribute('patternType', 'gray125');
                        fill.appendChild(pattern);
                    }
                }
            },
            {extend: 'pdfHtml5', text: 'PDF', title: title, filename: filename, footer: true,
                orientation: 'landscape', pageSize: 'A4',
                customize: function (doc) {
                    var table = doc.content.filter(function (item) { return item.table; })[0].table;
                    table.widths = [32, 81, '*', 45, 120, 68, 60, 66, 66];
                    table.headerRows = 1;
                    table.dontBreakRows = true;
                    table.body.forEach(function (row) {
                        row.slice(5).forEach(function (cell) { cell.alignment = 'right'; });
                    });
                }
            }
        ],
        footerCallback: function () {
            var api = this.api();
            var filter = {search: 'applied'};
            var students = new Set();
            api.rows(filter).nodes().each(function (row) { students.add(row.dataset.enrollment); });
            $(api.column(2).footer()).text('Total (' + students.size + ' students)');
            [5, 6, 7, 8].forEach(function (i) {
                var column = api.column(i, filter);
                var cents = column.data().reduce(function (sum, value) {
                    return sum + Math.round(Number(value) * 100);
                }, 0);
                $(column.footer()).text((cents / 100).toFixed(2));
            });
        }
    });
});
</script>
<?php endif; ?>
