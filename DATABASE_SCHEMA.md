# Manual booking database schema

**Status:** Proposed. No production migration has been applied. See [the implementation plan](BOOKING_IMPLEMENTATION_PLAN.md#local-record-inventory) for the observed tables and counts.

| Proposed records | Purpose and integrity rules |
| --- | --- |
| Bookings and segments | Own the internal public reference, customer ID, party counts, currency and itinerary snapshot. Index customer and status lookups. Enforce unique request and internal-reference keys. |
| Passengers and contact | Link to a booking. Validate required fields against supplier rules. Store only fields required for that booking and restrict reads to its owner or authorized staff. |
| Fare revisions and approvals | Store immutable quote versions and amounts in minor INR units. Bind each customer decision to the specific version. Retain superseded and rejected revisions. |
| Payments and refunds | Record evidence, method, currency, amount, verification state, transaction reference and verifier. Uniqueness rules apply within the identifier’s payment method and scope. Track refunds separately and reconcile against verified payments. |
| Issuance and documents | Link verified supplier PNR, ticket numbers, and issuance evidence to the booking and relevant passengers. Keep original documents private. Preserve document versions and access history. |
| Status history and notes | Append actor, change, previous and next status, and timestamp. Keep admin notes internal. |
| Audit and notifications | Record the actor and action, with identifiers and outcome. Persist notification work in the same transaction when required. |

Keep `booking_test_requests` separate from live data. The residual preview-only `flight_booking_requests` table is also outside the target schema. Use additive versioned migrations and rehearse rollback in isolation. After live rows exist, roll back application behavior first and retain migrated tables and records.
