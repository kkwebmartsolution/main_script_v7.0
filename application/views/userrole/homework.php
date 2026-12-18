<?php
$mobile_page_title = translate('homework');
$mobile_active_page = 'homework';
$mobile_left_icon = 'fa-house';
$mobile_left_label = 'Dashboard';
$mobile_right_href = base_url('dashboard');
$mobile_right_label = 'Back to dashboard';
$mobile_right_icon = 'fa-arrow-left';
$this->load->view('userrole/_mobile_navigation', array('mobile_page_title' => $mobile_page_title, 'mobile_active_page' => $mobile_active_page, 'mobile_left_icon' => $mobile_left_icon, 'mobile_left_label' => $mobile_left_label, 'mobile_right_href' => $mobile_right_href, 'mobile_right_label' => $mobile_right_label, 'mobile_right_icon' => $mobile_right_icon, 'mobile_hide_bottom_nav' => true));
?>
<section class="panel student-homework-page">
	<div class="tabs-custom">
		<ul class="nav nav-tabs">
			<li class="active">
				<a href="#list" data-type="live"  data-toggle="tab"><i class="fas fa-list-ul"></i> <?php echo translate('live') . " & " . translate('upcoming'); ?></a>
			</li>
			<li>
				<a href="#create" data-type="archive"  data-toggle="tab"><i class="fas fa-box-archive"></i> <?php echo translate('archive'); ?></a>
			</li>
		</ul>
		<div class="tab-content">
			<div class="both-tab">
				<div class="export_title"><?php echo translate('homework_list');?></div>
				<table class="table table-bordered table-condensed table-hover mb-none" id="homeworkList" width="100%">
					<thead>
						<tr>
							<th><?=translate('class')?></th>
							<th><?=translate('subject')?></th>
							<th><?=translate('date_of_homework')?></th>
							<th><?=translate('date_of_submission')?></th>
							<th><?=translate('evaluation_date')?></th>
							<th><?=translate('rank_out_of_5'); ?></th>
							<th class="no-sort"><?=translate('status')?></th>
                            <th><?=translate('remarks')?></th>
							<th><?=translate('action')?></th>
						</tr>
					</thead>
				</table>
			</div>
		</div>
	</div>
</section>

<div class="zoom-anim-dialog modal-block modal-block-full mfp-hide" id="homeworkModal">
	<section class="panel">
		<header class="panel-heading">
			<h4 class="panel-title"><i class="fas fa-bars"></i> <?php echo translate('homework') . " " . translate('details') ?></h4>
		</header>
		<div class="panel-body mt-md mb-md" id="homewor_details">
		</div>
		<footer class="panel-footer">
			<div class="row">
				<div class="col-md-12 text-right">
					<button class="btn btn-default modal-dismiss"><?php echo translate('close'); ?></button>
				</div>
			</div>
		</footer>
	</section>
</div>

<script type="text/javascript">
	var cusDataTable = '';
	var tableType = 'live';
	$(document).ready(function () {
		let filter_report = function (d) {
			d.type = tableType;
		};
		cusDataTable = initDatatable("#homeworkList", "userrole/gethomeworkDT", filter_report);
		function applyHomeworkMobileLabels() {
			if (!window.matchMedia('(max-width: 767px)').matches) return;
			var labels = $('#homeworkList thead th').map(function () { return $(this).text().trim(); }).get();
			$('#homeworkList tbody tr').each(function () {
				var cells = $(this).children('td');
				if (cells.length < 2) return;
				cells.each(function (index) { $(this).attr('data-label', labels[index] || 'Details'); });
			});
		}
		cusDataTable.on('draw.dt', applyHomeworkMobileLabels);
		applyHomeworkMobileLabels();
	});

	$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
		tableType = $(e.target).attr('data-type');
		cusDataTable.ajax.reload();
	});

	function homeworkModal(id,dd, elm) {
		$("#homeworkModal #homewor_details").html("");
		var btn = $(elm);
		$.ajax({
			url: base_url + 'userrole/homeworkModal',
			type: 'POST',
			dataType: "html",
			data: { 'id': id },
	        beforeSend: function () {
	            btn.button('loading');

	        },
			success: function (data) {
				$("#homeworkModal #homewor_details").html(data);
			},
	        complete: function (data) {
	            mfp_modal('#homeworkModal');
	            btn.button('reset');
	        },
	        error: function () {
	            btn.button('reset');
	        }
		});
	}
</script>
<style>
@media(max-width:767px){
	body.student-portal-app-screen-mode .student-homework-page{width:100%;margin:74px 0 0!important;padding:0 14px!important;border:0!important;border-radius:0;background:transparent;box-shadow:none}
	.student-homework-page .tabs-custom{overflow:hidden;border:1px solid #e8edf4;border-radius:18px;background:#fff;box-shadow:0 5px 18px rgba(34,52,80,.055)}
	.student-homework-page .tabs-custom>.nav-tabs{display:flex;overflow-x:auto;flex-wrap:nowrap;gap:7px;padding:13px 13px 0;border:0;scrollbar-width:none}
	.student-homework-page .tabs-custom>.nav-tabs::-webkit-scrollbar{display:none}
	.student-homework-page .tabs-custom>.nav-tabs>li{float:none;flex:0 0 auto;margin:0}
	.student-homework-page .tabs-custom>.nav-tabs>li>a{padding:10px 13px;border:1px solid #e4e9f0!important;border-radius:12px!important;background:#fff;color:#536174;font-size:12px;font-weight:700;white-space:nowrap}
	.student-homework-page .tabs-custom>.nav-tabs>li.active>a{border-color:#1768bd!important;background:#1768bd!important;color:#fff!important}
	.student-homework-page .tab-content{padding:12px;border:0;background:transparent}
	.student-homework-page .export_title{margin:0 0 10px;color:#30394a;font-size:14px;font-weight:700}
	.student-homework-page .dataTables_wrapper>.row:first-child{display:flex;flex-direction:column-reverse;gap:8px;margin:0 0 10px}
	.student-homework-page .dataTables_wrapper>.row:first-child>[class*="col-"]{float:none;width:100%;padding:0}
	.student-homework-page .dt-buttons{display:none}
	.student-homework-page .dataTables_filter{text-align:left!important}
	.student-homework-page .dataTables_filter label{display:block;width:100%;color:#657184;font-size:11px}
	.student-homework-page .dataTables_filter input{width:100%!important;height:42px;margin:5px 0 0!important;padding:8px 11px;border:1px solid #e2e7ee;border-radius:11px}
	.student-homework-page .dataTables_length{color:#657184;font-size:11px}
	.student-homework-page .dataTables_length select{height:36px;border:1px solid #e2e7ee;border-radius:9px}
	.student-homework-page #homeworkList{display:block;width:100%!important;border:0}
	.student-homework-page #homeworkList thead{display:none}
	.student-homework-page #homeworkList tbody{display:block;width:100%}
	.student-homework-page #homeworkList tbody tr{display:block;margin:0 0 12px;padding:9px 13px;border:1px solid #edf0f4;border-radius:15px;background:#fff;box-shadow:0 4px 13px rgba(36,45,69,.045)}
	.student-homework-page #homeworkList tbody td{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:8px 0;border:0!important;border-bottom:1px solid #f0f2f5!important;color:#414b5b;font-size:12px;text-align:right;overflow-wrap:anywhere}
	.student-homework-page #homeworkList tbody td:last-child{border:0!important}
	.student-homework-page #homeworkList tbody td:before{content:attr(data-label);flex:0 0 auto;color:#8490a0;font-size:11px;font-weight:600;text-align:left}
	.student-homework-page #homeworkList tbody td:last-child button{padding:8px 11px;border-radius:10px;font-size:11px}
	.student-homework-page #homeworkList td.dataTables_empty{display:block;text-align:center}
	#homeworkModal{width:calc(100vw - 24px);max-width:560px;margin:12px auto}
	#homeworkModal>.panel{max-height:calc(100vh - 30px);overflow-y:auto;border-radius:16px}
	#homeworkModal .panel-body{padding:14px}
}
</style>
