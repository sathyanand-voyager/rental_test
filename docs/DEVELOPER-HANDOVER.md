# Developer handover

## What this package is
A standalone PHP 7.4 + MySQL application in the structure of the package shared on Drive, with 119 modules. It does not plug into the live Artify360 app as it is: that needs Artify360's own source (login, database tables, framework) to map to. ARTIFY360-MODULE-MAP.md gives the menu mapping.

## Rental cycle
1. Lead > Quotation (print) > "Book from this quotation".
2. Reservation: price is calculated; confirm. If no car is free, use Waitlist.
3. Rental Handover: deposit, checklist, photos, extras, signature. Agreement is created and the car goes on rent.
4. On rent: Rental monitor, extensions, vehicle exchange, fines, incidents, delivery/collection.
5. Rental Return: odometer, fuel, damage and other charges, signature. Closing invoice is raised.
6. Damage approval, deposit settlement, payment (Rental Finance), broker commission.
7. Vehicle readiness: the car becomes available only after the check passes.

## What the company can edit without code
- Invoice, quotation and agreement: heading, layout, colour, company details, intro, terms, payment details, signature line, logo.
- Dropdown lists such as booking channel, rental type, expense category, service type.
- Price lists, seasons, weekend and one-way surcharges, extras, fee policies, approval limits.
- Draft records. Posted invoices stay locked on purpose; correct them with a credit note.
Lists that drive calculations or accounting (statuses, payment methods, price basis) are fixed.

## API
docs/API.md covers every screen. Admin creates keys on the API keys page; each list screen shows its own address. Outgoing provider calls: docs/INTEGRATION-API.md.

## Install and upgrade
See INSTALL.md. Test on a copy first, never over a live system.

## Before going live
Security review, MySQL 8 run, user acceptance test with real rates and tax, backups, and the providers you want (payment, SMS/WhatsApp/email, GPS).
