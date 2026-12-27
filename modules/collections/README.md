# Collection cases & promises

Route: ?page=module&module=collections

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

open, promised, escalated, resolved

- promise: open, escalated
- escalate: open, promised
- resolve: open, promised, escalated

## Dependencies

customers, invoices

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
