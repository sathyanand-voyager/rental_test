# CRM leads & opportunities

Route: ?page=module&module=leads

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

new, qualified, quoted, won, lost

- qualify: new
- quote: qualified
- win: quoted
- lose: new, qualified, quoted

## Dependencies

customers

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
