# NTT DATA payments for Ramom

## Student invoice update

On a UAT deployment, run `php scripts/ntt_setup.php --enable-missing-uat` to create NSE test settings for every INR branch without a settings row. The command checks that UAT credentials are readable first. Existing disabled, UAT and production rows are preserved. To enable only one school, use its admin payment settings instead. Verify the reported database, return URL and branch status against the web deployment.

Run `php scripts/ntt_setup.php` from the deployed project as the PHP service account after backing up the database. This reruns the additive installer including payment_fee_items, checks UAT configuration and lists configured branches. It preserves branch settings. On Linux the private UAT file defaults to /etc/ramom/ntt-schools-uat.json. Enable UAT for the intended branch in Payment Settings.

On the invoice, select outstanding fees under Pay with NTT DATA on desktop or Pay Fees on mobile. The regular Online Pay form still supports partial payment of one fee. Each multi-fee checkout stores the per-fee allocation, amount including fine, fine and eventual receipt in payment_fee_items. Only verified production payments create receipts. Browser checkout over HTTP is limited to local loopback UAT. Callback and return endpoints still require HTTPS.

## Local status and installation

The installer adds eight tables and the NTT DATA payment type. Checkout is off on new installations until an administrator enables a branch. This implementation covers regular and transport fees in the student and parent invoice. Admission, examination and SaaS billing use separate controllers and are unchanged.

1. Back up the target database. Use PHP 8.2 with cURL, OpenSSL, mysqli, a current CA bundle and transactional InnoDB accounting tables. Import [nttdatapay_database.sql](../nttdatapay_database.sql) into the same database as Ramom. Re-running the installation preserves existing rows. Use the same database and India time for web and CLI.
2. Set the variables in [nttdatapay.env.example](../nttdatapay.env.example) in the web server and worker environment. Never put filled templates in htdocs. On this Windows development account, the UAT-only fallback is `%LOCALAPPDATA%\Ramom\ntt-uat.json` with the UAT prefix stripped from each name. It is used only when NTT_UAT_MID is absent. The current BASE_URL is local to XAMPP. Change it to the trusted HTTPS application root including any path prefix for staging. No trailing slash is required.
3. Use the supplied merchant password and separate request/response hash keys. Enter AES keys and salts as literal UTF-8 strings. UAT uses the corresponding key as its salt. The OTS IV is the 16 bytes 00 through 0f. Never substitute the settlement credentials for these fields.
4. Open **School Settings → Payment Settings → NTT DATA payments** for the selected branch. Superadmins and branch admins need payment_settings view rights. Changes, refunds and queries require the add permission and HTTPS. Choose UAT, the approved product (NSE or BSE), check Enable and save. Saving a selection replaces the active setting for that branch. Switching tabs alone only changes the report view.
5. In the student or parent account open Invoice → Collect Fees and choose NTT DATA. UAT uses test contact details. Production requires INR, a valid student email and a ten-digit mobile number. Confirm the amount including the server-calculated fine. Only enter card information on the NTT checkout.
6. Schedule `php scripts/ntt_reconcile.php` every five minutes on the application host using cron or Task Scheduler. Use absolute paths to PHP and the script and disable overlapping invocations. Example XAMPP program `C:\xampp\php\php.exe` with argument `C:\xampp\htdocs\ramom-v7.0\main_script_v7.0\scripts\ntt_reconcile.php`. The worker is CLI only. No OS schedule has been installed.

## Public HTTPS

Use a staging hostname on a server with a trusted TLS certificate. Point DNS at the staging server and enable TLS with the hosting control panel. Deploy the application with a separate test database and synthetic students. Restrict the rest of staging to testers. Keep XAMPP, phpMyAdmin, SQL, configuration, logs and documents private. The local XAMPP certificate expired in 2019. Localhost cannot receive an external callback.

Set NTT_UAT_BASE_URL to the staging application root. Register the callback URL with NTT DATA and confirm the callback field name, expected acknowledgement, merchant activation, domain and egress IP allowlisting. Callback v1.3.1 and the Settlement API document mention whitelisting. If using a reverse proxy, configure the trusted web server to set HTTPS=on only for actual TLS requests. Preserve POST bodies and route through index.php with URL rewriting.

| Route relative to application root | Behaviour |
|---|---|
| POST /ntt_hook/callback/uat | NDPS server callback, form field encData. Returns 200 OK after processing, 422 for validation failure, 503 for processing errors. |
| POST /ntt_hook/returned/uat | Browser return, signed encData required. Shows text status and never credits on redirect alone. |
| GET /ntt_admin/index?branch_id=ID | Dashboard with environment, status, ID search, details, logs and settlement rows. |
| POST to the same admin URL | CSRF token and session nonce required. Actions settings, date, verify, refund, refund_status and settlement. Use the transaction detail link for row actions. |

Replace the last UAT path component with production for live traffic. Use separate credentials. The merchant profile supports one production branch per deployment. Set NTT_PRODUCTION_BRANCH_ID and confirm the live AUTH URL and JS mode with NDPS. The production AUTH URL must be an HTTPS atomtech.in subdomain ending in /ots/aipay/auth. Never use the test merchant in production.

## Protocol and reconciliation

The supplied six PDFs, Callback Specifications.xlsx and Sample String Format.txt define the v1 flow. [Core PHP SDK](https://github.com/nttdatapay/nttdatapay-corephp) is the interoperability reference. [MCP documentation](https://github.com/nttdatapay/nttdatapay-mcp-server) describes a separate OTS v2 OAuth/GCM protocol. Do not mix its payloads into this installation.

| Operation | Implementation |
|---|---|
| AUTH | POST merchId and encData to paynetzuat.atomtech.in/ots/aipay/auth. Decode the OTS0000 response and pass atomTokenId to AtomPaynetz. AUTH samples omit a request signature. |
| Callback | AES-256-CBC, PBKDF2-HMAC-SHA512 with 65,536 iterations and hex transport. Validate MID, reference, Atom ID, amount and available product/currency. Verify any provided response signature over MID, Atom ID, merchant reference, two-decimal total, status, subchannel and bank transaction ID. The callback example permits null signature. Require a separate server re-query before posting any credit. |
| TXNVERIFICATION | POST /ots/payment/status at paynetzuat or payment1. Request HMAC-SHA512 covers MID, password, merchant reference, two-decimal amount, INR and API name. Validate the corresponding response hash if supplied. Match the returned payInstrument array by Atom ID. |
| REFUNDINIT | POST /ots/payment/refund at caller or payment. Use the refund amount in the API signature. Reserve the amount under a database lock before sending. OTS0000 and OTS0001 indicate full and partial initiation. |
| REFUNDSTATUS | POST /ots/payment/status at caller or payment with OTS_ARS and Base64 password. Match product, refund reference, refund ID and amount. Use Refresh refund status after initiation or timeout. |
| Settlement | POST merchantId and encData to titanuat or pgreports /SettlementReport/generateReport. Request JSON by settlement date or Atom ID. The PDF specifies PBKDF2-HMAC-SHA1 and AES-CBC but omits concrete password/salt, IV, iteration count and key size. Supply all REPORT variables only after merchant confirmation. IV_HEX represents 16 bytes and BITS is the AES key size. |

The worker checks up to 30 due pending rows per invocation for 30 days. Uncertain responses retry after 15 minutes. AUTH returns a token, while the tracking PDF requires an Atom transaction ID. If both return and callback are lost, obtain that ID from NDPS and enter it on the transaction detail page. Never substitute the checkout token. A pending row without an ID is excluded from polling. Review abandoned AUTH attempts manually.

Production accepts OTS0000 and OTS0002 after verification. OTS0101 is cancelled. OTS0600 and the OTS0001 auto-reversal are failed. Uncertain results stay pending. Successful UAT rows never post receipts. Production uses a row lock and an atomic receipt and voucher update. Review means the fee balance changed and an administrator must reconcile the verified money manually. No automatic refund journal, fee reversal or WhatsApp notification is issued. After a refund, reconcile the fee ledger and accounting separately. Unknown refunds remain reserved, including rejected requests until manually reviewed. Never retry an uncertain refund blindly.

## Data dictionary

| Table | Stored data |
|---|---|
| payment_gateway_settings | One branch switch, mode, product and editor. No gateway secrets. |
| payment_transactions | Unique merchant reference, environment, MID, enrollment, fee IDs, amount inclusive of fine, verified and candidate Atom IDs, receipt, code, status and next poll. Allocation zero means type_id holds a transport detail ID. |
| payment_callbacks | One digest and outcome per delivery. Invalid attempts may lack a transaction link. |
| payment_refunds | Unique product refund reference, reserved amount, operator, gateway ID, status and timestamps. |
| payment_settlements | Matched transaction, UTR, state, refund reference, gross and net, settlement time and status. Repeated imports update matching entries. |
| payment_gateway_logs | Branch, mode, operation and selected response codes or outcomes. Dashboard shows the latest 100. |
| payment_reconciliation_logs | Per-transaction verification outcomes including duplicates and errors. |

The integration reuses payment_types, fee_allocation, fee_payment_history, transport and accounting tables. CodeIgniter query bindings and Query Builder handle values. No raw gateway bodies or payment card fields are persisted. Keep web server request-body debugging off.

## Production release

Finish the [UAT checklist](nttdatapay-uat.md) with NTT DATA. Obtain live credentials, product approval, refund access, settlement parameters and allowlisting. Confirm live endpoints, enable HTTPS-only cookies, disable debug output, restrict server access and rotate environment secrets. Configure production variables and worker before enabling the branch. Start with a supervised authorized transaction and reconcile it against the school receipt and NDPS report. Disable checkout in settings to stop new payments while keeping callbacks and polling available for outstanding transactions.
