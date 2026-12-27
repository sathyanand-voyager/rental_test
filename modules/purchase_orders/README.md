# Purchase orders

Route: ?page=module&module=purchase_orders

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, submitted, approved, received, cancelled

- submit: draft
- approve: submitted
- receive: approved
- cancel: draft, submitted

## Dependencies

branches, parts, vendors

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
