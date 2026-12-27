# Software Requirements Specification — standalone Artify360 Mobility

Developer review release. Requirements baseline is requirements-baseline.md. FEATURE_COVERAGE.csv identifies all 310 extracted architecture/functionality items; no unsupported requirement is silently marked complete.

Current register: 26 PARTIAL_UAT_REQUIRED, 39 HOST_OR_PROVIDER_REQUIRED, 83 CODE_PRESENT_UAT_REQUIRED, 89 BACKLOG, 58 PARTIAL_UNTESTED, 5 PORTABLE_PATH_TESTED, 10 ARCHITECTURE_DECISION.

## Actors and shared guarantees
Administrator, sales, operations, credit, finance, workshop, auditor, separately authenticated portal customer. Tenant-wide roles and branch-linked records; per-branch/field-level access remains a release gate. All record mutations validate fields and references, use state version, transaction and audit, and invoke registered domain effects. For portal: only scoped customer reads and booking request writes.

## M01 — Branches

Module route: ?page=module&module=branches. Staff roles: admin, admin; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| code | text | Yes |
| name | text | Yes |
| address | long | No |
| phone | text | No |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M02 — Customers & corporate accounts

Module route: ?page=module&module=customers. Staff roles: admin, sales, operations, credit; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| kind | enum(individual,corporate) | Yes |
| email | text | No |
| phone | text | No |
| document_ref | text | No |
| document_expiry | date | No |
| credit_limit | decimal | Yes |
| payment_days | int | Yes |
| billing_address | long | No |
| portal_enabled | enum(no,yes) | No |

States: active, hold, inactive. Initial: active.

- hold: from active.
- release: from hold.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M03 — Drivers & chauffeurs

Module route: ?page=module&module=drivers. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| customer_id | ref(customers) | No |
| licence_no | text | Yes |
| licence_expiry | date | Yes |
| phone | text | No |
| employee_ref | text | No |
| employee_id | ref(employees) | No |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M04 — CRM leads & opportunities

Module route: ?page=module&module=leads. Staff roles: admin, sales; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | No |
| name | text | Yes |
| contact | text | No |
| source | text | No |
| expected_value | decimal | Yes |
| follow_up | date | No |
| notes | long | No |

States: new, qualified, quoted, won, lost. Initial: new.

- qualify: from new.
- quote: from qualified.
- win: from quoted.
- lose: from new, qualified, quoted.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M05 — Vehicle groups

Module route: ?page=module&module=vehicle_groups. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| category | text | Yes |
| seats | int | Yes |
| daily_rate | decimal | Yes |
| weekly_rate | decimal | Yes |
| monthly_rate | decimal | Yes |
| included_km | int | Yes |
| excess_km_rate | decimal | Yes |
| deposit | decimal | Yes |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M06 — Vehicle register

Module route: ?page=module&module=vehicles. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| branch_id | ref(branches) | Yes |
| group_id | ref(vehicle_groups) | Yes |
| vin | text | Yes |
| plate | text | Yes |
| make | text | Yes |
| model | text | Yes |
| model_year | int | Yes |
| odometer | int | Yes |
| purchase_cost | decimal | Yes |
| purchase_date | date | Yes |
| registration_expiry | date | Yes |
| insurance_expiry | date | Yes |
| service_due_date | date | No |
| service_due_km | int | No |

States: available, reserved, on_rent, maintenance, retired. Initial: available.

- retire: from available.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M07 — Rate cards & promotions

Module route: ?page=module&module=rates. Staff roles: admin, sales, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| group_id | ref(vehicle_groups) | Yes |
| branch_id | ref(branches) | No |
| customer_id | ref(customers) | No |
| name | text | Yes |
| valid_from | date | Yes |
| valid_to | date | Yes |
| daily_rate | decimal | Yes |
| weekly_rate | decimal | Yes |
| monthly_rate | decimal | Yes |
| included_km | int | Yes |
| excess_km_rate | decimal | Yes |
| deposit | decimal | Yes |
| priority | int | Yes |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M08 — Quotations

Module route: ?page=module&module=quotes. Staff roles: admin, sales, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| group_id | ref(vehicle_groups) | Yes |
| branch_id | ref(branches) | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| quoted_total | decimal | Yes |
| valid_until | date | Yes |
| notes | long | No |

States: draft, sent, accepted, rejected. Initial: draft.

- send: from draft.
- accept: from sent.
- reject: from draft, sent.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M09 — Reservations & availability

Module route: ?page=module&module=reservations. Staff roles: admin, operations, sales; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| vehicle_id | ref(vehicles) | Yes |
| branch_id | ref(branches) | Yes |
| quote_id | ref(quotes) | No |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| channel | enum(direct,web,agent,corporate) | Yes |
| notes | long | No |

States: draft, confirmed, cancelled, checked_out, no_show. Initial: draft.

- confirm: from draft.
- cancel: from draft, confirmed.
- no_show: from confirmed.
- checkout: from confirmed.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M10 — Rental / lease / subscription agreements

Module route: ?page=module&module=contracts. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| vehicle_id | ref(vehicles) | Yes |
| branch_id | ref(branches) | Yes |
| reservation_id | ref(reservations) | No |
| kind | enum(rental,lease,subscription) | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| rate_total | decimal | Yes |
| deposit_required | decimal | Yes |
| included_km | int | Yes |
| excess_km_rate | decimal | Yes |
| next_bill_date | date | No |
| period_rate | decimal | No |
| out_odometer | int | Yes |
| in_odometer | int | No |
| extra_charges | decimal | No |
| notes | long | No |
| replacement_km | int | No |
| return_branch_id | ref(branches) | No |

States: draft, active, returned, closed, cancelled. Initial: draft.

- activate: from draft.
- return: from active.
- close: from returned.
- cancel: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M11 — Check-out / check-in inspection

Module route: ?page=module&module=inspections. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | Yes |
| direction | enum(out,in) | Yes |
| odometer | int | Yes |
| fuel_percent | int | Yes |
| condition_notes | long | Yes |
| photo_reference | text | No |
| signed_reference | text | No |

States: draft, completed. Initial: draft.

- complete: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M12 — Branch vehicle transfers

Module route: ?page=module&module=transfers. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| from_branch_id | ref(branches) | Yes |
| to_branch_id | ref(branches) | Yes |
| requested_on | date | Yes |
| odometer | int | Yes |
| notes | long | No |

States: draft, approved, completed, cancelled. Initial: draft.

- approve: from draft.
- complete: from approved.
- cancel: from draft, approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M13 — Security deposits

Module route: ?page=module&module=deposits. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| contract_id | ref(contracts) | Yes |
| amount | decimal | Yes |
| method | enum(cash,bank,card,other) | Yes |
| reference | text | Yes |
| received_on | date | Yes |

States: draft, held, refunded, allocated. Initial: draft.

- hold: from draft.
- refund: from held.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M14 — Invoices & receivables

Module route: ?page=module&module=invoices. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| contract_id | ref(contracts) | No |
| branch_id | ref(branches) | Yes |
| description | long | Yes |
| subtotal | decimal | Yes |
| tax_percent | decimal | Yes |
| issued_on | date | Yes |
| due_on | date | Yes |
| source_key | text | No |

States: draft, posted, paid, void, credited. Initial: draft.

- post: from draft.
- void: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M15 — Receipts & allocations

Module route: ?page=module&module=payments. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| invoice_id | ref(invoices) | Yes |
| amount | decimal | Yes |
| method | enum(cash,bank,card,other) | Yes |
| reference | text | Yes |
| received_on | date | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M16 — Credit applications & approvals

Module route: ?page=module&module=credit_reviews. Staff roles: admin, credit; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| requested_limit | decimal | Yes |
| payment_days | int | Yes |
| risk | enum(low,medium,high) | Yes |
| reason | long | Yes |
| review_date | date | Yes |

States: draft, submitted, approved, rejected. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M17 — Collection cases & promises

Module route: ?page=module&module=collections. Staff roles: admin, credit, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| invoice_id | ref(invoices) | Yes |
| owner | text | Yes |
| next_follow_up | date | Yes |
| promise_date | date | No |
| promise_amount | decimal | No |
| notes | long | Yes |

States: open, promised, escalated, resolved. Initial: open.

- promise: from open, escalated.
- escalate: from open, promised.
- resolve: from open, promised, escalated.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M18 — Invoice disputes

Module route: ?page=module&module=disputes. Staff roles: admin, credit, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| invoice_id | ref(invoices) | Yes |
| reason | long | Yes |
| disputed_amount | decimal | Yes |
| resolution | long | No |
| opened_on | date | Yes |

States: open, review, resolved, rejected. Initial: open.

- review: from open.
- resolve: from review.
- reject: from review.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M19 — Suppliers & service providers

Module route: ?page=module&module=vendors. Staff roles: admin, workshop, operations, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| kind | enum(dealer,garage,parts,insurance,fuel,other) | Yes |
| email | text | No |
| phone | text | No |
| payment_days | int | Yes |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M20 — Spare parts catalogue

Module route: ?page=module&module=parts. Staff roles: admin, workshop; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| sku | text | Yes |
| name | text | Yes |
| unit_cost | decimal | Yes |
| reorder_level | int | Yes |
| branch_id | ref(branches) | Yes |

States: active, inactive. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M21 — Purchase orders

Module route: ?page=module&module=purchase_orders. Staff roles: admin, workshop, operations, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vendor_id | ref(vendors) | Yes |
| branch_id | ref(branches) | Yes |
| part_id | ref(parts) | No |
| description | long | Yes |
| quantity | int | Yes |
| unit_cost | decimal | Yes |
| expected_on | date | Yes |

States: draft, submitted, approved, received, cancelled. Initial: draft.

- submit: from draft.
- approve: from submitted.
- receive: from approved.
- cancel: from draft, submitted.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M22 — Inventory movements

Module route: ?page=module&module=stock_moves. Staff roles: admin, workshop; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| part_id | ref(parts) | Yes |
| move_kind | enum(receipt,issue,adjust_in,adjust_out) | Yes |
| quantity | int | Yes |
| reference | text | Yes |
| job_id | ref(work_orders) | No |
| move_date | date | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M23 — Garage job cards & maintenance

Module route: ?page=module&module=work_orders. Staff roles: admin, workshop; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| vendor_id | ref(vendors) | No |
| kind | enum(preventive,repair,damage,inspection) | Yes |
| description | long | Yes |
| estimated_cost | decimal | Yes |
| actual_cost | decimal | No |
| scheduled_on | date | Yes |
| completed_on | date | No |
| next_service_date | date | No |
| next_service_km | int | No |
| technician | text | No |

States: draft, approved, in_progress, completed, cancelled. Initial: draft.

- approve: from draft.
- start: from approved.
- complete: from in_progress.
- cancel: from draft, approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M24 — Insurance policies

Module route: ?page=module&module=insurance. Staff roles: admin, operations, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| vendor_id | ref(vendors) | Yes |
| policy_no | text | Yes |
| starts_on | date | Yes |
| expires_on | date | Yes |
| premium | decimal | Yes |
| excess | decimal | Yes |
| coverage | long | No |

States: active, expired. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M25 — Accidents & roadside assistance

Module route: ?page=module&module=incidents. Staff roles: admin, operations, workshop; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| contract_id | ref(contracts) | No |
| kind | enum(accident,breakdown,theft,total_loss,damage) | Yes |
| incident_at | datetime | Yes |
| description | long | Yes |
| reference | text | No |
| estimate | decimal | No |

States: open, assigned, resolved. Initial: open.

- assign: from open.
- resolve: from assigned.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M26 — Insurance claims

Module route: ?page=module&module=claims. Staff roles: admin, finance, workshop; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| incident_id | ref(incidents) | Yes |
| policy_id | ref(insurance) | Yes |
| claim_ref | text | Yes |
| claim_amount | decimal | Yes |
| settled_amount | decimal | No |
| notes | long | No |

States: draft, submitted, approved, rejected, settled. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- settle: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M27 — Traffic fines & tolls

Module route: ?page=module&module=fines. Staff roles: admin, operations, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| contract_id | ref(contracts) | No |
| customer_id | ref(customers) | No |
| external_ref | text | Yes |
| violation_at | datetime | Yes |
| amount | decimal | Yes |
| description | long | Yes |

States: new, verified, billed, closed. Initial: new.

- verify: from new.
- bill: from verified.
- close: from verified, billed.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M28 — Chauffeur dispatch & transfers

Module route: ?page=module&module=trips. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| driver_id | ref(drivers) | Yes |
| vehicle_id | ref(vehicles) | Yes |
| branch_id | ref(branches) | Yes |
| pickup | text | Yes |
| destination | text | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| quoted_amount | decimal | Yes |
| notes | long | No |

States: draft, assigned, in_progress, completed, cancelled. Initial: draft.

- assign: from draft.
- start: from assigned.
- complete: from in_progress.
- cancel: from draft, assigned.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M29 — Document & expiry register

Module route: ?page=module&module=documents. Staff roles: admin, operations, credit, sales, workshop, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| entity_kind | enum(customer,vehicle,contract,employee,supplier) | Yes |
| reference | text | Yes |
| document_type | text | Yes |
| secure_location | text | Yes |
| expires_on | date | No |
| notes | long | No |

States: active, expired. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M30 — Customer service & complaints

Module route: ?page=module&module=tickets. Staff roles: admin, sales, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| subject | text | Yes |
| description | long | Yes |
| priority | enum(low,normal,high) | Yes |
| assigned_to | text | Yes |
| due_on | date | Yes |

States: open, in_progress, resolved. Initial: open.

- assign: from open.
- resolve: from in_progress.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M31 — Marketing & loyalty campaigns

Module route: ?page=module&module=campaigns. Staff roles: admin, sales; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| starts_on | date | Yes |
| ends_on | date | Yes |
| discount_percent | decimal | Yes |
| description | long | Yes |

States: draft, active, closed. Initial: draft.

- activate: from draft.
- close: from active.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M32 — Bank settlement reconciliation

Module route: ?page=module&module=bank_lines. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| reference | text | Yes |
| received_on | date | Yes |
| amount | decimal | Yes |
| payment_id | ref(payments) | No |
| notes | long | No |

States: unmatched, matched. Initial: unmatched.

- match: from unmatched.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M33 — Fleet / branch expenses

Module route: ?page=module&module=expenses. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| branch_id | ref(branches) | Yes |
| vehicle_id | ref(vehicles) | No |
| vendor_id | ref(vendors) | No |
| category | enum(fuel,repair,insurance,registration,other) | Yes |
| amount | decimal | Yes |
| expense_on | date | Yes |
| reference | text | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M34 — Driver shifts & time register

Module route: ?page=module&module=shifts. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| driver_id | ref(drivers) | Yes |
| branch_id | ref(branches) | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| notes | long | No |

States: planned, completed. Initial: planned.

- complete: from planned.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M35 — Fleet disposal & sales

Module route: ?page=module&module=disposals. Staff roles: admin, operations, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| buyer | text | Yes |
| expected_value | decimal | Yes |
| sale_value | decimal | No |
| sale_date | date | No |
| notes | long | No |

States: draft, approved, sold. Initial: draft.

- approve: from draft.
- sell: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M36 — Rental extension requests

Module route: ?page=module&module=extensions. Staff roles: admin, operations, credit; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | Yes |
| new_end | datetime | Yes |
| reason | long | Yes |

States: draft, submitted, approved, rejected, completed. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- complete: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M37 — Financial periods

Module route: ?page=module&module=financial_periods. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| name | text | Yes |
| starts_on | date | Yes |
| ends_on | date | Yes |

States: open, closed. Initial: open.

- close: from open.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M38 — Chart of accounts

Module route: ?page=module&module=ledger_accounts. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| code | text | Yes |
| name | text | Yes |
| account_class | enum(asset,liability,equity,revenue,expense) | Yes |

States: active. Initial: active.


Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M39 — Manual journal vouchers

Module route: ?page=module&module=manual_journals. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| debit_account_id | ref(ledger_accounts) | Yes |
| credit_account_id | ref(ledger_accounts) | Yes |
| amount | decimal | Yes |
| posting_on | date | Yes |
| description | long | Yes |

States: draft, submitted, approved, posted, rejected. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- post: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M40 — Supplier bills & payables

Module route: ?page=module&module=supplier_bills. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vendor_id | ref(vendors) | Yes |
| branch_id | ref(branches) | Yes |
| purchase_order_id | ref(purchase_orders) | No |
| supplier_reference | text | Yes |
| subtotal | decimal | Yes |
| tax_percent | decimal | Yes |
| issued_on | date | Yes |
| due_on | date | Yes |
| description | long | Yes |

States: draft, posted, paid, void. Initial: draft.

- post: from draft.
- void: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M41 — Supplier payments

Module route: ?page=module&module=supplier_payments. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| supplier_bill_id | ref(supplier_bills) | Yes |
| amount | decimal | Yes |
| method | enum(cash,bank,card,other) | Yes |
| reference | text | Yes |
| paid_on | date | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M42 — Customer credit notes

Module route: ?page=module&module=credit_notes. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| invoice_id | ref(invoices) | Yes |
| amount | decimal | Yes |
| reason | long | Yes |
| issued_on | date | Yes |

States: draft, submitted, approved, posted, rejected. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- post: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M43 — Apply deposits to invoices

Module route: ?page=module&module=deposit_allocations. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| deposit_id | ref(deposits) | Yes |
| invoice_id | ref(invoices) | Yes |
| amount | decimal | Yes |
| allocated_on | date | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M44 — Agreement additional drivers

Module route: ?page=module&module=additional_drivers. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | Yes |
| driver_id | ref(drivers) | Yes |
| fee | decimal | Yes |
| notes | long | No |

States: draft, approved, active, removed. Initial: draft.

- approve: from draft.
- activate: from approved.
- remove: from active.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M45 — Cross-branch return approvals

Module route: ?page=module&module=return_branches. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | Yes |
| return_branch_id | ref(branches) | Yes |
| fee | decimal | Yes |
| reason | long | Yes |

States: draft, submitted, approved, completed, rejected. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- complete: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M46 — Replacement vehicle approvals

Module route: ?page=module&module=vehicle_exchanges. Staff roles: admin, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | Yes |
| replacement_vehicle_id | ref(vehicles) | Yes |
| old_odometer | int | Yes |
| new_odometer | int | Yes |
| old_condition | long | Yes |
| new_condition | long | Yes |
| reason | long | Yes |

States: draft, submitted, approved, completed, rejected. Initial: draft.

- submit: from draft.
- approve: from submitted.
- reject: from submitted.
- complete: from approved.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M47 — Fixed assets and depreciation

Module route: ?page=module&module=fixed_assets. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| vehicle_id | ref(vehicles) | Yes |
| name | text | Yes |
| acquired_on | date | Yes |
| cost | decimal | Yes |
| residual | decimal | Yes |
| useful_months | int | Yes |

States: draft, active, retired. Initial: draft.

- activate: from draft.
- retire: from active.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M48 — Monthly depreciation vouchers

Module route: ?page=module&module=depreciations. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| asset_id | ref(fixed_assets) | Yes |
| period_on | date | Yes |

States: draft, posted. Initial: draft.

- post: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M49 — Cashier shifts

Module route: ?page=module&module=cash_sessions. Staff roles: admin, finance; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| branch_id | ref(branches) | Yes |
| opening_balance | decimal | Yes |
| opened_on | date | Yes |
| closing_count | decimal | No |
| closed_on | date | No |

States: draft, open, closed. Initial: draft.

- open: from draft.
- close: from open.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M50 — Employee register

Module route: ?page=module&module=employees. Staff roles: admin, admin; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| branch_id | ref(branches) | Yes |
| name | text | Yes |
| employee_no | text | Yes |
| job_title | text | Yes |
| joined_on | date | Yes |
| email | text | No |

States: active, inactive. Initial: active.

- deactivate: from active.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M51 — Staff attendance

Module route: ?page=module&module=attendance. Staff roles: admin, admin; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| employee_id | ref(employees) | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| notes | long | No |

States: draft, approved. Initial: draft.

- approve: from draft.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## M52 — Online booking requests

Module route: ?page=module&module=booking_requests. Staff roles: admin, sales, operations; Auditor read only. UI supports list, filter, record detail and authorized field editing and transitions.

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | Yes |
| group_id | ref(vehicle_groups) | Yes |
| branch_id | ref(branches) | Yes |
| starts_at | datetime | Yes |
| ends_at | datetime | Yes |
| notes | long | No |
| vehicle_id | ref(vehicles) | No |

States: new, approved, rejected. Initial: new.

- approve: from new.
- reject: from new.

Acceptance: create valid data, reject missing/invalid input, foreign tenant references, insufficient permissions and stale versions; verify each applicable transaction side effect per architecture and UAT. Sign off feature-specific gaps and cross-module changes before release.

## Nonfunctional requirements
- Agree concurrency and data volume; test p95 response time, locking and retry behavior.
- Test TLS, authentication, access controls, file security, data classification, vulnerability management, encryption and audited backup restore.
- Finance and rental stakeholders approve all rate, tax, ledger, billing, deposit, cancellation and inventory rules.
- All missing baseline requirements implemented or contractually excluded before production.


# Expanded release: additional operational modules

See ADVANCED-WORKFLOWS.md and INTEGRATION-API.md. These are executable additions with bounded workflows.

## Demand-based pricing policies (yield_policies)
Roles: admin, sales

| Field | Type | Required |
|---|---|---|
| group_id | ref(vehicle_groups) | True |
| branch_id | ref(branches) | True |
| name | text | True |
| low_threshold | int | True |
| high_threshold | int | True |
| discount_percent | decimal | True |
| uplift_percent | decimal | True |

Transitions: approve, deactivate

## Lease and subscription quotations (lease_offers)
Roles: admin, sales, operations

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | True |
| vehicle_id | ref(vehicles) | True |
| branch_id | ref(branches) | True |
| kind | enum(lease,subscription) | True |
| starts_on | date | True |
| months | int | True |
| vehicle_cost | decimal | True |
| residual_value | decimal | True |
| annual_rate | decimal | True |
| monthly_service | decimal | True |
| markup_percent | decimal | True |
| deposit_required | decimal | True |
| monthly_km | int | True |
| excess_km_rate | decimal | True |
| valid_until | date | True |
| monthly_quote | decimal | False |
| total_quote | decimal | False |
| contract_id | ref(contracts) | False |

Transitions: submit, approve, accept, reject

## Lease / subscription changes (lease_amendments)
Roles: admin, operations, finance

| Field | Type | Required |
|---|---|---|
| contract_id | ref(contracts) | True |
| reason | enum(renewal,upgrade,downgrade,early_termination) | True |
| effective_on | date | True |
| new_ends_on | date | True |
| new_period_rate | decimal | True |
| notes | long | True |

Transitions: submit, approve, complete, reject

## Workshop bays (garage_bays)
Roles: admin, workshop

| Field | Type | Required |
|---|---|---|
| branch_id | ref(branches) | True |
| name | text | True |
| kind | enum(service,repair,inspection,bodyshop) | True |

Transitions: deactivate

## Workshop bay reservations (garage_slots)
Roles: admin, workshop

| Field | Type | Required |
|---|---|---|
| bay_id | ref(garage_bays) | True |
| work_order_id | ref(work_orders) | True |
| starts_at | datetime | True |
| ends_at | datetime | True |

Transitions: confirm, complete, cancel

## Customer loyalty points ledger (loyalty_entries)
Roles: admin, sales

| Field | Type | Required |
|---|---|---|
| customer_id | ref(customers) | True |
| invoice_id | ref(invoices) | False |
| kind | enum(earn,redeem) | True |
| points | int | True |
| reference | text | True |

Transitions: post, cancel

## Fleet acquisition workflow (vehicle_acquisitions)
Roles: admin, operations, finance

| Field | Type | Required |
|---|---|---|
| vendor_id | ref(vendors) | True |
| branch_id | ref(branches) | True |
| group_id | ref(vehicle_groups) | True |
| vin | text | True |
| plate | text | True |
| make | text | True |
| model | text | True |
| model_year | int | True |
| odometer | int | True |
| purchase_cost | decimal | True |
| purchase_date | date | True |
| registration_expiry | date | True |
| insurance_expiry | date | True |
| residual | decimal | True |
| useful_months | int | True |
| vehicle_id | ref(vehicles) | False |
| asset_id | ref(fixed_assets) | False |

Transitions: submit, approve, complete, reject

## Roadside and service call management (service_calls)
Roles: admin, operations, workshop

| Field | Type | Required |
|---|---|---|
| incident_id | ref(incidents) | True |
| treatment | enum(repair,tow,vehicle_exchange,roadside_assistance) | True |
| vendor_id | ref(vendors) | False |
| assigned_resource | text | True |
| estimated_arrival | datetime | True |
| scheduled_on | date | True |
| estimated_cost | decimal | True |
| resolution | long | False |
| work_order_id | ref(work_orders) | False |

Transitions: assign, resolve, cancel


# Enterprise extension
# Enterprise workflow extension — 21 December 2026

The 18 additional registry modules below use the common PHP workflow engine, tenant-scoped tables, audit records and configured state transitions. The implementation resides in app/enterprise_plus.php, app/enterprise_reports.php, app/domain.php and app/enterprise.php; module controllers use these shared services, not duplicated business logic.

## Rental fee rules (`rental_fee_policies`)
Fields: branch_id, group_id, grace_minutes, late_hourly, fuel_percent_rate, name.

Transitions: approve from draft, deactivate from approved.

## Rental additional charges (`rental_charge_lines`)
Fields: contract_id, kind, amount, reason.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Advance / unallocated receipts (`advance_receipts`)
Fields: customer_id, amount, method, reference, received_on.

Transitions: post from draft, refund from posted.

## Advance receipt allocations (`advance_allocations`)
Fields: receipt_id, invoice_id, amount, allocated_on.

Transitions: post from draft.

## Bad debt write-offs (`bad_debts`)
Fields: invoice_id, amount, posting_on, reason.

Transitions: submit from draft, approve from submitted, reject from submitted, post from approved.

## Supplemental debit notes (`debit_notes`)
Fields: invoice_id, net_amount, issued_on, reason, new_invoice_id.

Transitions: submit from draft, approve from submitted, reject from submitted, post from approved.

## Pro forma quotations (`proforma_invoices`)
Fields: customer_id, branch_id, contract_id, subtotal, tax_percent, valid_until, description, invoice_id.

Transitions: send from draft, accept from sent, reject from sent.

## Temporary credit limit approvals (`credit_exceptions`)
Fields: customer_id, temporary_limit, valid_from, valid_to, reason.

Transitions: submit from draft, approve from submitted, reject from submitted, deactivate from approved.

## Fleet fuel consumption records (`fuel_logs`)
Fields: vehicle_id, vendor_id, recorded_on, odometer, litres, total_cost, reference, expense_id.

Transitions: post from draft.

## Supplier price quotations (`supplier_quotes`)
Fields: vendor_id, part_id, unit_cost, quantity, valid_until, delivery_on, reference, purchase_order_id.

Transitions: submit from draft, approve from submitted, reject from submitted, complete from approved.

## Workshop warranty recovery (`warranty_claims`)
Fields: work_order_id, vendor_id, claim_ref, claimed_amount, approved_amount, notes.

Transitions: submit from draft, approve from submitted, reject from submitted, settle from approved.

## Fleet residual value assessments (`residual_valuations`)
Fields: vehicle_id, valued_on, market_value, source, notes.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Recurring agreement renewal proposals (`renewal_proposals`)
Fields: contract_id, current_end, proposed_end, monthly_rate, valid_until, amendment_id.

Transitions: send from draft, accept from sent, reject from draft/sent.

## Collections legal referral (`collection_cases`)
Fields: collection_id, reference, owner, next_review_on, reason, resolution.

Transitions: submit from draft, approve from submitted, reject from submitted, resolve from approved.

## Branch operating expense budgets (`branch_budgets`)
Fields: branch_id, category, starts_on, ends_on, amount.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Driver and employee overtime (`overtime_records`)
Fields: attendance_id, standard_minutes, hourly_rate, multiplier_percent, overtime_minutes, overtime_amount.

Transitions: submit from draft, approve from submitted, reject from submitted.

## Asset disposal accounting (`asset_disposal_postings`)
Fields: disposal_id, asset_id, posting_on, receipt_reference.

Transitions: submit from draft, approve from submitted, reject from submitted, post from approved.

## User transaction approval limits (`approval_limits`)
Fields: user_id, module_name, maximum_amount.

Transitions: submit from draft, approve from submitted, reject from submitted, deactivate from approved.

## Cross-module workflows
- Rental fee policy → agreement snapshot on activation → return inspection late/fuel calculation → approved additional charges → final invoice → ledger and collections.
- Advance receipt → liability ledger → allocation to posted invoice → accounts receivable reduction. Pro forma acceptance produces draft invoice. Debit note generates supplementary invoice; writeoff requires independent approval.
- Supplier quotation → approved selection → draft PO. Fuel entry → draft expense. Overtime from approved attendance. Credit exceptions expire by date. Renewal sweep produces idempotent draft proposal; review termination and amendments before acceptance.
- Fleet acquisition → fixed asset activation → sale → verified receipt/derecognition → gain or loss and retired asset. Sale accounting assumes a verified bank receipt; tax, instalments and refunds need separate statutory configuration.
- Per-user approval ceilings constrain mapped amount fields on approve; they are not comprehensive field-level or branch-level authorization. Known-user login audit records do not replace security monitoring.
- 16 enterprise reports, role checks, CSV export and incoming receipt CSV import. Suggestions do not automatically reconcile bank statement lines. Fleet contribution is direct operating contribution, not full profitability. Reports use selected date windows or current state as labeled.
- Integration hub remains canonical adapter provisioning; no live provider credentials or provider-specific production connectors included.

## Verification and outstanding acceptance
See RELEASE-VERIFICATION.md and the complete FEATURE_COVERAGE.csv. This is a standalone developer release; exact CARPRO parity and Artify360 3.0 host integration have not been established. PHP 7.4 is a legacy runtime. Actual MySQL concurrency, all-browser UAT, security, provider mapping and remaining internal backlog require work. 


# Advanced enterprise extension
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
