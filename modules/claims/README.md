# Insurance claims

Route: ?page=module&module=claims

This active module uses controller.php, validated registry fields, and the shared app/bootstrap.php, app/domain.php and app/enterprise.php. See docs/FEATURE_COVERAGE.csv for end-to-end acceptance status.

## Allowed states and transitions

draft, submitted, approved, rejected, settled

- submit: draft
- approve: submitted
- reject: submitted
- settle: approved

## Dependencies

incidents, insurance

Data model and UI field list: manifest.json. Never import schema.reference.sql independently.
