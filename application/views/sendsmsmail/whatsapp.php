<style>
.wa-page { --wa-border:#e3e9e7; --wa-muted:#65766e; border-radius:14px; overflow:hidden; }
.wa-page .panel-heading {background:#f1faf6;border-bottom:1px solid #dcece3;padding:24px;}
.wa-page .panel-title {font-size:21px;color:#174c38;font-weight:700;line-height:1.4;}
.wa-page .wa-intro {margin:7px 0 0;color:#587165;}
.wa-page .panel-body {padding:24px;}
.wa-page .wa-branch {max-width:440px;margin-bottom:24px;}
.wa-page .wa-step {padding:0 0 23px;margin-bottom:23px;border-bottom:1px solid var(--wa-border);}
.wa-page .wa-step-title {display:flex;align-items:center;gap:10px;font-size:16px;font-weight:600;margin:0 0 18px;}
.wa-page .wa-number {display:inline-flex;align-items:center;justify-content:center;width:29px;height:29px;border-radius:50%;background:#eaf6ef;color:#23734c;font-size:13px;flex-shrink:0;}
.wa-page label {font-weight:600;margin-bottom:8px;}
.wa-page .form-control {min-height:43px;border-radius:7px;}
.wa-page textarea.form-control {min-height:180px;line-height:1.7;}
.wa-page .form-group {margin-bottom:18px;}
.wa-page .help-block,.wa-page .text-muted {font-size:12px;line-height:1.65;color:var(--wa-muted);}
.wa-page .wa-note {background:#f5f8f6;border-radius:8px;padding:12px 14px;margin:12px 0;color:#53675b;font-size:12px;line-height:1.7;}
.wa-page .wa-actions {display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;}
.wa-page .btn {border-radius:7px;padding:10px 16px;}
.wa-page .wa-send-btn {background:#167c50;border-color:#167c50;color:#fff;font-weight:600;}
.wa-page .wa-send-btn:hover {background:#11633f;border-color:#11633f;}
.wa-page .wa-preview-card {border:1px solid var(--wa-border);border-radius:12px;overflow:hidden;margin-bottom:22px;}
.wa-page .wa-preview-head {background:#205c47;color:white;padding:17px 20px;display:flex;gap:12px;align-items:center;}
.wa-page .wa-preview-head i {font-size:27px;}
.wa-page .wa-preview-head strong {display:block;font-size:15px;}
.wa-page .wa-preview-head small {color:#d0e7da;}
.wa-page .wa-preview-content {padding:20px;background:#edf3ef;min-height:270px;}
.wa-page #wa-body {white-space:pre-wrap;overflow-wrap:anywhere;word-break:normal;background:white;color:#263d31;font-family:inherit;font-size:13px;line-height:1.8;border:0;border-radius:0 10px 10px;box-shadow:0 2px 5px #1836260c;padding:17px;margin:0;}
.wa-page #wa-body:empty {display:none;}
.wa-page #wa-preview-label {padding:13px 18px;margin:0;border-top:1px solid var(--wa-border);background:transparent;}
.wa-page .wa-empty {text-align:center;padding:35px 12px;color:#6b8073;}
.wa-page .wa-empty i {display:block;font-size:32px;margin-bottom:14px;color:#8fa99a;}
.wa-page .wa-empty strong {display:block;margin-bottom:7px;font-size:15px;}
.wa-page #wa-progress-box {border:1px solid var(--wa-border);padding:18px;border-radius:10px;margin-bottom:20px;}
.wa-page #wa-results p {padding:9px 0;margin:0;border-bottom:1px solid var(--wa-border);font-size:12px;}
.wa-page .progress {height:7px;border-radius:8px;margin:12px 0 16px;background:#e8efeb;}
.wa-page .progress-bar {background:#208658;}
.wa-page .wa-wallet {display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border:1px solid var(--wa-border);border-radius:10px;padding:15px 18px;margin-bottom:18px;}
.wa-page .wa-wallet strong {font-size:19px;display:block;}
.wa-page .wa-wallet small {color:var(--wa-muted);}
.wa-page .wa-wallet[hidden] {display:none;}
.wa-page :focus-visible {outline:2px solid #269461;outline-offset:3px;}
html.dark .wa-page {--wa-border:#414947;--wa-muted:#acbdb4;}
html.dark .wa-page .wa-note {background:#293d32;color:#d5e6dc;}
@media(max-width:767px) {.wa-page .panel-body,.wa-page .panel-heading {padding:18px;}.wa-page .wa-actions .btn {flex:1;}.wa-page .wa-preview-card {margin-top:24px;}}
</style>
<section class="panel wa-page">
    <header class="panel-heading"><h4 class="panel-title"><i class="fab fa-whatsapp"></i> WhatsApp Broadcast</h4><p class="wa-intro">Send fee reminders and school announcements using your school&#39;s Fee Payment Alerts account.</p></header>
    <div class="panel-body">
        <div id="wa-error" class="alert alert-danger" role="alert" style="display:none"></div>
        <div class="form-group wa-branch">
            <label for="wa-branch">Branch</label>
            <?php if (is_superadmin_loggedin()): ?>
            <select id="wa-branch" class="form-control"><option value="">Select branch</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>"><?= html_escape($b['name']) ?></option><?php endforeach; ?>
            </select>
            <?php else: ?>
            <input id="wa-branch" type="hidden" value="<?= (int) $branch_id ?>">
            <p><?= html_escape(get_type_name_by_id('branch', $branch_id)) ?></p>
            <?php endif; ?>
        </div>
        <div class="row">
            <div class="col-md-7">
                <form id="wa-send">
                    <div class="wa-step">
                    <h5 class="wa-step-title"><span class="wa-number">1</span> Choose your message</h5>
                    <div class="form-group"><label for="wa-template">Approved template</label><select id="wa-template" name="template_id" class="form-control" required><option value="">Select template</option></select></div>
                    <p class="text-muted wa-fees">Student name, outstanding fees and school name come from your records. Choose the due date for this reminder.</p>
                    <div id="wa-announcement" style="display:none">
                        <p class="wa-note">Marketing message &middot; &#8377;0.95 per accepted announcement. All selected students are included regardless of fee balance.</p>
                        <div class="form-group"><label for="wa-notice">Notice</label>
                            <input class="form-control" name="notice" id="wa-notice" placeholder="e.g. Parent-teacher meeting" disabled>
                        </div>
                        <div class="form-group"><label for="wa-details">Details</label>
                            <textarea class="form-control" id="wa-details" name="details" rows="4" placeholder="Enter the time, venue and instructions for parents" disabled></textarea>
                            <p class="help-block">The school name is filled automatically. Line breaks are converted to spaces.</p>
                        </div>
                    </div>
                    <div id="wa-date-group" class="form-group" style="display:none"><label for="wa-date">Payment due date</label><input type="date" id="wa-date" name="due_date" class="form-control"></div>
                    </div>
                    <div class="wa-step">
                    <h5 class="wa-step-title"><span class="wa-number">2</span> Select recipients</h5>
                    <div class="form-group"><label for="wa-class">Class</label><select id="wa-class" name="class_id" class="form-control" required><option value="">Select class</option></select><p class="help-block">Students from the current academic session.</p></div>
                    <div class="form-group"><label for="wa-mode">Students</label><select id="wa-mode" name="student_mode" class="form-control"><option value="all">All students in this class</option><option value="selected">Select particular students</option></select></div>
                    <div id="wa-students-group" class="form-group" style="display:none"><label for="wa-students">Select students</label><select id="wa-students" name="students[]" class="form-control" multiple data-plugin-selectTwo style="width:100%"></select></div>
                    <div class="form-group"><label for="wa-recipient">Send to</label><select id="wa-recipient" name="recipient" class="form-control"><option value="parent">Parent / guardian WhatsApp number</option><option value="student">Student WhatsApp number</option></select></div>
                    <p id="wa-audience" class="wa-note" role="status" aria-live="polite">Select a class to see available students.</p>
                    </div>
                    <h5 class="wa-step-title"><span class="wa-number">3</span> Review &amp; send</h5>
                    <p class="text-muted">Preview a student's message to check the details before sending.</p>
                    <div class="wa-actions">
                    <button type="button" class="btn btn-default" id="wa-preview">Preview message</button>
                    <button type="submit" class="btn wa-send-btn" id="wa-start"><i class="fab fa-whatsapp"></i> Send messages</button>
                    </div>
                    <p class="text-muted wa-fees" style="margin-top:14px">Fee reminders skip students with no pending fees. Pending amount includes fees and transport, after payments and discounts; fines are excluded.</p>
                </form>
            </div>
            <div class="col-md-5">
                <div id="wa-wallet" class="wa-wallet" hidden>
                    <div>WhatsApp wallet<strong id="wa-balance"></strong></div>
                    <div><b id="wa-capacity"></b><br><small id="wa-price"></small></div>
                </div>
                <p id="wa-config" class="wa-note" role="status" style="display:none"></p>
                <div class="wa-preview-card">
                    <div class="wa-preview-head"><i class="fab fa-whatsapp"></i><div><strong>Message preview</strong><small>Personalised for each student</small></div></div>
                    <div class="wa-preview-content"><div id="wa-empty-preview" class="wa-empty"><i class="far fa-comment-dots"></i><strong>Your message appears here</strong><span>Start by choosing an approved template.</span></div><pre id="wa-body"></pre></div>
                    <p id="wa-preview-label" class="text-muted">Student details will be filled automatically.</p>
                </div>
                <div id="wa-progress-box" style="display:none">
                    <strong>Sending progress</strong>
                    <div class="progress"><div id="wa-progress-bar" class="progress-bar" role="progressbar" aria-label="Messages processed" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width:0%"></div></div>
                    <p id="wa-progress" role="status" aria-live="polite"></p>
                    <button id="wa-resume" class="btn btn-default" type="button" style="display:none">Resume sending</button>
                    <button id="wa-cancel" class="btn btn-default" type="button" style="display:none">Cancel remaining messages</button>
                    <p class="text-muted">Keep this page open while sending. Provider acceptance is not delivery confirmation.</p>
                    <div id="wa-results" style="max-height:220px;overflow:auto" aria-live="polite"></div>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
$(function () {
    'use strict';
    var endpoint = <?= json_encode(base_url('sendsmsmail/whatsapp_action')) ?>;
    var csrfName = <?= json_encode($this->security->get_csrf_token_name()) ?>;
    var csrfHash = <?= json_encode($this->security->get_csrf_hash()) ?>;
    var wallet = null, configured = false;
    function updateWallet(w) {
        var current = selectedTemplate();
        wallet = w;
        if (w) w.price = current ? current.price : templates[0].price;
        $('#wa-wallet').prop('hidden', !w);
        if (!w) return;
        $('#wa-balance').text('INR ' + (w.balance / 100).toFixed(2));
        $('#wa-price').text('INR ' + (w.price / 100).toFixed(2) + ' per accepted message');
        $('#wa-capacity').text(Math.floor(w.balance / w.price) + ' messages available');
    }
    var templates = [], job = null, running = false, generation = 0;
    var studentsLoading = false;
    function audience() {
        var total = $('#wa-students option').length;
        var count = $('#wa-mode').val() === 'selected' ? ($('#wa-students').val() || []).length : total;
        var recipient = $('#wa-recipient').val() === 'parent' ? 'parent / guardian' : 'student';
        $('#wa-audience').text(studentsLoading ? 'Loading students...' : !$('#wa-class').val() ? 'Select a class to see available students.' : !total ? 'No active students found in this class.' : count + ' student' + (count === 1 ? '' : 's') + ' selected · Sending to ' + recipient + ' numbers.');
        if (running) return;
        var incomplete = studentsLoading || !count || !selectedTemplate() || !$('#wa-date').val();
        if ($('#wa-template').val() === 'school_announcement') {
            incomplete = incomplete || !$('#wa-notice').val().trim() || !$('#wa-details').val().trim();
        }
        $('#wa-preview').prop('disabled', incomplete);
        $('#wa-start').prop('disabled', incomplete || !configured || !wallet || wallet.balance < wallet.price || !!(job && job.next < job.total));
        if (wallet && configured && count > Math.floor(wallet.balance / wallet.price)) {
            $('#wa-audience').append(' Sending pauses when the wallet runs out. Top up to resume.');
        }
    }
    function resetPreview() {
        var t = selectedTemplate();
        var date = $('#wa-date').val();
        var marketing = t && t.id === 'school_announcement';
        var fields = marketing ? [$('#wa-notice').val().trim().replace(/\s+/g, ' ') || '[Notice]',
            $('#wa-details').val().trim().replace(/\s+/g, ' ') || '[Details]'] : ['[Student name]', '[Pending fees]'];
        fields.push(date ? date.split('-').reverse().join('-') : '[Date]', '[School name]');
        $('#wa-body').text(t ? t.header + '\n\n' + t.body.replace(/\{\{([1-4])\}\}/g, function(_, n) { return fields[n-1]; }) : '');
        $('#wa-empty-preview').toggle(!t);
        $('#wa-preview-label').text(marketing ? 'Preview to check the school name before sending.' : 'Preview to see actual student details.');
    }
    function error(message) { $('#wa-error').text(message).toggle(!!message); }
    function request(action, data) {
        data = data || [];
        data.push({name:'action', value:action}, {name:'branch_id', value:$('#wa-branch').val()}, {name:csrfName, value:csrfHash});
        return $.ajax({url:endpoint, type:'POST', data:data, dataType:'json'});
    }
    function failed(xhr) { error(xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'Request failed. Check your connection and reload if your login expired.'); }
    function options(select, rows, prompt) {
        select.empty().append($('<option>').val('').text(prompt));
        rows.forEach(function(r) { select.append($('<option>').val(r.id).text(r.name)); });
    }
    function load() {
        generation++;
        var version = generation;
        $('#wa-template').prop('disabled', false);
        templates = []; job = null; configured = false; updateWallet(null);
        error(''); $('#wa-config').hide(); $('#wa-results').empty(); $('#wa-date, #wa-notice, #wa-details').val('');
        options($('#wa-template'), [], 'Select template'); options($('#wa-class'), [], 'Select class');
        $('#wa-students').empty().trigger('change'); $('#wa-progress-box').hide();
        studentsLoading = false; $('#wa-template').trigger('change'); audience();
        if (!$('#wa-branch').val()) return;
        request('load').done(function(r) {
            if (version !== generation) return;
            templates = r.templates;
            configured = r.configured;
            updateWallet(r.wallet);
            $('#wa-config').toggle(!configured).text('Enable WhatsApp and save the API key in Fee Payment Alerts to send.');
            options($('#wa-template'), templates.map(function(t) {
                return {id:t.id, name:t.header + ' - INR ' + (t.price / 100).toFixed(2)};
            }), 'Select template');
            options($('#wa-class'), r.classes, 'Select class');
            job = r.job;
            $('#wa-template').val(job && job.next < job.total ? job.template_id : templates[0].id).trigger('change');
            if (job) progress(job);
            audience();
        }).fail(failed);
    }
    function selectedTemplate() { return templates.filter(function(t) {return String(t.id) === $('#wa-template').val();})[0]; }
    $('#wa-template').on('change', function() {
        var t = selectedTemplate(), needsDate = !!t, marketing = t && t.id === 'school_announcement';
        $('#wa-announcement').toggle(!!marketing);
        $('#wa-notice, #wa-details').prop('disabled', !marketing).prop('required', !!marketing);
        $('.wa-page .wa-fees').toggle(!!t && !marketing);
        $('label[for="wa-date"]').text(marketing ? 'Announcement date' : 'Payment due date');
        $('#wa-date').val('');
        updateWallet(wallet);
        $('#wa-date-group').toggle(!!needsDate); $('#wa-date').prop('required', !!needsDate);
        resetPreview(); audience();
    });
    $('#wa-class').on('change', function() {
        var classId = $(this).val(), version = generation;
        studentsLoading = !!classId;
        $('#wa-students').empty().trigger('change');
        resetPreview(); audience();
        if (!classId) return;
        request('students', [{name:'class_id', value:classId}]).done(function(r) {
            if (version !== generation || $('#wa-class').val() !== classId) return;
            r.students.forEach(function(s) { $('#wa-students').append($('<option>').val(s.id).text(s.student_name + ' — ' + s.register_no + ' / ' + (s.section_name || ''))); });
            studentsLoading = false;
            $('#wa-students').trigger('change');
        }).fail(function(xhr) {if (version !== generation || $('#wa-class').val() !== classId) return; studentsLoading = false; audience(); failed(xhr);});
    });
    $('#wa-mode').on('change', function() { var selected = $(this).val() === 'selected'; $('#wa-students-group').toggle(selected); $('#wa-students').prop('required', selected); });
    $('#wa-mode, #wa-students, #wa-recipient, #wa-date').on('change', function() { resetPreview(); audience(); });
    $('#wa-notice, #wa-details').on('input', function() {resetPreview(); audience();});
    $('#wa-preview').on('click', function() {
        error(''); if (!document.getElementById('wa-send').reportValidity()) return;
        request('preview', $('#wa-send').serializeArray()).done(function(r) { $('#wa-body').text(r.body); $('#wa-preview-label').text(r.student + (r.pending === null || r.pending > 0 ? ' - Preview only. No wallet charge.' : ' - No pending fees. This student will be skipped.')); }).fail(failed);
    });
    function progress(r) {
        job = r; updateWallet(r.wallet); $('#wa-progress-box').show();
        var percent = r.total ? Math.round(r.next / r.total * 100) : 0;
        $('#wa-progress-bar').css('width', percent + '%').attr('aria-valuenow', percent);
        $('#wa-progress').text(r.next + ' / ' + r.total + ' processed · ' + r.accepted + ' accepted · ' + r.failed + ' failed/unconfirmed · ' + r.skipped + ' skipped');
        $('#wa-template').prop('disabled', running || r.next < r.total);
        $('#wa-resume').toggle(!running && r.next < r.total);
        $('#wa-cancel').toggle(!running && r.next < r.total);
    }
    function lock(value) {
        running = value;
        $('#wa-send :input, #wa-branch').prop('disabled', value);
        $('#wa-start').html(value ? '<i class="fas fa-spinner fa-spin"></i> Sending...' : '<i class="fab fa-whatsapp"></i> Send messages');
        $('#wa-resume, #wa-cancel').hide();
        if (!value) {
            $('#wa-notice, #wa-details').prop('disabled', $('#wa-template').val() !== 'school_announcement');
            audience();
        }
    }
    function step() {
        if (!job || job.next >= job.total) { lock(false); if (job) progress(job); return; }
        request('step', [{name:'token',value:job.token},{name:'next',value:job.next}]).done(function(r) {
            if (r.next > job.next && r.last) $('#wa-results').prepend($('<p>').text(r.last));
            progress(r); step();
        }).fail(function(xhr) { lock(false); progress(job); failed(xhr); });
    }
    $('#wa-send').on('submit', function(e) {
        e.preventDefault(); if (running) return; error('');
        if ($('#wa-start').prop('disabled')) return;
        var count = $('#wa-mode').val() === 'selected' ? ($('#wa-students').val() || []).length : $('#wa-students option').length;
        if (!window.confirm('Send ' + selectedTemplate().header + ' for up to ' + count + ' students? Maximum charge with your current balance is INR ' +
            (Math.min(count, Math.floor(wallet.balance / wallet.price)) * wallet.price / 100).toFixed(2) + '.')) return;
        var data = $(this).serializeArray(); lock(true);
        request('start', data).done(function(r) { $('#wa-results').empty(); progress(r); step(); }).fail(function(xhr) {lock(false); failed(xhr); if (job) progress(job);});
    });
    $('#wa-resume').on('click', function() { error(''); lock(true); step(); });
    $('#wa-cancel').on('click', function() {
        if (!job || running) return;
        request('cancel', [{name:'token',value:job.token}]).done(function() {
            job = null; $('#wa-template').prop('disabled', false); audience(); $('#wa-resume, #wa-cancel').hide(); $('#wa-progress').append(' — Remaining messages cancelled.');
        }).fail(failed);
    });
    $('#wa-branch').on('change', load);
    load();
});
</script>
