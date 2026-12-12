# Simple PHP/MySQL setup

1. Create a database and user from cPanel's **MySQL Databases** page. Use the exact generated name, normally similar to `cpaneluser_spicejet`—not a domain such as `example.in`.
2. Open phpMyAdmin and select that database from the left sidebar.
3. Import `database.sql` into the selected database.
4. Open `config.php` and set the exact cPanel database name, username and password.
5. Run the project through your PHP hosting and open `/admin/`.

Default admin credentials:

- Username: `admin`
- Password: `admin123`

Change the default password hash in the `admins` table after the first setup.

Public form endpoints:

- Apply Now: `api/apply.php`
- Contact Us: `api/contact.php`
- Public settings: `api/get-settings.php`

The admin panel can view submitted applications and contact enquiries and update the public phone number, email address and registered address.

## Success Stories

For an existing installation, import the updated `database.sql` into the same database. The import creates the Success Stories and candidate photo tables and imports the four original cards once. Reimporting preserves edits and deletions.

In the admin dashboard, open **Success Stories** to add, edit or delete cards. Use **Candidate photo** to upload or replace a JPG, PNG or WebP up to 2 MB. The public card displays the candidate's initials when a photo is unavailable. Changes appear on `success-story.html` when visitors reload the page. Adding an appointment notice URL makes the notice link visible on that card.

## Flight Search

Subscribe to [Booking COM on RapidAPI](https://rapidapi.com/ntd119/api/booking-com18). For an existing database, run the `CREATE TABLE IF NOT EXISTS flight_api_settings` statement from `database.sql`. In **Admin → Flight API**, save or replace the subscription key. The key saved here takes precedence over the PHP server's `RAPIDAPI_KEY` environment variable. The integration needs the PHP cURL extension. Flight results display estimated INR fares using [Frankfurter reference rates](https://frankfurter.dev/) for foreign-currency offers.
