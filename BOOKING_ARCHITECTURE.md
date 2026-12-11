# Manual booking architecture

**Status:** Proposed for the approved customer portal. See the [audit and implementation plan](BOOKING_IMPLEMENTATION_PLAN.md) for the authorization and supplier details still needed.

| Boundary | Responsibility |
| --- | --- |
| Public search | Keep the existing homepage, airport lookup, one-way and round-trip results, filtering and sorting. Show search fares as estimates. |
| Selection | Maintain a server-owned itinerary snapshot with the route, travel dates, passenger counts, flight identifiers and currency. Restrict requests to eligible SpiceJet itineraries. Define eligibility for codeshares before enabling them. |
| Customer area | Authenticate the customer before showing history, approval actions, payment evidence, or downloads. Authorize each action against the booking owner. A reference alone does not confer access. |
| Admin area | Reuse the PHP admin layout. Assign explicit permissions for booking operations, fare review, payment verification, ticket issuance, and refunds. Keep internal notes and audit events out of customer responses. |
| Booking service | Check status and quote version on every write. Commit each action and its audit event together. Use idempotency keys and database uniqueness to handle retries and concurrent actions. |
| Manual supplier channel | Staff verify availability and fare, then issue through their authorized channel. Record the genuine supplier reference and issuance evidence. RapidAPI supplies discovery data. |
| Files and notifications | Keep uploads in private storage. Validate type, size and contents. Authorize every download and return attachments. Queue notifications after successful commits. |

Keep the internal booking reference separate from supplier PNR and ticket identifiers. Limit passenger fields to those the approved supplier needs. Production access requires secure sessions, transport encryption, credential rotation, and logs that omit contact details and document contents.
