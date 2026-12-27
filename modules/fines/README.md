# Traffic fines & tolls

Route: ?page=module&module=fines

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

new, verified, billed, closed

- verify: new
- bill: verified
- close: verified, billed

## Dependencies

contracts, customers, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
