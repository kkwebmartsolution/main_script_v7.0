<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="row">
    <div class="col-md-3"><?php include 'sidebar.php'; ?></div>
    <div class="col-md-9">
        <section class="panel">
            <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-robot"></i> WhatsApp AI Settings</h4></header>
            <div class="panel-body">
            <?php if (!$school) { ?>
                <form method="get" action="<?=base_url('school_settings/whatsapp_ai')?>">
                    <label for="ai-branch">Select school</label>
                    <select class="form-control" id="ai-branch" name="branch_id" required>
                        <?php foreach ($branches as $item) { ?>
                            <option value="<?=(int)$item['id']?>"><?=html_escape($item['name'])?></option>
                        <?php } ?>
                    </select><br><button class="btn btn-primary">Open settings</button>
                </form>
            <?php } else { ?>
                <div class="alert alert-<?=$wallet_balance<25?'warning':'info'?>">
                    <a class="pull-right" href="<?=base_url('school_settings/wallet?branch_id='.(int)$branch_id)?>">Open wallet</a>
                    <strong>Wallet &#8377;<?=number_format($wallet_balance/100,2)?></strong>
                    <?php if (Whatsapp_wallet_model::BILLING_ENABLED) { ?>
                        <br>&#8377;0.25 per outgoing AI assistant message. Meta and AI provider charges are separate.
                        <?php if ($wallet_balance<Whatsapp_wallet_model::PRICE) { ?><br><strong>Replies are paused. Top up your wallet to resume.</strong><?php } ?>
                    <?php } else { ?>
                        <br>Wallet billing and top-ups await explicit activation approval. Existing AI opt-ins continue without wallet charges.
                    <?php } ?>
                </div>
                <p><strong><?=html_escape($school['name'])?></strong> &middot; These credentials apply only to the AI assistant.</p>
                <p class="text-muted">Leave a key blank to keep the saved value. Tests use the entered key first and do not save changes.</p>
                <?=form_open('school_settings/whatsapp_ai?branch_id='.(int)$branch_id, ['id'=>'ai-settings','autocomplete'=>'off'])?>
                <div class="row">
                <?php foreach (['wa'=>'WhatsApp','ai'=>'OpenAI'] as $type=>$label) { ?>
                    <div class="col-sm-6">
                        <h4><?=$label?></h4>
                        <div class="form-group">
                        <?php if ($type === 'wa') { ?>
                            <label for="ai-url">WhatsApp API URL</label>
                            <input class="form-control" id="ai-url" readonly value="<?=html_escape($ai['url'])?>">
                        <?php } else { ?>
                            <label for="ai-model">OpenAI model</label>
                            <select class="form-control" id="ai-model" name="model">
                            <?php foreach ($models as $model) { ?>
                                <option <?=$ai['model']===$model?'selected':''?>><?=html_escape($model)?></option>
                            <?php } ?>
                            </select>
                        <?php } ?>
                        </div>
                        <div class="form-group">
                            <label for="<?=$type?>-key"><?=$label?> API key</label>
                            <input type="password" id="<?=$type?>-key" name="<?=$type?>_key" class="form-control" autocomplete="new-password" maxlength="1024" placeholder="<?=$ai[$type]?'Saved · enter to replace':'Enter API key'?>">
                        </div>
                        <button type="button" class="btn btn-default" data-test="<?=$type?>"><i class="fas fa-plug"></i> Test <?=$label?></button>
                    </div>
                <?php } ?>
                </div>
                <hr>
                <label><input type="checkbox" name="auto_reply" value="1" <?=$ai['auto_reply']?'checked':''?>> AI auto reply</label>
                <span class="label label-default">Fees &amp; exam results</span>
                <p><i class="fas fa-lock"></i> Registered numbers only &middot; Always required</p>
                <div class="alert alert-info">Send <strong>Fees</strong> for current session payments and pending amounts by fee type. English is the default. Hindi, Hinglish and Bengali questions get matching replies. The WACRM webhook must confirm the sender. Keep the Supervisor worker running.</div>
                <p>Send <strong>Exam</strong> and reply with the option number within 10 minutes. A single examination is selected automatically. Published results follow the same fee requirements as the student portal for the selected exam, class and section.</p>
                <label for="ai-hook">Webhook URL</label>
                <div class="input-group">
                    <input class="form-control" id="ai-hook" readonly value="<?=html_escape($hook['url'])?>">
                    <span class="input-group-btn"><button class="btn btn-default" type="button" id="ai-copy">Copy URL</button></span>
                </div>
                <p class="help-block"><?=$hook['linked']?'Registration saved locally. Check remote status.':'No local registration.'?> Actions use saved credentials.</p>
                <?php if ($hook['live']) { ?>
                    <button type="button" class="btn btn-default" data-test="<?=$hook['linked']?'disconnect':'register'?>"><?=$hook['linked']?'Disconnect webhook':'Register webhook'?></button>
                <?php } else { ?>
                    <p>Register or disconnect on schools.kkwebmart.in after deployment.</p>
                <?php } ?>
                <button type="button" class="btn btn-default" data-test="status">Check webhook status</button>
                <p id="ai-status" role="status" aria-live="polite"></p>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save settings</button>
                <?=form_close()?>
                <hr><h4>Incoming messages <small>Last 20 · refresh to update</small></h4>
                <div class="table-responsive"><table class="table table-striped">
                    <thead><tr><th>Time (Asia/Kolkata · IST)</th><th>Verified number</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$hook['logs']) { ?><tr><td colspan="3">No incoming messages logged.</td></tr><?php } ?>
                    <?php foreach ($hook['logs'] as $entry) { ?>
                        <tr><td><?=html_escape($entry['created_at'])?></td><td><?=$entry['phone_tail']?'•••• '.html_escape($entry['phone_tail']):'—'?></td><td><?=html_escape($entry['status'])?></td></tr>
                    <?php } ?>
                    </tbody>
                </table></div>
                <script>
                (function(){
                    const form = document.getElementById('ai-settings');
                    const status = document.getElementById('ai-status');
                    function report(message, ok){
                        status.className = ok ? 'text-success' : 'text-danger';
                        status.textContent = message;
                    }
                    document.getElementById('ai-copy').onclick = async function(){
                        const field = document.getElementById('ai-hook');
                        try { await navigator.clipboard.writeText(field.value); report('URL copied.',true); }
                        catch(e){ field.select(); report('Press Ctrl+C to copy the selected URL.',true); }
                    };
                    async function submitAction(action){
                        if(['register','disconnect'].includes(action) && !confirm('Confirm webhook change with saved settings? Unsaved edits will be lost.')) return;
                        const data = new FormData(form);
                        data.set('action',action);
                        if(action !== 'save' && action !== 'ai') data.delete('ai_key');
                        if(action !== 'save' && action !== 'wa') data.delete('wa_key');
                        const controls = form.querySelectorAll('button, input, select');
                        controls.forEach(el => el.disabled = true);
                        report(action === 'save' ? 'Saving…' : 'Contacting service…',true);
                        try {
                            const response = await fetch(form.action, {method:'POST', body:data, redirect:'error', headers:{'X-Requested-With':'XMLHttpRequest'}});
                            const result = await response.json();
                            report(result.message, result.ok);
                            if(result.ok && ['register','disconnect'].includes(action)) location.reload();
                            if(result.ok && action === 'save'){
                                form.querySelectorAll('input[type=password]').forEach(el => {
                                    if(el.value) el.placeholder = 'Saved · enter to replace';
                                    el.value = '';
                                });
                            }
                        } catch(e){ report('Request failed. Refresh the page and check your login or server logs.',false); }
                        finally { controls.forEach(el => el.disabled = false); }
                    }
                    form.onsubmit = e => { e.preventDefault(); submitAction('save'); };
                    form.querySelectorAll('[data-test]').forEach(el => el.onclick = () => submitAction(el.dataset.test));
                })();
                </script>
            <?php } ?>
            </div>
        </section>
    </div>
</div>
