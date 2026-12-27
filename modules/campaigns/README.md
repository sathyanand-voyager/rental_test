# Marketing & loyalty campaigns

Route: ?page=module&module=campaigns

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, active, closed

- activate: draft
- close: active

## Dependencies

Tenant and user context

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
