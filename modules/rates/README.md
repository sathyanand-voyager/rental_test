# Rate cards & promotions

Route: ?page=module&module=rates

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

active, inactive



## Dependencies

branches, customers, vehicle_groups

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
