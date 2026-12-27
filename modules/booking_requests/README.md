# Online booking requests

Route: ?page=module&module=booking_requests

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

new, approved, rejected

- approve: new
- reject: new

## Dependencies

branches, customers, vehicle_groups, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
