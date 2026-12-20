<?php
$mobile_page_title = 'Results';
$mobile_active_page = 'results';
$mobile_left_icon = 'fa-house';
$mobile_left_label = 'Dashboard';
$mobile_right_href = base_url('dashboard');
$mobile_right_label = 'Back to dashboard';
$mobile_right_icon = 'fa-arrow-left';
// Branch 17 presentation preference only; do not alter stored grades or result calculations.
$showGrades = (int)($stu['branch_id'] ?? 0) !== 17;
$this->load->view('userrole/_mobile_navigation', array('mobile_page_title' => $mobile_page_title, 'mobile_active_page' => $mobile_active_page, 'mobile_left_icon' => $mobile_left_icon, 'mobile_left_label' => $mobile_left_label, 'mobile_right_href' => $mobile_right_href, 'mobile_right_label' => $mobile_right_label, 'mobile_right_icon' => $mobile_right_icon, 'mobile_hide_bottom_nav' => true));
?>
<section class="panel student-results-page">
    <header class="panel-heading">
        <h4 class="panel-title"><i class="fas fa-id-card"></i> <?=translate('report_card')?></h4>
    </header>
    <div class="panel-body">
		<section class="student-weighted-lookup" aria-label="Weighted examination result lookup">
			<div class="student-weighted-heading"><span><i class="fas fa-square-poll-vertical"></i></span><div><h3>Weighted Exam Results</h3><p><?=html_escape($stu['class_name'])?> · <?=html_escape($stu['section_name'])?></p></div></div>
			<?php if (empty($weighted_exams_for_student)) { ?><div class="student-weighted-empty">No weighted exams are available for your class yet.</div><?php } else { ?>
			<?=form_open('userrole/report_card', ['class'=>'student-weighted-form'])?>
				<label for="weighted-exam-select">Examination</label>
				<select id="weighted-exam-select" name="weighted_exam_id" required><option value="">Select exam</option><?php foreach ($weighted_exams_for_student as $examOption) { ?><option value="<?=$examOption['id']?>" <?=((int)$weighted_selected_exam === (int)$examOption['id'] ? 'selected' : '')?>><?=html_escape($examOption['name'])?></option><?php } ?></select>
				<label for="weighted-component-select">Result type</label>
				<select id="weighted-component-select" name="weighted_component" required><option value="">Select result type</option><?php foreach (['unit1'=>'Unit 1','unit2'=>'Unit 2','half_yearly'=>'Half-Yearly','annual'=>'Annual','final_weighted'=>'Final Weighted Result'] as $componentValue=>$componentLabel) { ?><option value="<?=$componentValue?>" <?=($weighted_selected_component === $componentValue ? 'selected' : '')?>><?=$componentLabel?></option><?php } ?></select>
				<button type="submit"><i class="fas fa-magnifying-glass"></i> View Result</button>
			<?=form_close()?>
			<?php } ?>
			<?php if (!empty($weighted_result_message)) { ?><div class="student-weighted-message"><?=html_escape($weighted_result_message)?></div><?php } ?>
			<?php if (!empty($weighted_selected_result)) { $selectedResult = $weighted_selected_result; $resultRecord = isset($selectedResult['data']) && is_array($selectedResult['data']) ? $selectedResult['data'] : []; $resultSubjects = isset($resultRecord['subjects']) && is_array($resultRecord['subjects']) ? $resultRecord['subjects'] : []; ?>
			<article class="student-weighted-result">
				<div class="student-weighted-result-head"><div><small><?=($selectedResult['kind'] === 'final' ? 'Final weighted result' : html_escape(str_replace('_',' ', $selectedResult['component'])))?></small><h4><?=html_escape($selectedResult['exam_name'])?></h4></div><?php if ($showGrades) { ?><span class="<?=strtolower($selectedResult['result_status']) === 'pass' ? 'is-pass' : 'is-fail'?>"><?=html_escape(ucfirst($selectedResult['result_status']))?></span><?php } ?></div>
				<div class="student-weighted-overall"<?=$showGrades ? '' : ' style="grid-template-columns:1fr 1fr"'?>><div><small>Overall</small><strong><?=number_format((float)$selectedResult['overall_percentage'],2)?>%</strong></div><?php if ($showGrades) { ?><div><small>Grade</small><strong><?=html_escape($selectedResult['result_label'] ?: '—')?></strong></div><?php } ?><div><small>Position</small><strong><?=!empty($selectedResult['class_position']) ? '#'.(int)$selectedResult['class_position'] : '—'?></strong></div></div>
				<div class="student-weighted-subjects"><?php foreach ($resultSubjects as $resultSubject) { $subjectCalc = isset($resultSubject['result']) ? $resultSubject['result'] : []; ?>
					<div class="student-weighted-subject"><strong><?=html_escape(isset($resultSubject['name']) ? $resultSubject['name'] : 'Subject')?></strong><?php if ($selectedResult['kind'] === 'final') { ?><span>Weighted score <b><?=isset($subjectCalc['display_score']) && $subjectCalc['display_score'] !== null ? html_escape($subjectCalc['display_score']) : '—'?></b></span><?php $details = isset($subjectCalc['details']) ? $subjectCalc['details'] : []; $parts=[]; foreach (['final_unit'=>'Unit tests','half_yearly'=>'Half-yearly','annual'=>'Annual'] as $key=>$label) if (isset($details[$key]['weighted']) && $details[$key]['weighted'] !== null) $parts[]=$label.': '.number_format((float)$details[$key]['weighted'],2); if ($parts) { ?><small><?=html_escape(implode(' · ', $parts))?></small><?php } } else { $obtained=isset($subjectCalc['obtained'])?$subjectCalc['obtained']:null; $full=isset($subjectCalc['full_marks'])?$subjectCalc['full_marks']:null; ?><span>Marks <b><?=$obtained === null ? '—' : number_format((float)$obtained,2) . ' / ' . number_format((float)$full,2)?></b></span><span>Percentage <b><?=isset($subjectCalc['percentage']) && $subjectCalc['percentage'] !== null ? number_format((float)$subjectCalc['percentage'],2).'%' : '—'?></b></span><?php } ?></div>
				<?php } ?></div>
			</article>
			<?php } ?>
		</section>
	<?php
	$this->db->select('timetable_exam.*,exam.type_id,exam.name as exam_name,exam.term_id');
	$this->db->from('timetable_exam');
	$this->db->join('exam', 'exam.id = timetable_exam.exam_id', 'inner');
	$this->db->where('timetable_exam.class_id', $stu['class_id']);
	$this->db->where('timetable_exam.section_id', $stu['section_id']);
	$this->db->where('timetable_exam.session_id', get_session_id());
	$this->db->where('exam.status', 1);
	$this->db->where('exam.publish_result', 1);
	$this->db->group_by('timetable_exam.exam_id');
	$exams = $this->db->get()->result_array();
	if (!empty($exams)) {
		if (empty($templateID)) {
			foreach ($exams as  $erow) {
				$examID = $erow['exam_id'];
				?>
	        <section class="panel panel-subl-shadow mt-md mb-md">
	            <header class="panel-heading">
	                <h4 class="panel-title"><?=$this->application_model->exam_name_by_id($examID);?></h4>
						<div class="panel-btn">
							<button type="submit" class="btn btn-default btn-circle" onclick="fn_printElem('card<?php echo $examID ?>');">
								<i class="fas fa-print"></i> <?=translate('print')?>
							</button>
						</div>
	            </header>
	            <div class="panel-body" id="card<?php echo $examID ?>">
				<style type="text/css">
					@media print {
						.mark-container {
						    background: #fff;
						    width: 1000px;
						    position: relative;
						    z-index: 2;
						    margin: 0 auto;
						    padding: 20px 30px;
						}
						table {
						    border-collapse: collapse;
						    width: 100%;
						    margin: 0 auto;
						}
					}
				</style>
				<?php
					$result = $this->exam_model->getStudentReportCard($stu['student_id'], $examID, get_session_id(), $stu['class_id'], $stu['section_id']);
					if (!empty($result['exam'])) {
					$student = $result['student'];
					$getMarksList = $result['exam'];

					$rankDetail = $this->db->where(array('exam_id ' => $examID, 'enroll_id  ' => $student['enrollID']))->get('exam_rank')->row();
					$getExam = $this->db->where(array('id' => $examID))->get('exam')->row_array();
					$getSchool = $this->db->where(array('id' => $getExam['branch_id']))->get('branch')->row_array();
					$schoolYear = get_type_name_by_id('schoolyear', get_session_id(), 'school_year');
				?>
				<div class="mark-container">
					<table class="visible-print" border="0" style="margin-top: 20px; height: 100px;">
						<tbody>
							<tr>
							<td style="width:40%;vertical-align: top;"><img style="max-width:225px;" src="<?=$this->application_model->getBranchImage($getExam['branch_id'], 'report-card-logo')?>"></td>
							<td style="width:60%;vertical-align: top;">
								<table align="right" class="table-head text-right" >
									<tbody>
										<tr><th style="font-size: 26px;" class="text-right"><?=$getSchool['school_name']?></th></tr>
										<tr><th style="font-size: 14px; padding-top: 4px;" class="text-right">Academic Session : <?=$schoolYear?></th></tr>
										<tr><td><?=$getSchool['address']?></td></tr>
										<tr><td><?=$getSchool['mobileno']?></td></tr>
										<tr><td><?=$getSchool['email']?></td></tr>
									</tbody>
								</table>
							</td>
							</tr>
						</tbody>
					</table>
					<table class="table table-bordered visible-print" style="margin-top: 20px;">
						<tbody>
							<tr>
								<th>Name</th>
								<td><?=$student['first_name'] . " " . $student['last_name']?></td>
								<th>Register No</th>
								<td><?=$student['register_no']?></td>
								<th>Roll Number</th>
								<td><?=$student['roll']?></td>
							</tr>
							<tr>
								<th>Father Name</th>
								<td><?=$student['father_name']?></td>
								<th>Admission Date</th>
								<td><?=_d($student['admission_date'])?></td>
								<th>Date of Birth</th>
								<td><?=_d($student['birthday'])?></td>
							</tr>
							<tr>
								<th>Mother Name</th>
								<td><?=$student['mother_name']?></td>
								<th>Class</th>
								<td><?=$student['class'] . " (" . $student['section'] . ")"?></td>
								<th>Gender</th>
								<td><?=ucfirst($student['gender'])?></td>
							</tr>
						</tbody>
					</table>
					<div class="table-responsive">
						<table class="table table-condensed table-bordered mt-sm student-result-marks-table" >
							<thead>
								<tr>
									<th>Subjects</th>
								<?php 
								$markDistribution = json_decode($getExam['mark_distribution'], true);
								foreach ($markDistribution as $id) {
									?>
									<th><?php echo get_type_name_by_id('exam_mark_distribution',$id)  ?></th>
								<?php } ?>
								<?php if ($getExam['type_id'] == 1) { ?>
									<th>Total</th>
								<?php } elseif($getExam['type_id'] == 2) { ?>
									<?php if ($showGrades) { ?><th>Grade</th><?php } ?>
									<th>Point</th>
								<?php } elseif ($getExam['type_id'] == 3) { ?>
									<th>Total</th>
									<?php if ($showGrades) { ?><th>Grade</th><?php } ?>
									<th>Point</th>
								<?php } ?>
								</tr>
							</thead>
							<tbody>
							<?php
							$colspan = count($markDistribution) + 1;
							if (!$showGrades && $getExam['type_id'] == 3) {
								$colspan += 1;
							}
							$total_grade_point = 0;
							$grand_obtain_marks = 0;
							$grand_full_marks = 0;
							$result_status = 1;
							foreach ($getMarksList as $row) {
							?>
								<tr>
									<td valign="middle" width="35%"><?=$row['subject_name']?></td>
								<?php 
								$total_obtain_marks = 0;
								$total_full_marks = 0;
								$fullMarkDistribution = json_decode($row['mark_distribution'], true);
								$obtainedMark = json_decode($row['get_mark'], true);
								foreach ($fullMarkDistribution as $i => $val) {
									$obtained_mark = floatval($obtainedMark[$i]);
									$fullMark = floatval($val['full_mark']);
									$passMark = floatval($val['pass_mark']);
									if ($obtained_mark < $passMark) {
										$result_status = 0;
									}

									$total_obtain_marks += $obtained_mark;
									$obtained = $row['get_abs'] == 'on' ? 'Absent' : $obtained_mark;
									$total_full_marks += $fullMark;
									?>
								<?php if ($getExam['type_id'] == 1 || $getExam['type_id'] == 3){ ?>
									<td valign="middle">
										<?php 
											if ($row['get_abs'] == 'on') {
												echo 'Absent';
											} else {
												echo $obtained_mark . '/' . $fullMark;
											}
										?>
									</td>
								<?php } if ($getExam['type_id'] == 2){ ?>
									<td valign="middle">
										<?php 
											if ($row['get_abs'] == 'on') {
												echo 'Absent';
											} elseif ($showGrades) {
												$percentage_grade = ($obtained_mark * 100) / $fullMark;
												$grade = $this->exam_model->get_grade($percentage_grade, $getExam['branch_id']);
												echo $grade['name'];
											} else {
												echo $obtained_mark . '/' . $fullMark;
											}
										?>
									</td>
								<?php } ?>
								<?php
								}
								$grand_obtain_marks += $total_obtain_marks;
								$grand_full_marks += $total_full_marks;
								?>
								<?php if($getExam['type_id'] == 1 || $getExam['type_id'] == 3) { ?>
									<td valign="middle"><?=$total_obtain_marks . "/" . $total_full_marks?></td>
								<?php } if($getExam['type_id'] == 2) { 
									$percentage_grade = ($total_obtain_marks * 100) / $total_full_marks;
									$grade = $this->exam_model->get_grade($percentage_grade, $getExam['branch_id']);
									$total_grade_point += $grade['grade_point'];
									?>
									<?php if ($showGrades) { ?><td valign="middle"><?=$grade['name']?></td><?php } ?>
									<td valign="middle"><?=number_format($grade['grade_point'], 2, '.', '')?></td>
								<?php } if ($getExam['type_id'] == 3) {
									if ($showGrades) $colspan += 2;
									$percentage_grade = ($total_obtain_marks * 100) / $total_full_marks;
									$grade = $this->exam_model->get_grade($percentage_grade, $getExam['branch_id']);
									$total_grade_point += $grade['grade_point'];
									?>
									<?php if ($showGrades) { ?><td valign="middle"><?=$grade['name']?></td><?php } ?>
									<td valign="middle"><?=number_format($grade['grade_point'], 2, '.', '')?></td>
								<?php } ?>
								</tr>
							<?php } ?>
							<?php if ($getExam['type_id'] == 1 || $getExam['type_id'] == 3) { ?>
								<tr class="text-weight-semibold">
									<td valign="top" >GRAND TOTAL :</td>
									<td valign="top" colspan="<?=$colspan?>"><?=$grand_obtain_marks . '/' . $grand_full_marks; ?>, Average : <?php $percentage = ($grand_obtain_marks * 100) / $grand_full_marks; echo number_format($percentage, 2, '.', '')?>%</td>
								</tr>
								<?php $extINTL = extension_loaded('intl');
								if ($extINTL == true) {
								?>
								<tr class="text-weight-semibold">
									<td valign="top" >GRAND TOTAL IN WORDS :</td>
									<td valign="top" colspan="<?=$colspan?>">
										<?php
										$f = new NumberFormatter("en", NumberFormatter::SPELLOUT);
										echo ucwords($f->format($grand_obtain_marks));
										?>
									</td>
								</tr>
								<?php } ?>
							<?php } if ($getExam['type_id'] == 2) { ?>
								<tr class="text-weight-semibold">
									<td valign="top" >GPA :</td>
									<td valign="top" colspan="<?=$showGrades ? $colspan+1 : $colspan?>"><?=number_format(($total_grade_point / count($getMarksList)), 2, '.', '')?></td>
								</tr>
							<?php } if ($getExam['type_id'] == 3) { ?>
								<tr class="text-weight-semibold">
									<td valign="top" >GPA :</td>
									<td valign="top" colspan="<?=$colspan?>"><?=number_format(($total_grade_point / count($getMarksList)), 2, '.', '')?></td>
								</tr>
							<?php } if ($showGrades && ($getExam['type_id'] == 1 || $getExam['type_id'] == 3)) { ?>
								<tr class="text-weight-semibold">
									<td valign="top" >RESULT :</td>
									<td valign="top" colspan="<?=$colspan?>"><?=$result_status == 0 ? 'Fail' : 'Pass'; ?></td>
								</tr>
							<?php } ?>
								<tr class="text-weight-semibold">
									<td valign="top">Position :</td>
									<td valign="top" colspan="<?=$colspan?>"> <?php echo (!empty($rankDetail->rank) ? $rankDetail->rank : translate("not_generated"));?></td>
								</tr>
							</tbody>
						</table>
			        </div>
<?php if (!empty($rankDetail->principal_comments) || !empty($rankDetail->teacher_comments)) { ?>
					<div style="width: 100%;">
						<table class="table table-condensed table-bordered">
							<tbody>
							<?php if (!empty($rankDetail->principal_comments)) { ?>
								<tr>
									<th style="width: 250px;">Principal Comments</th>
									<td><?=$rankDetail->principal_comments?></td>
								</tr>
							<?php } if (!empty($rankDetail->teacher_comments)) { ?>
								<tr>
									<th style="width: 250px;">Teacher Comments</th>
									<td><?=$rankDetail->teacher_comments?></td>
								</tr>
							<?php } ?>
							</tbody>
						</table>
					</div>
<?php } ?>
				</div>
<?php } else { ?>
					<div class="alert alert-subl mb-none text-center">
						<i class="fas fa-exclamation-triangle"></i> <?=translate('no_information_available')?>
					</div>
			    <?php } ?>
	            </div>
	        </section>
<?php } } else { ?>
		<table class="table table-bordered table-hover table-condensed table-export mt-md student-exam-list">
			<thead>
				<tr>
					<th>#</th>
					<th><?=translate('exam_name')?></th>
					<th class="action"><?=translate('action')?></th>
				</tr>
			</thead>
			<tbody>
			<?php 
			$count = 1;
			foreach($exams as $row):
				$exam_name = $row['exam_name'] . (empty($row['term_id']) ? '' : " (" . get_type_name_by_id('exam_term', $row['term_id']) . ")");
				?>
				<tr>
					<td><?php echo $count++ ?></td>
					<td><?php echo $exam_name;?></td>
					<td>
						<button type="button" class="btn btn-default btn-circle" onclick="reportcard_printFn('<?=$row['exam_id']?>', this)" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing"><i class="fas fa-print"></i> <?php echo translate('print') ?></button>
						<button type="button" class="btn btn-default btn-circle" onclick="downloadPDF('<?=$row['exam_id']?>', '<?=$exam_name ?>',this)" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing"><i class="fa-solid fa-file-pdf"></i> <?=translate('download')?> PDF</button>
					</td>
				</tr>
			<?php endforeach;  ?>
			</tbody>
		</table>
		<script type="text/javascript">
			function reportcard_printFn(exam_id, elem) {
			   	var btn = $(elem);
			    $.ajax({
			        url: "<?php echo base_url('userrole/reportCardPrint') ?>",
			        type: "POST",
			        data: { 'exam_id' : exam_id },
			        dataType: 'html',
			        beforeSend: function () {
			            btn.button('loading');
			        },
			        success: function (data) {
			        	fn_printElem(data, true);
			        },
			        error: function () {
			            btn.button('reset');
			            alert("An error occured, please try again");
			        },
			        complete: function () {
			            btn.button('reset');
			        }
			    });
			}

			function downloadPDF(exam_id, exam_name, elem) {
			   	var btn = $(elem);
			   	var fileName = "<?php echo $stu['fullname'] ?>_" + exam_name + "_Marksheet.pdf";
		        $.ajax({
		            url: "<?php echo base_url('userrole/reportCardPdf') ?>",
		            type: "POST",
		            data: { 'exam_id' : exam_id },
		            cache: false,
					xhr: function () {
		                var xhr = new XMLHttpRequest();
		                xhr.onreadystatechange = function () {
		                    if (xhr.readyState == 2) {
		                        if (xhr.status == 200) {
		                            xhr.responseType = "blob";
		                        } else {
		                            xhr.responseType = "text";
		                        }
		                    }
		                };
		                return xhr;
					},
		            beforeSend: function () {
		                btn.button('loading');
		            },
		            success: function (data, jqXHR, response) {
						const blob = new Blob([data], { type: 'application/pdf' });
						const url = window.URL.createObjectURL(blob);
						const a = document.createElement('a');
						a.href = url;
						a.download = fileName;
						document.body.appendChild(a);
						a.click();
						a.remove();
						window.URL.revokeObjectURL(url);
						btn.button('reset');
		            },
		            error: function () {
		                btn.button('reset');
		                alert("An error occured, please try again");
		            },
		            complete: function () {
		                btn.button('reset');
		            }
		        });
			}
		</script>
<?php } } elseif (empty($weighted_exams_for_student)) { ?>
		<div class="alert alert-subl mb-none text-center">
			<i class="fas fa-exclamation-triangle"></i> <?=translate('no_information_available')?>
		</div>
<?php } ?>
    </div>
</section>
<style>
.weighted-student-results{margin:4px 0 24px}.weighted-results-heading{display:flex;align-items:center;gap:12px;margin:0 0 14px}.weighted-results-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:14px;background:#eaf2ff;color:#2167ba;font-size:18px}.weighted-results-heading h3{margin:0;color:#202b3c;font-size:18px;font-weight:750}.weighted-results-heading p{margin:3px 0 0;color:#8490a0;font-size:12px}.weighted-result-card{overflow:hidden;margin:0 0 13px;border:1px solid #e8edf4;border-radius:16px;background:#fff;box-shadow:0 5px 18px rgba(34,52,80,.055)}.weighted-result-top{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:15px 16px 12px}.weighted-exam-caption{color:#8692a2;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase}.weighted-result-top h4{margin:4px 0 0;color:#263348;font-size:16px;font-weight:750}.weighted-result-status{padding:6px 10px;border-radius:20px;background:#fff0ef;color:#c33f3a;font-size:11px;font-weight:750;text-transform:capitalize}.weighted-result-status.is-pass{background:#e8f7ee;color:#21834b}.weighted-result-summary{display:grid;grid-template-columns:1.15fr 1fr .9fr;gap:8px;padding:12px 16px;background:#f7f9fc}.weighted-result-summary div{min-width:0}.weighted-result-summary span{display:block;margin-bottom:5px;color:#8792a1;font-size:10px}.weighted-result-summary strong{color:#27354a;font-size:14px;overflow-wrap:anywhere}.weighted-result-summary div:first-child strong{color:#2167ba;font-size:19px}.weighted-subject-details{padding:0 16px}.weighted-subject-details summary{display:flex;justify-content:space-between;align-items:center;padding:13px 0;color:#2867ae;font-size:12px;font-weight:700;cursor:pointer;list-style:none}.weighted-subject-details summary::-webkit-details-marker{display:none}.weighted-subject-details[open] summary i{transform:rotate(180deg)}.weighted-subject-list{padding:0 0 7px}.weighted-subject-row{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid #eef1f5;color:#526074;font-size:12px}.weighted-subject-copy{display:flex;flex-direction:column;gap:4px;min-width:0}.weighted-subject-copy small{color:#8792a1;font-size:10px;line-height:1.4}.weighted-subject-row strong{color:#29374a;white-space:nowrap}
.student-weighted-lookup{margin:3px 0 22px;padding:17px;border:1px solid #e5eaf1;border-radius:18px;background:#fff;box-shadow:0 8px 25px rgba(28,45,72,.055)}.student-weighted-heading{display:flex;align-items:center;gap:12px;margin:0 0 15px}.student-weighted-heading>span{display:grid;place-items:center;width:43px;height:43px;border-radius:14px;background:#eaf2ff;color:#2167ba;font-size:18px}.student-weighted-heading h3{margin:0;color:#202b3c;font-size:17px;font-weight:750}.student-weighted-heading p{margin:4px 0 0;color:#8692a2;font-size:12px}.student-weighted-form{display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.student-weighted-form label{align-self:end;margin:0;color:#59677a;font-size:11px;font-weight:700}.student-weighted-form select{width:100%;height:44px;padding:0 11px;border:1px solid #dfe5ed;border-radius:11px;background:#fff;color:#28364a;font-size:13px}.student-weighted-form button{grid-column:1/-1;height:45px;margin-top:3px;border:0;border-radius:12px;background:#1768bd;color:#fff;font-size:13px;font-weight:750}.student-weighted-form button i{margin-right:6px}.student-weighted-empty,.student-weighted-message{margin-top:10px;padding:12px;border-radius:11px;background:#f4f7fb;color:#5d6a7a;font-size:12px;line-height:1.5}.student-weighted-message{background:#fff6e7;color:#86561c}.student-weighted-result{overflow:hidden;margin-top:14px;border:1px solid #e8edf4;border-radius:15px;background:#fff}.student-weighted-result-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px}.student-weighted-result-head small{color:#8390a0;font-size:10px;font-weight:700;text-transform:uppercase}.student-weighted-result-head h4{margin:4px 0 0;color:#26354a;font-size:15px;font-weight:750}.student-weighted-result-head>span{padding:6px 10px;border-radius:18px;background:#fff0ef;color:#ba3733;font-size:11px;font-weight:750;text-transform:capitalize}.student-weighted-result-head>span.is-pass{background:#e8f7ee;color:#21834b}.student-weighted-overall{display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;padding:12px 14px;background:#f5f8fc}.student-weighted-overall small{display:block;margin-bottom:5px;color:#8792a1;font-size:10px}.student-weighted-overall strong{color:#28364a;font-size:13px;overflow-wrap:anywhere}.student-weighted-overall div:first-child strong{color:#2167ba;font-size:18px}.student-weighted-subjects{padding:0 14px 5px}.student-weighted-subject{display:grid;grid-template-columns:1fr auto;gap:5px 12px;padding:11px 0;border-bottom:1px solid #eef1f5;color:#334257;font-size:12px}.student-weighted-subject:last-child{border-bottom:0}.student-weighted-subject>strong{font-size:13px}.student-weighted-subject>span{grid-column:2;color:#68768a;font-size:11px;white-space:nowrap}.student-weighted-subject>small{grid-column:1/-1;color:#8893a1;font-size:10px;line-height:1.4}
@media(max-width:767px){
	.student-results-page{margin:0!important;padding:0 15px!important;border:0!important;border-radius:0;background:transparent!important;box-shadow:none!important}
	.student-results-page>.panel-heading{display:none!important}
	.student-results-page>.panel-body{padding:12px 0;background:transparent}
	.student-portal-results-mode .student-portal-mobile-header strong{color:#fff!important}
	.student-results-page .panel.panel-subl-shadow{margin:0 0 15px;border:1px solid #edf0f4;border-radius:17px;background:#fff;box-shadow:0 5px 16px rgba(36,45,69,.055)}
	.student-results-page .panel.panel-subl-shadow>.panel-heading{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:14px;border:0;border-radius:17px 17px 0 0;background:#fff}
	.student-results-page .panel.panel-subl-shadow>.panel-heading .panel-title{font-size:15px;font-weight:700}
	.student-results-page .panel.panel-subl-shadow>.panel-body{padding:10px 13px 15px}
	.student-results-page .panel-btn{position:static;float:none}
	.student-results-page .panel-btn button{padding:7px 10px;border-radius:10px;font-size:11px}
	.student-results-page .visible-print{display:none!important}
	.student-results-page .table-responsive{overflow:visible;border:0}
	.student-results-page table.student-result-marks-table,.student-results-page table.student-exam-list{display:block;width:100%;border:0}
	.student-results-page table.student-result-marks-table thead,.student-results-page table.student-exam-list thead{display:none}
	.student-results-page table.student-result-marks-table tbody,.student-results-page table.student-exam-list tbody{display:block;width:100%}
	.student-results-page table.student-result-marks-table tr,.student-results-page table.student-exam-list tr{display:block;margin:0 0 10px;padding:8px 12px;border:1px solid #edf0f4;border-radius:13px;background:#fff}
	.student-results-page table.student-result-marks-table tr:not(.text-weight-semibold){display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 12px;padding:11px 13px}
	.student-results-page table.student-result-marks-table tr:not(.text-weight-semibold) td{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:4px;min-width:0;padding:8px 0;border:0!important;color:#3d4b60;font-size:12px;text-align:left;overflow-wrap:anywhere}
	.student-results-page table.student-result-marks-table tr:not(.text-weight-semibold) td:first-child{grid-column:1/-1;margin:0 -13px 5px;padding:9px 13px;border-bottom:1px solid #edf0f4!important;color:#26364d;font-size:14px;font-weight:750}
	.student-results-page table.student-result-marks-table tr:not(.text-weight-semibold) td:before{font-size:9px;letter-spacing:.04em;text-transform:uppercase}
	.student-results-page table.student-result-marks-table tr.text-weight-semibold{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:10px 12px;background:#f3f7fd;color:#243b5c;font-weight:700}
	.student-results-page table.student-result-marks-table tr.text-weight-semibold td{display:block;padding:4px 2px;border:0!important;color:inherit;font-size:11px;text-align:left}
	.student-results-page table.student-result-marks-table tr.text-weight-semibold td:before{display:none}
	.student-results-page table.student-exam-list tr{display:grid;grid-template-columns:32px 1fr;gap:4px 10px;align-items:center}
	.student-results-page table.student-exam-list td{display:block;padding:6px 2px;border:0!important;color:#414b5b;font-size:12px;text-align:left;overflow-wrap:anywhere}
	.student-results-page table.student-exam-list td:before{display:none}
	.student-results-page table.student-result-marks-table td:last-child,.student-results-page table.student-exam-list td:last-child{border-bottom:0!important}
	.student-results-page table.student-result-marks-table td:before,.student-results-page table.student-exam-list td:before{content:attr(data-label);flex:0 0 auto;color:#8490a0;font-weight:600;text-align:left}
	.student-results-page table.student-result-marks-table tr.text-weight-semibold{background:#f6f9fd;font-weight:700}
	.student-results-page table.student-exam-list td.action{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:7px}
	.student-results-page table.student-exam-list td.action:before{margin-right:auto}
	.student-results-page table.student-exam-list td.action button{margin:0!important;padding:8px 10px;border-radius:10px;font-size:11px}
	.student-results-page .mark-container{padding:0!important}
	.student-results-page .mark-container>div[style]{width:100%!important}
	.weighted-student-results{margin:3px 0 21px}.weighted-results-heading h3{font-size:17px}.weighted-result-card{border-radius:17px}.weighted-result-top{padding:14px 14px 11px}.weighted-result-summary{padding:11px 13px;gap:5px}.weighted-result-summary div:first-child strong{font-size:18px}.weighted-result-summary strong{font-size:13px}.weighted-subject-details{padding:0 14px}
	.student-weighted-lookup{margin:10px 0 19px;padding:17px 15px;border-radius:20px}.student-weighted-form{grid-template-columns:minmax(0,1fr);gap:7px}.student-weighted-form label{margin-top:5px;font-size:12px}.student-weighted-form select{height:48px;font-size:14px}.student-weighted-form button{height:49px;margin-top:8px;border-radius:14px;font-size:14px}.student-weighted-result-head{padding:13px}.student-weighted-overall{padding:11px 12px;gap:4px}.student-weighted-overall strong{font-size:12px}
	.student-results-page>.panel-body{padding-top:0!important}
}
</style>
<script>
$(function () {
	if (!window.matchMedia('(max-width: 767px)').matches) return;
	$('.student-result-marks-table,.student-exam-list').each(function () {
		var table = $(this);
		var labels = table.find('thead th').map(function () { return $(this).text().trim(); }).get();
		table.find('tbody tr').each(function () {
			$(this).children('td').each(function (index) {
				if (!$(this).attr('colspan')) $(this).attr('data-label', labels[index] || 'Details');
				if (table.hasClass('student-exam-list') && index === labels.length - 1) $(this).addClass('action');
			});
		});
	});
});
</script>
