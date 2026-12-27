# Mandatory acceptance test plan — not executed
Record evidence, actual result, tester/date on every test. Do not mark passed based on the presence of code.
| Case | Setup / action | Expected |
|---|---|---|
| UAT-01 | provision two companies, use an ID from company B while logged in A | No cross-company access, including via API and references |
| UAT-02 | unauthenticated, tampered CSRF, expired session, wrong role | Requests denied |
| UAT-03 | create branch, vehicle group, vehicle, individual customer; quote 1/7/30-day periods | Rate matches applicable tariff and period mix |
| UAT-04 | simultaneously confirm same vehicle overlapping reservations from two sessions | Only one confirms, no conflicting committed contract |
| UAT-05 | confirm booking, checkout, complete outbound inspection, hold deposit, activate | Draft contract linked to booking; plate on rent; blocked if missing inspection or deposit |
| UAT-06 | attempt expired licence/registration/insurance and credit limit breach | Appropriate operation blocked |
| UAT-07 | complete return inspection with lower odometer, then correct reading | First rejected; corrected return releases vehicle |
| UAT-08 | close returned rental twice | One draft invoice, correct base, mileage and extra amounts |
| UAT-09 | post invoice, pay partially then remaining balance | Accurate ageing/receivables, final status paid; overpayment rejected |
| UAT-10 | same maker approves credit or PO; then distinct authorized maker | Self-approval rejected, second user succeeds |
| UAT-11 | create monthly lease/subscription and run scheduler twice | One draft per due date; no duplicate |
| UAT-12 | transfer vehicle with conflicting forward reservation | Block; eligible transfer changes location |
| UAT-13 | workshop start/completion and insufficient stock issue | Vehicle unavailable during repair; issue rejected if stock low |
| UAT-14 | approved PO received twice | Single posted stock movement |
| UAT-15 | verified fine associated with matching contract/customer | Creates single draft; wrong allocation blocked |
| UAT-16 | same chauffeur overlapping trips | Rejected; completed trip releases vehicle and creates draft invoice |
| UAT-17 | bank line matched twice to a receipt | Second match fails |
| UAT-18 | CSV formula cells and HTML injection | Export neutralizes formula; UI escapes HTML |
| UAT-19 | user modifies record from two stale browser tabs | Version check rejects stale write |
| UAT-20 | recurring/reminder outbox, provider failure/retry | No duplicate invoices or reminders; provider delivery adapter required |
| UAT-21 | restore backup and reconcile posted invoices, stock, active rentals, deposits | Counts and balances match; rollback rehearsed |
| UAT-22 | all missing requirements in FEATURE_COVERAGE.csv | Implement, trace to tests, pass independently |
| UAT-23 | native host theme, SSO, canonical finance, users and branch security | Host staging integration and visual approval required |
| UAT-24 | load, penetration and concurrency testing on target PHP/MySQL | Meets agreed SLA and security acceptance, no critical findings |

## Additional standalone release UAT
- Provision portal account, verify separate cookie/identity, submit booking request, staff allocate matching vehicle, reject cross-account request manipulation. Verify corporate delegated identities only after requirements finalised.
- Verify open period versus closed period; concurrent postings, no duplicate journal source; trial balance must net zero; reconcile AR, AP and deposit liability control balances.
- Verify approved partial and full gross credit note and original-tax rounding; paid-invoice corrections must remain blocked until dedicated reversal/refund process implemented.
- Verify supplier bill and payment, duplicate PO invoice prevention, inventory costing/reconciliation and purchase price variances.
- Verify fixed asset acquisition basis and period depreciation; disposition/reversal and residual value accounting require financial integration.
- Verify approved replacement and accumulated segment mileage, additional drivers, driver document expiration, cross-branch return and fee, vehicle status and handover inspections. Test old vehicle maintenance and future reservations. 
- Verify local notification deduplication, scheduled lease invoice idempotency and provider event delivery separately.
- Verify printable document access, correct dates/currency and document status. Final tax and electronic invoice presentation requires country-specific approval.
