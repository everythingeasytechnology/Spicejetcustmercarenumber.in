# Manual flight booking implementation plan

## Audit results

The project runs on PHP, MariaDB and vanilla JavaScript. This audit covered the repository source and the isolated local preview database. The database audit ran in a read-only transaction and read table metadata and counts. No hosted database, customer record contents, credentials, or payment images were inspected.

| Area | Current behavior | Can be reused |
| --- | --- | --- |
| Home and search | `index.html` and `assets/script.js` collect the route, travel dates and party size. `api/flight-airports.php` provides suggestions. | Keep the homepage and the existing search inputs. |
| Flight results | `flight-results.php` calls the RapidAPI one-way or round-trip search. `assets/flight-results.js` filters and sorts returned offers. `includes/flight-fare.php` formats indicative INR fares. | Reuse browsing and filtering. Add server-side validation of a selected itinerary before creating a real request. |
| Book Now | The results page passes the itinerary through browser session storage to `booking-test.html`. The browser copy can be edited and survives only in that browser tab. | Reuse the itinerary presentation. Use a server-side selection record for live requests. |
| Test booking | `booking-test.html` uses fixed sample profiles and posts allowlisted preferences to `api/save-booking-test.php`. The endpoint deduplicates by request token. | Preserve the test endpoint and records. Keep test data out of the live booking tables. |
| Admin | Pages share a PHP session and navigation. Passwords are checked with `password_verify`. The schema has a single admin account type and seeds a default credential. | Reuse the layout and prepared SQL pattern. Add per-action authorization and remove the default credential before granting production access. |
| Payment settings | `payment_settings` holds a single QR image and amount. It contains no booking association, payment verification, reconciliation, or refunds. | A separate per-booking payment ledger is needed. |
| Ticketing | The current RapidAPI integration searches locations and flight offers. There is no supplier issuance, customer login, or private ticket download flow in the repository. | Retain RapidAPI for discovery. Record issuance only from the authorized manual booking channel. |

### Local record inventory

| Table | Rows |
| --- | ---: |
| `admins` | 1 |
| `applications` | 0 |
| `contact_messages` | 0 |
| `site_settings` | 1 |
| `success_stories` | 4 |
| `schema_migrations` | 1 |
| `payment_settings` | 1 |
| `public_photo` | 1 |
| `flight_api_settings` | 0 |
| `booking_test_requests` | 0 |
| `flight_booking_requests` | 0 |

The four success stories match the number of records provided by the original seed. Their individual rows were not inspected. `booking_test_requests` is explicitly for fixtures and is empty in this snapshot. `flight_booking_requests` is an empty preview-only table left from the reverted Eet Flying change. It is absent from the repository schema. A hosted database may differ.

## Authorization required for live implementation

The local project's canonical URL identifies `spicejets.in`. SpiceJet publishes `spicejet.com` as its official website and provides its booking portal under that domain. The request describes an authorized manual channel, but does not establish which site is authorized to operate the customer portal or how staff will verify an issued reservation. Confirm the approved customer hostname and brand, the authorized supplier channel, and the evidence it provides for issued, cancelled and refunded tickets. Credentials belong in the deployment environment. [SpiceJet terms](https://corporate.spicejet.com/Tnc.aspx/content/pdf/ZeroCancellation.aspx) · [SpiceJet booking portal](https://book.spicejet.com/)

## Implementation sequence for the approved environment

1. **Foundation.** Verify the target DB and use an isolated copy for migration rehearsal. Add booking-only schema, authenticated customer identity, admin role checks and audit events. Test customer separation, staff permissions and downgrade with preserved records.
2. **Customer requests.** Check that each segment is eligible under the SpiceJet-only rule, capture the selected offer and search parameters server-side, validate required passenger/contact fields, and create an internal request reference. Verify duplicate submission, route retention and authenticated history. Switch the existing Book Now target only after the replacement passes these checks.
3. **Fare and payments.** Add supplier availability review, versioned INR quotes and customer approval. Track payment evidence independently. Verify partial payments, duplicates, fare rejection, expiry and failed supplier booking.
4. **Fulfilment.** Record supplier-issued PNR and tickets, protect documents, and allow authenticated ticket and invoice retrieval. Add cancellation and refund processing with traceable staff actions. Verify there is no confirmation until issuance evidence passes review.
5. **Release.** Rehearse migrations and rollback, test on the approved hostname with authorized staff, and verify operating procedures. Enable real bookings only after the required end-to-end scenarios have passed.

The repository audit and documentation are complete. The production workflow, its migrations, and its functional tests are pending the authorization and supplier details above.
