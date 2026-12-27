# Invoice disputes

Route: ?page=module&module=disputes

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

open, review, resolved, rejected

- review: open
- resolve: review
- reject: review

## Dependencies

invoices

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
