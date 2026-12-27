# Rental / lease / subscription agreements

Route: ?page=module&module=contracts

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, active, returned, closed, cancelled

- activate: draft
- return: active
- close: returned
- cancel: draft

## Dependencies

branches, customers, reservations, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
