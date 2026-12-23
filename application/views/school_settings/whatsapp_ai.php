<?php defined('BASEPATH') or exit('No direct script access allowed');
$isSuper = !empty($is_super);
$globalAi = $global_ai ?? ['url'=>Whatsapp_ai_model::URL,'model'=>Whatsapp_ai_model::MODELS[0],'wa'=>false,'ai'=>false];
$globalHook = $global_hook ?? ['url'=>Whatsapp_hook_model::SITE.'whatsapp_ai/webhook/0','linked'=>false,'live'=>false,'logs'=>[]];
$sourceLabel = function ($src) {
    if ($src === 'custom') return ['Custom key','label-primary'];
    if ($src === 'default') return ['Using default','label-success'];
    return ['Not configured','label-warning'];
};
?>
<div class="row">
    <div class="col-md-3"><?php include 'sidebar.php'; ?></div>
    <div class="col-md-9">
        <?php if ($school) { ?>
        <section class="panel">
            <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-robot"></i> WhatsApp AI Settings</h4></header>
            <div class="panel-body">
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
                <p><strong><?=html_escape($school['name'])?></strong> &middot; These settings apply only to the AI assistant.</p>

                <?php if ($isSuper) { ?>
                <p class="text-muted">By default, this school uses the <strong>Global Default API Keys</strong> configured below. Enter a key here only if this school needs its own custom key. Leave blank to keep the current setting.</p>
                <?=form_open('school_settings/whatsapp_ai?branch_id='.(int)$branch_id, ['id'=>'ai-settings','autocomplete'=>'off'])?>
                <div class="row">
                <?php foreach (['wa'=>'WhatsApp','ai'=>'OpenAI'] as $type=>$label) {
                    $src = $ai[$type.'_source'] ?? 'none';
                    [$srcText, $srcClass] = $sourceLabel($src);
                ?>
                    <div class="col-sm-6">
                        <h4><?=$label?> <span class="label <?=$srcClass?>" style="font-size:11px;vertical-align:middle"><?=$srcText?></span></h4>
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
                            <label for="<?=$type?>-key">Custom <?=$label?> API key (optional)</label>
                            <input type="password" id="<?=$type?>-key" name="<?=$type?>_key" class="form-control" autocomplete="new-password" maxlength="1024" placeholder="<?=$src==='custom'?'Custom saved · enter to replace':($src==='default'?'Using global default · enter to override':'Enter custom API key')?>">
                        </div>
                        <?php if ($src === 'custom') { ?>
                            <label class="checkbox-inline" style="margin-bottom:10px;display:block"><input type="checkbox" name="clear_<?=$type?>" value="1"> Remove custom key &amp; revert to global default</label>
                        <?php } ?>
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
                <?php if (!empty($hook['using_custom_wa']) || !empty($hook['linked'])) { ?>
                <label for="ai-hook">Custom Webhook URL (this school only)</label>
                <div class="input-group">
                    <input class="form-control" id="ai-hook" readonly value="<?=html_escape($hook['url'])?>">
                    <span class="input-group-btn"><button class="btn btn-default" type="button" id="ai-copy">Copy URL</button></span>
                </div>
                <p class="help-block"><?=$hook['linked']?'Custom webhook saved locally. Check remote status.':'No local custom webhook registration.'?> Uses this school’s custom WhatsApp key.</p>
                <?php if ($hook['live']) { ?>
                    <?php if (!empty($hook['using_custom_wa']) || !empty($hook['linked'])) { ?>
                    <button type="button" class="btn btn-default" data-test="<?=$hook['linked']?'disconnect':'register'?>"><?=$hook['linked']?'Disconnect webhook':'Register webhook'?></button>
                    <?php } ?>
                <?php } else { ?>
                    <p>Register or disconnect on schools.kkwebmart.in after deployment.</p>
                <?php } ?>
                <button type="button" class="btn btn-default" data-test="status">Check webhook status</button>
                <?php } else { ?>
                <div class="alert alert-success" style="margin-bottom:10px">
                    <i class="fas fa-link"></i> <strong>Shared Global Webhook:</strong> This school automatically uses the default WhatsApp number via <code><?=html_escape($globalHook['url'])?></code>
                    (<?=$hook['shared_linked']?'registered':'not registered yet — register it in Global Default settings below'?>).
                    Add a custom WhatsApp API key above only if this school wants its own separate WhatsApp number.
                </div>
                <?php } ?>
                <p id="ai-status" role="status" aria-live="polite" style="margin-top:10px"></p>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save school settings</button>
                <?=form_close()?>
                <?php } else { ?>
                <div class="row" style="margin-bottom:15px">
                <?php foreach (['wa'=>'WhatsApp Service','ai'=>'AI Assistant'] as $type=>$label) {
                    $src = $ai[$type.'_source'] ?? 'none';
                    $statusText = $src === 'custom' ? 'Custom key active' : ($src === 'default' ? 'Ready (Default key)' : 'Not configured yet');
                    $statusClass = $src === 'none' ? 'label-warning' : 'label-success';
                ?>
                    <div class="col-sm-6">
                        <div class="well well-sm" style="margin-bottom:10px">
                            <strong><?=$label?></strong>
                            <span class="label <?=$statusClass?> pull-right"><?=$statusText?></span>
                            <div class="text-muted" style="font-size:12px;margin-top:4px">Managed centrally by Superadmin.</div>
                        </div>
                    </div>
                <?php } ?>
                </div>
                <p class="text-muted"><i class="fas fa-shield-alt"></i> API keys are managed by the Superadmin. If you want to use your own WhatsApp or OpenAI API key, please contact support.</p>
                <?=form_open('school_settings/whatsapp_ai?branch_id='.(int)$branch_id, ['id'=>'ai-settings','autocomplete'=>'off'])?>
                <label><input type="checkbox" name="auto_reply" value="1" <?=$ai['auto_reply']?'checked':''?> <?=($ai['wa'] && $ai['ai'])?'':'disabled'?>> AI auto reply</label>
                <span class="label label-default">Fees &amp; exam results</span>
                <p><i class="fas fa-lock"></i> Registered numbers only &middot; Always required</p>
                <div class="alert alert-info">Send <strong>Fees</strong> for current session payments and pending amounts by fee type. English is the default. Hindi, Hinglish and Bengali questions get matching replies.</div>
                <p>Send <strong>Exam</strong> and reply with the option number within 10 minutes. A single examination is selected automatically. Published results follow the same fee requirements as the student portal for the selected exam, class and section.</p>
                <p id="ai-status" role="status" aria-live="polite" style="margin-top:10px"></p>
                <button type="submit" class="btn btn-primary" <?=($ai['wa'] && $ai['ai'])?'':'disabled'?>><i class="fas fa-save"></i> Save settings</button>
                <?=form_close()?>
                <?php } ?>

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
            </div>
        </section>
        <?php } ?>

        <?php if ($isSuper) { ?>
        <section class="panel">
            <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-key"></i> Global Default API Keys (All Schools)</h4></header>
            <div class="panel-body">
                <p class="text-muted">Only Superadmin can view or change API keys. All schools share these default keys automatically unless a custom override is set for a specific school. Leave a key blank to keep the saved default value.</p>
                <?=form_open('school_settings/whatsapp_ai'.($branch_id?'?branch_id='.(int)$branch_id:''), ['id'=>'ai-global-settings','autocomplete'=>'off'])?>
                <input type="hidden" name="scope" value="global">
                <div class="row">
                <?php foreach (['wa'=>'WhatsApp','ai'=>'OpenAI'] as $type=>$label) { ?>
                    <div class="col-sm-6">
                        <h4>Default <?=$label?> <span class="label <?=!empty($globalAi[$type])?'label-success':'label-warning'?>" style="font-size:11px;vertical-align:middle"><?=!empty($globalAi[$type])?'Saved':'Not set'?></span></h4>
                        <div class="form-group">
                        <?php if ($type === 'wa') { ?>
                            <label for="global-ai-url">WhatsApp API URL</label>
                            <input class="form-control" id="global-ai-url" readonly value="<?=html_escape($globalAi['url'])?>">
                        <?php } else { ?>
                            <label for="global-ai-model">Default OpenAI model</label>
                            <select class="form-control" id="global-ai-model" name="model">
                            <?php foreach ($models as $model) { ?>
                                <option <?=$globalAi['model']===$model?'selected':''?>><?=html_escape($model)?></option>
                            <?php } ?>
                            </select>
                        <?php } ?>
                        </div>
                        <div class="form-group">
                            <label for="global-<?=$type?>-key">Default <?=$label?> API key</label>
                            <input type="password" id="global-<?=$type?>-key" name="<?=$type?>_key" class="form-control" autocomplete="new-password" maxlength="1024" placeholder="<?=!empty($globalAi[$type])?'Saved · enter to replace':'Enter default API key'?>">
                        </div>
                        <button type="button" class="btn btn-default" data-global-test="<?=$type?>"><i class="fas fa-plug"></i> Test Default <?=$label?></button>
                    </div>
                <?php } ?>
                </div>
                <hr>
                <label for="ai-global-hook">Shared Global Webhook URL (all default schools)</label>
                <div class="input-group">
                    <input class="form-control" id="ai-global-hook" readonly value="<?=html_escape($globalHook['url'])?>">
                    <span class="input-group-btn"><button class="btn btn-default" type="button" id="ai-global-copy">Copy URL</button></span>
                </div>
                <p class="help-block"><?=$globalHook['linked']?'Shared webhook saved locally. Messages auto-route to the matching school by verified phone number.':'No shared webhook registered yet. Save the default WhatsApp key first, then register here.'?></p>
                <?php if ($globalHook['live']) { ?>
                    <button type="button" class="btn btn-default" data-global-test="<?=$globalHook['linked']?'disconnect':'register'?>"><?=$globalHook['linked']?'Disconnect shared webhook':'Register shared webhook'?></button>
                <?php } else { ?>
                    <p>Register or disconnect on schools.kkwebmart.in after deployment.</p>
                <?php } ?>
                <button type="button" class="btn btn-default" data-global-test="status">Check shared webhook status</button>
                <p id="ai-global-status" role="status" aria-live="polite" style="margin-top:12px"></p>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save default keys</button>
                <?=form_close()?>
            </div>
        </section>

        <?php if (!$school) { ?>
        <section class="panel">
            <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-school"></i> School-specific settings &amp; custom overrides</h4></header>
            <div class="panel-body">
                <form method="get" action="<?=base_url('school_settings/whatsapp_ai')?>">
                    <label for="ai-branch">Select school</label>
                    <select class="form-control" id="ai-branch" name="branch_id" required>
                        <?php foreach ($branches as $item) { ?>
                            <option value="<?=(int)$item['id']?>"><?=html_escape($item['name'])?></option>
                        <?php } ?>
                    </select><br><button class="btn btn-primary">Open school settings</button>
                </form>
            </div>
        </section>
        <?php } ?>
        <?php } ?>
    </div>
</div>

<script>
(function(){
    function bindSettingsForm(formId, statusId, attrName, reloadOnClear){
        const form = document.getElementById(formId);
        const status = document.getElementById(statusId);
        if(!form || !status) return;
        function report(message, ok){
            status.className = ok ? 'text-success' : 'text-danger';
            status.textContent = message;
        }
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
                const actionUrl = form.getAttribute('action') || window.location.href;
                const response = await fetch(actionUrl, {method:'POST', body:data, redirect:'error', headers:{'X-Requested-With':'XMLHttpRequest'}});
                const result = await response.json();
                report(result.message, result.ok);
                if(result.ok && ['register','disconnect'].includes(action)) location.reload();
                if(result.ok && action === 'save'){
                    if(reloadOnClear && (data.get('clear_wa') || data.get('clear_ai') || data.get('wa_key') || data.get('ai_key'))){
                        location.reload();
                        return;
                    }
                    form.querySelectorAll('input[type=password]').forEach(el => {
                        if(el.value) el.placeholder = 'Saved · enter to replace';
                        el.value = '';
                    });
                }
            } catch(e){ report('Request failed. Refresh the page and check your login or server logs.',false); }
            finally { controls.forEach(el => el.disabled = false); }
        }
        form.onsubmit = e => { e.preventDefault(); submitAction('save'); };
        form.querySelectorAll('[' + attrName + ']').forEach(el => el.onclick = () => submitAction(el.getAttribute(attrName)));
    }
    function bindCopy(btnId, fieldId, statusId){
        const copyBtn = document.getElementById(btnId);
        if(!copyBtn) return;
        copyBtn.onclick = async function(){
            const field = document.getElementById(fieldId);
            const status = document.getElementById(statusId);
            try { await navigator.clipboard.writeText(field.value); status.className='text-success'; status.textContent='URL copied.'; }
            catch(e){ field.select(); status.className='text-success'; status.textContent='Press Ctrl+C to copy the selected URL.'; }
        };
    }
    bindCopy('ai-copy', 'ai-hook', 'ai-status');
    bindCopy('ai-global-copy', 'ai-global-hook', 'ai-global-status');
    bindSettingsForm('ai-settings', 'ai-status', 'data-test', true);
    bindSettingsForm('ai-global-settings', 'ai-global-status', 'data-global-test', true);
})();
</script>
