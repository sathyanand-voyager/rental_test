# Agreement additional drivers

Route: ?page=module&module=additional_drivers

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, approved, active, removed

- approve: draft
- activate: approved
- remove: active

## Dependencies

contracts, drivers

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
