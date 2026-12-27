# Integration hub: developer bridge specification

## Included executable interfaces

The ERP owns the tenant-scoped connections, canonical action catalog, request validation, persistent delivery queue, stable idempotency keys, explicit retries, verified webhook inbox and event routing. Every connection starts disabled. The customer-owned adapter/bridge maps the canonical operations to contracted vendor APIs, performs credential-specific authentication and verifies actual provider results. This is a provisioning framework, not a claim that direct Teller, BENEFIT, SAP, GPS or other vendor APIs are certified or already implemented. No credentials or vendor-specific secrets are supplied.

### Onboard any integration
1. Sign in as company administrator; Integration hub → New connection. Select family, e.g. payments, label Teller or BENEFIT, and a unique uppercase alias e.g. COMPANY_PAYMENT.
2. Provide an approved public HTTPS bridge hostname and path prefix, long randomized bearer token (at least 24 characters) and signing secret (at least 32 characters) as **server environment** values: ARTIFY_INTEGRATION_COMPANY_PAYMENT_BASE_URL, ..._TOKEN, ..._WEBHOOK_SECRET. Do not put secrets in the database or git. Use an approved secrets manager in production. Environment alias is globally unique, preventing tenants sharing secrets by record configuration.
3. Enable the connection. The admin can see the public connection key (not a secret). Configure your bridge with the exact handler paths, bearer token, secret, tenant mapping and webhook URL.
4. Queue an explicit operation from the UI; JSON field names and types are in config/integrations.json or openapi.json. Start the worker. It uses certificate verification, no redirects, pinned public IPv4 resolution, bounded timeout/response size. Production network egress allowlists and independent security testing are required.
5. Verify bridge idempotency in its persistent store. It must never repeat a payment, ledger export or access action with the same request ID. Ambiguous or throttled network responses go to manual review, not automatic retry. A recovered/interrupted job preserves the same request ID. Verify provider status and explicitly retry only if appropriate.
6. A bridge acknowledgment is not proof of cash settlement or government approval. Reconcile finance from provider evidence and post through existing ERP finance workflows; never treat a generic webhook as automatic ledger approval.

### Connection families and use
| Family | Example providers / purpose | Code path |
|---|---|---|
| payments | Teller, BENEFIT, card PSP, payment link, authorization, capture, refund | explicit queue |
| banking | statements, settlement retrieval | explicit queue |
| accounting | SAP, Oracle, Dynamics, other ERP export | queue and opt-in event routes |
| telematics | GPS, odometer, history, geofence sync | canonical request/status |
| messaging | WhatsApp, SMS, email template send, delivery checks | queue |
| maps | Route and matrix service | queue |
| traffic | Government fine lookup, recovery evidence | queue |
| registration | Vehicle verification/renewals | queue |
| insurance | Policy and claim submissions | queue |
| signature | Document e-signature envelope/status | queue |
| booking | OTA, brokers, booking platforms | queue, booking webhooks and route |
| analytics | BI refresh | queue |
| identity | KYC verification | queue |
| document | OCR and secure document service | queue |
| damage | Damage photo assessment service | queue |
| key_access | Contactless key provider | explicit queue |
| roadside | Breakdown assistance | queue |
| payroll | Attendance export | queue |

These families are supported by one canonical transport; actual specialized provider payloads and returned artifacts (such as locations, images, statements, signed documents and settlement records) need a bridge implementation and reconciliation mapping, not generic status alone. Raw cards, identity scans, secrets or document binaries must never be sent in canonical reference fields.

## Outbound to bridge
HTTPS POST `{BASE_URL}/v1/{family}/{operation}`  
Headers: Authorization: Bearer TOKEN; Content-Type: application/json; Idempotency-Key: REQUEST_ID.
Example:
```json
{"request_id":"0123456789abcdef0123456789abcdef","connection":"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa","operation":"create_payment","data":{"invoice_id":42,"amount":"50.000","currency":"BHD"}}
```
The adapter should respond with HTTP 2xx and:
```json
{"request_id":"0123456789abcdef0123456789abcdef","status":"accepted","provider_reference":"PROVIDER-REFERENCE"}
```
Accepted/completed means delivery acknowledged, not settled. Rejected is definitive; unexpected response, transport error, 429 or 5xx becomes review. Never store raw card data. Use approved provider-hosted checkout for sensitive card handling.

## Signed requests from bridge
POST `/integration_api.php?connection=PUBLIC_KEY` with JSON body. Compute:
```text
X-Artify-Timestamp: current Unix epoch seconds
X-Artify-Signature: hex HMAC-SHA256(WEBHOOK_SECRET, timestamp + "." + exact raw JSON body)
```
Timestamp within 300 seconds, maximum 64 KiB body, one event per unique connection/event ID. Identical replay returns duplicate=true; same ID with a different body is rejected.
```json
{"event_id":"booking-ABC","event_type":"booking.request","customer_id":15,"branch_id":1,"group_id":3,"starts_at":"2027-02-01 09:00:00","ends_at":"2027-02-03 09:00:00"}
```
Event type for other families: FAMILY.status (e.g. payments.status), with request_id, provider_reference, status and optional amount/currency. Staff reviews event. Approved booking import creates a booking request, then the ordinary vehicle allocation, confirmation, checkout and deposit/inspection workflow proceeds. Financial webhook is review-only, deliberately not a ledger posting.

### Request-scoped read
POST `/integration_api.php?connection=PUBLIC_KEY&action=fetch` with the same signature on raw body:
```json
{"request_id":"0123456789abcdef0123456789abcdef","entity":"invoice_id"}
```
Returns a restricted projection of only the record identified in that connection's matching queued request (sending, acknowledged, review), never arbitrary tenant browsing. Bridge maps references to its vendor system. The record is current state, not an immutable original snapshot. Preserve provider-side receipt and identity references; restrict external-data sharing by business contract.

### Event routing
Admin can enable accounting invoices.post / supplier_bills.post and booking reservations.confirm / cancel / no_show mappings. Only new matching outbox events are queued; cursor and queue insertion are one transaction. Notifications may consume the local outbox independently. Disable a connection or route to stop new sends. A disabled connection does not cancel transactions already received by a provider. Queue manual sensitive financial and physical-key operations, subject to provider authorization.

## Staging acceptance
- Verify environment injection, disabled defaults and wrong-tenant rejection.
- Use a sandbox bridge and vendor sandbox; verify request mapping, callback HMAC, replay conflicts, time skew and rate limits.
- Validate external credential rotation, secret vault and network allowlist; verify no secret or customer data in logs.
- Reconcile duplicate, timeout, failed settlement, reversed settlement and unmatched callback scenarios.
- Test full provider artifacts, currency/tax and legal compliance before going live. Contracted vendors may not support every operation; confirm each in writing.
