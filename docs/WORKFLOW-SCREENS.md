# Workflow screens (24 Dec 2026)

Rental: Pricing, Booking, Handover, Return, Deposit settlement. Booking status shows Booked, Confirmed, Active, Completed.
Workshop: Enquiry (converts to job card), Service reminder, Job cards, Spare requisition, Driver, Mechanic.

Upgrading a database: back up first and use a test copy. Run in order: 20261224_rental_booking.sql, 20261224_workflow_screens.sql, 20261224_workflow_links.sql, 20261224_masters.sql (all in database/migrations).

Simplified compared with the captured Artify360 screens: one part per spare requisition; mechanic has no address, daily cost or attachments; pricing has no one-way basis and no price-list copy; no photo upload; no email or WhatsApp sending.
These screens follow the captured screen flow. They do not connect to Artify360 or its database.

## Linked steps
- A return opens a vehicle readiness check. The vehicle cannot be handed over again until cleaned, fuel and safety are yes.
- Damage charge or a damaged/missing checklist item at return creates a draft damage job card; it must be completed or cancelled before the vehicle is ready.
- A second user approves the job card (maker and approver must differ).
- An approved spare requisition is issued to a job card and reduces stock.
- Delivery and collection charges are added to the closing invoice. Add a collection before the agreement is closed.
- Collect payment lists posted invoices with a balance and records the receipt.

## Rental Pricing (added later the same day)
Price order for a booking with a Rate Type: active Rental Pricing list, then Legacy Rental Pricing, then the daily/weekly/monthly rate card. Per Hour and Per KM are refused if no price exists. Standard charges and drive type charge are added once or per day and taxed at the company rate. A price with a different tax % is refused. Extensions still use the rate card.
Database: also run database/migrations/20261224_rental_pricing.sql, last. Hourly and per-KM pricing are no longer missing.
