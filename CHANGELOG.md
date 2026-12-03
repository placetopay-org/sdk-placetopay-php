## Changelog

[Unreleased]
- Update the SDK to PHP 8.1, see the upgrading guide in the README for the breaking changes.
- Entities use PHP 8 constructors with promoted properties and a `fromArray()` factory, `LoaderTrait` was removed.
- Add the `StatusType` and `DocumentType` enums, `StatusType::fromName()` resolves unknown statuses to `UNKNOWN`.
- Reverse uses the `api/transaction` endpoint.
- The Checkout messages moved from `Message` to the `Message\Placetopay` namespace, the Gateway ones are on `Message\Gateway`.

### Added
- `Gateway` client for the Gateway API, with the same settings and always digesting with sha256:
  - `process()`: `POST gateway/process`, charges a card or a token without redirection, with `action` `checkin` to hold the funds and `payment.dispersion` to split it.
  - `information()` and `interests()`: `POST gateway/information` and `gateway/interests`, credits, installments and their value for a card number or a token.
    With `dispersions` (a mall, `Message\Gateway\Dispersion`) each agreement comes back with its credits (`InstrumentInformation::dispersions()`, `DispersionInformation`) and its interests (`InterestsResponse::dispersions()` and `dispersionFor($agreement)`).
  - `process()` also takes `dispersions`, each store with its own credit and `metadata.interestQueryCode` (multi credit), instead of `payment.dispersion`. `TransactionInformation::dispersionFor(null)` is the principal merchant.
  - `tokenize()`: `POST gateway/tokenize`, stores a card and returns its token (`TokenizeResponse::isTokenized()`), without charging it.
  - `invalidateToken()`: `POST gateway/invalidate`, by token or subtoken.
  - `query()`: `POST gateway/query`, by internal reference.
  - `search()`: `POST gateway/search`, by the merchant reference and amount.
  - `transaction()` with the `GatewayAction` enum and the shortcuts `reverse()`, `refund()`, `checkout()`, `reauthorize()`, `confirm()` and `cancel()`.
  - `reverse()`, `refund()`, `checkout()` and `reauthorize()` take the optional `authorization` of the original transaction, the service rejects them with "El código de autorización no concuerda" when it does not match.
- `Card` entity (`number`, `expiration`, `cvv`) and `otp` on `Instrument`.
- `kind` on `Credit` and `CreditOption`, for the providers that identify the credit by its kind and installment (Paystudio TS). `CreditOption` also reads the options that come with a single `installment`.
- `examples/gateway/` with one file per Gateway operation, and `examples/placetopay/recurring.php`.
- `cancelSession()`: `POST /api/session/{requestId}/cancel`.
- `transaction()` with the actions of `POST /api/transaction` (`TransactionAction` enum) and the shortcuts `checkout()`, `reauthorize()`, `confirm()` and `cancelTransaction()`.
- `invalidateToken()`: `POST /api/instrument/invalidate`.
- `instrumentInformation()`: `POST /api/gateway/information`, with the credits and installments as `CreditOption`.
- `tokenInformation()`: `POST /api/gateway/token`.
- `type` on `RedirectRequest` to create preauthorization (`checkin`) sessions.
- `StatusType::PENDING_CONFIRMATION` and `StatusType::PARTIAL_EXPIRED`.
- `Token::bin()` and `Token::owner()`.
- `reverse()` accepts an optional amount for a partial refund.
- `Instrument::pocket()` to charge a card pocket (Uruguay).
- `algorithm` setting (`sha256` or `sha1`) for the tranKey digest.

### Changed
- The logger masks the card number, cvv, pin, otp and password of the instrument.
- The request logic of `RestCarrier` moved to the `SendsRequests` trait, shared with the `GatewayCarrier`.
- `examples/bootstrap.php` uses `baseUrl`, the removed `url` and `type` settings made the examples fail.
- `ReverseResponse` extends the new `TransactionResponse`.
- `Carrier` declares the new operations, custom carriers must implement them.
- `Status::reason()` returns `''` when the service sends `null` instead of failing.
- `Token::installments()` returns `?int` and the token only sends `installments` when it was requested, as an integer. Before it always sent `"0"`.
- `Credit` uses `null` for the missing `code`, `type` and `groupCode` and omits them, `installment` is 1 when it is not provided. Add `Credit::oneInstallment()`.
- The tranKey is digested with sha256 by default, as the authentication documentation defines it. Before it was always sha1; pass `'algorithm' => 'sha1'` to keep it.
- The `api/gateway/*` requests (`instrumentInformation()`, `tokenInformation()`) always use sha256, the service rejects sha1 there with "Autenticación fallida 102".
- `Notification` validates the `sha256:` prefixed signatures. Before only the deprecated sha1 ones were valid, so every sha256 notification was rejected.

## [1.0.0] - 2026-10-16
- Migrate dnetix/placetopay to placetopay/placetopay-sdk-php.