# Database Guide

MentorshipMatch uses MySQL/MariaDB for persistent application data. The PHP application connects through `database/server.php` using `mysqli`; HTML files, JavaScript variables, and JSON files are not database replacements.

## Active database setup

The local connection in `database/server.php` expects:

- Host: `localhost`
- Database: `mentorshipmatch`
- User: `root`
- Password: configured separately for the local MySQL installation

Use a development-only database account and keep real deployment credentials outside source control. The deployment settings in `server.php` show the previous hosting database layout; update them explicitly when moving environments rather than mixing local and hosted database names.

## Main application tables

The PHP code currently expects these core tables:

- `studentstb`: student accounts and profile fields.
- `mentorstb`: mentor accounts, profile fields, and average rating.
- `adminstb`: administrator accounts.
- `mentor_requests`: requests sent by students to mentors.
- `session_requests`: mentor-student session bookings and their status.
- `reviews`: ratings and written feedback for completed sessions.
- `feilds`: available career or expertise fields.
- `student_fields`: student-to-field relationships.
- `mentor_fields`: mentor-to-field relationships.

Table and column names may vary because the project is still under active development. Before adding code, confirm the live schema and keep a checked-in SQL migration or schema export in `database/`.

## Relationships

- A student or mentor account is a user role, but the role currently uses separate account tables.
- A student can send many mentor requests.
- A mentor can receive many mentor requests.
- A pending request becomes accepted or declined once the mentor responds.
- An accepted session request can lead to a booked session and an optional review.
- Career fields connect to student and mentor profiles through junction tables.

Use primary keys and foreign keys where the MySQL engine supports them. Foreign keys prevent orphaned records, such as a session that points to an account that no longer exists.

## Database design checklist

- Give every table a primary key.
- Give every account a unique email address.
- Store password hashes, never plaintext passwords.
- Use `NOT NULL` for required fields.
- Use `CHECK` constraints or application validation for roles and statuses.
- Store timestamps such as `created_at`, `responded_at`, and `updated_at`.
- Add indexes to columns used in searches and joins.
- Define `ON DELETE` behavior deliberately.
- Do not duplicate the same profile data across unrelated tables.
- Prevent duplicate mentor requests and repeated session submissions.

## Local setup

A typical workflow is:

```text
1. Install MySQL or MariaDB.
2. Create a database named mentorship_match or mentorshipmatch.
3. Import the project's SQL schema or migration.
4. Import safe sample data only for development.
5. Update database/server.php with local connection settings.
6. Run a simple SELECT query to verify account, profile, and relationship tables.
```

Do not create or alter application tables during normal page requests. Database setup should be reproducible through a schema or migration file and should report missing tables or insufficient privileges clearly.

Use the name that exists in the live database consistently. The application currently contains references to both `mentorshipmatch` and `4237754_mentorshipmatch`; do not assume they are interchangeable.

## Query safety

Always use prepared statements and bind parameters for values supplied by users:

```php
$stmt = $conn->prepare(
    'SELECT student_id, first_name, last_name FROM studentstb WHERE email = ? LIMIT 1'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
```

Never construct SQL by inserting request or form values directly into the SQL text. Direct interpolation can allow SQL injection.

## Mentor request implementation

For mentor requests and sessions:

- Require the correct signed-in role before displaying or changing records.
- Scope mentor decisions to the signed-in mentor's ID.
- Validate IDs and status transitions on the server.
- Use one status transition for pending to accepted or declined requests.
- Prevent duplicate active requests with a unique constraint or server-side check.
- Add CSRF protection to state-changing forms.
- Return clear errors for invalid IDs, unauthorized actions, duplicate submissions, and database failures.

See `MENTOR-REQUEST-FLOW.md` for the implementation checklist and end-to-end test cases.
