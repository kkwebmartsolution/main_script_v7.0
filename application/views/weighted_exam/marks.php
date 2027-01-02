<style>
#marks-page {max-width:1100px;margin:auto;color:#203149}
#marks-page .panel-body .row {display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px 10px;margin:0}
#marks-page .row:before,#marks-page .row:after {display:none}
#marks-page .row > div {width:auto;padding:0;margin:0;min-width:0}
#marks-page .row label {position:absolute;top:-10px;left:9px;padding:0 5px;background:white;font-size:12px;color:#455875;z-index:2;pointer-events:none}
#marks-page .select2-container {width:100%!important}
#marks-page .row select.form-control:not(.select2-hidden-accessible),#marks-page .select2-selection--single {height:46px;border:1px solid #8996aa;border-radius:8px;font-size:16px;background:white}
#marks-page .select2-selection__rendered {line-height:44px;padding-left:12px}
#marks-page .select2-selection__arrow {height:44px}
#marks-page .panel-body {padding:22px 12px 14px;background:white}
#marks-page .panel-footer {padding:6px 12px 10px;background:white;border:0}
#marks-page .panel-footer button,#marks-page .marks-bar {background:#1766b5;color:white;border:0;border-radius:9px}
#marks-page .panel-footer button {min-height:40px;min-width:112px}
#marks-page .marks-bar {display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;position:sticky;top:110px;z-index:4}
#marks-page .marks-bar strong {font-size:17px;overflow-wrap:anywhere}
#marks-page .marks-bar button {background:white;color:#165da6;font-weight:600;height:42px;border-radius:7px}
#marks-page .entry {display:grid;grid-template-columns:40px 1fr 150px 120px;align-items:center;gap:16px;margin:10px 0;padding:12px 16px;border:1px solid #e3e6ef;background:#faf9fe;border-radius:13px;box-shadow:0 2px 4px #24364a12;scroll-margin-top:190px}
#marks-page .entry:focus-within {border-color:#2875c9;background:#f3f8ff}
#marks-page .serial {display:grid;place-items:center;aspect-ratio:1;background:#e1ebfc;color:#175ca6;border-radius:50%;font-weight:bold}
#marks-page .identity {min-width:0;overflow-wrap:anywhere;line-height:1.35}
#marks-page .identity label {display:block;font-size:16px;font-weight:600;margin:0;color:#202c40;cursor:pointer}
#marks-page .identity small {color:#58687f;font-size:12px}
#marks-page .attendance {display:flex;border:1px solid #b6becc;border-radius:9px;background:white;color:#424e60}
#marks-page .attendance:focus-within {outline:2px solid #2875c9}
#marks-page .attendance.active-status {background:#ffebeb;color:#a22929;border-color:#d68f8f}
#marks-page .attendance button {background:transparent;color:inherit;border:0;padding:0;flex:1;font-weight:600;line-height:1.1;min-height:44px}
#marks-page .choices {position:relative;width:30px;display:grid;place-items:center;border-left:1px solid #d4d8df}
#marks-page .choices select {position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:16px}
#marks-page .mark-input {height:48px;border:1px solid #8795aa;border-radius:9px;font-size:20px;font-weight:600;text-align:center;padding:2px;appearance:textfield;-moz-appearance:textfield}
#marks-page .mark-input::-webkit-inner-spin-button {appearance:none}
#marks-page .mark-input:focus {outline:2px solid #2875c9}
#marks-page .mark-input:invalid {background:#fff0ef;border-color:#bf3535}
@media(max-width:991px){
 #marks-page .panel-body .row {grid-template-columns:repeat(2,minmax(0,1fr))}
 #marks-page .row > div:first-child:nth-last-child(7) {grid-column:1/-1}
 #marks-page .entry {grid-template-columns:30px minmax(0,1fr) 95px 21%;padding:10px 7px;gap:6px}
 #marks-page .attendance button {font-size:13px}
 #marks-page .identity label {font-size:14px}
 #marks-page .marks-bar {top:0}
 #marks-page .marks-bar strong {font-size:15px}
}
@media(max-width:359px){
 #marks-page .serial {display:none}
 #marks-page .entry {grid-template-columns:minmax(0,1fr) 92px 22%}
}
@media(max-width:767px){
 html.fixed body.marks-mobile,body.marks-mobile .body,body.marks-mobile .inner-wrapper,
 html.fixed body.marks-mobile .content-body {padding:0!important;margin:0!important;min-height:0!important}
 body.marks-mobile .whatsapp-popup,body.marks-mobile .header .header-right,
 body.marks-mobile .header .header-left,body.marks-mobile .header .logo,
 body.marks-mobile .header:after,body.marks-mobile .header:before {display:none!important}
 html.fixed body.marks-mobile .header,body.marks-mobile .header .logo-env {
    position:relative!important;top:auto!important;width:100%!important;height:54px!important;
    min-height:0!important;background:#1766b5!important;padding:0!important;margin:0!important;
    border:0!important;box-shadow:none!important;float:none!important
 }
 body.marks-mobile .logo-env:before {content:"Marks Entry";display:block;color:white;font-size:19px;font-weight:600;line-height:54px;padding-left:16px}
 body.marks-mobile .header .toggle-sidebar-left {position:absolute!important;right:9px!important;top:9px!important;transform:none!important}
 #marks-page {padding:12px 10px 30px}
 #marks-page .panel {margin:0 0 10px!important;border:0!important;box-shadow:none!important;background:transparent!important;overflow:visible}
 #marks-page .panel-heading {display:none}
 #marks-page .panel-body,#marks-page .panel-footer {background:transparent!important;padding:10px 0 0!important;border:0!important}
 #marks-page .panel-body .row {gap:18px 10px}
 #marks-page .row > div {margin:0!important;position:relative}
 #marks-page .row label {font-size:12px!important;line-height:18px!important;left:7px;top:-9px;border-radius:5px}
 #marks-page .row select.form-control:not(.select2-hidden-accessible) {
    padding:6px 5px 2px 9px!important;font-size:16px!important;height:48px!important;
    font-weight:500;color:#202c40!important;border:1px solid #96a5bb!important;
    border-radius:9px!important;text-overflow:ellipsis
 }
 #marks-page .panel-footer button {width:100%;height:44px;background:#1766b5!important;color:white!important;border:0!important;font-size:15px}
 #marks-page .marks-bar {top:0;z-index:6}
 #marks-page .edit-filters {display:block;width:100%;text-align:left;border:0;background:transparent;color:#165da6;font-weight:600;padding:8px 4px 14px}
 #marks-page .edit-filters[aria-expanded="false"] + form {display:none}
 #marks-page .entry {margin:8px 0}
}
@media(min-width:768px){#marks-page .edit-filters {display:none}}
</style>
<script>document.body.classList.add('marks-mobile');</script>
<div id="marks-page">
<?php if($students):?>
<button type="button" class="edit-filters" aria-expanded="false"><i class="fas fa-sliders-h"></i> Change exam or class</button>
<?php endif?>
<?php $filter_action=base_url('weighted_exam/marks');$show_session=true;$show_subject=true;$show_component=true;$examId=$examId;$classId=$classId;$sectionId=$sectionId;$examSubjectId=$examSubjectId;$this->load->view('weighted_exam/_filters',get_defined_vars());?>
<div id="subject-load-message" class="alert" style="display:none"></div>
<script>
if(window.matchMedia('(max-width:767px)').matches){
 $('#marks-page select').removeAttr('data-plugin-selectTwo').each(function(){
    $(this).siblings('label').attr('for',this.id || (this.id='marks-branch'));
    if(!this.options[0].value) this.options[0].text='Select';
 });
 $('#marks-page .panel-footer button').text('Load students');
}
$('#marks-page .edit-filters').on('click',function(){
 this.setAttribute('aria-expanded',String(this.getAttribute('aria-expanded')!=='true'));
});
$(function(){
 var $session=$('select[name="session_id"]'),$exam=$('select[name="exam_id"]'),$class=$('select[name="class_id"]'),$section=$('select[name="section_id"]'),$subject=$('select[name="exam_subject_id"]'),$component=$('select[name="component"]'),subjectData={};
 function message(text,error){$('#subject-load-message').removeClass('alert-info alert-danger alert-warning').addClass(error?'alert-danger':'alert-warning').text(text).toggle(!!text);}
 function resetSubject(){subjectData={};$subject.html('<option value="">Select</option>').trigger('change.select2');$component.html('<option value="">Select</option>');}
 function filterExams(){var session=$session.val();$exam.find('option').each(function(){if(!this.value)return;$(this).prop('disabled',session&&$(this).data('session').toString()!==session.toString());});if($exam.find('option:selected').prop('disabled'))$exam.val('').trigger('change.select2');resetSubject();}
 function components(id,selected){$component.html('<option value="">Select</option>');var item=subjectData[id];if(!item)return;$.each(item.components,function(_,c){$component.append($('<option>',{value:c.id,text:c.label+' ('+c.full_marks+')',selected:c.id===selected}));});}
 function loadSubjects(selectedSubject,selectedComponent){resetSubject();message('Loading configured subjects...',false);if(!$exam.val()||!$class.val()||!$section.val()){message('Select examination, class and section to load subjects.',false);return;}$.ajax({url:base_url+'weighted_exam/subjects_json',data:{branch_id:$('select[name="branch_id"]').val()||'','exam_id':$exam.val(),class_id:$class.val(),section_id:$section.val()},dataType:'json'}).done(function(response){if(response.status!=='success')throw new Error(response.message||'Subject loading failed.');$.each(response.subjects,function(_,s){subjectData[s.id]=s;$subject.append($('<option>',{value:s.id,text:s.name,selected:String(s.id)===String(selectedSubject)}));});$subject.trigger('change.select2');if(selectedSubject)components(String(selectedSubject),selectedComponent);message(response.message||'',false);}).fail(function(xhr){var text='Unable to load subjects. Please verify exam subject configuration and permissions.';if(xhr.responseJSON&&xhr.responseJSON.message)text=xhr.responseJSON.message;message(text,true);});}
 $session.on('change',filterExams);$exam.add($section).on('change',function(){loadSubjects('','');});$class.on('change',function(){resetSubject();$section.html('<option value="">Loading sections...</option>').trigger('change.select2');if(!this.value)return;$.ajax({url:base_url+'ajax/getSectionByClass',type:'POST',data:{class_id:this.value,all:0,multi:0}}).done(function(html){$section.html(html).val('').trigger('change.select2');message('Select a section to load configured subjects.',false);}).fail(function(){message('Unable to load sections for the selected class.',true);});});$subject.on('change',function(){components($(this).val(),'');});
 if($session.length)filterExams();loadSubjects('<?=html_escape($examSubjectId)?>','<?=html_escape($component)?>');
});
</script>
<?php if($students): $chosen=null;foreach($subjects as $s)if($s['id']==$examSubjectId)$chosen=$s;$cfg=$chosen&&isset($chosen['components'][$component])?$chosen['components'][$component]:null;?>
<?=form_open('weighted_exam/marks')?><?php foreach(['branch_id'=>$branch_id,'session_id'=>$sessionId,'exam_id'=>$examId,'class_id'=>$classId,'section_id'=>$sectionId,'exam_subject_id'=>$examSubjectId,'component'=>$component] as $k=>$v):?><input type="hidden" name="<?=$k?>" value="<?=$v?>"><?php endforeach?>
<?php $maximum = floatval($cfg ? $cfg['full_marks'] : 0); $serial = 0; ?>
<header class="marks-bar">
 <strong>Marks &mdash; <?=html_escape($chosen['subject_name'])?> &middot; <?=html_escape(ucwords(str_replace('_',' ',$component)))?> (/<?=$maximum?>)</strong>
 <button name="save_marks" value="1" class="btn"><i class="fas fa-save"></i> Save</button>
</header>
<?php foreach($students as $i=>$s):
 $m = isset($marks[$s['enroll_id']]) ? $marks[$s['enroll_id']] : null;
 $student = html_escape($s['student_name']);
?>
<div class="entry">
 <span class="serial"><?=++$serial?></span>
 <div class="identity">
  <label for="score-<?=$i?>"><?=$student?></label>
  <small>Roll <?=$s['roll'] === null ? '-' : html_escape($s['roll'])?> &middot; Reg. <?=html_escape($s['register_no'])?></small>
 </div>
 <div class="attendance">
  <button type="button" class="toggle-absence" aria-pressed="false">Absent</button>
  <span class="choices"><i class="fas fa-caret-down"></i>
   <select id="status-<?=$i?>" aria-label="Status for <?=$student?>" class="mark-status" name="marks[<?=$s['enroll_id']?>][status]">
    <?php foreach(['present'=>'Present','absent'=>'Absent','exempt'=>'Exempt','not_entered'=>'Not Entered'] as $k=>$v):?>
     <option value="<?=$k?>" <?=($m?$m['status']:'present')===$k?'selected':''?>><?=$v?></option>
    <?php endforeach?>
   </select>
  </span>
 </div>
 <input id="score-<?=$i?>" aria-label="Marks for <?=$student?> out of <?=$maximum?>" placeholder="/<?=$maximum?>" inputmode="decimal" enterkeyhint="next" type="number" class="form-control mark-input" step="0.01" min="0" max="<?=$maximum?>" name="marks[<?=$s['enroll_id']?>][obtained_marks]" value="<?=$m && $m['obtained_marks']!==null ? floatval($m['obtained_marks']) : ''?>" autocomplete="off">
</div>
<?php endforeach?>
<?=form_close()?>
<script>
$(function(){
 var $scores = $('#marks-page .mark-input');
 function sync(status){
    var $row = $(status).closest('.entry');
    var inactive = status.value !== 'present';
    var input = $row.find('.mark-input')[0];
    if(inactive && !input.disabled){
        input.dataset.previous = input.value;
        input.value = '';
    } else if(!inactive && input.disabled){
        input.value = input.dataset.previous || '';
    }
    input.disabled = inactive;
    $row.find('.attendance').toggleClass('active-status',inactive);
    $row.find('.toggle-absence').attr('aria-pressed',String(inactive))
        .text(inactive ? status.options[status.selectedIndex].text : 'Absent');
 }
 $('#marks-page .toggle-absence').on('click',function(){
    var $status = $(this).siblings('.choices').find('select');
    $status.val($status.val() === 'present' ? 'absent' : 'present').trigger('change');
 });
 $('#marks-page .mark-status').each(function(){ sync(this); })
    .on('change', function(){ sync(this); });
 $scores.on('keydown', function(e){
    if(e.key !== 'Enter') return;
    e.preventDefault();
    if(!this.reportValidity()) return;
    var enabled = $scores.filter(':enabled');
    var next = enabled[enabled.index(this) + 1];
    if(!next) return this.blur();
    next.focus();
    next.select();
    if(window.matchMedia('(max-width: 767px)').matches){
        next.closest('.entry').scrollIntoView({block:'center'});
    }
 });
});
</script>
<?php elseif($examId&&$examSubjectId):?><div class="alert alert-warning">No active enrolled students were found, or this component is not configured.</div><?php endif?>
</div>

