> Earlier cross-check. Current status is in SECTION-REPORT.md.

# Cross-check: shared package, scope PDF and this release (24 December 2026)

## Shared package
No top-level folder, module or module field from the package you shared was removed: 86 modules there, 100 here.

## Rental cycle from the PDF
| Step | Screen | Result |
|---|---|---|
| Enquiry and quote | Leads, Quotes | Screens exist; not re-tested in this pass |
| Reservation | Rental Bookings | Tested: double booking refused, no-show and cancel free the car, on-hold customer refused |
| Price | Rental Pricing | Tested: agreed price stays locked |
| Agreement, deposit, check-out | Rental Handover | Tested: short deposit refused, photos, signature, printable agreement |
| Extension | Extensions | Tested: price-list bookings keep their average daily price |
| Exchange | Vehicle exchanges | Fixed in this pass: booking follows the new car; old car gets repair job and readiness check |
| Return and charges | Rental Return | Tested: late hours, missing fuel, damage, cross-branch |
| Settlement | Deposit Settlement, Finance | Tested |
| Readiness | Vehicle readiness | Fixed in this pass: an approved repair job now blocks handover |

Run `php tests/scope_acceptance.php` for these scenarios.

## PDF acceptance items not tested or not built
Online customer booking, failed online payment (needs a gateway), disputed damage, recurring billing changes, accounting reconciliation against your books, backup restore. See FEATURE-STATUS.md for the 52 features.

CARPRO: comparison is against your scope PDF. CARPRO's public website does not describe its screens or cycle, so its product was not compared directly.
