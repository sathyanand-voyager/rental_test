# Chauffeur dispatch & transfers

Route: ?page=module&module=trips

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, assigned, in_progress, completed, cancelled

- assign: draft
- start: assigned
- complete: in_progress
- cancel: draft, assigned

## Dependencies

branches, customers, drivers, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
