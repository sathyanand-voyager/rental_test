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
