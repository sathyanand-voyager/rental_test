# Supplier bills & payables

Route: ?page=module&module=supplier_bills

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, posted, paid, void

- post: draft
- void: draft

## Dependencies

branches, purchase_orders, vendors

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
