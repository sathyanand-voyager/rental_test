# Menus, screens, fields and dropdowns

Generated from config/modules.json and the sidebar. Lists marked *(editable)* can be changed in Rental > Advanced > Dropdown lists.

## Automobile - Rental

### Attributes  (`attributes`)
Roles: admin, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Values | long |  |  |
| Geographic details | long |  |  |

### Customers  (`customers`)
Roles: admin, sales, operations, credit. Statuses: active, hold, inactive.
Actions: hold (from active), release (from hold).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Code | text |  |  |
| Title | dropdown |  | Mr, Mrs, Ms, Dr, Prof |
| First Name | text |  |  |
| Middle Name | text |  |  |
| Last Name | text |  |  |
| Display Name | text | yes |  |
| Date of Birth | date |  |  |
| Gender | dropdown |  | Male, Female, Other |
| Customer Type | dropdown | yes | individual, corporate |
| Primary Phone | text |  |  |
| Alternate Phone | text |  |  |
| Primary Email | text |  |  |
| Alternate Email | text |  |  |
| Company Legal Name | text |  |  |
| Company Trade Name | text |  |  |
| Company Display Name | text |  |  |
| Document Ref | text |  |  |
| Document Expiry | date |  |  |
| Credit Limit | decimal | yes |  |
| Payment Days | int | yes |  |
| Billing Address | long |  |  |
| Portal enabled | dropdown |  | no, yes |
| Social Links | long |  |  |
| Print currency code (blank = company currency) | text |  |  |
| Corporate rate discount % | decimal |  |  |
| Billed under (parent company) | ref(customers) |  |  |

### Geographic Data  (`geographic_areas`)
Roles: admin, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Country | text | yes |  |
| State | text |  |  |
| District | text |  |  |
| City | text |  |  |
| Postal Codes | long |  |  |

### Vehicle  (`vehicles`)
Roles: admin, operations. Statuses: available, reserved, on_rent, maintenance, retired.
Actions: retire (from available).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Registration Number | text | yes |  |
| Vehicle Name | text |  |  |
| Engine Number | text |  |  |
| Chassis Number | text | yes |  |
| Manufacturing Year | int | yes |  |
| Vehicle Capacity | int |  |  |
| Branch | ref(branches) | yes |  |
| Location | text |  |  |
| Geographic City | text |  |  |
| Group | ref(vehicle_groups) | yes |  |
| Make | text | yes |  |
| Model | text | yes |  |
| Odometer | int | yes |  |
| Purchase Cost | decimal | yes |  |
| Purchase Date | date | yes |  |
| Registration Expiry | date | yes |  |
| Insurance Expiry | date | yes |  |
| Service Due Date | date |  |  |
| Service Due Km | int |  |  |
| Fuel type | dropdown |  | Petrol, Diesel, Hybrid, Electric |
| Battery kWh (electric/hybrid) | int |  |  |
| Attributes | long |  |  |

### Legacy rental pricing  (`legacy_rates`)
Roles: admin, sales, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Rental type | dropdown |  | Self Drive, With Driver, Equipment with Operator *(editable)* |
| Duration type | dropdown |  | Daily, Hourly, Weekly, Monthly, Yearly *(editable)* |
| Rate type | dropdown | yes | Per Day, Fixed, Per Hour, Per KM, Per Month |
| Rate | decimal | yes |  |
| Deposit | decimal | yes |  |
| Tax % | decimal |  |  |

### Rental Bookings  (`reservations`)
Roles: admin, operations, sales. Statuses: draft, confirmed, cancelled, checked_out, no_show.
Actions: confirm (from draft), cancel (from draft/confirmed), no_show (from confirmed), checkout (from confirmed).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Transaction Date | date |  |  |
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Rental Type | dropdown |  | Self Drive, With Driver, Equipment with Operator *(editable)* |
| Duration Type | dropdown |  | Hourly, Daily, Weekly, Monthly, Yearly *(editable)* |
| Rate Type | dropdown |  | Fixed, Per Hour, Per KM, Per Day, Per Month |
| Travel Type | dropdown |  | Within City, Inter-City, Inter-Country *(editable)* |
| Pickup Date & Time | datetime | yes |  |
| Return Date & Time | datetime | yes |  |
| Rental Charge (from pricing) | decimal |  |  |
| Security Deposit (from pricing) | decimal |  |  |
| Distance KM (per-KM rates) | int |  |  |
| Tax Rate % | decimal |  |  |
| Tax Amount | decimal |  |  |
| Total Including Tax | decimal |  |  |
| Advance Payment | decimal |  |  |
| Branch | ref(branches) | yes |  |
| Quote | ref(quotes) |  |  |
| Channel | dropdown | yes | direct, web, agent, corporate *(editable)* |
| Rate per KM (from pricing) | decimal |  |  |
| Return to another branch | ref(branches) |  |  |
| Broker / agent | ref(brokers) |  |  |
| Promo code | text |  |  |
| Agent / tour voucher number | text |  |  |
| Additional Attributes | long |  |  |
| Transaction Notes | long |  |  |

### Rental Pricing  (`price_lists`)
Roles: admin, sales, operations. Statuses: draft, active, cancelled.
Actions: activate (from draft), cancel (from draft/active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Price list name | text | yes |  |
| Branch | ref(branches) | yes |  |
| Location | text |  |  |
| Effective Date | date | yes |  |
| Currency code of these prices (blank = company currency) | text |  |  |
| Notes | long |  |  |

### Delivery & collection  (`vehicle_movements`)
Roles: admin, operations, sales. Statuses: scheduled, on_the_way, completed, cancelled.
Actions: dispatch (from scheduled), arrive (from on_the_way), cancel (from scheduled).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Booking | ref(reservations) | yes |  |
| Type | dropdown | yes | Delivery, Collection |
| Address | long | yes |  |
| Scheduled at | datetime | yes |  |
| Driver | ref(drivers) |  |  |
| Charge (before tax) | decimal |  |  |
| Notes | long |  |  |
| Received by | text |  |  |

### Vehicle readiness  (`vehicle_readiness`)
Roles: admin, operations, workshop. Statuses: pending, ready.
Actions: ready (from pending).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Agreement | ref(contracts) |  |  |
| Cleaned | dropdown | yes | no, yes |
| Fuel or charge topped up | dropdown | yes | no, yes |
| Safety and damage checked | dropdown | yes | no, yes |
| Damage job card | ref(work_orders) |  |  |
| Notes | long |  |  |

### Season, weekend & one-way pricing  (`price_adjustments`)
Roles: admin, sales, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Type | dropdown | yes | Season, Weekend, One-way, Utilisation |
| Surcharge % (season, weekend) | decimal |  |  |
| One-way fee | decimal |  |  |
| Season from | date |  |  |
| Season to | date |  |  |
| Pickup branch (empty = all) | ref(branches) |  |  |
| Return branch (one-way) | ref(branches) |  |  |
| Utilisation: apply when booked fleet reaches % | int |  |  |

### Waitlist  (`waitlist`)
Roles: admin, operations, sales. Statuses: waiting, offered, booked, cancelled.
Actions: offer (from waiting), fulfil (from offered), cancel (from waiting/offered).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle group | ref(vehicle_groups) | yes |  |
| Branch | ref(branches) | yes |  |
| From | datetime | yes |  |
| To | datetime | yes |  |
| Notes | long |  |  |

### Rental extras & cover  (`rental_extras`)
Roles: admin, operations, sales. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Extra (child seat, waiver, GPS...) | text | yes |  |
| Charged | dropdown | yes | Per day, Once |
| Price | decimal | yes |  |

### Damage approval  (`damage_items`)
Roles: admin, operations, workshop, finance. Statuses: reported, approved, waived, disputed, billed.
Actions: approve (from reported/disputed), waive (from reported/disputed), dispute (from reported/approved), bill (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Agreement | ref(contracts) | yes |  |
| Damage | long | yes |  |
| Repair estimate | decimal | yes |  |
| Customer pays | decimal | yes |  |
| Notes / dispute reason | long |  |  |

### Invoice, quotation & agreement styles  (`document_templates`)
Roles: admin, finance, sales. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Document | dropdown | yes | Invoice, Quotation, Agreement |
| Heading (e.g. Tax Invoice) | text | yes |  |
| Layout | dropdown | yes | Classic, Modern, Compact |
| Colour | dropdown | yes | Blue, Black, Green, Red |
| Company name on document | text |  |  |
| Address, phone, email, registration numbers | long |  |  |
| Text above the details | long |  |  |
| Terms and conditions / footer | long |  |  |
| Bank and payment details | long |  |  |
| Signature line label | text |  |  |
| Arabic title | text |  |  |
| Arabic introduction | long |  |  |
| Arabic terms and conditions | long |  |  |

### Dropdown lists  (`dropdown_options`)
Roles: admin, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| List | dropdown | yes | Booking channel, Duration type, Expense category, Mechanic type, Reminder type, Rental type, Service type, Travel type, Workshop service type |
| Value | text | yes |  |
| Hide this value from the list | dropdown | yes | no, yes |

### Promo codes  (`promo_codes`)
Roles: admin, sales, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Code | text | yes |  |
| Discount % | decimal | yes |  |
| Pickup from | date | yes |  |
| Pickup to | date | yes |  |

### Petty cash & drawer movements  (`cash_movements`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Cashier shift | dropdown | yes | records from cash_sessions |
| Money in or out | dropdown | yes | in, out, head_office |
| Amount | decimal | yes |  |
| Reason | text | yes |  |

## Automobile - Workshop

### Workshop enquiry  (`workshop_enquiries`)
Roles: admin, workshop. Statuses: open, converted, cancelled.
Actions: convert (from open), cancel (from open).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Enquiry Date | date | yes |  |
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Enquiry Source | text |  |  |
| Service Type | dropdown | yes | General, Periodic, Repair, Maintenance, Breakdown, Body Work, Painting *(editable)* |
| Appointment | datetime |  |  |
| Complaint / Request | long | yes |  |
| Pickup Required | dropdown |  | no, yes |
| Pickup Address | long |  |  |
| Job card | ref(work_orders) |  |  |

### Service reminders  (`service_reminders`)
Roles: admin, workshop. Statuses: pending, contacted, appointment_booked, done, ignored.
Actions: contact (from pending), book (from pending/contacted), done (from contacted/appointment_booked), ignore (from pending/contacted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Type | dropdown | yes | Periodic service, Insurance, Registration, Warranty, Other *(editable)* |
| Due date | date | yes |  |
| Assigned to | text |  |  |
| Follow-up type | dropdown |  | Call, Visit, WhatsApp, Email, SMS, Meeting |
| Notes | long |  |  |

### Customer feedback  (`customer_feedback`)
Roles: admin, operations, workshop, sales. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) |  |  |
| Date | date | yes |  |
| Rating | dropdown | yes | 5, 4, 3, 2, 1 |
| Feedback | long | yes |  |

### Customer complaints  (`customer_complaints`)
Roles: admin, operations, workshop, sales. Statuses: open, in_progress, resolved.
Actions: start (from open), resolve (from open/in_progress).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) |  |  |
| Date | date | yes |  |
| Complaint | long | yes |  |
| Assigned To | text |  |  |
| Resolution | long |  |  |

### Garage job cards & maintenance  (`work_orders`)
Roles: admin, workshop. Statuses: draft, approved, in_progress, completed, cancelled.
Actions: approve (from draft), start (from approved), complete (from in_progress), cancel (from draft/approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Vendor | ref(vendors) |  |  |
| Kind | dropdown | yes | preventive, repair, damage, inspection |
| Description | long | yes |  |
| Estimated Cost | decimal | yes |  |
| Actual Cost | decimal |  |  |
| Scheduled On | date | yes |  |
| Completed On | date |  |  |
| Next Service Date | date |  |  |
| Next Service Km | int |  |  |
| Technician | text |  |  |

### Spare requisition  (`spare_requisitions`)
Roles: admin, workshop. Statuses: draft, approved, issued, cancelled.
Actions: approve (from draft), cancel (from draft/approved), issue (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Date | date | yes |  |
| Store | ref(branches) | yes |  |
| Required by | date |  |  |
| Item | ref(parts) | yes |  |
| Quantity | int | yes |  |
| Notes | long |  |  |
| Job card | ref(work_orders) |  |  |

### Drivers & chauffeurs  (`drivers`)
Roles: admin, operations. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Code | text |  |  |
| Name | text | yes |  |
| Customer | ref(customers) |  |  |
| Licence No | text | yes |  |
| Licence Expiry | date | yes |  |
| Phone | text |  |  |
| Employee Ref | text |  |  |
| Employee | ref(employees) |  |  |

### Mechanics  (`mechanics`)
Roles: admin, workshop. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Type | dropdown | yes | Internal, External *(editable)* |
| Code | text | yes |  |
| Name | text | yes |  |
| Phone | text |  |  |
| Role | dropdown |  | Mechanic, Lead Mechanic |
| Specialization | text |  |  |
| Linked employee (blank = standalone) | ref(employees) |  |  |

## General

### Branches  (`branches`)
Roles: admin, admin. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Code | text | yes |  |
| Name | text | yes |  |
| Address | long |  |  |
| Phone | text |  |  |
| Tax % for this branch or country (blank = company rate) | decimal |  |  |

### General masters  (`general_masters`)
Roles: admin, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| List | dropdown | yes | Account Type, Approval Status, Notification Type, Payment Mode, Priority, Task Type |
| Code | text | yes |  |
| Name | text | yes |  |

### Document & expiry register  (`documents`)
Roles: admin, operations, credit, sales, workshop, finance. Statuses: active, expired.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Entity Kind | dropdown | yes | customer, vehicle, contract, employee, supplier |
| Reference | text | yes |  |
| Document Type | text | yes |  |
| Secure Location | text | yes |  |
| Expires On | date |  |  |
| Notes | long |  |  |

### User transaction approval limits  (`approval_limits`)
Roles: admin, admin. Statuses: draft, submitted, approved, rejected, inactive.
Actions: submit (from draft), approve (from submitted), reject (from submitted), deactivate (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Company user ID | int | yes |  |
| Registered module key | text | yes |  |
| Maximum single approval amount | decimal | yes |  |

## HRMS

### Employee register  (`employees`)
Roles: admin, admin. Statuses: active, inactive.
Actions: deactivate (from active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branch | ref(branches) | yes |  |
| Name | text | yes |  |
| Employee No | text | yes |  |
| Job Title | text | yes |  |
| Joined On | date | yes |  |
| Email | text |  |  |

### Staff attendance  (`attendance`)
Roles: admin, admin. Statuses: draft, approved.
Actions: approve (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Employee | ref(employees) | yes |  |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Notes | long |  |  |

### Driver and employee overtime  (`overtime_records`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Attendance | ref(attendance) | yes |  |
| Contracted minutes | int | yes |  |
| Base hourly rate | decimal | yes |  |
| Overtime multiplier (%) | decimal | yes |  |
| Calculated overtime minutes | int |  |  |
| Calculated overtime pay | decimal |  |  |

## Inventory

### Spare parts catalogue  (`parts`)
Roles: admin, workshop. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Sku | text | yes |  |
| Name | text | yes |  |
| Unit Cost | decimal | yes |  |
| Reorder Level | int | yes |  |
| Branch | ref(branches) | yes |  |
| Barcode | text |  |  |

### Inventory movements  (`stock_moves`)
Roles: admin, workshop. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Part | ref(parts) | yes |  |
| Move Kind | dropdown | yes | receipt, issue, adjust_in, adjust_out |
| Quantity | int | yes |  |
| Reference | text | yes |  |
| Job | ref(work_orders) |  |  |
| Move Date | date | yes |  |

## Procurement

### Suppliers & service providers  (`vendors`)
Roles: admin, workshop, operations, finance. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Kind | dropdown | yes | dealer, garage, parts, insurance, fuel, other |
| Email | text |  |  |
| Phone | text |  |  |
| Payment Days | int | yes |  |

### Purchase orders  (`purchase_orders`)
Roles: admin, workshop, operations, finance. Statuses: draft, submitted, approved, received, cancelled.
Actions: submit (from draft), approve (from submitted), receive (from approved), cancel (from draft/submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vendor | ref(vendors) | yes |  |
| Branch | ref(branches) | yes |  |
| Part | ref(parts) |  |  |
| Description | long | yes |  |
| Quantity | int | yes |  |
| Unit Cost | decimal | yes |  |
| Expected On | date | yes |  |

### Supplier price quotations  (`supplier_quotes`)
Roles: admin, workshop, finance. Statuses: draft, submitted, approved, completed, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), complete (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vendors | ref(vendors) | yes |  |
| Parts | ref(parts) | yes |  |
| Net unit cost | decimal | yes |  |
| Quantity | int | yes |  |
| Valid to | date | yes |  |
| Expected delivery | date | yes |  |
| Vendor quote reference | text | yes |  |
| Generated draft PO | ref(purchase_orders) |  |  |

### Supplier bills & payables  (`supplier_bills`)
Roles: admin, finance. Statuses: draft, posted, paid, void.
Actions: post (from draft), void (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vendor | ref(vendors) | yes |  |
| Branch | ref(branches) | yes |  |
| Purchase Order | ref(purchase_orders) |  |  |
| Supplier Reference | text | yes |  |
| Subtotal | decimal | yes |  |
| Tax Percent | decimal | yes |  |
| Issued On | date | yes |  |
| Due On | date | yes |  |
| Description | long | yes |  |

## Sales

### CRM leads & opportunities  (`leads`)
Roles: admin, sales. Statuses: new, qualified, quoted, won, lost.
Actions: qualify (from new), quote (from qualified), win (from quoted), lose (from new/qualified/quoted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) |  |  |
| Name | text | yes |  |
| Contact | text |  |  |
| Source | text |  |  |
| Expected Value | decimal | yes |  |
| Follow Up | date |  |  |
| Notes | long |  |  |
| Vehicle wanted | ref(vehicle_groups) |  |  |
| Service | dropdown |  | Daily rental, Long-term lease, Subscription, Chauffeur *(editable)* |
| Pickup date | date |  |  |
| Pickup branch | ref(branches) |  |  |

### Quotations  (`quotes`)
Roles: admin, sales, operations. Statuses: draft, sent, accepted, rejected.
Actions: send (from draft), accept (from sent), reject (from draft/sent).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Group | ref(vehicle_groups) | yes |  |
| Branch | ref(branches) | yes |  |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Quoted Total | decimal | yes |  |
| Valid Until | date | yes |  |
| Notes | long |  |  |

### Marketing & loyalty campaigns  (`campaigns`)
Roles: admin, sales. Statuses: draft, active, closed.
Actions: activate (from draft), close (from active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Starts On | date | yes |  |
| Ends On | date | yes |  |
| Discount Percent | decimal | yes |  |
| Description | long | yes |  |

## Vehicle masters

### Vehicle groups  (`vehicle_groups`)
Roles: admin, operations. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Category | text | yes |  |
| Seats | int | yes |  |
| Daily Rate | decimal | yes |  |
| Weekly Rate | decimal | yes |  |
| Monthly Rate | decimal | yes |  |
| Included Km | int | yes |  |
| Excess Km Rate | decimal | yes |  |
| Deposit | decimal | yes |  |

## Customer & sales

### Customer service & complaints  (`tickets`)
Roles: admin, sales, operations. Statuses: open, in_progress, resolved.
Actions: assign (from open), resolve (from in_progress).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Subject | text | yes |  |
| Description | long | yes |  |
| Priority | dropdown | yes | low, normal, high |
| Assigned To | text | yes |  |
| Due On | date | yes |  |

### Customer loyalty points ledger  (`loyalty_entries`)
Roles: admin, sales. Statuses: draft, posted, cancelled.
Actions: post (from draft), cancel (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Paid invoice (earn only) | ref(invoices) |  |  |
| Entry type | dropdown | yes | earn, redeem |
| Points | int | yes |  |
| Business reference | text | yes |  |

### Roadside and service call management  (`service_calls`)
Roles: admin, operations, workshop. Statuses: draft, assigned, resolved, cancelled.
Actions: assign (from draft), resolve (from assigned), cancel (from draft/assigned).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Incident | ref(incidents) | yes |  |
| Treatment | dropdown | yes | repair, tow, vehicle_exchange, roadside_assistance |
| External resource | ref(vendors) |  |  |
| Assigned resource | text | yes |  |
| Estimated arrival | datetime | yes |  |
| Planned service date | date | yes |  |
| Estimated cost | decimal | yes |  |
| Resolution / follow-up notes | long |  |  |
| Linked work order | ref(work_orders) |  |  |

### Brokers & agents  (`brokers`)
Roles: admin, sales, finance. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Phone | text |  |  |
| Email | text |  |  |
| Commission % | decimal | yes |  |
| Agent rate discount % | decimal |  |  |

## Fleet

### Branch vehicle transfers  (`transfers`)
Roles: admin, operations. Statuses: draft, approved, completed, cancelled.
Actions: approve (from draft), complete (from approved), cancel (from draft/approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| From Branch | ref(branches) | yes |  |
| To Branch | ref(branches) | yes |  |
| Requested On | date | yes |  |
| Odometer | int | yes |  |
| Notes | long |  |  |
| Transporter | text |  |  |
| Transport cost | decimal |  |  |

### Fleet disposal & sales  (`disposals`)
Roles: admin, operations, finance. Statuses: draft, approved, sold.
Actions: approve (from draft), sell (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Buyer | text | yes |  |
| Expected Value | decimal | yes |  |
| Sale Value | decimal |  |  |
| Sale Date | date |  |  |
| Notes | long |  |  |
| Sale method | dropdown |  | Direct sale, Auction, Trade-in |
| Auction date | date |  |  |

### Fleet acquisition workflow  (`vehicle_acquisitions`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, completed, rejected.
Actions: submit (from draft), approve (from submitted), complete (from approved), reject (from draft/submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle supplier | ref(vendors) | yes |  |
| Destination branch | ref(branches) | yes |  |
| Vehicle group | ref(vehicle_groups) | yes |  |
| VIN | text | yes |  |
| Registration plate | text | yes |  |
| Make | text | yes |  |
| Model | text | yes |  |
| Model year | int | yes |  |
| Odometer at delivery | int | yes |  |
| Acquisition cost | decimal | yes |  |
| Acquisition date | date | yes |  |
| Registration expiry | date | yes |  |
| Insurance expiry | date | yes |  |
| Residual value | decimal | yes |  |
| Useful life months | int | yes |  |
| Created vehicle | ref(vehicles) |  |  |
| Draft fixed asset | ref(fixed_assets) |  |  |

### Fleet fuel consumption records  (`fuel_logs`)
Roles: admin, operations, workshop. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicles | ref(vehicles) | yes |  |
| Fuel supplier | ref(vendors) |  |  |
| Fuel date | date | yes |  |
| Odometer | int | yes |  |
| Litres purchased | decimal | yes |  |
| Total fuel cost | decimal | yes |  |
| Unique receipt reference | text | yes |  |
| Draft operating expense | ref(expenses) |  |  |

### Fleet residual value assessments  (`residual_valuations`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicles | ref(vehicles) | yes |  |
| Valuation date | date | yes |  |
| Market estimate | decimal | yes |  |
| Valuation source | text | yes |  |
| Assumptions | long |  |  |

### Vehicle geofence rules  (`geofences`)
Roles: admin, operations. Statuses: draft, approved, inactive.
Actions: approve (from draft), deactivate (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicles | ref(vehicles) | yes |  |
| Zone name | text | yes |  |
| Centre latitude | text | yes |  |
| Centre longitude | text | yes |  |
| Radius metres | int | yes |  |

### Telematics position register  (`location_readings`)
Roles: admin, operations. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicles | ref(vehicles) | yes |  |
| Latitude | text | yes |  |
| Longitude | text | yes |  |
| Observation timestamp | datetime | yes |  |
| Unique provider reference | text | yes |  |

### EV charging  (`charging_sessions`)
Roles: admin, operations. Statuses: recorded.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Agreement | ref(contracts) |  |  |
| Charged at | datetime | yes |  |
| Charging location | text | yes |  |
| Energy kWh | decimal | yes |  |
| Cost | decimal | yes |  |
| Battery % before | int |  |  |
| Battery % after | int |  |  |

## Rental

### Rate cards & promotions  (`rates`)
Roles: admin, sales, operations. Statuses: active, inactive.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Group | ref(vehicle_groups) | yes |  |
| Branch | ref(branches) |  |  |
| Customer | ref(customers) |  |  |
| Name | text | yes |  |
| Valid From | date | yes |  |
| Valid To | date | yes |  |
| Daily Rate | decimal | yes |  |
| Weekly Rate | decimal | yes |  |
| Monthly Rate | decimal | yes |  |
| Included Km | int | yes |  |
| Excess Km Rate | decimal | yes |  |
| Deposit | decimal | yes |  |
| Priority | int | yes |  |
| Vehicle (leave empty for whole group) | ref(vehicles) |  |  |
| Travel type (leave empty for all) | dropdown |  | Within City, Inter-City, Inter-Country *(editable)* |

### Rental / lease / subscription agreements  (`contracts`)
Roles: admin, operations. Statuses: draft, active, returned, closed, cancelled.
Actions: activate (from draft), return (from active), close (from returned), cancel (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Branch | ref(branches) | yes |  |
| Reservation | ref(reservations) |  |  |
| Kind | dropdown | yes | rental, lease, subscription |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Rate Total | decimal | yes |  |
| Deposit Required | decimal | yes |  |
| Included Km | int | yes |  |
| Excess Km Rate | decimal | yes |  |
| Next Bill Date | date |  |  |
| Period Rate | decimal |  |  |
| Out Odometer | int | yes |  |
| In Odometer | int |  |  |
| Extra Charges | decimal |  |  |
| Notes | long |  |  |
| Prior vehicle segment kilometres | int |  |  |
| Actual return branch | ref(branches) |  |  |

### Check-out / check-in inspection  (`inspections`)
Roles: admin, operations. Statuses: draft, completed.
Actions: complete (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Transaction Date | date |  |  |
| Transaction Time | text |  |  |
| Contract | ref(contracts) | yes |  |
| Direction | dropdown | yes | out, in |
| Odometer (out at handover, in at return) | int | yes |  |
| Fuel level | int | yes |  |
| Driver licence number | text |  |  |
| Exterior | dropdown |  | ok, damaged, missing |
| Interior | dropdown |  | ok, damaged, missing |
| Tyres | dropdown |  | ok, damaged, missing |
| Lights | dropdown |  | ok, damaged, missing |
| Documents | dropdown |  | ok, damaged, missing |
| Spare tyre | dropdown |  | ok, damaged, missing |
| Tools | dropdown |  | ok, damaged, missing |
| Accessories | dropdown |  | ok, damaged, missing |
| Vehicle condition notes | long | yes |  |
| Extra distance charge | decimal |  |  |
| Late return charge | decimal |  |  |
| Fuel charge | decimal |  |  |
| Damage charge | decimal |  |  |
| Other charges | decimal |  |  |
| Damage details (required if damage charge entered) | long |  |  |
| Photo Reference | text |  |  |
| Signed Reference | text |  |  |
| Keys handed over / returned | int |  |  |
| Damage marked on car | text |  |  |

### Rental extension requests  (`extensions`)
Roles: admin, operations, credit. Statuses: draft, submitted, approved, rejected, completed.
Actions: submit (from draft), approve (from submitted), reject (from submitted), complete (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contract | ref(contracts) | yes |  |
| New End | datetime | yes |  |
| Reason | long | yes |  |

### Agreement additional drivers  (`additional_drivers`)
Roles: admin, operations. Statuses: draft, approved, active, removed.
Actions: approve (from draft), activate (from approved), remove (from active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contract | ref(contracts) | yes |  |
| Driver | ref(drivers) | yes |  |
| Fee | decimal | yes |  |
| Notes | long |  |  |

### Cross-branch return approvals  (`return_branches`)
Roles: admin, operations. Statuses: draft, submitted, approved, completed, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), complete (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contract | ref(contracts) | yes |  |
| Return Branch | ref(branches) | yes |  |
| Fee | decimal | yes |  |
| Reason | long | yes |  |

### Replacement vehicle approvals  (`vehicle_exchanges`)
Roles: admin, operations. Statuses: draft, submitted, approved, completed, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), complete (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contract | ref(contracts) | yes |  |
| Replacement Vehicle | ref(vehicles) | yes |  |
| Old Odometer | int | yes |  |
| New Odometer | int | yes |  |
| Old Condition | long | yes |  |
| New Condition | long | yes |  |
| Reason | long | yes |  |
| Group upgrade fee (0 = free upgrade) | decimal |  |  |

### Online booking requests  (`booking_requests`)
Roles: admin, sales, operations. Statuses: new, approved, rejected.
Actions: approve (from new), reject (from new).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Group | ref(vehicle_groups) | yes |  |
| Branch | ref(branches) | yes |  |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Notes | long |  |  |
| Vehicle | ref(vehicles) |  |  |

### Demand-based pricing policies  (`yield_policies`)
Roles: admin, sales. Statuses: draft, approved, inactive.
Actions: approve (from draft), deactivate (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle group | ref(vehicle_groups) | yes |  |
| Branch | ref(branches) | yes |  |
| Name | text | yes |  |
| Low occupancy (%) | int | yes |  |
| High occupancy (%) | int | yes |  |
| Low demand discount (%) | decimal | yes |  |
| High demand uplift (%) | decimal | yes |  |

### Lease and subscription quotations  (`lease_offers`)
Roles: admin, sales, operations. Statuses: draft, submitted, approved, accepted, rejected.
Actions: submit (from draft), approve (from submitted), accept (from approved), reject (from draft/submitted/approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Branch | ref(branches) | yes |  |
| Agreement type | dropdown | yes | lease, subscription |
| First billing day (first of month) | date | yes |  |
| Term (months) | int | yes |  |
| Vehicle cost | decimal | yes |  |
| Residual value | decimal | yes |  |
| Annual financing rate (%) | decimal | yes |  |
| Monthly service cost | decimal | yes |  |
| Margin markup (%) | decimal | yes |  |
| Deposit | decimal | yes |  |
| Included km per month | int | yes |  |
| Excess kilometre fee | decimal | yes |  |
| Valid until | date | yes |  |
| Calculated monthly quotation | decimal |  |  |
| Calculated term total | decimal |  |  |
| Created agreement | ref(contracts) |  |  |

### Lease / subscription changes  (`lease_amendments`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, completed, rejected.
Actions: submit (from draft), approve (from submitted), complete (from approved), reject (from draft/submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Active agreement | ref(contracts) | yes |  |
| Change type | dropdown | yes | renewal, upgrade, downgrade, early_termination |
| Next unbilled cycle | date | yes |  |
| New exclusive end (first of month) | date | yes |  |
| New monthly rate | decimal | yes |  |
| Approved commercial terms | long | yes |  |

### Rental fee rules  (`rental_fee_policies`)
Roles: admin, sales, operations. Statuses: draft, approved, inactive.
Actions: approve (from draft), deactivate (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branches | ref(branches) | yes |  |
| Vehicle Groups | ref(vehicle_groups) | yes |  |
| Late grace minutes | int | yes |  |
| Charge per commenced late hour | decimal | yes |  |
| Charge per missing fuel percentage point | decimal | yes |  |
| Policy name | text | yes |  |

### Rental additional charges  (`rental_charge_lines`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, rejected, billed.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contracts | ref(contracts) | yes |  |
| Charge type | dropdown | yes | insurance, damage, accessory, delivery, other |
| Net charge | decimal | yes |  |
| Evidence / customer agreement | long | yes |  |

### Recurring agreement renewal proposals  (`renewal_proposals`)
Roles: admin, operations, sales. Statuses: draft, sent, accepted, rejected.
Actions: send (from draft), accept (from sent), reject (from draft/sent).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contracts | ref(contracts) | yes |  |
| Current exclusive end | date | yes |  |
| Proposed exclusive end | date | yes |  |
| Proposed monthly rate | decimal | yes |  |
| Response deadline | date | yes |  |
| Generated amendment | ref(lease_amendments) |  |  |

### Subscription billing suspension  (`subscription_pauses`)
Roles: admin, operations, finance. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contracts | ref(contracts) | yes |  |
| First suspended billing month | date | yes |  |
| Resume billing month (exclusive) | date | yes |  |
| Agreed reason | long | yes |  |

### Paperless agreement acceptance  (`agreement_acceptances`)
Roles: admin, operations. Statuses: draft, sent, accepted, cancelled.
Actions: send (from draft), cancel (from draft/sent).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Contracts | ref(contracts) | yes |  |
| Contract terms and consent disclosure | long | yes |  |
| Immutable displayed snapshot hash | text |  |  |
| Archived displayed terms snapshot | long |  |  |

### Pricing items  (`price_list_items`)
Roles: admin, sales, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Price list | ref(price_lists) | yes |  |
| Vehicle No | ref(vehicles) | yes |  |
| Rent Type | dropdown | yes | Per Day, Fixed, Per Hour, Per KM, Per Month |
| Price | decimal | yes |  |
| Security deposit | decimal | yes |  |
| Travel Type | dropdown |  | Within City, Inter-City, Inter-Country *(editable)* |
| Drive Type | dropdown |  | Self Drive, With Driver, Equipment with Operator *(editable)* |
| Drive Type Charges | decimal |  |  |
| Requires Minimum Time (hours) | int |  |  |
| Restrict Maximum Time (hours) | int |  |  |
| Requires Minimum Distance (KM) | int |  |  |
| Restrict Maximum Distance (KM) | int |  |  |

### Standard charges  (`price_list_charges`)
Roles: admin, sales, operations. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Price list | ref(price_lists) | yes |  |
| Charge Type | dropdown | yes | Airport Pickup, Delivery Fee, Cleaning Fee, Driver Fee, Fuel Charge, Insurance, Late Return Fee, Toll Charge, Other |
| Charge Basis | dropdown | yes | Fixed, Per Hour, Per KM, Per Day, Per Month |
| Amount (before tax) | decimal | yes |  |

### Extras on agreements  (`contract_extras`)
Roles: admin, operations. Statuses: active, removed.
Actions: remove (from active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Agreement | ref(contracts) | yes |  |
| Extra | ref(rental_extras) | yes |  |
| Quantity | int | yes |  |
| Charged | text |  |  |
| Agreed price | decimal |  |  |

## Finance

### Security deposits  (`deposits`)
Roles: admin, finance. Statuses: draft, held, refunded, allocated.
Actions: hold (from draft), refund (from held).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Contract | ref(contracts) | yes |  |
| Amount | decimal | yes |  |
| Method | dropdown | yes | cash, bank, card, online, other |
| Reference | text | yes |  |
| Received On | date | yes |  |
| Settlement Date | date |  |  |
| Payment mode | dropdown |  | cash, bank, card, online |
| Reference | text |  |  |
| Transaction notes | long |  |  |

### Invoices & receivables  (`invoices`)
Roles: admin, finance. Statuses: draft, posted, paid, void, credited, written_off.
Actions: post (from draft), void (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Contract | ref(contracts) |  |  |
| Branch | ref(branches) | yes |  |
| Description | long | yes |  |
| Subtotal | decimal | yes |  |
| Tax Percent | decimal | yes |  |
| Issued On | date | yes |  |
| Due On | date | yes |  |
| Source Key | text |  |  |

### Receipts & allocations  (`payments`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Invoice | ref(invoices) | yes |  |
| Amount | decimal | yes |  |
| Method | dropdown | yes | cash, bank, card, online, other |
| Reference | text | yes |  |
| Received On | date | yes |  |
| Received currency (if not company currency) | text |  |  |
| Amount in that currency | decimal |  |  |

### Credit applications & approvals  (`credit_reviews`)
Roles: admin, credit. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Requested Limit | decimal | yes |  |
| Payment Days | int | yes |  |
| Risk | dropdown | yes | low, medium, high |
| Reason | long | yes |  |
| Review Date | date | yes |  |

### Collection cases & promises  (`collections`)
Roles: admin, credit, finance. Statuses: open, promised, escalated, resolved.
Actions: promise (from open/escalated), escalate (from open/promised), resolve (from open/promised/escalated).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Invoice | ref(invoices) | yes |  |
| Owner | text | yes |  |
| Next Follow Up | date | yes |  |
| Promise Date | date |  |  |
| Promise Amount | decimal |  |  |
| Notes | long | yes |  |

### Invoice disputes  (`disputes`)
Roles: admin, credit, finance. Statuses: open, review, resolved, rejected.
Actions: review (from open), resolve (from review), reject (from review).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Invoice | ref(invoices) | yes |  |
| Reason | long | yes |  |
| Disputed Amount | decimal | yes |  |
| Resolution | long |  |  |
| Opened On | date | yes |  |

### Bank settlement reconciliation  (`bank_lines`)
Roles: admin, finance. Statuses: unmatched, matched.
Actions: match (from unmatched).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Reference | text | yes |  |
| Received On | date | yes |  |
| Amount | decimal | yes |  |
| Payment | ref(payments) |  |  |
| Notes | long |  |  |

### Fleet / branch expenses  (`expenses`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branch | ref(branches) | yes |  |
| Vehicle | ref(vehicles) |  |  |
| Vendor | ref(vendors) |  |  |
| Category | dropdown | yes | fuel, repair, insurance, registration, other *(editable)* |
| Amount | decimal | yes |  |
| Expense On | date | yes |  |
| Reference | text | yes |  |

### Customer credit notes  (`credit_notes`)
Roles: admin, finance. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Invoice | ref(invoices) | yes |  |
| Amount | decimal | yes |  |
| Reason | long | yes |  |
| Issued On | date | yes |  |

### Apply deposits to invoices  (`deposit_allocations`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Deposit | ref(deposits) | yes |  |
| Invoice | ref(invoices) | yes |  |
| Amount | decimal | yes |  |
| Allocated On | date | yes |  |

### Cashier shifts  (`cash_sessions`)
Roles: admin, finance. Statuses: draft, open, closed.
Actions: open (from draft), close (from open).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branch | ref(branches) | yes |  |
| Opening Balance | decimal | yes |  |
| Opened On | date | yes |  |
| Closing Count | decimal |  |  |
| Closed On | date |  |  |
| Expected cash | decimal |  |  |
| Variance (over + / short -) | text |  |  |

### Advance / unallocated receipts  (`advance_receipts`)
Roles: admin, finance. Statuses: draft, posted, allocated, refunded.
Actions: post (from draft), refund (from posted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customers | ref(customers) | yes |  |
| Receipt amount | decimal | yes |  |
| Payment method | dropdown | yes | cash, bank, card |
| Receipt reference | text | yes |  |
| Receipt date | date | yes |  |

### Advance receipt allocations  (`advance_allocations`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Advance Receipts | ref(advance_receipts) | yes |  |
| Invoices | ref(invoices) | yes |  |
| Amount to apply | decimal | yes |  |
| Allocation date | date | yes |  |

### Bad debt write-offs  (`bad_debts`)
Roles: admin, finance, credit. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Invoices | ref(invoices) | yes |  |
| Gross write-off | decimal | yes |  |
| Posting date | date | yes |  |
| Approval evidence | long | yes |  |

### Supplemental debit notes  (`debit_notes`)
Roles: admin, finance. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Invoices | ref(invoices) | yes |  |
| Net additional amount | decimal | yes |  |
| Date | date | yes |  |
| Reason | long | yes |  |
| Generated invoice | ref(invoices) |  |  |

### Pro forma quotations  (`proforma_invoices`)
Roles: admin, finance, sales. Statuses: draft, sent, accepted, rejected.
Actions: send (from draft), accept (from sent), reject (from sent).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customers | ref(customers) | yes |  |
| Branches | ref(branches) | yes |  |
| Agreement | ref(contracts) |  |  |
| Net estimate | decimal | yes |  |
| Tax percent | decimal | yes |  |
| Valid until | date | yes |  |
| Commercial terms | long | yes |  |
| Generated draft invoice | ref(invoices) |  |  |

### Branch operating expense budgets  (`branch_budgets`)
Roles: admin, finance. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branches | ref(branches) | yes |  |
| Operating category | dropdown | yes | fuel, repair, insurance, registration, other *(editable)* |
| Start date | date | yes |  |
| End date | date | yes |  |
| Budget amount | decimal | yes |  |

### Asset disposal accounting  (`asset_disposal_postings`)
Roles: admin, finance. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Disposals | ref(disposals) | yes |  |
| Fixed Assets | ref(fixed_assets) | yes |  |
| Receipt and derecognition date | date | yes |  |
| Verified bank receipt reference | text | yes |  |

### Card chargeback management  (`chargebacks`)
Roles: admin, finance. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Payments | ref(payments) | yes |  |
| Reversed principal | decimal | yes |  |
| Provider fee | decimal | yes |  |
| Provider dispute reference | text | yes |  |
| Bank debit date | date | yes |  |
| Reason | long | yes |  |

### Branch collection targets  (`collection_targets`)
Roles: admin, finance, credit. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branches | ref(branches) | yes |  |
| Start | date | yes |  |
| End | date | yes |  |
| Cash collection target | decimal | yes |  |

### Broker commissions  (`commissions`)
Roles: admin, finance. Statuses: pending, approved, paid.
Actions: approve (from pending), pay (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Broker | ref(brokers) | yes |  |
| Agreement | ref(contracts) | yes |  |
| Rental amount | decimal | yes |  |
| Commission | decimal | yes |  |

### Currencies  (`currencies`)
Roles: admin, finance. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Currency code (e.g. USD) | text | yes |  |
| Name | text | yes |  |
| Units for 1 unit of company currency | text | yes |  |

### Cheque register  (`cheques`)
Roles: admin, finance. Statuses: received, deposited, cleared, bounced.
Actions: deposit (from received), clear (from deposited), bounce (from deposited).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Invoice | ref(invoices) |  |  |
| Cheque number | text | yes |  |
| Bank | text | yes |  |
| Cheque date | date | yes |  |
| Amount | decimal | yes |  |
| Notes | long |  |  |

## Procurement

### Vehicle tenders  (`vehicle_tenders`)
Roles: admin, operations, finance. Statuses: draft, open, awarded, cancelled.
Actions: open (from draft), award (from open), cancel (from draft/open).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Tender title | text | yes |  |
| Vehicle group | ref(vehicle_groups) | yes |  |
| Vehicles needed | int | yes |  |
| Closing date | date | yes |  |
| Specification | long |  |  |

### Tender bids  (`tender_bids`)
Roles: admin, operations, finance. Statuses: submitted, selected, not_selected.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Tender | ref(vehicle_tenders) | yes |  |
| Supplier | ref(vendors) | yes |  |
| Make and model | text | yes |  |
| Price per vehicle | decimal | yes |  |
| Delivery date | date | yes |  |
| Notes | long |  |  |

## Workshop

### Workshop bays  (`garage_bays`)
Roles: admin, workshop. Statuses: active, inactive.
Actions: deactivate (from active).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Branch | ref(branches) | yes |  |
| Bay name | text | yes |  |
| Bay type | dropdown | yes | service, repair, inspection, bodyshop |

### Workshop bay reservations  (`garage_slots`)
Roles: admin, workshop. Statuses: draft, confirmed, completed, cancelled.
Actions: confirm (from draft), complete (from confirmed), cancel (from draft/confirmed).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Bay | ref(garage_bays) | yes |  |
| Work order | ref(work_orders) | yes |  |
| Start | datetime | yes |  |
| End | datetime | yes |  |

### Workshop warranty recovery  (`warranty_claims`)
Roles: admin, workshop, finance. Statuses: draft, submitted, approved, settled, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), settle (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Work Orders | ref(work_orders) | yes |  |
| Vendors | ref(vendors) | yes |  |
| Warranty reference | text | yes |  |
| Claimed amount | decimal | yes |  |
| Approved amount | decimal | yes |  |
| Warranty evidence | long | yes |  |

### Technician labour and job time  (`technician_logs`)
Roles: admin, workshop. Statuses: draft, submitted, approved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Work Orders | ref(work_orders) | yes |  |
| Employees | ref(employees) | yes |  |
| Work start | datetime | yes |  |
| Work finish | datetime | yes |  |
| Internal hourly cost | decimal | yes |  |
| Work performed | long | yes |  |

### Tyre & battery records  (`tyre_battery_records`)
Roles: admin, workshop, operations. Statuses: recorded.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Item | dropdown | yes | Tyre, Battery |
| Action | dropdown | yes | Fitted, Rotated, Replaced, Removed |
| Serial / position | text |  |  |
| Date | date | yes |  |
| Odometer | int |  |  |
| Cost | decimal |  |  |
| Supplier | ref(vendors) |  |  |
| Warranty until | date |  |  |

## Risk & compliance

### Insurance policies  (`insurance`)
Roles: admin, operations, finance. Statuses: active, expired.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Vendor | ref(vendors) | yes |  |
| Policy No | text | yes |  |
| Starts On | date | yes |  |
| Expires On | date | yes |  |
| Premium | decimal | yes |  |
| Excess | decimal | yes |  |
| Coverage | long |  |  |

### Accidents & roadside assistance  (`incidents`)
Roles: admin, operations, workshop. Statuses: open, assigned, resolved.
Actions: assign (from open), resolve (from assigned).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Contract | ref(contracts) |  |  |
| Kind | dropdown | yes | accident, breakdown, theft, total_loss, damage |
| Incident At | datetime | yes |  |
| Description | long | yes |  |
| Reference | text |  |  |
| Estimate | decimal |  |  |

### Insurance claims  (`claims`)
Roles: admin, finance, workshop. Statuses: draft, submitted, approved, rejected, settled.
Actions: submit (from draft), approve (from submitted), reject (from submitted), settle (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Incident | ref(incidents) | yes |  |
| Policy | ref(insurance) | yes |  |
| Claim Ref | text | yes |  |
| Claim Amount | decimal | yes |  |
| Settled Amount | decimal |  |  |
| Notes | long |  |  |

### Traffic fines & tolls  (`fines`)
Roles: admin, operations, finance. Statuses: new, verified, billed, closed.
Actions: verify (from new), bill (from verified), close (from verified/billed).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Contract | ref(contracts) |  |  |
| Customer | ref(customers) |  |  |
| External Ref | text | yes |  |
| Violation At | datetime | yes |  |
| Amount | decimal | yes |  |
| Description | long | yes |  |

## Transportation

### Chauffeur dispatch & transfers  (`trips`)
Roles: admin, operations. Statuses: draft, assigned, in_progress, completed, cancelled.
Actions: assign (from draft), start (from assigned), complete (from in_progress), cancel (from draft/assigned).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Driver | ref(drivers) | yes |  |
| Vehicle | ref(vehicles) | yes |  |
| Branch | ref(branches) | yes |  |
| Pickup | text | yes |  |
| Destination | text | yes |  |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Quoted Amount | decimal | yes |  |
| Notes | long |  |  |

### Driver shifts & time register  (`shifts`)
Roles: admin, operations. Statuses: planned, completed.
Actions: complete (from planned).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Driver | ref(drivers) | yes |  |
| Branch | ref(branches) | yes |  |
| Starts At | datetime | yes |  |
| Ends At | datetime | yes |  |
| Notes | long |  |  |

### Automatic chauffeur allocation  (`driver_allocations`)
Roles: admin, operations. Statuses: draft, completed.
Actions: complete (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Trips | ref(trips) | yes |  |
| Allocation notes | long |  |  |
| Selected driver | ref(drivers) |  |  |

## Accounting

### Financial periods  (`financial_periods`)
Roles: admin, finance. Statuses: open, closed.
Actions: close (from open).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Name | text | yes |  |
| Starts On | date | yes |  |
| Ends On | date | yes |  |

### Chart of accounts  (`ledger_accounts`)
Roles: admin, finance. Statuses: active.

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Code | text | yes |  |
| Name | text | yes |  |
| Account Class | dropdown | yes | asset, liability, equity, revenue, expense |

### Manual journal vouchers  (`manual_journals`)
Roles: admin, finance. Statuses: draft, submitted, approved, posted, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), post (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Debit Account | ref(ledger_accounts) | yes |  |
| Credit Account | ref(ledger_accounts) | yes |  |
| Amount | decimal | yes |  |
| Posting On | date | yes |  |
| Description | long | yes |  |

### Supplier payments  (`supplier_payments`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Supplier Bill | ref(supplier_bills) | yes |  |
| Amount | decimal | yes |  |
| Method | dropdown | yes | cash, bank, card, other |
| Reference | text | yes |  |
| Paid On | date | yes |  |

### Fixed assets and depreciation  (`fixed_assets`)
Roles: admin, finance. Statuses: draft, active, retired.
Actions: activate (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Vehicle | ref(vehicles) | yes |  |
| Name | text | yes |  |
| Acquired On | date | yes |  |
| Cost | decimal | yes |  |
| Residual | decimal | yes |  |
| Useful Months | int | yes |  |

### Monthly depreciation vouchers  (`depreciations`)
Roles: admin, finance. Statuses: draft, posted.
Actions: post (from draft).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Asset | ref(fixed_assets) | yes |  |
| Period On | date | yes |  |

## Credit & collections

### Temporary credit limit approvals  (`credit_exceptions`)
Roles: admin, credit. Statuses: draft, submitted, approved, rejected, inactive.
Actions: submit (from draft), approve (from submitted), reject (from submitted), deactivate (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customers | ref(customers) | yes |  |
| Total temporary credit cap | decimal | yes |  |
| From | date | yes |  |
| To | date | yes |  |
| Reason | long | yes |  |

### Collections legal referral  (`collection_cases`)
Roles: admin, credit, finance. Statuses: draft, submitted, approved, resolved, rejected.
Actions: submit (from draft), approve (from submitted), reject (from submitted), resolve (from approved).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Collections | ref(collections) | yes |  |
| Case reference | text | yes |  |
| Assigned case officer | text | yes |  |
| Next review | date | yes |  |
| Referral evidence | long | yes |  |
| Resolution | long |  |  |

## Sales

### Customer addresses  (`customer_addresses`)
Roles: admin, sales, operations, credit. Statuses: active, inactive.
Actions: deactivate (from active), activate (from inactive).

| Field | Type | Required | Dropdown values |
|---|---|---|---|
| Customer | ref(customers) | yes |  |
| Address Type | dropdown | yes | Registered, Billing, Shipping, Contact, Emergency |
| Address Line 1 | text | yes |  |
| Address Line 2 | text |  |  |
| Address Line 3 | text |  |  |
| City | text |  |  |
| District | text |  |  |
| State | text |  |  |
| Postal Code | text |  |  |

