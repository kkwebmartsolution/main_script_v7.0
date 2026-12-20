# Offline schools regression tests

Run from any checkout with PHP 8.1+ (PDO SQLite and OpenSSL) and Python 3:

```sh
python3 tests/schools_regressions/run.py
```

On Linux, optionally isolate networking as well (requires namespace permission):

```sh
unshare -n python3 tests/schools_regressions/run.py
```

`SCHOOLS_TEST_PHP` can select the PHP executable. The runner disables PHP network
entry points and uses a disposable private temporary directory. These scripts do
not load application configuration, connect to MySQL, read production keys,
invoke real providers, send messages, generate AI responses, or create payments.
Run only these named tests, not repository-wide application scripts.

Coverage:

- **38 presentation assertions:** branch 17 public output and shared preview/PDF
  HTML hide grades/result labels, retain marks/percentages/absence/exemption, and
  preserve sibling-school output. Sibling SHA-256 digests were captured from
  unmodified upstream with the same entirely synthetic fixture. PDF HTML is
  tested; actual PDF generation and authenticated student lookup are not.
- **2 dashboard assertions:** actual CI3 Loader renders the wallet block with the
  model initially absent, plus superadmin navigation without a selected school.
- **24 held-configuration tests:** a disposable source copy sets billing false;
  encrypted gateway saves remain possible, invalid input preserves configuration,
  financial methods fail before DB/network, superadmin configuration is visible
  without a school selection, and controller role/CSRF/tenant boundaries hold.
  Real CI Security tests cover missing, mismatched and matching synthetic CSRF.
- **35 activated-wallet tests:** real wallet methods use in-memory SQLite with
  limited MySQL-insert translations and an overridden provider seam. They check
  25-paise reservations, duplicate rollback, one-time settlement/refund, valid
  payment evidence, invalid modes, tenant/customer matching, sandbox no-credit,
  pending checkout, PayU request and callback signatures, capture verification,
  duplicate webhook and browser returns, and pricing/insufficient-funds UI.

SQLite tests verify application behavior, not MySQL driver compatibility,
concurrent database races, real gateway acceptance or end-to-end billing.
All keys, identities, addresses, phone numbers and order data here are synthetic.
