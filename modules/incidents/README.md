# Accidents & roadside assistance

Route: ?page=module&module=incidents

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

open, assigned, resolved

- assign: open
- resolve: assigned

## Dependencies

contracts, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
