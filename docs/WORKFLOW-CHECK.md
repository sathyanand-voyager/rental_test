# Workflow check, 27 December 2026

107 workflows, 267 action buttons: 267 passed, 0 failed.

How: a test browser created a record on the screen and pressed each button, with the steps a user does in between (inspections, costs, billing run).
A pass means the normal path works. It does not cover every wrong input, every report figure, a real provider or live Artify360.

## Faults found and fixed

1. A verified traffic fine could not be billed: the agreement and customer fields were locked.
2. The Retire button on fixed assets always failed. It is removed; assets are retired through Asset disposal postings.
3. A spare-part requisition approved without a job card could not be issued.
4. An approved damage item could not take the note needed to dispute it.

## Rules staff need to know

- An agreement starts only after the check-out inspection.
- A deposit is refunded only after the agreement is closed or cancelled.
- Lease and subscription agreements start and end on the 1st; the next billing date equals the start date.
- Recurring billing runs from the schedule: php bin/scheduler.php (or the Run now button). It must have run before renewing or changing a lease.

## Added and checked today

- Online booking with sign-up, kiosk, scheduled job, price lists in other currencies: 29 automated checks and 26 browser checks, all passed. These include wrong links, a missing security token, hostile text and repeated guessing.
- Found and fixed while testing: the new settings page crashed on opening; record pages showed linked records as bare numbers.
- All test sets passed on SQLite, MariaDB 10.11, MySQL 8.0 and PHP 7.4 (MySQL 8 ran on PHP 8 tooling, not on 7.4).
- This was our own security check, not an independent security test.

## Results

| Area | Workflow | Actions | Result |
|---|---|---|---|
| Customer & sales | Customers | hold, release | PASS |
| Customer & sales | CRM leads & opportunities | qualify, quote, win, lose | PASS |
| Fleet | Vehicle | retire | PASS |
| Rental | Quotations | send, accept, reject | PASS |
| Rental | Rental Bookings | confirm, cancel, no show, checkout | PASS |
| Rental | Rental / lease / subscription agreements | activate, return, close, cancel | PASS |
| Rental | Check-out / check-in inspection | complete | PASS |
| Fleet | Branch vehicle transfers | approve, complete, cancel | PASS |
| Finance | Security deposits | hold, refund | PASS |
| Finance | Invoices & receivables | post, void | PASS |
| Finance | Receipts & allocations | post | PASS |
| Finance | Credit applications & approvals | submit, approve, reject | PASS |
| Finance | Collection cases & promises | promise, escalate, resolve | PASS |
| Finance | Invoice disputes | review, resolve, reject | PASS |
| Procurement | Purchase orders | submit, approve, receive, cancel | PASS |
| Workshop | Inventory movements | post | PASS |
| Workshop | Garage job cards & maintenance | approve, start, complete, cancel | PASS |
| Risk & compliance | Accidents & roadside assistance | assign, resolve | PASS |
| Risk & compliance | Insurance claims | submit, approve, reject, settle | PASS |
| Risk & compliance | Traffic fines & tolls | verify, bill, close | PASS |
| Transportation | Chauffeur dispatch & transfers | assign, start, complete, cancel | PASS |
| Customer & sales | Customer service & complaints | assign, resolve | PASS |
| Customer & sales | Marketing & loyalty campaigns | activate, close | PASS |
| Finance | Bank settlement reconciliation | match | PASS |
| Finance | Fleet / branch expenses | post | PASS |
| Transportation | Driver shifts & time register | complete | PASS |
| Fleet | Fleet disposal & sales | approve, sell | PASS |
| Rental | Rental extension requests | submit, approve, reject, complete | PASS |
| Accounting | Financial periods | close | PASS |
| Accounting | Manual journal vouchers | submit, approve, reject, post | PASS |
| Accounting | Supplier bills & payables | post, void | PASS |
| Accounting | Supplier payments | post | PASS |
| Finance | Customer credit notes | submit, approve, reject, post | PASS |
| Finance | Apply deposits to invoices | post | PASS |
| Rental | Agreement additional drivers | approve, activate, remove | PASS |
| Rental | Cross-branch return approvals | submit, approve, reject, complete | PASS |
| Rental | Replacement vehicle approvals | submit, approve, reject, complete | PASS |
| Accounting | Fixed assets and depreciation | activate | PASS |
| Accounting | Monthly depreciation vouchers | post | PASS |
| Finance | Cashier shifts | open, close | PASS |
| Administration | Employee register | deactivate | PASS |
| Administration | Staff attendance | approve | PASS |
| Rental | Online booking requests | approve, reject | PASS |
| Rental | Demand-based pricing policies | approve, deactivate | PASS |
| Rental | Lease and subscription quotations | submit, approve, accept, reject | PASS |
| Rental | Lease / subscription changes | submit, approve, complete, reject | PASS |
| Workshop | Workshop bays | deactivate | PASS |
| Workshop | Workshop bay reservations | confirm, complete, cancel | PASS |
| Customer & sales | Customer loyalty points ledger | post, cancel | PASS |
| Fleet | Fleet acquisition workflow | submit, approve, complete, reject | PASS |
| Customer & sales | Roadside and service call management | assign, resolve, cancel | PASS |
| Rental | Rental fee rules | approve, deactivate | PASS |
| Rental | Rental additional charges | submit, approve, reject | PASS |
| Finance | Advance / unallocated receipts | post, refund | PASS |
| Finance | Advance receipt allocations | post | PASS |
| Finance | Bad debt write-offs | submit, approve, reject, post | PASS |
| Finance | Supplemental debit notes | submit, approve, reject, post | PASS |
| Finance | Pro forma quotations | send, accept, reject | PASS |
| Credit & collections | Temporary credit limit approvals | submit, approve, reject, deactivate | PASS |
| Fleet | Fleet fuel consumption records | post | PASS |
| Procurement | Supplier price quotations | submit, approve, reject, complete | PASS |
| Workshop | Workshop warranty recovery | submit, approve, reject, settle | PASS |
| Fleet | Fleet residual value assessments | submit, approve, reject | PASS |
| Rental | Recurring agreement renewal proposals | send, accept, reject | PASS |
| Credit & collections | Collections legal referral | submit, approve, reject, resolve | PASS |
| Finance | Branch operating expense budgets | submit, approve, reject | PASS |
| Administration | Driver and employee overtime | submit, approve, reject | PASS |
| Finance | Asset disposal accounting | submit, approve, reject, post | PASS |
| Administration | User transaction approval limits | submit, approve, reject, deactivate | PASS |
| Finance | Card chargeback management | submit, approve, reject, post | PASS |
| Rental | Subscription billing suspension | submit, approve, reject | PASS |
| Workshop | Technician labour and job time | submit, approve, reject | PASS |
| Finance | Branch collection targets | submit, approve, reject | PASS |
| Transportation | Automatic chauffeur allocation | complete | PASS |
| Fleet | Vehicle geofence rules | approve, deactivate | PASS |
| Fleet | Telematics position register | post | PASS |
| Rental | Paperless agreement acceptance | send, cancel | PASS |
| Workshop | Workshop enquiry | convert, cancel | PASS |
| Workshop | Service reminders | contact, book, done, ignore | PASS |
| Workshop | Mechanics | deactivate, activate | PASS |
| Workshop | Spare requisition | approve, cancel, issue | PASS |
| Rental | Vehicle readiness | ready | PASS |
| Rental | Delivery & collection | dispatch, arrive, cancel | PASS |
| Administration | General masters | deactivate, activate | PASS |
| Administration | Geographic Data | deactivate, activate | PASS |
| Administration | Attributes | deactivate, activate | PASS |
| Rental | Rental Pricing | activate, cancel | PASS |
| Rental | Pricing items | deactivate, activate | PASS |
| Rental | Standard charges | deactivate, activate | PASS |
| Rental | Legacy rental pricing | deactivate, activate | PASS |
| Rental | Season, weekend & one-way pricing | deactivate, activate | PASS |
| Rental | Rental extras & cover | deactivate, activate | PASS |
| Rental | Extras on agreements | remove | PASS |
| Rental | Damage approval | approve, waive, dispute, bill | PASS |
| Customer & sales | Brokers & agents | deactivate, activate | PASS |
| Finance | Broker commissions | approve, pay | PASS |
| Rental | Waitlist | offer, fulfil, cancel | PASS |
| Administration | Dropdown lists | deactivate, activate | PASS |
| Administration | Invoice, quotation & agreement styles | deactivate, activate | PASS |
| Administration | Promo codes | deactivate, activate | PASS |
| Finance | Petty cash & drawer movements | post | PASS |
| Sales | Customer addresses | deactivate, activate | PASS |
| Workshop | Customer feedback | deactivate, activate | PASS |
| Workshop | Customer complaints | start, resolve | PASS |
| Finance | Currencies | deactivate, activate | PASS |
| Finance | Cheque register | deposit, clear, bounce | PASS |
| Procurement | Vehicle tenders | open, award, cancel | PASS |
