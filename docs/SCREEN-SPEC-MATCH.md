# Match with the Automobile screen spec (27 December 2026)

The spec was read from screens. It is not Artify360 source code or its database. Confirm tables and logic with the Artify360 developer.

## Matched
- Font Poppins, white background, blue rounded primary buttons, Cancel / Save bar
- Rental menu: Dashboard, Masters, Transactions, Reports
- Rental dashboard: 8 buttons and 7 cards
- Booking: fields, dropdown values, four sections, attribute name/value, attachments
- Pricing: line columns, charge type and charge basis values, attachments, Save Draft
- Handover, Return, Deposit settlement: listed fields and button names
- Finance postings: listed columns
- Five rental reports: cards, filters and columns
- Masters: vehicle and customer fields and list columns, customer addresses, postal codes
- Workshop: dashboard cards, mechanic and driver fields, feedback and complaints

## Different from the spec
| Item | In this package |
|---|---|
| Customer addresses | Added one at a time from the customer page |
| Pricing lines | Added one at a time, then shown as a table |
| Tax type | Exclusive only, using the company tax rate |
| Vehicle attributes | Free text, not picked from the Attributes master |
| Geographic data | One row with country, state, district, city; not a tree |
| Sync with Finance | No button; rental and finance use the same customer record |
| Billing (month) card | Shows completed job cost for the month |
| Customer image | Attached as a file; no thumbnail in the list |
| Plan limit and trial banner | Not built (subscription features) |

## Not covered by the spec
Legacy pricing screen, workshop job stages after enquiry, parts issue, parts stock, workshop finance, and the other Artify360 modules.

## Logo
The official Artify360 logo file is not in this package; the name is shown as text. Put the logo at public/assets/logo.png and it replaces the text.
