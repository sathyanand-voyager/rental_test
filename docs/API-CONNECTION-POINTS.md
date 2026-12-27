# API connection points

Nothing here talks to a real company yet. Each service needs a provider account and a developer to add the provider's call. The queue, buttons and incoming events were tested with a dummy provider only; no real request was sent.

## Connect one provider
1. Open `app/connectors/<service>.php` and write the provider's call where it says PUT THE PROVIDER'S API CALL HERE. Leave it returning null only if you run your own HTTPS bridge that accepts this package's request format.
2. Set the server environment variables `ARTIFY_INTEGRATION_<ALIAS>_BASE_URL` (public HTTPS), `_TOKEN` and `_WEBHOOK_SECRET`. Keys are never stored in the database.
3. In the Integration hub add the connection, enter the same ALIAS and switch it on.
4. Schedule `php bin/integration_worker.php <tenant id>` and `php bin/reminders.php <tenant id> <admin user id>` with cron, for example every 5 minutes and once a day.
5. Test with the provider's test account first.

A button only queues the request. The worker sends it. The provider's answer is recorded in the hub.

## Buttons on the screens (shown to the admin on a saved record)

| Screen | Button | File | Operation |
|---|---|---|---|
| Invoices & receivables | Send to customer | app/connectors/messaging.php | send_invoice |
| Invoices & receivables | Send payment link | app/connectors/payments.php | payment_link |
| Invoices & receivables | Submit e-invoice | app/connectors/einvoice.php | submit |
| Invoices & receivables | Export to accounting | app/connectors/accounting.php | invoice_export |
| Rental / lease / subscription agreements | Send agreement | app/connectors/messaging.php | send_agreement |
| Rental / lease / subscription agreements | Request e-signature | app/connectors/signature.php | envelope_create |
| Rental / lease / subscription agreements | Hold card deposit | app/connectors/payments.php | authorize_deposit |
| Rental / lease / subscription agreements | Charge saved card | app/connectors/payments.php | charge_recurring |
| Customers | Verify identity | app/connectors/identity.php | account_verify |
| Customers | Run credit check | app/connectors/identity.php | credit_check |
| Document & expiry register | Read scanned ID | app/connectors/document.php | ocr_request |
| Vehicle | Get GPS position | app/connectors/telematics.php | position |
| Vehicle | Check traffic fines | app/connectors/traffic.php | fine_lookup |
| Vehicle | Check registration | app/connectors/registration.php | verify |
| Vehicle | Get charging sessions | app/connectors/charging.php | sessions |
| Insurance policies | Check policy with insurer | app/connectors/insurance.php | policy_status |
| Insurance claims | Send claim to insurer | app/connectors/insurance.php | claim_submit |
| Accidents & roadside assistance | Request towing | app/connectors/roadside.php | assistance_request |
| Check-out / check-in inspection | Photo damage check | app/connectors/damage.php | assessment_request |
| Vehicle groups | Suggest a price | app/connectors/analytics.php | price_suggestion |

## All service files and their operations

| File | Operations |
|---|---|
| app/connectors/payments.php | create_payment, authorize_deposit, capture, refund, status, payment_link, charge_recurring |
| app/connectors/banking.php | statement, settlements |
| app/connectors/accounting.php | invoice_export, journal_export, customer_sync, supplier_bill_export |
| app/connectors/telematics.php | position, odometer, trip_history, geofence_sync |
| app/connectors/messaging.php | send_template, delivery_status, send_invoice, send_agreement |
| app/connectors/maps.php | route, distance_matrix |
| app/connectors/traffic.php | fine_lookup, fine_payment_status |
| app/connectors/registration.php | verify, renewal_status |
| app/connectors/insurance.php | policy_status, claim_submit, claim_status |
| app/connectors/signature.php | envelope_create, envelope_status |
| app/connectors/booking.php | availability_publish, rate_publish, reservation_status |
| app/connectors/analytics.php | dataset_refresh, price_suggestion |
| app/connectors/identity.php | account_verify, credit_check |
| app/connectors/document.php | ocr_request, document_status |
| app/connectors/damage.php | assessment_request, assessment_status |
| app/connectors/key_access.php | access_request, access_revoke |
| app/connectors/roadside.php | assistance_request, assistance_status |
| app/connectors/payroll.php | attendance_export |
| app/connectors/einvoice.php | submit, status |
| app/connectors/charging.php | sessions |

## Incoming events that can create a record

An admin reviews the event in the hub and presses Create record.

| Event | Creates |
|---|---|
| telematics.position | Telematics position register |
| traffic.fine | Traffic fines & tolls |
| charging.session | EV charging |
| payments.received | Receipts & allocations |

Webhook address, signature and request formats: see INTEGRATION-API.md.
