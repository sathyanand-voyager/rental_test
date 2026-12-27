# Advanced enterprise workflow extension — 21 December 2026

This extension preserves all 78 existing modules and adds 8 actual database-backed modules. Shared transactional domain logic is in app/enterprise_max.php. Reports are in app/enterprise_max_reports.php, using the existing role-scoped enterprise reporting UI and CSV export.

## Card chargeback management (`chargebacks`)
Fields: payment_id, amount, fee, reference, posting_on, reason.

Transitions: submit from draft, approve from submitted, reject from submitted, post from approved.

## Subscription billing suspension (`subscription_pauses`)
Fields: contract_id, starts_on, ends_on, reason.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Technician labour and job time (`technician_logs`)
Fields: work_order_id, employee_id, starts_at, ends_at, hourly_rate, notes.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Branch collection targets (`collection_targets`)
Fields: branch_id, starts_on, ends_on, amount.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Automatic chauffeur allocation (`driver_allocations`)
Fields: trip_id, notes, selected_driver_id.

Transitions: complete from draft.

## Vehicle geofence rules (`geofences`)
Fields: vehicle_id, name, latitude, longitude, radius_m.

Transitions: approve from draft, deactivate from approved.

## Telematics position register (`location_readings`)
Fields: vehicle_id, latitude, longitude, recorded_at, reference.

Transitions: post from draft.

## Paperless agreement acceptance (`agreement_acceptances`)
Fields: contract_id, terms, snapshot_hash, snapshot_payload.

Transitions: send from draft, cancel from draft/sent.

## Business rules and implementation
- Card chargeback: finance submits bank-confirmed debit, independent approval, post against original card receipt. Reopen invoice receivable for principal, separately record provider fee as expense, keep original payment and chargeback history. Partial cumulative reversals limited to the original receipt. Recovered chargeback or provider disputes not automatically processed; real provider mapping remains necessary.
- Subscription suspension waives whole future unbilled months while the vehicle remains allocated. No partial-month refund, automatic physical return or lease extension. Approved pauses cannot overlap. Billing audit records waiver and next cycle resumes.
- Technician labour: approval requires started/completed job and same-branch active employee, no overlapping approved time, no future entries. Internal labour report separate from posted payroll or job cost.
- Collection targets: branch and period rules, independent approval, aggregate direct posted receipts less posted card chargebacks; deposits and advance applications are not counted as new collections.
- Automatic allocation: approved/planned shift coverage, valid licence, no active conflicting trip, lowest trip count for day then stable driver ID, vehicle checked; existing lifecycle performs start/complete. Routing, driver rest regulations and live location dispatch not implemented.
- Geofence: approved circular area, signed decimal coordinates, spherical distance, exception per posted outside observation. No notification delivery or live GPS feed by default; only the posted location register. Use privacy controls and authorized fleet data only.
- Paperless acceptance: optional draft agreement acceptance request and customer portal explicit consent. Immutable terms JSON and SHA-256 stored; portal scopes user to customer, requires matching current snapshot, captures acceptance row, portal user and timestamp. Gate blocks activation if latest noncancelled request is unsigned or changed. Not a qualified digital signature, no external trust provider, and no jurisdiction-specific legal certification.
- Analytics: current payment behaviour flags, service threshold risk, historical maintenance cost baseline, contracted recurring revenue projection, collection attainment, labour, repeat customer activity, booking baseline, geofence exceptions, transaction review flags and chargebacks. These are deterministic reports, not AI predictions or probability scores. Forecasts assume stable rates or historical averages. Reports use date/filter semantics shown; credit balances are current, not historical as-of snapshots.
- API integration hub remains configurable canonical provisioning and authenticated message workflow. Provider-specific mapping, real-time feeds and certifications remain outstanding. Existing records may require customer portal provisioning and migration acceptance.

## Verification
Portable PHP 7.4.33/SQLite tests and captured server-rendered views are supplied. Production MySQL concurrency/migrations, browser workflows/security, legal/accounting approval, full native Artify360 3.0 integration and remaining internal functionality in the 310-item register are not complete.
