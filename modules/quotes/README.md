# Quotations

Route: ?page=module&module=quotes

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, sent, accepted, rejected

- send: draft
- accept: sent
- reject: draft, sent

## Dependencies

branches, customers, vehicle_groups

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
