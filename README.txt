HOSPITAL MANAGEMENT SYSTEM (PHP + MySQL)

LOCAL (XAMPP)
1. Copy this folder to xampp/htdocs/hms2 (or any name).
2. Start Apache and MySQL in XAMPP.
3. phpMyAdmin > SQL tab > paste database.sql > Go.
   (Already imported an older version? Run phase5_upgrade.sql instead.)
4. Open http://localhost/hms2/   Login: admin / admin123  (change it!)

HOSTING (InfinityFree)
1. Create a MySQL database in the control panel; note host, db name, user, password.
2. phpMyAdmin > select your database > import database.sql after deleting its first 2 lines (CREATE DATABASE / USE).
3. Edit config.php: the 4 database settings, and set $DEBUG = false.
4. Upload everything inside htdocs EXCEPT database.sql, phase5_upgrade.sql and README.txt.
5. Visit your URL, log in, change the admin password, add a doctor user + doctor profile + patient, book an appointment.
   If you ever see a 500 error right after upload, delete the .htaccess files and try again.

SECURITY CHECKLIST
- Passwords hashed with password_hash; all queries use prepared statements; all output escaped with e()
- CSRF token on every POST form; session id regenerated at login; 30-minute idle timeout
- Role checks on the server for every page; role re-read from the database on each request
- Login blocked for 15 minutes after 5 failed attempts from one IP
- Errors hidden when $DEBUG = false; security headers set in config.php; CSV export protected against formula injection
