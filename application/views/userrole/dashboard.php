<?php 
if ($this->saas_model->checkSubscriptionValidity()) { ?>
<?php if (empty($student_id)): ?>
	<div class="row">
		<?php
		$sessionID = get_session_id();
		$this->db->select('s.id,s.first_name,s.last_name,s.photo,s.register_no,s.birthday,e.class_id,e.section_id,e.id as enroll_id,e.roll,e.session_id,c.name as class_name,se.name as section_name');
		$this->db->from('enroll as e');
		$this->db->join('student as s', 'e.student_id = s.id', 'left');
		$this->db->join('class as c', 'e.class_id = c.id', 'left');
		$this->db->join('section as se', 'e.section_id = se.id', 'left');
		$this->db->where('s.parent_id', get_loggedin_user_id());
		$this->db->where('e.session_id', $sessionID);
		$query = $this->db->get();
		if ($query->num_rows() > 0) {
			$students = $query->result();
			foreach ($students as $row):
		?>
		<div class="col-md-12 mb-lg">
			<div class="profile-head">
				<div class="col-md-12 col-lg-4 col-xl-3">
					<div class="image-content-center user-pro">
						<div class="preview">
							<img src="<?php echo get_image_url('student', $row->photo);?>">
						</div>
					</div>
				</div>
				<div class="col-md-12 col-lg-5 col-xl-5">
					<h5><?=html_escape($row->first_name . " " . $row->last_name)?></h5>
					<p><?=translate('my_child')?></p>
					<ul>
						<li><div class="icon-holder" data-toggle="tooltip" data-original-title="<?=translate('class')?>"><i class="fas fa-school"></i></div><?=html_escape($row->class_name).' ('.html_escape($row->section_name).')'?></li>
						<li><div class="icon-holder" data-toggle="tooltip" data-original-title="<?=translate('roll')?>"><i class="fas fa-award"></i></div><?=html_escape($row->roll)?></li>
						<li><div class="icon-holder" data-toggle="tooltip" data-original-title="<?=translate('register_no')?>"><i class="far fa-registered"></i></div><?=html_escape($row->register_no)?></li>
						<li><div class="icon-holder" data-toggle="tooltip" data-original-title="<?=translate('birthday')?>"><i class="fas fa-birthday-cake"></i></div><?=_d($row->birthday)?></li>
					</ul>
				</div>
				<div class="col-md-12 col-lg-3 col-xl-4">
					<a href="<?=base_url('parents/select_child/' . $row->enroll_id);?>" class="chil-shaw btn btn-primary btn-circle pull-right"><i class="fas fa-tachometer-alt"></i> <?=translate('dashboard')?></a>
				</div>
			</div>
		</div>
		<?php endforeach; } else { ?>
			<div class="alert alert-subl text-center">
				<strong><i class="fas fa-exclamation-triangle"></i> <?=translate('no_child_was_found')?></strong>
			</div>
		<?php } ?>
	</div>
<?php
else :
    $book_issued = $this->dashboard_model->getMonthlyBookIssued($student_id);
    $get_monthly_payment = $this->dashboard_model->getMonthlyPayment($student_id);
    $fees_summary = $this->dashboard_model->annualFeessummaryCharts($school_id, $student_id);
    $get_student_attendance = $this->dashboard_model->getStudentAttendance($student_id);
    $get_monthly_attachments = $this->dashboard_model->get_monthly_attachments($student_id);
    $mobileStudent = $this->db->select('s.first_name,s.last_name,s.photo,s.stoppage_point_id,e.id AS enroll_id,e.roll,e.session_id,c.name AS class_name,se.name AS section_name')
        ->from('enroll e')->join('student s', 's.id = e.student_id', 'left')
        ->join('class c', 'c.id = e.class_id', 'left')->join('section se', 'se.id = e.section_id', 'left')
        ->where('e.student_id', $student_id)->where('e.session_id', get_session_id())->get()->row();
    $mobileFeePaid = 0;
    $mobileFeePending = 0;
    $mobileFeeAllocations = $this->fees_model->getInvoiceDetails($mobileStudent->enroll_id);
    foreach ($mobileFeeAllocations as $mobileFeeRow) {
        $mobileDeposit = $this->fees_model->getStudentFeeDeposit($mobileFeeRow['allocation_id'], $mobileFeeRow['fee_type_id']);
        $mobileFeePaid += (float) $mobileDeposit['total_amount'];
        $mobileFeePending += (float) $mobileFeeRow['amount'] - ((float) $mobileDeposit['total_amount'] + (float) $mobileDeposit['total_discount']);
    }
    if (moduleIsEnabled('transport')) {
        $mobileTransportFees = $this->fees_model->getStudentTransportFees($mobileStudent->enroll_id, $mobileStudent->stoppage_point_id);
        foreach ($mobileTransportFees as $mobileTransportFee) {
            $mobileTransportDeposit = $this->fees_model->getStudentTransportFeeDeposit($mobileTransportFee->id);
            $mobileFeePaid += (float) $mobileTransportDeposit['total_amount'];
            $mobileFeePending += (float) $mobileTransportFee->route_fare - ((float) $mobileTransportDeposit['total_amount'] + (float) $mobileTransportDeposit['total_discount']);
        }
    }
?>

<div class="student-mobile-dashboard">
	<header class="student-appbar">
		<div><span class="student-app-eyebrow">STUDENT PORTAL</span><h1>My Dashboard</h1></div>
		<a href="<?=base_url('authentication/logout')?>" aria-label="Log out"><i class="fas fa-right-from-bracket"></i></a>
	</header>
	<div class="student-app-content">
		<section class="student-app-profile">
			<div class="student-app-avatar">
				<?php if (!empty($mobileStudent->photo)) { ?><img src="<?=get_image_url('student', $mobileStudent->photo)?>" alt="">
				<?php } else { echo html_escape(strtoupper(substr($mobileStudent->first_name, 0, 1))); } ?>
			</div>
			<div class="student-app-profile-text">
				<h2><?=html_escape(trim($mobileStudent->first_name . ' ' . $mobileStudent->last_name))?></h2>
				<p><?=html_escape($mobileStudent->class_name)?><?=!empty($mobileStudent->section_name) ? ' · ' . html_escape($mobileStudent->section_name) : ''?><?=!empty($mobileStudent->roll) ? ' · Roll ' . html_escape($mobileStudent->roll) : ''?></p>
				<p>Session <?=html_escape(get_type_name_by_id('schoolyear', $mobileStudent->session_id, 'school_year'))?></p>
			</div>
		</section>

		<section class="student-app-card student-app-fees">
			<div class="student-app-card-heading"><h2>Fee Summary</h2><i class="fas fa-wallet"></i></div>
			<div class="student-app-fee-values">
				<div><span>Pending</span><strong class="student-fee-pending"><?=currencyFormat($mobileFeePending)?></strong></div>
				<div><span>Paid</span><strong class="student-fee-paid"><?=currencyFormat($mobileFeePaid)?></strong></div>
			</div>
			<a class="student-app-outline-link" href="<?=base_url('userrole/invoice')?>">View details and pay fees <i class="fas fa-arrow-right"></i></a>
		</section>

		<section class="student-app-quick-actions">
			<h2>Quick actions</h2>
			<div class="student-app-action-grid">
				<a href="<?=base_url('userrole/invoice')?>"><span class="student-app-action-icon"><i class="fas fa-credit-card"></i></span><strong>Pay Fees</strong><small>View and pay fees</small></a>
				<a href="<?=base_url('userrole/report_card')?>"><span class="student-app-action-icon"><i class="fas fa-square-poll-vertical"></i></span><strong>Exam Results</strong><small>View report card</small></a>
				<a href="<?=base_url('userrole/attendance')?>"><span class="student-app-action-icon"><i class="fas fa-calendar-check"></i></span><strong>Attendance</strong><small>Overall attendance</small></a>
				<a href="<?=base_url('userrole/homework')?>"><span class="student-app-action-icon"><i class="fas fa-book-open"></i></span><strong>Homework</strong><small>Tasks and updates</small></a>
			</div>
		</section>

		<section class="student-app-card student-app-attendance">
			<div class="student-app-card-heading"><div><span class="student-app-eyebrow">THIS YEAR</span><h2>Attendance overview</h2></div><i class="fas fa-calendar-check"></i></div>
			<div class="student-app-attendance-stats">
				<div><strong><?=array_sum($get_student_attendance['total_present'])?></strong><span>Present</span></div>
				<div><strong><?=array_sum($get_student_attendance['total_absent'])?></strong><span>Absent</span></div>
				<div><strong><?=array_sum($get_student_attendance['total_late'])?></strong><span>Late</span></div>
			</div>
			<a class="student-app-outline-link" href="<?=base_url('userrole/attendance')?>">View attendance <i class="fas fa-arrow-right"></i></a>
		</section>
	</div>
	<nav class="student-app-bottom-nav" aria-label="Student shortcuts">
		<a class="is-active" href="<?=base_url('dashboard')?>"><i class="fas fa-house"></i><span>Home</span></a>
		<a href="<?=base_url('userrole/invoice')?>"><i class="fas fa-credit-card"></i><span>Pay Fees</span></a>
		<a href="<?=base_url('userrole/attendance')?>"><i class="fas fa-calendar-check"></i><span>Attendance</span></a>
		<a href="<?=base_url('userrole/report_card')?>"><i class="fas fa-square-poll-vertical"></i><span>Results</span></a>
		<a href="<?=base_url('userrole/homework')?>"><i class="fas fa-book-open"></i><span>Homework</span></a>
	</nav>
</div>

<style>
.student-mobile-dashboard{display:none}
@media (max-width:767px){
	body.student-app-mode{background:#f8f6fc}
	body.student-app-mode .header,body.student-app-mode #sidebar-left{display:none!important}
	body.student-app-mode .inner-wrapper{padding-top:0!important}
	body.student-app-mode .content-body{margin-left:0!important;padding:0 0 24px!important;border:0!important;min-height:100vh}
	.student-mobile-dashboard{display:block;width:100%;min-height:100vh;background:#f8f6fc;color:#202331;font-family:inherit}
	.student-appbar{display:flex;align-items:center;justify-content:space-between;padding:15px 20px 17px;background:#1768bd;color:#fff;box-shadow:0 3px 12px rgba(22,75,137,.18)}
	.student-appbar h1{margin:2px 0 0;color:#fff;font-size:21px;font-weight:700}
	.student-appbar>a{display:grid;place-items:center;width:42px;height:42px;border-radius:13px;color:#fff;font-size:20px}
	.student-app-eyebrow{display:block;color:#788399;font-size:10px;font-weight:800;letter-spacing:1.1px}
	.student-appbar .student-app-eyebrow{color:rgba(255,255,255,.75)}
	.student-app-content{width:100%;max-width:none;margin:0;padding:18px 16px 24px}
	.student-app-profile{display:flex;align-items:center;gap:15px;padding:19px;border-radius:19px;background:linear-gradient(120deg,#1969bd,#43a5ed);color:#fff;box-shadow:0 10px 24px rgba(31,111,192,.18)}
	.student-app-avatar{flex:0 0 64px;width:64px;height:64px;display:grid;place-items:center;overflow:hidden;border:3px solid rgba(255,255,255,.75);border-radius:50%;background:#fff;color:#1768bd;font-size:29px;font-weight:800}
	.student-app-avatar img{width:100%;height:100%;object-fit:cover}
	.student-app-profile-text{min-width:0}
	.student-app-profile h2{margin:0 0 5px;color:#fff;font-size:19px;font-weight:700;overflow-wrap:anywhere}
	.student-app-profile p{margin:3px 0;color:rgba(255,255,255,.88);font-size:12px}
	.student-app-card{margin-top:15px;padding:18px;border:1px solid rgba(33,48,75,.04);border-radius:18px;background:#fff;box-shadow:0 6px 20px rgba(36,45,69,.055)}
	.student-app-card-heading{display:flex;align-items:center;justify-content:space-between;gap:10px}
	.student-app-card-heading h2,.student-app-quick-actions h2{margin:0;color:#202331;font-size:16px;font-weight:700}
	.student-app-card-heading>i{color:#2479c8;font-size:19px}
	.student-app-fee-values{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:18px 0}
	.student-app-fee-values span{display:block;margin-bottom:4px;color:#838b9b;font-size:12px}
	.student-app-fee-values strong{font-size:19px;font-weight:800}
	.student-fee-pending{color:#c74750}.student-fee-paid{color:#31915c}
	.student-app-outline-link{display:flex;align-items:center;justify-content:space-between;padding:11px 13px;border:1px solid #dbe2eb;border-radius:12px;color:#275f9e;font-size:13px;font-weight:700;text-decoration:none}
	.student-app-attendance-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:16px 0}
	.student-app-attendance-stats>div{display:flex;flex-direction:column;gap:4px;padding:10px 8px;border-radius:12px;background:#f5f8fc;text-align:center}
	.student-app-attendance-stats strong{color:#26364b;font-size:18px}.student-app-attendance-stats span{color:#838b9b;font-size:11px}
	.student-app-quick-actions{margin-top:22px}
	.student-app-quick-actions>h2{margin:0 0 12px 2px}
	.student-app-action-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
	.student-app-action-grid>a{display:flex;min-height:126px;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:12px 7px;border:1px solid rgba(33,48,75,.04);border-radius:16px;background:#fff;box-shadow:0 6px 18px rgba(36,45,69,.05);color:#242a36;text-align:center;text-decoration:none}
	.student-app-action-icon{display:grid;place-items:center;width:42px;height:42px;margin-bottom:2px;border-radius:14px;background:#eaf3ff;color:#1768bd;font-size:19px}
	.student-app-action-grid strong{font-size:12px}.student-app-action-grid small{color:#8790a0;font-size:10px;line-height:1.3}
	.student-app-bottom-nav{display:none!important}
	.student-app-bottom-nav a{display:flex;flex-direction:column;align-items:center;gap:4px;color:#8b93a2;font-size:9px;font-weight:600;text-decoration:none}
	.student-app-bottom-nav a i{font-size:17px}.student-app-bottom-nav a.is-active{color:#1768bd}
	.dashboard-page{display:none!important}
}
</style>
<script>document.body.classList.add('student-app-mode');</script>

<div class="dashboard-page">
	<div class="row">
		<!-- annual fees summary of students graph -->
		<div class="col-md-12">
			<section class="panel">
				<div class="panel-body">
					<h4 class="chart-title mb-md"><?=translate('my_annual_fee_summary')?></h4>
					<div class="pg-fw">
						<canvas id="fees_graph" style="height:340px;"></canvas>
					</div>
				</div>
			</section>
		</div>
	</div>

	<div class="row">
		<div class="col-md-12 col-lg-12 col-sm-12">
			<div class="panel">
			<div class="panel-body">
				<div class="row widget-row-in">
					<div class="col-lg-3 col-sm-6 widget-row-d-br">
						<div class="widget-col-in row">
							<div class="col-md-6 col-sm-6 col-xs-6"> <i class="fas fa-book-reader"></i>
								<h5 class="text-muted"><?=translate('book_issued')?></h5>
							</div>
							<div class="col-md-6 col-sm-6 col-xs-6">
								<h3 class="counter text-right mt-md text-primary">
									<?=$book_issued?>
								</h3>
							</div>
							<div class="col-md-12 col-sm-12 col-xs-12">
								<div class="box-top-line line-color-primary">
									<span class="text-muted text-uppercase"><?=translate('interval_month')?></span>
								</div>
							</div>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 widget-row-d-br b-r-none">
						<div class="widget-col-in row">
							<div class="col-md-6 col-sm-6 col-xs-6"> <i class="fas fa-cloud-download-alt"></i>
								<h5 class="text-muted"><?=translate('attachments')?></h5> </div>
							<div class="col-md-6 col-sm-6 col-xs-6">
								<h3 class="counter text-right text-primary">
									<?=$get_monthly_attachments?>
								</h3>
							</div>
							<div class="col-md-12 col-sm-12 col-xs-12">
								<div class="box-top-line line-color-primary">
										<span class="text-muted text-uppercase"><?=translate('interval_month')?></span>
								</div>
							</div>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 widget-row-d-br">
						<div class="widget-col-in row">
							<div class="col-md-6 col-sm-6 col-xs-6"> <i class="far fa-money-bill-alt" ></i>
								<h5 class="text-muted"><?=translate('fees_payment')?></h5></div>
							<div class="col-md-6 col-sm-6 col-xs-6">
								<h3 class="counter text-right mt-md text-primary">
									<?=$get_monthly_payment?>
								</h3>
							</div>
							<div class="col-md-12 col-sm-12 col-xs-12">
								<div class="box-top-line line-color-primary">
									<span class="text-muted text-uppercase"><?=translate('interval_month');?></span>
								</div>
							</div>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6">
						<div class="widget-col-in row">
							<div class="col-md-6 col-sm-6 col-xs-6"> <i class="fas fa-bullhorn"></i>
								<h5 class="text-muted"><?=translate('events')?></h5>
							</div>
							<div class="col-md-6 col-sm-6 col-xs-6">
								<h3 class="counter text-right mt-md text-primary">
									<?php
										$this->db->from('event');
										$this->db->where('start_date BETWEEN DATE_SUB(CURDATE() ,INTERVAL 1 MONTH) AND CURDATE() AND branch_id = "'. get_loggedin_branch_id() .'"');
								    	echo $this->db->get()->num_rows();				
									?>
								</h3>
							</div>
							<div class="col-md-12 col-sm-12 col-xs-12">
								<div class="box-top-line line-color-primary">
										<span class="text-muted text-uppercase"><?=translate('interval_month') ?></span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			</div>
		</div>
	</div>

	<!-- annual attendance overview of students -->
	<div class="row">
		<div class="col-md-12">
			<section class="panel">
				<div class="panel-body">
					<h4 class="chart-title mb-md"><?=translate('my_annual_attendance_overview')?></h4>
					<div class="pg-fw">
						<canvas id="attendance_overview" style="height:380px;"></canvas>
					</div>
				</div>
			</section>
		</div>
	</div>

	<div class="row">
	    <!-- event calendar -->
		<div class="col-md-12">
			<section class="panel">
				<div class="panel-body">
					<div id="event_calendar"></div>
				</div>
			</section>
		</div>
	</div>
</div>

<div class="zoom-anim-dialog modal-block modal-block-primary mfp-hide" id="modal">
	<section class="panel">
		<header class="panel-heading">
			<h4 class="panel-title"><i class="fas fa-info-circle"></i> <?=translate('event_details')?></h4>
			<div class="panel-btn">
				<button id="print" class="btn btn-default btn-circle icon"><i class="fas fa-print"></i></button>
			</div>
		</header>
		<div class="panel-body">
			<div id="printResult pt-sm pb-sm">
				<div class="table-responsive">						
					<table class="table table-bordered table-condensed text-dark mb-sm tbr-top" id="ev_table">
						
					</table>
				</div>
			</div>
		</div>
		<footer class="panel-footer">
			<div class="row">
				<div class="col-md-12 text-right">
					<button class="btn btn-default modal-dismiss">
						<?=translate('close')?>
					</button>
				</div>
			</div>
		</footer>
	</section>
</div>

<script type="application/javascript">
	(function($) {
		"use strict";
		
		// event calendar
		$('#event_calendar').fullCalendar({
			header: {
			left: 'prev,next,today',
			center: 'title',
				right: 'month,agendaWeek,agendaDay,listWeek'
			},
			firstDay: 1,
			height: 720,
			droppable: false,
			editable: true,
	        events: {
	            url: "<?=base_url('event/get_events_list');?>"
	        },
			buttonText: {
				today:    'Today',
				month:    'Month',
				week:     'Week',
				day:      'Day',
				list:     'List'
			},
			eventRender: function(event, element) {
				$(element).on("click", function() {
	                view_event(event.id);
	            });
				if(event.icon){          
					element.find(".fc-title").prepend("<i class='fas fa-"+event.icon+"'></i> ");
				}
			}
		});

		// Own Annual Fee Summary JS
		var total_fees = <?php echo json_encode($fees_summary['total_fee']);?>;
		var total_paid = <?php echo json_encode($fees_summary['total_paid']);?>;
		var total_due = <?php echo json_encode($fees_summary['total_due']);?>;
		var ctx = document.getElementById('fees_graph').getContext('2d');
		var fees_graph = new Chart(ctx, {
			type: 'line',
			data: {
				labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun','Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
				datasets: [{
					label: '<?php echo translate("total");?>',
					data: total_fees,
					backgroundColor: 'rgba(216, 27, 96, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1
				},{
					label: '<?php echo translate("collected");?>',
					data: total_paid,
					backgroundColor: 'rgba(0, 136, 204, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1
				},{
					label: '<?php echo translate("remaining");?>',
					data: total_due,
					backgroundColor: 'rgba(204, 102, 102, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				circumference: Math.PI,
				tooltips: {
					mode: 'index',
					bodySpacing: 4
				},
				legend: {
					position: 'bottom',
					labels: {
					boxWidth: 12
				}
				},
				scales: {
					xAxes: [{
						scaleLabel: {
						display: false
						}
					}],
					yAxes: [{
						stacked: true,
						scaleLabel: {
							display: false,
						}
					}]
				}
			}
		});

		//annual attendance overview of students
		var total_present = <?php echo json_encode($get_student_attendance['total_present']);?>;
		var total_absent = <?php echo json_encode($get_student_attendance['total_absent']);?>;
		var total_late = <?php echo json_encode($get_student_attendance['total_late']);?>;

		var ctx = document.getElementById('attendance_overview').getContext('2d');
		var attendance_overview = new Chart(ctx, {
			type: 'bar',
			data: {
				labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun','Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
				datasets: [{
					label: '<?php echo translate("total_present");?>',
					data: total_present,
					backgroundColor: 'rgba(71, 164, 71, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1,
					fill: false,
				},{
					label: '<?php echo translate("total_absent");?>',
					data: total_absent,
					backgroundColor: 'rgba(210, 50, 45, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1,
					fill: false,
				},{
					label: '<?php echo translate("total_late");?>',
					data: total_late,
					backgroundColor: 'rgba(91, 192, 222, .6)',
					borderColor: '#F5F5F5',
					borderWidth: 1,
					fill: false,
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				circumference: Math.PI,
				tooltips: {
					mode: 'index',
					bodySpacing: 4
				},
				legend: {
					position: 'bottom',
					labels: {
					boxWidth: 12
				}
				},
				scales: {
					xAxes: [{
						scaleLabel: {
						display: false
						}
					}],
					yAxes: [{
						scaleLabel: {
							display: false,
						}
					}]
				}
			}
		});
		
		function view_event(id) {
			$.ajax({
				url: "<?=base_url('event/getDetails')?>",
				type: 'POST',
				data: {
					event_id: id
				},
				success: function (data) {
					$('#ev_table').html(data);
					mfp_modal('#modal');
				}
			});
		}
	})(jQuery);
</script>
<?php endif;?>
<?php } else { ?>
    <div class="alert alert-danger">
        <?php echo $this->saas_model->getSubscriptionsExpiredNotification(); ?>
    </div>
<?php } ?>
