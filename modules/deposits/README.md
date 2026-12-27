# Security deposits

Route: ?page=module&module=deposits

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, held, refunded, allocated

- hold: draft
- refund: held

## Dependencies

contracts, customers

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
