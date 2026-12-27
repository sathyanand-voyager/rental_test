# Expanded business workflows

All new operational modules use the original tenant-scoped registry, typed fields, version checks, central transaction handling and audit/outbox. Financial approvals remain explicit.

## 1. Demand-aware rental pricing
Create a Demand-based pricing policy with branch, vehicle group, low/high utilization thresholds, discount/uplift. A different maker-checker user approves. Only one approved policy per group/branch. The tariff engine compares overlapping confirmed bookings, active contracts and assigned trips with operational fleet capacity; applies capped demand modifier to cheapest day/week/month pricing. Customer-negotiated rates take precedence. This is a transparent rule engine, not a trained AI model. Advanced tools → Vehicle recommendations ranks eligible vehicles and excludes expired insurance/registration, service due and overlapping bookings. Availability check at actual confirmation is authoritative.

## 2. Leasing and subscription
Lease or subscription quotation: vehicle acquisition cost, residual, term (months), annual finance rate, monthly service, markup, security and kilometres. First-of-month dates required. Estimate monthly cost from straight-line depreciation plus finance charge on average invested capital plus service and markup. Quote totals calculated server-side. Submit, independent approve, accept within validity → linked draft contract with billing rate and term. Complete outbound inspection and deposit gate before activation. Draft does not reserve capacity; revalidate before handover. Run recurring worker for draft monthly invoices with immutable period key; finance posts and collects. Month start inclusive, end exclusive; cannot return an active recurring agreement early without approved termination. 

Lease/subscription amendment: create renewal, upgrade, downgrade or early termination record with next unbilled cycle, new rate/end and agreed commercial terms. Submit → independent approval → complete. Contract update, availability validation for added period, credit check, auditable record. Historic invoices remain unchanged. Early termination ends at next unbilled cycle; commercial termination penalty, proration and residual replacement effects are not automatically calculated. Future billing updates rate; initial contracted total is retained for audit.

## 3. Fleet acquisition and maintenance
Purchase from vendor → enter VIN, plate, purchase and statutory dates, residual and useful life in Fleet acquisition workflow. Submit → distinct approval → complete generates scoped vehicle and linked draft asset; finance activates asset under accounting policy. Supplier invoice is separate AP workflow and needs finance reconciliation. 
Breakdown or incident → Service call with resource and treatment → assign. Repair/tow produces linked draft maintenance job and updates incident to assigned. Approve job, reserve active workshop bay for job interval. Bay and work order overlap blocked. Start/complete maintenance through existing vehicle availability and cost controls. Complete slot after repair; record resolution and resolve service call. Roadside external service and vehicle change handled by separate linked business workflows; external partner status is reviewed through integration hub.

## 4. CRM and accounting
Loyalty ledger earns up to one point per whole currency unit of paid net invoice; one invoice cannot earn twice. Redeem only within balance; customer locked during posting. Monetary discount/voucher conversion is not automatic. Customer invoice statement shows gross, posted receipts, credits, deposit allocations and remaining balance. Custom report builder offers 11 allowlisted datasets with column selection, status and order control, capped result set and CSV. No arbitrary SQL; advanced chart, drill-down and workbook designer remain separate requirements.
 
## 5. External API
Integration hub manages 18 families with canonical JSON request schemas; safe automated routes select later approved domain events. Incoming partner booking is signature verified and stored in an idempotent inbox, then staff accepts to create ordinary booking request. All financial results require reconciliation. See INTEGRATION-API.md.

## Acceptance
Use tests/expanded.php to replay domain paths with synthetic records, then run real MySQL concurrency, negative path testing, multi-role business UAT, long-running billing/cutoff, cancellation and financial controls, browser testing and vendor sandbox certification. Do not infer production release from screen renders or test harness. Feature register explicitly separates tested local functionality, partial scenarios and remaining requirements.
