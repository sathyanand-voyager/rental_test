# Fixed assets and depreciation

Route: ?page=module&module=fixed_assets

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, active, retired

- activate: draft
- retire: active

## Dependencies

vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
