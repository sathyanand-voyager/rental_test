# Garage job cards & maintenance

Route: ?page=module&module=work_orders

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, approved, in_progress, completed, cancelled

- approve: draft
- start: approved
- complete: in_progress
- cancel: draft, approved

## Dependencies

vehicles, vendors

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
