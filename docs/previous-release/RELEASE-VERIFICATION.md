# Current release verification — 20 December 2026

**Developer acceptance candidate, not certified production release or full CARPRO parity.** The complete current source tree is packaged as one ZIP. This is a substantial code expansion of the original standalone PHP 7.4 package, not a set of empty feature files.

## Observed checks
- PHP 7.4.33 native language tokenizer in WASM parsed 84 PHP files.
- Unit suite passed.
- Baseline and expanded domain integration suites passed using an isolated SQLite translation of the MySQL DDL, single process. See EXPANDED-TEST-RESULTS.txt.
- 60 module fixtures accepted and 180/180 module list/new/detail screens rendered.
- 210/210 total server-rendered screens passed (including integration hub, custom reports, statement and loyalty view).
- 74 portable tables; 60 module registry entries; 127 configured transitions validated. Counts are not equivalent to complete end-to-end tests.
- 18 integration families, 43 canonical operation schemas, outbound bridge client, authenticated inbound events and request-scoped reads, automatic event routing. Mock transport tests passed; **no live provider calls or vendor-specific adapter certification**.
- Current file checksums in FILE-INVENTORY.sha256; original 52 module folders retained.
- MODULE-WALKTHROUGH.html is a self-contained read-only captured screen viewer; not a live PHP server or a browser UAT result.

## Business rule decisions / constraints
The expanded developer chose first-of-month operating lease cycles with exclusive end boundaries, straight-line quote estimation, deterministic demand thresholds (not ML), one point per whole monetary unit of a paid net invoice, explicit human-approved partner booking import and nonautomatic partner financial posting. User-specific pricing, accounting, statutory and provider policies must be confirmed. The native Artify360 theme/source was not supplied. 
The complete 310-requirement register remains honest: 78 backlog, 87 partial, 38 provider/host dependent, 85 code-present requiring UAT, 12 portable-tested requirement paths, and 10 decisions. These classifications are not mutually independent features (some are broad umbrella requirements). The package does not fulfill a no-blind-spot/full parity demand yet. See every row rather than treating 60 modules as proof of all 310 items.

## Mandatory acceptance
Real MySQL load, transaction locking and concurrency, migrations and rollback/restore, PHP HTTP browser testing across roles, permissions and branch entitlements, security review/pentest, accounting reconciliation and provider sandbox/live certification. Remaining internal work includes native mobile, true AI/ML, full event/report designer and departmental dashboards, accounting coverage and complete specialized workflows. Credentials alone cannot complete provider-specific mapping or missing internal functions. PHP 7.4 lifecycle/security requires a maintenance plan.

Read prior version evidence in baseline-audit only as historical reference.
