# RentRide — Vehicle Rental and Booking System

CIS324 Web Engineering · Topic 19 · Academic demo (no real rentals or payments)

Student: Md. Mahadi Hasan | ID: 241-16-039 | Section: 19(A) (confirm before submission)
Instructor: Md. Safayat Hossain, Lecturer

## Run in XAMPP (Windows)

1. Extract this ZIP into XAMPP's `htdocs` directory so that `htdocs/vehicle_rental_system/index.php` exists. If XAMPP is installed in a custom folder, use that folder's `htdocs`.
2. Start Apache and MySQL from XAMPP Control Panel. PHP 8.1+ with pdo_mysql is required.
3. Open `http://localhost/phpmyadmin/`, choose Import, select `database/vehicle_rental_db.sql`, then click Import/Go. The SQL creates the database, four tables and demo records. Import once into a fresh local database.
4. Open the folder `vehicle_rental_system` in VS Code (File → Open Folder).
5. Open `http://localhost/vehicle_rental_system/` in your browser. VS Code Live Server alone cannot execute PHP.
6. If the local MySQL settings differ, set DB_HOST, DB_NAME, DB_USER, DB_PASSWORD environment variables (or adjust local config/database.php). Never commit real credentials. Default local XAMPP root with an empty password is for development only.

## Demo login (local use only)

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@example.test | AdminDemo@2026 |
| Customer | customer@example.test | CustomerDemo@2026 |

These are publicly documented demo accounts, not production credentials. The SQL stores password hashes, not plaintext passwords. Do not expose this installation publicly with demo accounts.

## Features and architecture

- Browse and filter the fleet; customer registration/login; date-based booking with overlap checks; booking history, edit/cancel/delete; admin dashboard, vehicle management and booking status management.
- Full CRUD on vehicles and bookings; deletion of a vehicle with booking history is prevented by foreign keys. Pending bookings can be updated; pending/cancelled bookings can be deleted. Return date is exclusive. Rates and prices are sample BDT data.
- `index.php`: front controller and routing; `app/controllers/`: validation and request handling; `app/models/`: PDO queries; `app/views/`: presentation; `config/database.php`: connection; `api/vehicles.php`: JSON endpoint; `assets/`: CSS/JS.
- Four related tables: users, categories, vehicles, bookings. Rate snapshot preserves the original price; total_cost is a stored transaction amount, calculated server-side. Booking overlap detection uses an InnoDB transaction and vehicle row lock.
- Password hashing, prepared statements, CSRF tokens, escaped HTML, textContent for API output, session regeneration, strict sessions, HttpOnly/SameSite cookies, inactivity timeout, access control and booking ownership checks. Secure flag only applies under HTTPS; localhost is HTTP. No production rate limiting, payment, email verification, or deployment hardening included.
- JSON: `http://localhost/vehicle_rental_system/api/vehicles.php?category=2`. Changing the category dropdown uses fetch; clicking Apply filter performs a normal GET and remembers the category in a preference cookie.

## Local verification checklist (not executed in the authoring environment)

- Import SQL; verify four related tables and four sample vehicles in phpMyAdmin.
- Sign in as customer; browse/filter; create a future booking; check estimated and actual amount; edit pending dates; cancel/delete a booking.
- Try an overlapping booking; it should be rejected. Try an invalid date range and invalid email; both should fail.
- Sign in as admin; add/edit/delete an unused vehicle; confirm a pending booking; cancel or complete a confirmed booking. Attempt deleting a vehicle with booking history; should be blocked.
- While signed in as a customer, visit `index.php?page=admin`; expect HTTP 403. Sign out and check that protected pages redirect to login.
- Open the JSON API and use category filtering without reloading; inspect browser Network tab.
- Capture your own screenshots and record actual test results for Q3–Q7. Do not claim a test passed before running it.

## Submission

Suggested repo name: `241-16-039_19_A_CIS324_Project`. Upload source files, SQL and README; create meaningful commits reflecting actual work. A separate PDF report and AI disclosure are required by the course brief. This archive contains source code only, not the PDF report. AI generated the initial application source and README; disclose the actual assistance, retain the prompts and personally test and review each module. Confirm the instructor's permission covers AI-generated source code.

## Vehicle photos update
The four sample models now display licensed Wikimedia Commons reference photos on the homepage and vehicles page, including JSON API category filtering. Photo credits appear under the images. The ZIP includes photo links and a local illustration fallback, not downloaded JPG files. Online images need internet access. To use the photos offline, save the four JPGs locally using the instructions in `assets/images/README.md`. Existing database records, credentials and SQL schema are unchanged; no new import is required.
