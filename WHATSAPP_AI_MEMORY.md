# WhatsApp AI project memory

Last updated 2026-12-20. Read this before continuing. Append dated changes, tests, database changes, failures and remaining tasks after each update. Keep keys, student records, webhook payloads and personal numbers out of this file.

## Goal and current state

User confirmed the original greeting pilot is live for branch 14. School-only WACRM routing and registered student/guardian fee lookup are now implemented locally in two repositories. Deploy both before testing balances. Read the latest entry below first.

## 2026-12-20 | Settings

- Open School Settings → WhatsApp AI Settings at /school_settings/whatsapp_ai. Superadmins can select a branch via ?branch_id=ID. Other users use their logged-in branch. Access requires whatsapp_config view plus either whatsapp_config add or school_settings edit.
- application/controllers/School_settings.php → whatsapp_ai handles GET and CSRF-protected POST for the selected branch.
- application/views/school_settings/sidebar.php adds navigation. application/views/school_settings/whatsapp_ai.php contains form, AJAX tests, copy button and inactive webhook preview.
- application/models/Whatsapp_ai_model.php handles branch settings, fixed endpoints, model allowlist, key encryption and tests. First save creates MySQL wa_ai_settings (branch_id primary key, model, encrypted wa_key and ai_key, auto_reply, updated_at). No manual import required with CREATE permission. For restricted hosting provision the table from the model SQL first.
- Provider fixed to OpenAI. WhatsApp API fixed to https://waba.kkwebmart.in/api/v1. Credentials are separate from legacy WhatsApp fee alerts and broadcasts. Blank key fields retain saved secrets. Enter new values and save to rotate. The settings form receives only saved flags.
- Auto reply defaults off and needs both keys to save as on. This is only a preference. Registered-only is a mandatory future backend rule. Do not register the preview URL until the receiving endpoint exists and is tested.

## Deployment and recovery

- Local key generated outside htdocs at C:/xampp/private/ramom-ai.key. Back it up securely separately from the database. Restrict read access to the service account and administrators. Never commit it or paste its contents into chat.
- Hosting must provide SCHOOL_AI_MASTER_KEY to PHP (base64 of 32 random bytes). Environment takes priority over local file. For database migration use the original key. Losing it requires re-entering both provider keys for every branch. AES-256-GCM binds each value to its branch and field.
- PHP needs OpenSSL and cURL with a trusted CA bundle. Keep TLS verification enabled. HTTP 401/403 usually indicates key or permission problems. HTTP 404 may indicate an endpoint or model mismatch. For cURL 60 check PHP CA settings. If login expires refresh before retrying.
- Test WhatsApp uses Bearer GET /me based on SaaS screenshot and existing client. Check provider response schema against docs before launch. This checks identity only, not messages:send or webhook delivery. Test OpenAI uses GET /v1/models/{model} and needs model read permission. It does not test billing or generation. Tests do not persist changes. Click Save settings, reload and retest with blank fields.
- Legacy WhatsApp code contains hardcoded fallback credentials. Arrange rotation and removal separately while preserving existing fee alerts. No legacy keys copied into this feature.

## Verification log

2026-12-20 PHP lint and inline JS syntax passed. Anonymous page request redirected to authentication. Mock storage with dummy keys verified encryption round trip, branch isolation, blank-field retention and rejection of auto reply without keys. No real provider calls, authenticated browser save or live MySQL write tested.

## Original roadmap (see latest entry for progress)

1. Test authenticated save/reload and both account probes with owner-supplied keys in the UI. Verify branch switching and access restrictions. Confirm SaaS send API, webhook event schema, signature verification and retry behavior. No secrets in logs.
2. Implement public HTTPS webhook with verified school/account mapping, signature validation, duplicate event protection and queue. Match normalized sender to active authorized student/guardian in that branch. Unknown numbers receive no AI reply. Handle siblings and verification before sensitive data.
3. Enable assistant only after access checks. Add restricted PHP functions for live balances. No direct model SQL access. Test an inbound greeting and response with a designated registered test number.
4. Add opt-in and approved reminder templates, due-date scheduling and duplicate prevention. Reuse Cron_api.php and Whatsapp_broadcast_model.php where appropriate.
5. Extend Feespayment.php, Ntt_hook.php and Ntt_model.php for expiring payment links, fresh balance checks, verified idempotent fee posting, reconciliation and receipts.
6. Add published notice automation and weighted results with existing fee eligibility checks. Later consider attendance, homework, support handover and reporting.


## 2026-12-20 | SaaS source review

- Local SaaS at D:\WHatsapp\wacrm-updated\wacrm-main\wacrm-updated. See docs/public-api.md, src/app/api/v1/webhooks/route.ts and supabase/migrations/028_webhook_endpoints.sql. Production version and migration status unverified. No live registration attempted.
- School side needs a public HTTPS receiver before registration. Use webhooks:manage to list existing endpoints then POST /api/v1/webhooks with URL and message.received. Encrypt the one-time signing secret per branch. Follow the documented signature and timestamp checks on raw requests.
- src/app/api/whatsapp/webhook/route.ts dispatches contact_id, not phone. Use contacts:read GET /api/v1/contacts/{id} and verify the phone against the authorized school records before AI. Deduplicate whatsapp_message_id. Reply via messages:send POST /api/v1/messages. Do not enable replies before verification.

## 2026-12-20 | Webhook greeting pilot (latest)

Local code and test completed. No deployment access used, no production registration, no provider calls or real messages. No changes to the SaaS source. Branch 14 callback is https://schools.kkwebmart.in/whatsapp_ai/webhook/14. One WhatsApp SaaS account per linked branch. Never reuse an account where multiple schools would receive the same webhook.

### Files and behavior

- School_settings.php, school_settings/whatsapp_ai.php and sidebar.php handle authorized branch configuration. Manage controls appear only when base_url() is exactly https://schools.kkwebmart.in/. Controls use saved keys. Status checks remote endpoint metadata. Register and disconnect require confirmation.
- application/models/Whatsapp_hook_model.php extends Whatsapp_ai_model.php. Stores encrypted per-branch signing secrets. Checks the exact raw signed body, timestamp within 300 seconds, endpoint and account. Dedupe by branch and hashed WhatsApp message ID. application/controllers/Whatsapp_ai.php receives POST and gates worker to CLI. Config CSRF exception applies only to numeric webhook receivers. Keep the existing NTT exception.
- application/whatsapp_ai.sql adds wa_ai_hooks and wa_ai_inbox alongside wa_ai_settings. Tables create on save/register or manual import. No destructive statements.
- wa_ai_worker.php handles up to 20 queued greetings per invocation. Provider deadline is 5 seconds so the receiver only queues. Worker reads the saved contact ID, fetches phone, checks Indian numbers against active current-session students or active parents for the same branch, then calls OpenAI Responses with greeting only and store=false. No school records or numbers sent to OpenAI. Only simple greetings/help supported. No fees, receipts, results or general Q&A. Only the greeting pilot uses phone matching. Require stronger identity verification before private data.
- Logs show last 20 rows with server time, outcome and last four verified digits only. Encrypted queued greeting and contact ID cleared on claim. Old pending jobs expire after 15 minutes. Worker cleans rows older than 30 days. Failed/ambiguous sends are not automatically retried. Send accepted means provider acceptance only. Switch auto reply off to pause, disconnect to delete the managed endpoint. In-flight calls can finish.
- Tests run locally with PHP CLI tests/whatsapp_ai_smoke.php using temporary MySQL tables and fake providers. Passed registration/status/disconnect, signatures, branch isolation, dedupe, student, guardian, inactive guardian, unknown, unsupported text and off. Unsigned local HTTP POST returned 403. No authenticated browser or live provider test. Use a test database when rerunning smoke tests.

### Live checklist

1. Back up live files and DB. Merge files preserving live differences. ZIP in C:/xampp/private/whatsapp-ai-pilot.zip excludes config.php, credentials, tests and development notes. Add 'whatsapp_ai/webhook/[1-9][0-9]*' to existing csrf_exclude_uris array in application/config/config.php. Do not disable CSRF globally.
2. Set the same SCHOOL_AI_MASTER_KEY in web PHP and CLI for this installation. Use the original when migrating existing encrypted rows. Otherwise use a fresh random 32-byte base64 key in hosting secret settings. Keep outside web root. Verify PHP cURL, OpenSSL, MySQL access and SQL schema. Check HTTPS and server clock. Never include keys in logs.
3. Confirm SaaS migration 028 and endpoints deployed. Disable competing native SaaS AI/automations for this channel to avoid duplicate or unverified replies. Save keys with auto reply OFF. Use webhooks:manage, contacts:read and messages:send. Test both provider connections. Register from live School Settings → WhatsApp AI Settings. Check webhook status. If endpoint already exists but secret missing, restore original backup or review and remove only that endpoint in SaaS before re-registering.
4. Run php /absolute/school/root/wa_ai_worker.php --check and confirm expected readable webhook count. Schedule php /absolute/school/root/wa_ai_worker.php each minute using the hosting cron scheduler. Keep CLI and web keys aligned. If logs stay queued, check cron, environment and clock. HTTP 401/403 suggests credentials/scopes or signature. Repeated webhook failures can deactivate the remote endpoint.
5. Test with approved test numbers. Send Hi with replies off, verify incoming log. Enable and save, then verify a registered test number gets one greeting while an unregistered test number gets none. Disable on any unexpected behavior. Verify the selected model supports Responses and billing. No automated reminders until opt-in and template work.

Next: live verification, monitoring and reliable failure handling. Then branch-aware authorization for siblings, fees, NTT payment links and notices per original roadmap.

## 2026-12-20 | CloudPanel release (supersedes previous ZIP)

- VPS CloudPanel, site user assumed schoolskw, PHP 8.1, root /home/schoolskw/htdocs/schools.kkwebmart.in. No SSH/deployment connection available. Nothing installed or registered on VPS.
- Use C:/xampp/private/whatsapp-ai-cloudpanel.zip instead of pilot.zip. Upload under /home/schoolskw outside htdocs. Extract to a fresh private directory, cd into it. Run php8.1 deployment/whatsapp-ai-cloudpanel.php --check. Then use --fresh only for a site without existing encrypted credentials. For migrated settings restore original key securely first and use --existing. Do not mix sources. Environment SCHOOL_AI_MASTER_KEY overrides /home/schoolskw/.school-ai/ramom-ai.key for both PHP-FPM and CLI. Ensure the site user can read the private file, including under open_basedir.
- Installer merges CSRF exception, school settings method and sidebar, replaces AI-specific files, backs up changed existing files in ~/.school-ai/backup-* before writing. Keep a separate site/database backup. No DB or remote changes by installer. For rollback restore changed originals and remove only newly introduced files after disconnecting. Check credentials, registration and worker using live checklist above.
- CloudPanel Cron Jobs every minute as site user, command /usr/bin/php8.1 /home/schoolskw/htdocs/schools.kkwebmart.in/wa_ai_worker.php (verify PHP binary via command -v php8.1). Run with --check after registration before enabling replies. Monitor first logs.
- Local PHP 8.2 test with temporary Windows path substitutions, preflight, install and repeat passed. PHP 8.1/Linux and authenticated production tests remain pending.



## 2026-12-20 | Supervisor continuous worker (current, supersedes ZIP and cron)

Deploy from GitHub. No ZIP, schema change or minute cron required for this update. VPS access was unavailable. The Supervisor service has not been installed or started remotely.
- wa_ai_worker.php --listen polls once per second when idle and processes queued jobs sequentially without delay between jobs. Database query logging disabled for listener, cleanup once per minute, graceful TERM when CLI pcntl is available. --check reads webhook keys and default mode still runs one batch. Delivery time also depends on queue depth and APIs.
- Save settings first to create tables, configure the private key for web PHP and schoolskw CLI, register webhook and check readable keys. From the live Git checkout as VPS administrator on Ubuntu/Debian:
    sudo apt-get install -y supervisor
    sudo -u schoolskw /usr/bin/php8.1 wa_ai_worker.php --check
    sudo install -m 644 deployment/school-whatsapp-ai.conf /etc/supervisor/conf.d/school-whatsapp-ai.conf
    sudo systemctl enable --now supervisor
    sudo supervisorctl reread
    sudo supervisorctl update
    sleep 6
    sudo supervisorctl status school-whatsapp-ai
- Once RUNNING, remove only the old wa_ai_worker.php cron if present. Restart after future code deployments with sudo supervisorctl restart school-whatsapp-ai. Inspect /var/log/supervisor/school-whatsapp-ai.log if startup fails. For rollback stop the service before restoring the previous cron. No API keys in tracked config.
- Local temporary DB and fake provider tests passed for two successive messages, idle and clean stop. No live tests or real messages.

## 2026-12-20 | School-only routing and balances (latest)

- User reported WACRM booking replies alongside school greetings. WACRM ran flows, automations and booking AI before webhook dispatch. In D:\WHatsapp\wacrm-updated\wacrm-main\wacrm-updated, src/app/api/whatsapp/webhook/route.ts and src/lib/webhooks/deliver.ts now route the verified inbound exclusively to the registered https://schools.kkwebmart.in/whatsapp_ai/webhook/{branch} before reply engines. Preserves CRM history. Includes original Meta sender_phone under the existing signature. No Supabase migration.
- Scope is the linked WACRM account (one number per account). Other accounts retain normal flows. While linked, no other message.received subscribers or native auto-replies run on that account. Inactive/duplicate school endpoints suppress auto-replies, as does a routing lookup error. Removing the school endpoint restores native routing. Manual messaging and unrelated outgoing campaigns are separate.
- School application/models/Whatsapp_hook_model.php now checks the active current-session branch student and guardian mappings before replying. A fee query also requires signed sender_phone matching the SaaS contact. Unrelated duplicate mappings get no balance. A guardian linked to several children gets a per-child summary. Only student and guardian roles supported. No direct SQL or financial data provided to OpenAI. Greetings use AI with local fallback, fee keywords and help are handled locally.
- Existing Whatsapp_broadcast_model::pending reads school fee allocations and transport less payments/discounts, excluding fines. Includes future unpaid instalments for current session, not overdue-only. No payments enabled. Updated application/views/school_settings/whatsapp_ai.php. No school SQL migration.
- Deploy the WACRM repository first (rebuild/restart Next.js), then deploy school Git changes and run sudo supervisorctl restart school-whatsapp-ai. Existing working registration can remain. Test Hi and Meri fees kitni pending hai? against a designated test account and compare with the school invoice. If sender verification pending, check updated WACRM payload. If sender mismatch, verify contact mapping. No live deployment or real outbound test by assistant.
- Local verification passed: WACRM deliver.test.ts (6 tests), TypeScript check, school tests/whatsapp_ai_smoke.php with temporary SQL tables and mocked external services. Covers payments, discounts, transport, siblings, cross-branch/session exclusion, duplicates, inactive contacts, missing/mismatched sender, ambiguous numbers and worker behavior.
