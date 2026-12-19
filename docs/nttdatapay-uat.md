# NTT DATA test record · 19 December 2026

**Release status — incomplete UAT.** No payment success was simulated. No card, OTP, refund or settlement was submitted. The card expiry month in the brief is December 2026. Issuer and gateway acceptance remains unconfirmed. Have NDPS confirm current test cards before hosted checkout.

| Test | Evidence or remaining work |
|---|---|
| 1. Initiation | Passed on official UAT. ₹10.00 AUTH returned a decryptable token. A second request via the CodeIgniter fee model rendered checkout and stored pending inside a rolled-back database test. |
| 2. Success | Untested. Confirm hosted checkout and verified re-query, no UAT fee credit. |
| 3. Failure | Untested. Use an NDPS-approved decline path and verify zero credit. |
| 4. Cancellation | Untested. Verify OTS0101 with no credit. |
| 5. Pending | Only the pre-payment pending row was observed. Bank-pending response and later transition untested. |
| 6. Callback | Local route checks only. HTTP rejected with 404. Malformed HTTPS form data rejected with 422 and a digest log. Local probe used the expired XAMPP certificate without trust verification. Outbound gateway TLS verification remained enabled. Public NDPS delivery untested. |
| 7. Delayed callback | Untested. Arrange a delayed delivery with NDPS and compare the polling result. |
| 8. Duplicate callback | Untested. Ask NDPS to redeliver a real event and check the audit trail and single transaction. |
| 9. Re-query | Official request HMAC example matched. CLI worker ran with zero due transactions. Live re-query awaits an actual Atom transaction ID. |
| 10. Refund initiation | Untested. Verify merchant permissions, partial and remaining full refund, repeated submission and available balance. |
| 11. Refund status | Untested. Match each real product refund reference and amount. |
| 12. Settlement | Untested. Obtain report encryption parameters and allowlisting. Compare date and transaction responses against UTR and net amount. |
| 13. Invalid hash | Passed local rejection test on a pending fixture. |
| 14. Invalid amount | Passed local rejection test. |
| 15. Network timeout | Local loopback TLS timeout produced cURL 28. End-to-end scheduled retry and uncertain refund recovery untested. |

PHP syntax checks passed. SDK request encryption and response decryption matched AtomAES.php. The SQL installer ran twice without a duplicate payment type. The empty admin view rendered in CodeIgniter. Browser role checks, live accounting, concurrency and transaction lifecycle tests remain open.

Run `php tests/ntt_uat.php` for local validation, `php tests/ntt_uat.php timeout` for the local timeout check and `php tests/ntt_uat.php auth` for an actual isolated token request. The isolated command never records a school payment. Use the [deployment guide](nttdatapay.md) for the hosted flow.
