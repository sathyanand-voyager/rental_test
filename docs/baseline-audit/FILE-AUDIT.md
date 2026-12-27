# Artify360 standalone PHP 7.4 — file and module audit

**Release status:** developer review only; not production-ready or complete CARPRO parity.

## Original source integrity
- All 245 original regular files from Artify360_Standalone_Mobility_ERP_PHP74.zip are retained byte-for-byte.
- Every original file is identified by relative path, byte count and SHA-256 in ORIGINAL-FILE-CHECK.csv.
- No zero-length source files were found. This is a file-integrity check, not a claim that all source code is correct.
- FILE-INVENTORY.sha256 lists all files in this audited release, except itself. From the Artify360_Standalone directory run `sha256sum -c docs/FILE-INVENTORY.sha256`.

## Executed tests
| Check | Result |
|---|---|
| PHP 7.4.33 token parsing | 68 original PHP files parsed successfully |
| Registry and portable database fixture | 52 registered modules, 104 configured actions, 62 tables; structural checks passed |
| Pure unit test | Passed |
| Domain integration test | Passed in isolated PHP 7.4 WASM / SQLite, single process; see AUDIT-RUNTIME-RESULTS.txt for assertions |
| Synthetic fixture coverage | All 52 modules contain a record; 31 additional records created through save_record after integration tests |
| Module list/new/detail page rendering | 156/156 passed |
| Total screen rendering | 180/181 passed |
| Variance Alerts report | CHECK: MySQL-specific date expression is unsupported by SQLite; verify against actual MySQL |
| Offline walkthrough script | JavaScript syntax and selection logic verified with a DOM stub, not in a real browser |
| Browser launch | Could not run: browser executable unavailable |

The 104 actions are configuration entries, not 104 verified end-to-end transactions. Rendering a form does not establish all validation, state transitions, or concurrency behavior.

## How to see the screens

Open MODULE-WALKTHROUGH.html in an ordinary modern browser with local JavaScript enabled. Choose a module and select Record list, New record or Record detail. Use the workflow selector to inspect the intended rental, maintenance, finance or administration flow. The screens are actual server-rendered captures with synthetic data, not live transactions. The iframe is read-only.

## Developer reproduction

See original README.md, tests/README.md and docs/UAT.md for installation and MySQL staging steps. The added tests/screen_audit.mjs is the portable capture harness. To reproduce in an isolated Node environment with network access and a supported Node version, install @php-wasm/node@3.1.71 and @php-wasm/universal@3.1.71 in a temporary directory, copy screen_audit.mjs into that directory and run:

```sh
node screen_audit.mjs /absolute/path/Artify360_Standalone /absolute/path/synthetic-audit-output
```

The harness copies source into WASM memory, changes the SQLite connection only within that ephemeral copy, runs unit and domain tests, generates synthetic fixtures, then captures PHP responses. It must never be pointed at a production database. Do not distribute an audit fixture containing real customer information.

## Feature completeness and blockers

The original 310-item FEATURE_COVERAGE.csv remains unchanged. It records 89 backlog items, 58 partially implemented/untested items, 26 partially implemented/UAT-required items, 39 host/provider-dependent items, 10 architecture decisions, 83 code-present/UAT-required items and 5 portable-tested paths. These are baseline requirement classifications, not counts of independent modules. This audit has not implemented new advanced features.

Production release gates: live MySQL 8/InnoDB installation and migrations, concurrent reservation/financial posting tests, end-to-end browser UAT (all roles), security assessment, restore and operational resilience, live partner certifications and payment/webhook integration, reconciliation and accounting review, and verified business acceptance of outstanding requirements. PHP 7.4 is a legacy runtime; deployment on it requires an approved security-maintenance plan. Artify360 3.0's exact native theme and host integration are unverified because the host source was not supplied.

## Audit attachments
- ORIGINAL-FILE-CHECK.csv: byte-level original source retention.
- FILE-INVENTORY.sha256: integrity manifest.
- MODULE-SCREEN-AUDIT.csv: every module's fixture, render and action definitions.
- SCREEN-RENDER-AUDIT.csv: 181 captured route checks.
- AUDIT-RUNTIME-RESULTS.txt: observed test results.
- MODULE-WALKTHROUGH.html: offline read-only captures.
- tests/screen_audit.mjs: portable audit reproduction harness.
