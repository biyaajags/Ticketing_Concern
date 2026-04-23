# RBAC Implementation Checklist & Verification Guide

## Quick Start Verification

### Step 1: Database Preparation
```bash
# Option A: Create fresh database
mysql < ticketing-system/database/db_init.sql

# Option B: Alter existing database
ALTER TABLE users MODIFY role ENUM('superadmin','admin','it','user') NOT NULL DEFAULT 'user';
```

### Step 2: Create Super Admin Account
```sql
-- Via SQL (if creating fresh)
INSERT INTO users (name, email, password, role) VALUES 
('Super Admin', 'superadmin@hospital.local', '$2y$10$...hashed_password...', 'superadmin');

-- Or update existing admin via SQL
UPDATE users SET role = 'superadmin' WHERE id = 1;
```

### Step 3: Verify Files Exist
```bash
✓ config/functions.php              (RBAC helpers)
✓ views/dashboard_superadmin.php    (NEW)
✓ views/superadmin_sidebar.php      (NEW)
✓ public/dashboard_superadmin.php   (NEW - wrapper)
✓ views/admin_accounts.php          (MODIFIED)
✓ views/admin_registration.php      (MODIFIED)
✓ views/admin_tickets.php           (MODIFIED)
✓ views/admin_reports.php           (MODIFIED)
✓ views/admin_departments.php       (MODIFIED - sidebar)
```

---

## Feature Verification Checklist

### Authentication & Dashboard Routing
- [ ] Login as superadmin → Redirects to `dashboard_superadmin.php` ✓
- [ ] Login as admin → Redirects to `dashboard_admin.php` ✓
- [ ] Login as IT → Redirects to `dashboard_it.php` ✓
- [ ] Login as User → Redirects to `dashboard_user.php` ✓

### Super Admin Capabilities
- [ ] Access Account Management page ✓
- [ ] See all users from all departments ✓
- [ ] Edit any user account (any role) ✓
- [ ] Create new admin/superadmin accounts ✓
- [ ] View "SUPER ADMIN" badge on sidebar ✓
- [ ] Access all admin pages without restrictions ✓
- [ ] View full ticket/department/report data ✓

### Admin Page Access
- [ ] Admin can access Account Management ✓
- [ ] Admin can access Dashboard ✓
- [ ] Admin can access Tickets page ✓
- [ ] Admin can access Reports page ✓
- [ ] Admin access to Departments page ✓
- [ ] Admin access to Categories page ✓
- [ ] Admin cannot access dashboard_superadmin.php (403 error) ✓

### Department-Based Filtering (Admin)
- [ ] Account list shows only own department users ✓
- [ ] Account list shows own admin account ✓
- [ ] Account list does NOT show other admin accounts ✓
- [ ] Department filter dropdown only shows own department ✓
- [ ] Role filter excludes admin/superadmin options ✓
- [ ] Ticket list filtered to own department only ✓
- [ ] Report data shows only own department stats ✓

### Privilege Escalation Prevention (Admin)
- [ ] Cannot create admin account (form dropdown restricted) ✓
- [ ] Cannot create superadmin account (form dropdown restricted) ✓
- [ ] Attempting to POST admin role returns error ✓
- [ ] Cannot edit other admin accounts (403 redirect) ✓
- [ ] Can edit own account name/email/status ✓
- [ ] **CANNOT change own role to superadmin** (selector disabled) ✓
- [ ] Role selector disabled when admin edits own account ✓

### Role Dropdown Behavior
**Creating New User (Admin)**:
- [ ] Shows: User, IT Staff, Admin ✓
- [ ] Does NOT show: Super Admin ✓

**Creating New User (Super Admin)**:
- [ ] Shows: User, IT Staff, Admin, Super Admin ✓

**Editing Admin Account (Admin)**:
- [ ] Role selector is DISABLED ✓
- [ ] Shows current role (Admin) ✓

**Editing Own Account (Super Admin)**:
- [ ] Role selector is ENABLED ✓
- [ ] Can change to any role ✓

**Filters - Role Dropdown**:
- [ ] Admin sees: All Roles, User, IT Staff, Admin ✓
- [ ] Admin does NOT see: Super Admin ✓
- [ ] Super Admin sees: All Roles, User, IT Staff, Admin, Super Admin ✓

### Sidebar Navigation
- [ ] Super Admin sidebar shows "SUPER ADMIN" badge ✓
- [ ] Admin sidebar shows "ADMIN" label ✓
- [ ] Sidebar includes on all admin pages (dynamic) ✓
- [ ] Navigation links point to correct views ✓

### User Registration Page
- [ ] Admin can access registration page ✓
- [ ] Super Admin can access registration page ✓
- [ ] Admin role dropdown restricted (no admin/superadmin) ✓
- [ ] Attempting to POST admin role returns error ✓
- [ ] Super Admin can see/select all roles ✓

### Error Handling
- [ ] Admin accessing superadmin dashboard → HTTP 403 ✓
- [ ] Admin attempting privilege escalation → "Insufficient permissions" message ✓
- [ ] Admin trying to edit other admin → "Cannot modify this account" ✓
- [ ] Unauthorized role assignment → Redirect with error ✓

---

## Database Verification

### Users Table
```sql
SELECT id, name, email, role, department_id FROM users;
```
Expected: Roles include 'superadmin', 'admin', 'it', 'user'

### Check ENUM Values
```sql
SHOW COLUMNS FROM users WHERE Field = 'role';
```
Expected output:
```
Field: role
Type: enum('superadmin','admin','it','user')
```

### Sample Query for Superadmin
```sql
SELECT COUNT(*) FROM users WHERE role = 'superadmin';
-- Example result: 1 (at least one superadmin should exist)
```

---

## Security Validation

### SQL Injection Prevention
- [ ] All user input goes through PDO prepared statements ✓
- [ ] No direct SQL concatenation with user data ✓
- [ ] Search/filter inputs parameterized ✓

### CSRF Protection
- [ ] Form submissions validate via POST handler checks ✓
- [ ] Redirects prevent accidental resubmission ✓
- [ ] Session-based authentication required ✓

### Access Control Validation
- [ ] `require_role()` enforced at page entry ✓
- [ ] `require_login()` enforced before role check ✓
- [ ] Department filtering at query level ✓
- [ ] Server-side role validation in POST handler ✓

### Client-Side Input Validation
- [ ] Role selector disabled when not permitted ✓
- [ ] Form fields show/hide based on permissions ✓
- [ ] But server-side validation is authoritative ✓

---

## Regression Testing

### Ensure No Breaking Changes
- [ ] User dashboard still works ✓
- [ ] IT dashboard still works ✓
- [ ] Ticket creation/updates by users ✓
- [ ] Ticket assignment/updates by IT ✓
- [ ] Email notifications still trigger ✓
- [ ] Pagination on all tables ✓
- [ ] Filters on all tables ✓
- [ ] Modal forms open/close correctly ✓
- [ ] Sidebar collapse/expand ✓
- [ ] Profile menu displays correctly ✓

---

## Performance Checklist

### Query Optimization
- [ ] Department filtering added to WHERE clause ✓
- [ ] No N+1 queries (no loops calling DB) ✓
- [ ] Pagination limits result sets ✓
- [ ] User object cached statically ✓
- [ ] Dashboard stats computed once ✓

### Frontend Performance
- [ ] No inline JavaScript in loops ✓
- [ ] CSS classes reused (DRY) ✓
- [ ] Modal state managed efficiently ✓
- [ ] Search not real-time (page reload only) ✓

---

## Code Quality Checklist

### PHP Standards
- [ ] Consistent indentation (4 spaces) ✓
- [ ] Meaningful variable names ✓
- [ ] No superfluous comments ✓
- [ ] Functions have single responsibility ✓
- [ ] No echo/die in loops ✓

### Security Standards
- [ ] htmlspecialchars() on all user output ✓
- [ ] json_encode() for JS data ✓
- [ ] Password hashing with PASSWORD_DEFAULT ✓
- [ ] No sensitive data in logs ✓

### Maintainability
- [ ] Consistent error message format ✓
- [ ] Sidebar includes are DRY (reused) ✓
- [ ] Similar pages have similar structure ✓
- [ ] Configuration centralized ✓

---

## Deployment Checklist

### Pre-Deployment
- [ ] All files syntax-checked with `php -l` ✓
- [ ] Database schema updated ✓
- [ ] At least one superadmin created ✓
- [ ] All admins assigned departments ✓
- [ ] Backup of original database ✓

### Deployment Steps
1. [ ] Backup current database
2. [ ] Run `db_init.sql` or ALTER TABLE for existing DB
3. [ ] Update user roles if necessary
4. [ ] Test login with superadmin account
5. [ ] Verify redirect to superadmin dashboard
6. [ ] Test admin account isolation
7. [ ] Verify privilege escalation prevention

### Post-Deployment
- [ ] Monitor error logs for issues
- [ ] Verify all users can access their dashboards
- [ ] Test privilege escalation attempts (verify they fail)
- [ ] Confirm notification system still works
- [ ] Check pagination on all pages
- [ ] Verify filters work correctly

---

## Troubleshooting Guide

### Issue: Admin sees other department data
**Diagnosis**: Department filtering not applied
**Solution**: Check if `$user['department_id']` is NULL in DB
```sql
UPDATE users SET department_id = 1 WHERE role = 'admin';
```

### Issue: Superadmin role not appearing in dropdown
**Diagnosis**: Role enum not updated
**Solution**: 
```sql
ALTER TABLE users MODIFY role ENUM('superadmin','admin','it','user');
```

### Issue: Dashboard redirects to wrong page
**Diagnosis**: `redirect_to_dashboard()` logic issue
**Solution**: Check `config/functions.php` line 56-62

### Issue: Admin can still create admin accounts
**Diagnosis**: Server-side validation not running
**Solution**: Verify POST handler in `admin_accounts.php` line 20

### Issue: Role selector not disabled
**Diagnosis**: JavaScript variable `currentRole` not set
**Solution**: Check if `json_encode($user['role'])` in script tag

---

## Documentation References

- **RBAC_ENHANCEMENTS.md** - Detailed technical documentation
- **IMPLEMENTATION_SUMMARY.md** - Architecture and overview
- **README.md** - Project setup and general info

---

## Sign-Off

### Testing Completed By
- Name: _________________
- Date: _________________
- Status: ☐ PASS ☐ FAIL ☐ PARTIAL

### Issues Found
1. _________________________________
2. _________________________________
3. _________________________________

### Recommendations
1. _________________________________
2. _________________________________
3. _________________________________

---

**Last Updated**: March 3, 2026
**Version**: 1.0 - Initial RBAC Implementation
