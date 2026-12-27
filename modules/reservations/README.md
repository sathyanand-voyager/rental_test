# Reservations & availability

Route: ?page=module&module=reservations

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, confirmed, cancelled, checked_out, no_show

- confirm: draft
- cancel: draft, confirmed
- no_show: confirmed
- checkout: confirmed

## Dependencies

branches, customers, quotes, vehicles

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
