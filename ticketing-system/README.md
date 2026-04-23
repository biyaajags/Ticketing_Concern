# IT Ticketing Concern System (native PHP)

Quick local ticketing demo using native PHP + MySQL. Designed for XAMPP on Windows.

Setup
1. Place this folder in your webroot (e.g., `c:\xampp\htdocs\TICKECT CONCERN`).
2. Import the SQL file into MySQL (phpMyAdmin) or run:

```sql
-- from mysql client
SOURCE c:/xampp/htdocs/TICKECT CONCERN/ticketing-system/database/db_init.sql;
```

3. Update DB credentials in `config/db.php` if needed.
4. Start Apache + MySQL (XAMPP) and open `http://localhost/TICKECT%20CONCERN/ticketing-system/public/index.php`.

Notes
- Register users via `public/register.php`. For production, restrict role creation and harden security.
- Create an admin using the `password_hash()` output inserted into the `users` table.

Files
- `database/db_init.sql` - DB creation script
- `config/db.php` - PDO connection
- `config/functions.php` - session and role helpers
- `public/index.php`, `public/register.php`, `public/logout.php` - auth
- `views/dashboard_user.php`, `views/dashboard_it.php`, `views/dashboard_admin.php` - role landing pages
- `public/create_ticket.php`, `public/view_tickets.php`, `controllers/ticket_action.php` - ticket features
- `public/styles.css` - styling
