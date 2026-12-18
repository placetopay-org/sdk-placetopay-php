## Changelog

## [Unreleased]
### Added
- Testing portal on `examples/portal` to try every Checkout and Gateway operation from the browser.

### Changed
- **Breaking:** the carrier layer was removed, `PlacetoPay` and `Gateway` send the requests directly. `Carrier`, `RestCarrier`, `GatewayCarrier` and `Settings::carrier()` no longer exist.

### Removed
- **Breaking:** `Authentication::asSoapHeader()` and the `WSU`/`WSSE` constants.

## [2.2.0] - 2026-12-14
### Added
- `Gateway` client to process payments, query transactions and tokenize cards through the Gateway API.

### Changed
- **Breaking:** the messages moved to the `Message\Placetopay` and `Message\Gateway` namespaces.
- The logger masks the sensitive data of the instrument.

## [2.1.0] - 2026-12-14
### Added
- New Checkout operations: cancel sessions, transaction actions (checkout, reauthorize, confirm, cancel), token invalidation and instrument information.
- Preauthorization sessions and partial refunds.

### Changed
- **Breaking:** `Carrier` declares the new operations, custom carriers must implement them.
- **Breaking:** the tranKey is digested with sha256 by default, use the `algorithm` setting to keep sha1.

### Fixed
- `Notification` validates the sha256 signatures.

## [2.0.0] - 2026-12-14
- Update the SDK to PHP 8.1, see the upgrading guide in the README for the breaking changes.
- Entities use PHP 8 constructors with promoted properties and a `fromArray()` factory, `LoaderTrait` was removed.
- Add the `StatusType` and `DocumentType` enums, `StatusType::fromName()` resolves unknown statuses to `UNKNOWN`.
- Reverse uses the `api/transaction` endpoint.

## [1.0.0] - 2026-10-16
- Migrate dnetix/placetopay to placetopay/placetopay-sdk-php.
