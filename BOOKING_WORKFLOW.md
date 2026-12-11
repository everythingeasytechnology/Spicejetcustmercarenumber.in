# Manual booking workflow

**Status:** Proposed. See the [implementation plan](BOOKING_IMPLEMENTATION_PLAN.md) for the release prerequisites.

## Booking status

| From | To | Required evidence or action |
| --- | --- | --- |
| New | `REQUEST_SUBMITTED` | Valid itinerary, customer identity and request reference |
| `REQUEST_SUBMITTED` | `UNDER_REVIEW` | Authorized staff accept the request for review |
| `UNDER_REVIEW` | `FARE_UPDATED` | Staff record supplier availability and a versioned fare |
| `FARE_UPDATED` | `AWAITING_CUSTOMER_APPROVAL` | Verified quote is presented with an expiry |
| `AWAITING_CUSTOMER_APPROVAL` | `AWAITING_PAYMENT` | Customer accepts the current quote version |
| `AWAITING_PAYMENT` | `PAYMENT_VERIFICATION` | Payment evidence is recorded |
| `PAYMENT_VERIFICATION` | `AWAITING_PAYMENT` | Proof is rejected or the verified total is partial |
| `PAYMENT_VERIFICATION` | `PROCESSING` | Authorized verifier reconciles the full approved amount |
| `PROCESSING` | `TICKET_ISSUED` | Authorized staff verify actual supplier issuance and record ticket evidence |
| Review, approval, or payment pending | `REJECTED`, `EXPIRED`, or `CANCELLED` | Record applicable reason and preserve any payment history |
| `PROCESSING` | `BOOKING_FAILED` | Supplier cannot issue. Retain evidence and reconcile any collected amount. |
| `TICKET_ISSUED` | `CANCELLATION_REQUESTED` → `CANCELLED` | Staff verify supplier cancellation and handle any refund separately |

A changed fare creates a new quote version and requires approval again. If money has already been verified, reconcile it against the new obligation before processing. Confirm the booking and release tickets only after actual issuance.

## Payment status

Track the ledger independently using states such as pending verification, verified partial, verified full, rejected, refund pending, partially refunded and refunded. Verification changes payment totals. It never sets `TICKET_ISSUED`. Expenses, payments and refunds remain auditable after cancellation or failure.
