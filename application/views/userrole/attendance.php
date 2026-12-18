<?php
$mobile_page_title = translate('attendance');
$mobile_active_page = 'attendance';
$mobile_left_icon = 'fa-house';
$mobile_left_label = 'Dashboard';
$mobile_right_href = base_url('dashboard');
$mobile_right_label = 'Back to dashboard';
$mobile_right_icon = 'fa-arrow-left';
$this->load->view('userrole/_mobile_navigation', array('mobile_page_title' => $mobile_page_title, 'mobile_active_page' => $mobile_active_page, 'mobile_left_icon' => $mobile_left_icon, 'mobile_left_label' => $mobile_left_label, 'mobile_right_href' => $mobile_right_href, 'mobile_right_label' => $mobile_right_label, 'mobile_right_icon' => $mobile_right_icon, 'mobile_hide_bottom_nav' => true));
?>
<section class="panel student-attendance-filter">
	<?php echo form_open($this->uri->uri_string(), array('class' => 'validate')); ?>
	<header class="panel-heading">
		<h4 class="panel-title"><?=translate('select_ground')?></h4>
	</header>
	<div class="panel-body">
		<div class="row mb-sm">
			<div class="col-md-offset-3 col-md-6 mb-sm">
				<div class="form-group">
					<label class="control-label"><?=translate('month')?> <span class="required">*</span></label>
					<div class="input-group">
						<input type="text" class="form-control" name="timestamp" value="<?=set_value('timestamp', date('Y-F'))?>" required data-plugin-datepicker data-plugin-options='{ "format": "yyyy-MM", "minViewMode": "months", "orientation": "bottom"}' />
						<span class="input-group-addon"><i class="icon-event icons"></i></span>
					</div>
				</div>
			</div>
		</div>
	</div>
	<footer class="panel-footer">
		<div class="row">
			<div class="col-md-offset-10 col-md-2">
				<button type="submit" name="submit" value="search" class="btn btn btn-default btn-block"> <i class="fas fa-filter"></i> <?=translate('filter')?></button>
			</div>
		</div>
	</footer>
    <?php echo form_close();?>
</section>

<?php if (isset($student)) { ?>
<section class="panel appear-animation student-attendance-report" data-appear-animation="<?=$global_config['animations'] ?>" data-appear-animation-delay="100">
	<header class="panel-heading">
		<h4 class="panel-title"><i class="fas fa-users"></i> <?=translate('attendance_report')?></h4>
	</header>
	<div class="panel-body">
			<style type="text/css">
				table.dataTable.table-condensed > thead > tr > th {
				  padding-right: 3px !important;
				}
			</style>
			<div class="row mt-sm">
				<div class="col-md-offset-8 col-md-4">
					<table class="table table-condensed table-bordered text-dark text-center">
						<tbody>
							<tr>
								<td><strong>Weekends :</strong> W<span class="visible-print">W</span></td>
								<td><strong>Present :</strong> <i class="far fa-check-circle hidden-print text-success"></i><span class="visible-print">P</span></td>
								<td><strong>Absent : </strong> <i class="far fa-times-circle hidden-print text-danger"></i><span class="visible-print">A</span></td>
								<td><strong>Holiday : </strong> <i class="fas fa-hospital-symbol hidden-print text-info"></i><span class="visible-print">H</span></td>
								<td><strong>Late : </strong> <i class="far fa-clock hidden-print text-tertiary"></i><span class="visible-print">L</span></td>
								<td><strong>Half Day : </strong> <i class="fas fa-star-half-alt text-tertiary"></i><span class="visible-print">HD</span></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
			<div class="row">
				<div class="col-md-12">
					<div class="export_title">Monthly Attendance Sheet on <?=date("F Y", strtotime($year . '-' . $month)); ?></div>
					<table class="table table-bordered table-hover table-condensed mb-none text-dark table-export" data-ordering="false">
						<thead>
							<tr>
								<th><?=translate('student_name')?></th>
<?php
$weekends = $this->attendance_model->getWeekendDaysSession($student['branch_id']);
$getHolidays = $this->attendance_model->getHolidays($student['branch_id']);
$getHolidays = explode('","', $getHolidays);
for($i = 1; $i <= $days; $i++){
$date = date('Y-m-d', strtotime($year . '-' . $month . '-' . $i));
?>
								<th <?php if(in_array($date, $weekends)) { echo "style='background-color: #f99'"; } ?> class="text-center"><?php echo date('D', strtotime($date)); ?> <br> <?php echo date('d', strtotime($date)); ?></th>
<?php } ?>
									<th class="text-center" style="padding-right: 15px !important;">(%)</th>
									<th class="text-center" style="padding-right: 15px !important;">W</th>
									<th class="text-center text-success" style="padding-right: 15px !important;">P</th>
									<th class="text-center text-danger" style="padding-right: 15px !important;">A</th>
									<th class="text-center text-tertiary" style="padding-right: 15px !important;">L</th>
									<th class="text-center text-tertiary">HD</th>
							</tr>
						</thead>
						<tbody>
<?php
$total_present = 0;
$total_absent = 0;
$total_late = 0;
$total_half_day = 0;
$total_weekends = 0;
?>
							<tr>
								<td><?php echo $student['fullname']; ?></td>
<?php
for ($i = 1; $i <= $days; $i++) { 
$date = date('Y-m-d', strtotime($year . '-' . $month . '-' . $i));
$atten = $this->userrole_model->get_attendance_by_date($student['enroll_id'], $date);
?>
								<td class="center">
<?php if (!empty($atten)) { ?>
								<span data-toggle="popover" data-trigger="hover" data-placement="top" data-trigger="hover" data-content="<?php echo $atten['remark']; ?>">
<?php if ($atten['status'] == 'A') { $total_absent++; ?>
									<i class="far fa-times-circle text-danger"></i><span class="visible-print">A</span>
<?php } if ($atten['status'] == 'P') { $total_present++; ?>
									<i class="far fa-check-circle text-success"></i><span class="visible-print">P</span>
<?php } if ($atten['status'] == 'L') { $total_late++; ?>
									<i class="far fa-clock text-info"></i><span class="visible-print">L</span>
<?php } if ($atten['status'] == 'H'){ ?>
									<i class="fas fa-hospital-symbol text-tertiary"></i><span class="visible-print">H</span>
<?php } if ($atten['status'] == 'HD'){ $total_half_day++; ?>
									<i class="fas fa-star-half-alt text-tertiary"></i><span class="visible-print">HD</span>
<?php } ?>
								</span>
<?php } else {

	if(in_array($date, $getHolidays)) {
		echo '<i class="fas fa-hospital-symbol text-tertiary"></i><span class="visible-print">H</span>';
	} else {
		if(in_array($date, $weekends)) {
			$total_weekends++;
			echo '<span class="text-success">W</span>';
		}
	}
} ?>
								</td>
<?php } ?>
								<td class="center"><?php 
								$total_working_days = ($total_present + $total_absent + $total_late + $total_half_day);
								if ($total_working_days == 0) {
									echo "-";
								} else {
									$total_present = ($total_present + $total_late + $total_half_day);
									$percentage = ($total_present / $total_working_days) * 100;
									echo round($percentage);
								}

								?></td>
								<td class="center"><?=$total_weekends?></td>
								<td class="center"><?=$total_present?></td>
								<td class="center"><?=$total_absent?></td>
								<td class="center"><?=$total_late?></td>
								<td class="center"><?=$total_half_day?></td>
							</tr>
						</tbody>
					</table>
					<div class="student-attendance-mobile-view"></div>
				</div>
			</div>
		
	</div>
</section>
<?php } ?>
<style>
@media(max-width:767px){
	.student-attendance-filter,.student-attendance-report{margin:14px 12px!important;border:0!important;border-radius:17px;background:#fff;box-shadow:0 5px 16px rgba(36,45,69,.055)}
	.student-attendance-filter>.panel-heading,.student-attendance-report>.panel-heading{padding:14px 16px;border:0;border-radius:17px 17px 0 0;background:#fff}
	.student-attendance-filter .panel-body,.student-attendance-report .panel-body{padding:14px}
	.student-attendance-filter .row{margin:0}
	.student-attendance-filter [class*="col-md-"]{float:none;width:100%;margin:0;padding:0}
	.student-attendance-filter .form-group{margin:0}
	.student-attendance-filter .form-control{height:46px;border-radius:11px;font-size:14px}
	.student-attendance-filter .input-group-addon{border-radius:0 11px 11px 0}
	.student-attendance-filter .panel-footer{padding:0 14px 14px;border:0;background:#fff}
	.student-attendance-filter .panel-footer .row{margin:0}
	.student-attendance-filter .panel-footer [class*="col-md-"]{float:none;width:100%;margin:0;padding:0}
	.student-attendance-filter .panel-footer button{min-height:46px;border:0;border-radius:11px;background:#1768bd;color:#fff;font-weight:700}
	.student-attendance-report .row.mt-sm{display:none}
	.student-attendance-report .export_title{margin:0 0 12px;color:#30394a;font-size:14px;font-weight:700}
	.student-attendance-report table.table-export{display:none!important}
	.student-attendance-mobile-view{display:block}
	.student-attendance-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 15px}
	.student-attendance-summary-card{display:flex;min-width:0;flex-direction:column;gap:4px;padding:11px 8px;border:1px solid #edf0f4;border-radius:13px;background:#f7f9fc;text-align:center}
	.student-attendance-summary-card span{color:#8490a0;font-size:10px}
	.student-attendance-summary-card strong{color:#283448;font-size:17px}
	.student-attendance-day-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
	.student-attendance-day{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px;border:1px solid #edf0f4;border-radius:12px;background:#fff}
	.student-attendance-date{color:#596579;font-size:11px;font-weight:700}
	.student-attendance-status{display:inline-flex;align-items:center;gap:5px;padding:5px 7px;border-radius:9px;background:#f3f5f8;color:#778295;font-size:10px;font-weight:700;white-space:nowrap}
	.student-attendance-status.is-present{background:#eaf7ef;color:#27834a}
	.student-attendance-status.is-absent{background:#fff0f0;color:#c3484d}
	.student-attendance-status.is-late{background:#eaf4ff;color:#3277b7}
	.student-attendance-status.is-holiday{background:#f1effb;color:#695c9a}
	.student-attendance-status.is-weekend{background:#eef8ef;color:#49864e}
}
</style>
<script>
$(function () {
	if (!window.matchMedia('(max-width: 767px)').matches) return;
	var report = $('.student-attendance-report');
	var table = report.find('table.table-export').first();
	if (!table.length) return;
	var headers = table.find('thead th');
	var row = table.find('tbody tr').first();
	var cells = row.children('td');
	if (!cells.length) return;
	var dayCount = Math.max(0, headers.length - 7);
	var summary = $('<div class="student-attendance-summary"></div>');
	var summaryLabels = ['Attendance', 'Weekends', 'Present', 'Absent', 'Late', 'Half day'];
	for (var summaryIndex = 0; summaryIndex < 6; summaryIndex++) {
		var cell = cells.eq(cells.length - 6 + summaryIndex);
		var value = cell.text().trim() || '-';
		summary.append($('<div class="student-attendance-summary-card"><span></span><strong></strong></div>').find('span').text(summaryLabels[summaryIndex]).end().find('strong').text(value).end());
	}
	var dayList = $('<div class="student-attendance-day-list"></div>');
	for (var dayIndex = 1; dayIndex <= dayCount; dayIndex++) {
		var dayCell = cells.eq(dayIndex);
		var icon = dayCell.find('i').first();
		var status = 'No record';
		var statusClass = '';
		var iconClass = 'far fa-minus-circle';
		if (icon.hasClass('fa-check-circle')) { status = 'Present'; statusClass = 'is-present'; iconClass = 'far fa-check-circle'; }
		else if (icon.hasClass('fa-times-circle')) { status = 'Absent'; statusClass = 'is-absent'; iconClass = 'far fa-times-circle'; }
		else if (icon.hasClass('fa-clock')) { status = 'Late'; statusClass = 'is-late'; iconClass = 'far fa-clock'; }
		else if (icon.hasClass('fa-hospital-symbol')) { status = 'Holiday'; statusClass = 'is-holiday'; iconClass = 'fas fa-hospital-symbol'; }
		else if (icon.hasClass('fa-star-half-alt')) { status = 'Half day'; statusClass = 'is-late'; iconClass = 'fas fa-star-half-alt'; }
		else if (dayCell.text().trim() === 'W') { status = 'Weekend'; statusClass = 'is-weekend'; iconClass = 'fas fa-mug-hot'; }
		var dateLabel = headers.eq(dayIndex).text().trim().replace(/\s+/g, ' ');
		dayList.append('<div class="student-attendance-day"><span class="student-attendance-date"></span><span class="student-attendance-status ' + statusClass + '"><i class="' + iconClass + '"></i><span></span></span></div>');
		dayList.children().last().find('.student-attendance-date').text(dateLabel);
		dayList.children().last().find('.student-attendance-status span').text(status);
	}
	report.find('.student-attendance-mobile-view').empty().append(summary, dayList);
});
</script>
