# Section by section report (52 features of the scope PDF)

Status on 27 December 2026: 33 of 52 features work in the tested flow. 16 have an API connection point but do NOT work with a real provider until one is connected (see API-CONNECTION-POINTS.md). 3 are partly done. "Working" means the path was tested, not every possible case.

## Masters, customers and booking

### 1. Company, branch and fleet masters — Partly
- Menu: General > Branches; Vehicle masters
- Works: Branches, groups, vehicles, attributes, geography, currencies; printed totals in the customer currency; tax rate per branch; currency rate locked on the invoice; currency gain/loss report
- Missing: Accounts are kept in one currency; country tax rules

### 2. CRM and enquiry — Working
- Menu: Sales > Leads, Quotations
- Works: Enquiry with group, service type, pickup; quotation prints; booking from quotation
- Missing: Automatic follow-up messages

### 3. Customer and credit — Needs provider
- Menu: Sales > Customers; Finance
- Works: Customer records, documents expiry, credit and loyalty screens; parent company link; Verify identity, Run credit check and Read scanned ID buttons
- Missing: Identity, credit-bureau and ID-reading providers

### 4. Reservations — Working
- Menu: Rental > Rental Bookings, Waitlist
- Works: Booking, confirm, price calculation, waitlist, copy booking
- Missing: Reminder messages; online booking agents

### 5. Vehicle allocation — Working
- Menu: Rental > Find a vehicle; Calendar
- Works: Free-vehicle search by dates, calendar, upgrade on exchange
- Missing: Automatic allocation by class

## Pricing and agreement

### 6. Rate engine — Working
- Menu: Rental Pricing; Season, weekend & one-way
- Works: Price lists, hourly/daily/per-KM, season, weekend, one-way, utilisation, agent and corporate discounts, promo codes; price lists in other currencies converted at your exchange rate; price suggestion button needs a provider
- Missing: 

### 7. Charges and coverage — Working
- Menu: Extras & cover; Fee policies
- Works: Child seat, driver, insurance cover chosen at handover and billed at close
- Missing: Fuel price table per station

### 8. Agreement lifecycle — Needs provider
- Menu: Rental Handover; Print agreement
- Works: Agreement created at handover; editable printed style with Arabic title, terms and labels; extensions; Send agreement button
- Missing: Email/WhatsApp provider to send it

### 9. Approval and signature — Working
- Menu: Handover / Return; Approval limits
- Works: Drawn signature, maker-checker approvals
- Missing: Certified e-signature provider

## Handover, on rent, return

### 10. Check-out inspection — Working
- Menu: Rental Handover
- Works: Checklist, odometer, fuel, keys, damaged car areas, photos, customer and staff signature; tap on the car diagram to mark damage
- Missing: -

### 11. Handover and movement — Working
- Menu: Rental Handover
- Works: Deposit and readiness checks before release
- Missing: Key handover record

### 12. Active rental management — Needs provider
- Menu: Rental monitor
- Works: Overdue, due today, unpaid, expiring vehicle documents; invoice and agreement-expiry reminders are raised by the scheduled job; public booking page
- Missing: SMS/WhatsApp/email provider

### 13. Exchange and upgrade — Working
- Menu: Vehicle exchanges
- Works: Swap car, upgrade group with fee, old car goes to repair and readiness
- Missing: Automatic price difference

### 14. Delivery and collection — Working
- Menu: Delivery & collection
- Works: Schedule, dispatch, proof of delivery with receiver name and signature, charge on closing invoice
- Missing: Live driver tracking

### 15. Check-in inspection — Working
- Menu: Rental Return
- Works: Readings, keys, signatures, handover and return side by side with new damage
- Missing: Automatic photo damage detection

### 16. Automatic rental calculation — Working
- Menu: Rental Return
- Works: Rental, extra KM, extras, damage, tax on closing invoice
- Missing: Check your own late, fuel and fine policies

### 17. Damage approval and closure — Working
- Menu: Damage approval
- Works: Report, approve, waive, dispute, bill with second person
- Missing: Damage price catalogue

### 18. Vehicle readiness — Working
- Menu: Vehicle readiness
- Works: Car blocked until cleaned, fuelled, safe and repairs closed
- Missing: -

## Fleet

### 19. Vehicle procurement — Working
- Menu: Procurement
- Works: Supplier quotes, purchase orders, assets; tender with supplier bids; lowest bid is awarded
- Missing: Award does not raise the purchase order automatically

### 20. Fleet administration and movement — Working
- Menu: Fleet > Transfers
- Works: Branch transfers and movements with transporter and cost
- Missing: Cost is recorded, not posted to accounts automatically

### 21. Fleet planning — Working
- Menu: Reports > 14-day fleet plan
- Works: Forecast and utilisation report; 30-day demand forecast from the last 90 days
- Missing: Forecast is a simple average, not AI

### 22. Fuel, tyre and battery — Working
- Menu: Fuel logs; Tyre & battery records
- Works: Fuel, tyre and battery history
- Missing: Fuel card import

### 23. Disposal and exit — Working
- Menu: Fleet disposal & sales
- Works: Disposal approval, direct sale, auction or trade-in with auction date, accounting posting
- Missing: Online auction link

## Workshop

### 24. Maintenance scheduling — Needs provider
- Menu: Workshop > Service reminder, Job cards
- Works: Reminders screen, job cards, open repair blocks rental, reminders raised by the scheduled job
- Missing: Email/SMS/WhatsApp provider to send them

### 25. Workshop — Working
- Menu: Automobile - Workshop
- Works: Enquiry, job card, mechanic, spares request; 14-day bay plan
- Missing: -

### 26. Spare parts — Working
- Menu: Inventory
- Works: Parts with barcode (searchable), stock moves, purchase receive
- Missing: Barcode label printing

### 27. Cost and service control — Working
- Menu: Approval limits; Variance alerts
- Works: Approvals, variance report, job estimate versus actual report
- Missing: -

## Insurance and risk

### 28. Insurance — Needs provider
- Menu: Risk > Policies
- Works: Policy records; expiry on Rental monitor; check policy with insurer button
- Missing: Insurer connection

### 29. Accident and damage — Working
- Menu: Accidents & roadside assistance
- Works: Incident records linked to car and agreement; car damage diagram at handover and return
- Missing: -

### 30. Insurance claims — Needs provider
- Menu: Insurance claims
- Works: Claim amount and settlement; send claim to insurer button
- Missing: Insurer connection

### 31. Fines and tolls — Working
- Menu: Traffic fines & tolls
- Works: Fine linked to vehicle, agreement, customer; printable letter; import of an authority CSV file; fine lookup button
- Missing: Direct authority connection needs a provider

### 32. Roadside and risk — Needs provider
- Menu: Accidents & roadside assistance; Tickets
- Works: Record and follow up; call centre screen; request towing button
- Missing: Towing provider

## Billing and accounts

### 33. Invoicing and tax — Needs provider
- Menu: Finance > Invoices
- Works: Closing invoice, one tax rate, credit notes, editable style, monthly combined invoice print; tax rate per branch; submit e-invoice button
- Missing: E-invoicing provider and your country's format

### 34. Payment collection — Needs provider
- Menu: Rental Finance
- Works: Receipts by cash and other methods; cheque register (deposit, clear, bounce); payment link and gateway buttons
- Missing: Payment gateway. Clearing a cheque does not create the receipt; enter it in Rental Finance

### 35. Deposit and refunds — Needs provider
- Menu: Rental Deposit Settlement
- Works: Deposit, deduction, refund, report; hold card deposit button
- Missing: Card provider

### 36. Cashier and branch control — Working
- Menu: Cashier shifts
- Works: Shift open, count, expected cash and variance, petty cash, head office transfer
- Missing: -

### 37. Accounts receivable — Working
- Menu: Reports > Ageing, Outstanding
- Works: Ageing, collection priorities, printable customer statement; statement pools a parent company and its branches
- Missing: Statements are printed, not sent automatically

### 38. Supplier and payables — Working
- Menu: Procurement
- Works: Bills, approval, payments; order, receipt and bill matching report
- Missing: -

### 39. General ledger — Needs provider
- Menu: Finance; Reports
- Works: Journals, trial balance, income and balance reports; export to accounting button
- Missing: Accounting system connection; not tested with Sage, Oracle or SAP

### 40. Asset and financing — Partly
- Menu: Finance
- Works: Asset postings, depreciation, disposal
- Missing: Accountant sign-off needed

### 41. Revenue and profitability — Working
- Menu: Reports > Vehicle profitability
- Works: Per-vehicle income against costs; branch totals
- Missing: Custom report writer

### 42. Vendor, broker and commission — Working
- Menu: Brokers; Commissions
- Works: Broker on booking, agent voucher number, commission raised at close, approve and pay
- Missing: Agent portal

## Leasing and chauffeur

### 43. Long-term leasing — Working
- Menu: Lease quotations
- Works: Lease offer calculation, contract, changes; lease billing schedule report
- Missing: The report shows what is billed; check it before billing

### 44. Corporate leasing — Working
- Menu: Lease and corporate screens
- Works: Corporate records and approvals; pooled statement for a parent company
- Missing: One statement; invoices stay separate

### 45. Subscriptions — Needs provider
- Menu: Lease quotations; pauses
- Works: Subscription offer and pause; charge saved card button
- Missing: Card provider; charges are started by staff, not on a timer

### 46. Chauffeur and trips — Needs provider
- Menu: Trips; Drivers
- Works: Trip dispatch and quote, printable duty slip; Get GPS position button on vehicles
- Missing: Live tracking needs a GPS provider

## Digital and dashboard

### 47. Customer and staff apps — Partly
- Menu: portal.php
- Works: Customer web portal, public online booking with sign-up, kiosk screen, installable web app
- Missing: App-store mobile apps; card-taking or key-locker kiosk hardware

### 48. GPS and telematics — Needs provider
- Menu: Manual readings
- Works: Manual entry only; Get GPS position button; received positions can be turned into records
- Missing: GPS provider connection

### 49. Notifications and integration — Needs provider
- Menu: Integration hub
- Works: REST API for every screen with keys and permissions, plus queue and webhook framework; connection point file for every service type
- Missing: Real email/SMS/WhatsApp providers

### 50. Decision support — Working
- Menu: Reports
- Works: Operational reports; suggested actions report based on utilisation and overdue invoices
- Missing: Fixed rules, not AI

### 51. Electric vehicles — Needs provider
- Menu: Vehicles; Charging sessions
- Works: Fuel type, battery, charging records; charging sessions button and import from a received event
- Missing: Charger network connection

### 52. Operational dashboard — Working
- Menu: Rental Dashboard; Management Dashboard; Rental monitor
- Works: Utilisation, revenue, unpaid, action lists
- Missing: -

## Listed by CARPRO for RentProXL and not in this package

Source: https://www.carprosystems.com/rentproxl

- Multi-currency price lists (printing and receipts in another currency work)
- Multilingual agreements
- Agent and tour operator portal
- Online card authorisation at check-out (connection point only)
- Ready-made interfaces to other rental brands, police, registration and toll systems (connection points only)
- Interactive report writer (this package exports CSV only)

CARPRO's screens and internal menus are not public, so this is a feature comparison, not a copy.
