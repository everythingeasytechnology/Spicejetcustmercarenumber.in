# Manual booking API documentation

**Status:** Current endpoints are documented below. Live booking operations remain proposed.

| Existing entry point | Behavior |
| --- | --- |
| `GET /api/flight-airports.php?query=...` | Airport autocomplete through RapidAPI. Rejects queries shorter than two characters. |
| `GET /flight-results.php` | Renders results from the selected trip, airports, departure and return dates, and party size. Prices are indicative. |
| `POST /api/save-booking-test.php` | Stores a test profile with allowed preferences and deduplicates on the request token. |

## Proposed endpoints and authorization

| Operation | Authorized actor |
| --- | --- |
| Create a request from a server-owned selection | Authenticated customer |
| List and retrieve request history or booking status | Owning customer or permitted staff |
| Verify availability and record a new quote | Fare-review staff |
| Approve or reject a quote version | Owning customer |
| Submit payment evidence | Owning customer or permitted staff |
| Verify or reject a payment and reconcile partial amounts | Payment-verification staff |
| Record a verified supplier ticket and publish the confirmation | Ticketing staff |
| Request cancellation and record supplier cancellation or refund | Customer requests. Permitted staff record results. |
| Download ticket or invoice | Owning customer or permitted staff |

Require authentication and object-level authorization on reads and writes. Apply CSRF protection to browser mutations and idempotency on create or repeatable actions. Use structured validation errors and distinguish invalid data, unauthorized access, stale versions, and unavailable suppliers. Never return private document locations or include credentials or customer data in diagnostic logs.
