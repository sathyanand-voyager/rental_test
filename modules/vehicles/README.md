# Vehicle register

Route: ?page=module&module=vehicles

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

available, reserved, on_rent, maintenance, retired

- retire: available

## Dependencies

branches, vehicle_groups

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
