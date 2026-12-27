# Customer service & complaints

Route: ?page=module&module=tickets

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

open, in_progress, resolved

- assign: open
- resolve: in_progress

## Dependencies

customers

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
