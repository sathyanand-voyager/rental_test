# REST API

Every screen has the same addresses. Send `Authorization: Bearer <key>` over HTTPS. Create keys in the app: API keys.

| Call | Does |
|---|---|
| `GET api.php` | screens this key can use |
| `GET api.php?r={screen}&p=1&status=` | list |
| `GET api.php?r={screen}/{id}` | one record |
| `POST api.php?r={screen}` | create |
| `POST api.php?r={screen}/{id}` | update, send `version` |
| `POST api.php?r={screen}/{id}/actions/{action}` | action, send `version` |

Send an `Idempotency-Key` header on every POST so a retry does not create a second record. Approve, reject and waive are not allowed through the API.

## Example
```
curl -H "Authorization: Bearer $KEY" "https://your-host/api.php?r=reservations"
```

## Screens, fields and actions

| Screen | Fields (* required) | Actions |
|---|---|---|
| `branches` | code*, name*, address, phone, tax_percent | - |
| `customers` | code, title, first_name, middle_name, last_name, name*, date_of_birth, gender, kind*, phone, alternate_phone, email, alternate_email, legal_name, trade_name, company_display_name, document_ref, document_expiry, credit_limit*, payment_days*, billing_address, portal_enabled, social_links, currency_code, rate_discount, parent_customer_id | hold, release |
| `drivers` | code, name*, customer_id, licence_no*, licence_expiry*, phone, employee_ref, employee_id | - |
| `leads` | customer_id, name*, contact, source, expected_value*, follow_up, notes, group_id, service_type, pickup_date, pickup_branch_id | qualify, quote, win, lose |
| `vehicle_groups` | name*, category*, seats*, daily_rate*, weekly_rate*, monthly_rate*, included_km*, excess_km_rate*, deposit* | - |
| `vehicles` | plate*, vehicle_name, engine_no, vin*, model_year*, capacity, branch_id*, location, geo_city, group_id*, make*, model*, odometer*, purchase_cost*, purchase_date*, registration_expiry*, insurance_expiry*, service_due_date, service_due_km, fuel_type, battery_kwh, vehicle_attributes | retire |
| `rates` | group_id*, branch_id, customer_id, name*, valid_from*, valid_to*, daily_rate*, weekly_rate*, monthly_rate*, included_km*, excess_km_rate*, deposit*, priority*, vehicle_id, travel_type | - |
| `quotes` | customer_id*, group_id*, branch_id*, starts_at*, ends_at*, quoted_total*, valid_until*, notes | send, accept |
| `reservations` | transaction_date, customer_id*, vehicle_id*, rental_type, duration_type, rate_type, travel_type, starts_at*, ends_at*, rental_charge, deposit_amount, distance_km, tax_rate, tax_amount, total_amount, advance_amount, branch_id*, quote_id, channel*, km_rate, drop_branch_id, broker_id, promo_code, voucher_no, extra_attributes, notes | confirm, cancel, no_show, checkout |
| `contracts` | customer_id*, vehicle_id*, branch_id*, reservation_id, kind*, starts_at*, ends_at*, rate_total*, deposit_required*, included_km*, excess_km_rate*, next_bill_date, period_rate, out_odometer*, in_odometer, extra_charges, notes, replacement_km, return_branch_id | activate, return, close, cancel |
| `inspections` | txn_date, txn_time, contract_id*, direction*, odometer*, fuel_percent*, licence_no, chk_exterior, chk_interior, chk_tyres, chk_lights, chk_documents, chk_spare_tyre, chk_tools, chk_accessories, condition_notes*, extra_km_charge, late_charge, fuel_charge, damage_charge, other_charge, damage_details, photo_reference, signed_reference, keys_count, damage_zones | complete |
| `transfers` | vehicle_id*, from_branch_id*, to_branch_id*, requested_on*, odometer*, notes, transporter, transport_cost | complete, cancel |
| `deposits` | customer_id*, contract_id*, amount*, method*, reference*, received_on*, settlement_date, settlement_mode, settlement_reference, settlement_notes | hold, refund |
| `invoices` | customer_id*, contract_id, branch_id*, description*, subtotal*, tax_percent*, issued_on*, due_on*, source_key | post, void |
| `payments` | customer_id*, invoice_id*, amount*, method*, reference*, received_on*, currency_code, currency_amount | post |
| `credit_reviews` | customer_id*, requested_limit*, payment_days*, risk*, reason*, review_date* | submit |
| `collections` | customer_id*, invoice_id*, owner*, next_follow_up*, promise_date, promise_amount, notes* | promise, escalate, resolve |
| `disputes` | invoice_id*, reason*, disputed_amount*, resolution, opened_on* | review, resolve |
| `vendors` | name*, kind*, email, phone, payment_days* | - |
| `parts` | sku*, name*, unit_cost*, reorder_level*, branch_id*, barcode | - |
| `purchase_orders` | vendor_id*, branch_id*, part_id, description*, quantity*, unit_cost*, expected_on* | submit, receive, cancel |
| `stock_moves` | part_id*, move_kind*, quantity*, reference*, job_id, move_date* | post |
| `work_orders` | vehicle_id*, vendor_id, kind*, description*, estimated_cost*, actual_cost, scheduled_on*, completed_on, next_service_date, next_service_km, technician | start, complete, cancel |
| `insurance` | vehicle_id*, vendor_id*, policy_no*, starts_on*, expires_on*, premium*, excess*, coverage | - |
| `incidents` | vehicle_id*, contract_id, kind*, incident_at*, description*, reference, estimate | assign, resolve |
| `claims` | incident_id*, policy_id*, claim_ref*, claim_amount*, settled_amount, notes | submit, settle |
| `fines` | vehicle_id*, contract_id, customer_id, external_ref*, violation_at*, amount*, description* | verify, bill, close |
| `trips` | customer_id*, driver_id*, vehicle_id*, branch_id*, pickup*, destination*, starts_at*, ends_at*, quoted_amount*, notes | assign, start, complete, cancel |
| `documents` | entity_kind*, reference*, document_type*, secure_location*, expires_on, notes | - |
| `tickets` | customer_id*, subject*, description*, priority*, assigned_to*, due_on* | assign, resolve |
| `campaigns` | name*, starts_on*, ends_on*, discount_percent*, description* | activate, close |
| `bank_lines` | reference*, received_on*, amount*, payment_id, notes | match |
| `expenses` | branch_id*, vehicle_id, vendor_id, category*, amount*, expense_on*, reference* | post |
| `shifts` | driver_id*, branch_id*, starts_at*, ends_at*, notes | complete |
| `disposals` | vehicle_id*, buyer*, expected_value*, sale_value, sale_date, notes, sale_method, auction_date | sell |
| `extensions` | contract_id*, new_end*, reason* | submit, complete |
| `financial_periods` | name*, starts_on*, ends_on* | close |
| `ledger_accounts` | code*, name*, account_class* | - |
| `manual_journals` | debit_account_id*, credit_account_id*, amount*, posting_on*, description* | submit, post |
| `supplier_bills` | vendor_id*, branch_id*, purchase_order_id, supplier_reference*, subtotal*, tax_percent*, issued_on*, due_on*, description* | post, void |
| `supplier_payments` | supplier_bill_id*, amount*, method*, reference*, paid_on* | post |
| `credit_notes` | invoice_id*, amount*, reason*, issued_on* | submit, post |
| `deposit_allocations` | deposit_id*, invoice_id*, amount*, allocated_on* | post |
| `additional_drivers` | contract_id*, driver_id*, fee*, notes | activate, remove |
| `return_branches` | contract_id*, return_branch_id*, fee*, reason* | submit, complete |
| `vehicle_exchanges` | contract_id*, replacement_vehicle_id*, old_odometer*, new_odometer*, old_condition*, new_condition*, reason*, upgrade_fee | submit, complete |
| `fixed_assets` | vehicle_id*, name*, acquired_on*, cost*, residual*, useful_months* | activate |
| `depreciations` | asset_id*, period_on* | post |
| `cash_sessions` | branch_id*, opening_balance*, opened_on*, closing_count, closed_on, expected_cash, variance | open, close |
| `employees` | branch_id*, name*, employee_no*, job_title*, joined_on*, email | deactivate |
| `attendance` | employee_id*, starts_at*, ends_at*, notes | - |
| `booking_requests` | customer_id*, group_id*, branch_id*, starts_at*, ends_at*, notes, vehicle_id | - |
| `yield_policies` | group_id*, branch_id*, name*, low_threshold*, high_threshold*, discount_percent*, uplift_percent* | deactivate |
| `lease_offers` | customer_id*, vehicle_id*, branch_id*, kind*, starts_on*, months*, vehicle_cost*, residual_value*, annual_rate*, monthly_service*, markup_percent*, deposit_required*, monthly_km*, excess_km_rate*, valid_until*, monthly_quote, total_quote, contract_id | submit, accept |
| `lease_amendments` | contract_id*, reason*, effective_on*, new_ends_on*, new_period_rate*, notes* | submit, complete |
| `garage_bays` | branch_id*, name*, kind* | deactivate |
| `garage_slots` | bay_id*, work_order_id*, starts_at*, ends_at* | confirm, complete, cancel |
| `loyalty_entries` | customer_id*, invoice_id, kind*, points*, reference* | post, cancel |
| `vehicle_acquisitions` | vendor_id*, branch_id*, group_id*, vin*, plate*, make*, model*, model_year*, odometer*, purchase_cost*, purchase_date*, registration_expiry*, insurance_expiry*, residual*, useful_months*, vehicle_id, asset_id | submit, complete |
| `service_calls` | incident_id*, treatment*, vendor_id, assigned_resource*, estimated_arrival*, scheduled_on*, estimated_cost*, resolution, work_order_id | assign, resolve, cancel |
| `rental_fee_policies` | branch_id*, group_id*, grace_minutes*, late_hourly*, fuel_percent_rate*, name* | deactivate |
| `rental_charge_lines` | contract_id*, kind*, amount*, reason* | submit |
| `advance_receipts` | customer_id*, amount*, method*, reference*, received_on* | post, refund |
| `advance_allocations` | receipt_id*, invoice_id*, amount*, allocated_on* | post |
| `bad_debts` | invoice_id*, amount*, posting_on*, reason* | submit, post |
| `debit_notes` | invoice_id*, net_amount*, issued_on*, reason*, new_invoice_id | submit, post |
| `proforma_invoices` | customer_id*, branch_id*, contract_id, subtotal*, tax_percent*, valid_until*, description*, invoice_id | send, accept |
| `credit_exceptions` | customer_id*, temporary_limit*, valid_from*, valid_to*, reason* | submit, deactivate |
| `fuel_logs` | vehicle_id*, vendor_id, recorded_on*, odometer*, litres*, total_cost*, reference*, expense_id | post |
| `supplier_quotes` | vendor_id*, part_id*, unit_cost*, quantity*, valid_until*, delivery_on*, reference*, purchase_order_id | submit, complete |
| `warranty_claims` | work_order_id*, vendor_id*, claim_ref*, claimed_amount*, approved_amount*, notes* | submit, settle |
| `residual_valuations` | vehicle_id*, valued_on*, market_value*, source*, notes | submit |
| `renewal_proposals` | contract_id*, current_end*, proposed_end*, monthly_rate*, valid_until*, amendment_id | send, accept |
| `collection_cases` | collection_id*, reference*, owner*, next_review_on*, reason*, resolution | submit, resolve |
| `branch_budgets` | branch_id*, category*, starts_on*, ends_on*, amount* | submit |
| `overtime_records` | attendance_id*, standard_minutes*, hourly_rate*, multiplier_percent*, overtime_minutes, overtime_amount | submit |
| `asset_disposal_postings` | disposal_id*, asset_id*, posting_on*, receipt_reference* | submit, post |
| `approval_limits` | user_id*, module_name*, maximum_amount* | submit, deactivate |
| `chargebacks` | payment_id*, amount*, fee*, reference*, posting_on*, reason* | submit, post |
| `subscription_pauses` | contract_id*, starts_on*, ends_on*, reason* | submit |
| `technician_logs` | work_order_id*, employee_id*, starts_at*, ends_at*, hourly_rate*, notes* | submit |
| `collection_targets` | branch_id*, starts_on*, ends_on*, amount* | submit |
| `driver_allocations` | trip_id*, notes, selected_driver_id | complete |
| `geofences` | vehicle_id*, name*, latitude*, longitude*, radius_m* | deactivate |
| `location_readings` | vehicle_id*, latitude*, longitude*, recorded_at*, reference* | post |
| `agreement_acceptances` | contract_id*, terms*, snapshot_hash, snapshot_payload | send, cancel |
| `workshop_enquiries` | enquiry_date*, customer_id*, vehicle_id*, source, service_type*, appointment_at, complaint*, pickup_required, pickup_address, work_order_id | convert, cancel |
| `service_reminders` | customer_id*, vehicle_id*, reminder_type*, due_date*, assigned_to, follow_up, notes | contact, book, done, ignore |
| `mechanics` | mechanic_type*, code*, name*, phone, role, specialization, employee_id | deactivate, activate |
| `spare_requisitions` | request_date*, branch_id*, required_by, part_id*, quantity*, notes, job_id | cancel, issue |
| `vehicle_readiness` | vehicle_id*, contract_id, cleaned*, fuel_ok*, safety_ok*, work_order_id, notes | ready |
| `vehicle_movements` | reservation_id*, kind*, address*, scheduled_at*, driver_id, charge, notes, receiver_name | dispatch, arrive, cancel |
| `general_masters` | list_type*, code*, name* | deactivate, activate |
| `geographic_areas` | country*, state, district, city, postal_codes | deactivate, activate |
| `attributes` | name*, attribute_values, geographic_details | deactivate, activate |
| `price_lists` | name*, branch_id*, location, effective_date*, currency_code, notes | activate, cancel |
| `price_list_items` | price_list_id*, vehicle_id*, rate_type*, price*, deposit_amount*, travel_type, rental_type, drive_charge, min_hours, max_hours, min_km, max_km | deactivate, activate |
| `price_list_charges` | price_list_id*, charge_type*, basis*, amount* | deactivate, activate |
| `legacy_rates` | vehicle_id*, rental_type, duration_type, rate_type*, rate*, deposit_amount*, tax_percent | deactivate, activate |
| `price_adjustments` | name*, kind*, percent, amount, date_from, date_to, branch_id, to_branch_id, min_utilisation | deactivate, activate |
| `rental_extras` | name*, basis*, amount* | deactivate, activate |
| `contract_extras` | contract_id*, extra_id*, quantity*, basis, amount | remove |
| `damage_items` | contract_id*, description*, estimate*, liability*, notes | dispute, bill |
| `tyre_battery_records` | vehicle_id*, item*, action*, serial_no, done_on*, odometer, cost, vendor_id, warranty_until | - |
| `charging_sessions` | vehicle_id*, contract_id, charged_at*, location*, kwh*, cost*, battery_from, battery_to | - |
| `brokers` | name*, phone, email, commission_percent*, rate_discount | deactivate, activate |
| `commissions` | broker_id*, contract_id*, base_amount*, amount* | pay |
| `waitlist` | customer_id*, group_id*, branch_id*, starts_at*, ends_at*, notes | offer, fulfil, cancel |
| `dropdown_options` | list_name*, value*, hide* | deactivate, activate |
| `document_templates` | doc_type*, title*, style*, colour*, company_name, company_details, intro, terms, payment_details, signature_label, title_ar, intro_ar, terms_ar | deactivate, activate |
| `promo_codes` | code*, percent*, valid_from*, valid_to* | deactivate, activate |
| `cash_movements` | session_id*, kind*, amount*, reason* | post |
| `customer_addresses` | customer_id*, address_type*, line1*, line2, line3, city, district, state, postal_code | deactivate, activate |
| `customer_feedback` | customer_id*, vehicle_id, feedback_date*, rating*, comments* | deactivate, activate |
| `customer_complaints` | customer_id*, vehicle_id, complaint_date*, complaint*, assigned_to, resolution | start, resolve |
| `currencies` | code*, name*, rate* | deactivate, activate |
| `cheques` | customer_id*, invoice_id, cheque_no*, bank*, cheque_date*, amount*, notes | deposit, clear, bounce |
| `vehicle_tenders` | title*, group_id*, quantity*, closing_date*, specification | open, award, cancel |
| `tender_bids` | tender_id*, vendor_id*, make_model*, unit_price*, delivery_on*, notes | - |

Outgoing calls to payment, messaging, GPS, accounting and other providers use the Integration hub: see INTEGRATION-API.md.
