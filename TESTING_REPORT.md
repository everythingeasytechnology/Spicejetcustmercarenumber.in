# Booking testing report

## Executed

Read-only local checks verified the following existing behavior:

| Check | Result |
| --- | --- |
| Homepage and testing page load | HTTP 200 |
| Unauthenticated access to the existing admin dashboard | Redirected to sign-in |
| Invalid round-trip route | HTTP 400 |
| Invalid airport query | HTTP 400 |
| GET to the test submission endpoint | HTTP 405 |
| Invalid sample booking POST | HTTP 422 |
| Database inventory | 11 local tables reviewed by metadata and count. Both booking-related tables contained zero rows. |

No valid test submissions, provider calls, or database writes were made during this audit.

## Required release tests

| Scenario | Required result | Status |
| --- | --- | --- |
| Successful booking request | One request and internal reference. Journey details preserved. | Pending |
| Invalid passenger information | Validation error and no record committed. | Pending |
| Flight unavailable | Staff can close the request with a reason. | Pending |
| Fare increase | New quote version presented for approval. | Pending |
| Customer rejects the updated fare | Request records the decision and stops payment progression. | Pending |
| Payment proof submission | Evidence is private and awaiting review. | Pending |
| Admin payment verification | Only the permitted role verifies a payment. Booking stays unissued. | Pending |
| Partial payment | Verified balance updates and remainder is shown. | Pending |
| Booking failure | Supplier failure is recorded and payment follow-up remains available. | Pending |
| Ticket upload | Invalid uploads are rejected and accepted files stay private. | Pending |
| Successful ticket confirmation | Occurs only after genuine supplier issuance evidence is verified. | Pending |
| Cancellation and refund | Both actions retain their independent records and totals. | Pending |
| Duplicate request prevention | Retries return the same reference and concurrent writes create one request. | Pending |
| Unauthorized access | Admin, customer ownership and protected download checks deny access. | Pending |

The production scenarios require the implementation and approved environment described in [the plan](BOOKING_IMPLEMENTATION_PLAN.md).
