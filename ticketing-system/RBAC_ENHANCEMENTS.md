# RBAC Enhancements - Superior Admin Dashboard & Privilege Escalation Prevention

## Overview
This document details the comprehensive Role-Based Access Control (RBAC) enhancements implemented in the ticketing system, including:
1. **Super Admin Dashboard**: A new `superadmin` role with unrestricted system access
2. **Privilege Escalation Prevention**: Admins cannot elevate their own roles or manage other admins
3. **Department-Based Data Filtering**: Admins see only their department's data
4. **Role-Aware Navigation**: Sidebars and menus dynamically adjust based on user role
5. **Granular Permission Checks**: Form dropdowns and buttons conditionally display based on permissions

---

## Role Hierarchy

### Roles Overview
```
superadmin  → Unrestricted system access
  ↓
admin       → Department-scoped access
  ↓
it / user   → Role-specific access
```

### Super Admin (`superadmin`)
- **Dashboard**: [public/dashboard_superadmin.php](public/dashboard_superadmin.php)
- **Access**: Full system visibility (all departments, all users, all tickets)
- **Capabilities**:
  - View and manage all user accounts across all departments
  - Create, edit, delete admins and other users
  - View unrestricted analytics and reports
  - Manage all system settings and configurations
  - View all department and ticket data
- **Restrictions**: None

### Admin (`admin`)
- **Dashboard**: [public/dashboard_admin.php](public/dashboard_admin.php)
- **Access**: Department-scoped visibility
- **Capabilities**:
  - View and manage users within their department only
  - Create new users/IT staff in their department
  - Cannot create, delete, or modify other admins or superadmins
  - View tickets and reports for their department only
  - Cannot assign themselves or others to `admin` or `superadmin` roles
- **Restrictions**:
  - Cannot view users outside their department
  - Cannot see other admin accounts
  - Cannot filter by admin or superadmin roles
  - Role selector is disabled when editing own account (preserves current role)
  - Cannot access areas restricted to superadmins

### IT Staff (`it`)
- Role-specific dashboard access
- Department assignment required
- Limited data visibility based on department

### User (`user`)
- Standard dashboard access
- Department assignment required
- Limited data visibility

---

## Implementation Details

### 1. Core RBAC Functions (`config/functions.php`)

#### `current_user()`
```php
SELECT id, name, email, role, department_id FROM users
```
Returns authenticated user with **department_id** included for filtering.

#### `require_role($roles = [])`
- Allows superadmin to bypass all role checks
- Redirects unauthorized users with HTTP 403 error
- Example: `require_role('admin')` allows superadmin + admin

#### `redirect_to_dashboard()`
Routes users to appropriate dashboard:
- `superadmin` → `dashboard_superadmin.php`
- `admin` → `dashboard_admin.php`
- `it` → `dashboard_it.php`
- `user` → `dashboard_user.php`

---

### 2. Account Management RBAC ([views/admin_accounts.php](views/admin_accounts.php))

#### Data Query Restrictions
**For Admin Users:**
```php
// Admins see their own account + users/IT staff in their department
if ($user && $user['role'] === 'admin') {
    $query .= " AND (u.role IN ('user','it') OR u.id = ? )";
    if ($user['department_id']) {
        $query .= " AND (u.department_id = ? OR u.id = ?)";
    }
}
```

**For Super Admins:**
- No filtering applied - full access to all users

#### POST Handler Restrictions
When creating/editing accounts, the system enforces:

1. **Creating New Account (Admin)**:
   - Cannot assign `admin` or `superadmin` roles
   - Cannot assign users outside their department

2. **Editing Another Account (Admin)**:
   - Can only edit users/IT staff in their department
   - Cannot touch other admin or superadmin accounts
   - Cannot elevate role to admin/superadmin

3. **Editing Own Account (Admin)**:
   - Can update name/email/status
   - Cannot elevate to superadmin
   - Role selector is disabled (JavaScript prevents changes)

#### UI Adjustments
**Role Dropdown (Create Form)**:
```php
<?php if ($user && $user['role'] === 'superadmin'): ?>
    <option value="user">User</option>
    <option value="it">IT Staff</option>
    <option value="admin">Admin</option>
    <option value="superadmin">Super Admin</option>
<?php elseif ($user && $user['role'] === 'admin'): ?>
    <option value="user">User</option>
    <option value="it">IT Staff</option>
    <option value="admin">Admin</option>  <!-- Allow self-edit -->
<?php endif; ?>
```

**JavaScript Role Locking**:
```javascript
// Disable role selector when admin edits admin account
if (currentRole === 'admin' && user && user.role === 'admin') {
    roleSelect.disabled = true;
}
```

**Filter Dropdowns**:
- Admins cannot filter by `admin` or `superadmin` roles
- Only superadmins see these options

---

### 3. User Registration ([views/admin_registration.php](views/admin_registration.php))

#### Similar RBAC as Account Management:
```php
if ($user && $user['role'] === 'admin' && in_array($role, ['admin','superadmin'])) {
    $err = "Insufficient permissions to assign this role.";
}
```

#### Role Selection:
- Admins cannot see/select admin/superadmin roles when creating users
- Superadmins have full role selection

---

### 4. Dashboard Navigation

#### Sidebar Switching ([views/superadmin_sidebar.php](views/superadmin_sidebar.php))
```php
<?php
    $u = current_user();
    if ($u && $u['role'] === 'superadmin') include 'superadmin_sidebar.php';
    else include 'admin_sidebar.php';
?>
```

Applied universally across:
- [views/admin_accounts.php](views/admin_accounts.php)
- [views/admin_departments.php](views/admin_departments.php)
- [views/admin_categories.php](views/admin_categories.php)
- [views/admin_registration.php](views/admin_registration.php)
- [views/admin_tickets.php](views/admin_tickets.php)
- [views/admin_reports.php](views/admin_reports.php)
- [views/admin_config.php](views/admin_config.php)

#### Sidebar Features
- **Super Admin Badge**: Visual indicator for superadmin users
- **Dynamic Link Routing**: Points to appropriate views
- **Permissions-Based Visibility**: Hides links admin cannot access

---

### 5. Tickets & Reports RBAC

#### Admin Ticket Filtering ([views/admin_tickets.php](views/admin_tickets.php))
```php
if ($user && $user['role'] === 'admin') {
    if ($user['department_id']) {
        $query .= " AND t.department_id = ?";
    }
}
```
Admins see only tickets assigned to their department.

#### Reports Filtering ([views/admin_reports.php](views/admin_reports.php))
Same department-based restrictions applied to analytics/reports data.

---

## Security Features

### Privilege Escalation Prevention
1. **Server-Side Validation**: All role checks happen in PHP POST handlers
2. **No Trust in Client Input**: Role values are re-validated against current user permissions
3. **Disabled UI Elements**: Form selectors disabled when user lacks permission (prevents accidental submission)
4. **HTTP 403 Redirects**: Unauthorized operations redirect with error messages

### SQL Injection Prevention
- All queries use PDO prepared statements
- User input validated before use in WHERE clauses

### Access Control Checks
- `require_role()` enforced at page entry
- Department filtering applied at query level
- POST handler checks before database modifications

---

## Testing Checklist

### As Super Admin:
- [ ] Login as superadmin
- [ ] Navigate to Account Management
- [ ] Verify all user accounts visible (all departments)
- [ ] Create new admin account
- [ ] Edit any user account
- [ ] View all tickets/departments/reports without filtering

### As Admin User:
- [ ] Login as admin
- [ ] Navigate to Account Management
- [ ] Verify only users from own department visible
- [ ] Cannot see other admin accounts
- [ ] Try to create admin account → should fail with error
- [ ] Try to edit another admin → should fail with error
- [ ] Edit own account → name/email changeable, role selector disabled
- [ ] View tickets → only own department visible
- [ ] View reports → only own department data

### Edge Cases:
- [ ] Admin trying to directly access superadmin dashboard
- [ ] Admin trying to modify URL parameters to view other departments
- [ ] Admin trying to POST role change to superadmin (server-side rejection)
- [ ] Form submission without required department (create user form)

---

## File Modifications Summary

### New Files Created:
- `public/dashboard_superadmin.php` (wrapper)
- `views/dashboard_superadmin.php` (main superadmin dashboard)
- `views/superadmin_sidebar.php` (superadmin navigation)

### Modified Files:
- `config/functions.php` - Enhanced `require_role()`, `current_user()`, `redirect_to_dashboard()`
- `views/admin_accounts.php` - Query filtering, POST handler RBAC, UI adjustments
- `views/admin_registration.php` - Role restriction logic, dropdown filtering
- `views/admin_tickets.php` - Department-based filtering
- `views/admin_reports.php` - Department-based analytics
- `views/admin_departments.php` - Sidebar switching
- `views/admin_categories.php` - Sidebar switching
- `views/admin_config.php` - Sidebar switching

---

## Database Schema Notes

No schema changes required. Existing columns used:
- `users.role` - Stores role: 'user', 'it', 'admin', 'superadmin'
- `users.department_id` - Foreign key for department filtering
- `users.id` - User identification for access checks

---

## API Responses & Error Messages

### Privilege Escalation Attempts:
```
Insufficient permissions
Cannot modify this account
User not found
```

### Redirects:
- Admin accessing superadmin pages → HTTP 403
- Unauthorized role assignment → `Location: admin_accounts.php?msg=Insufficient+permissions`

---

## Future Enhancements

1. **Audit Logging**: Log all privilege-related actions
2. **Fine-Grained Permissions**: Sub-roles (e.g., "ticket admin" vs "user admin")
3. **Delegation**: Allow superadmin to delegate tasks to admins
4. **Session Tracking**: Monitor admin activities in real-time
5. **Two-Factor Authentication**: Enhanced security for admin/superadmin accounts

---

## Version History
- **v1.0** (Mar 3, 2026): Initial RBAC enhancements with superadmin role and privilege escalation prevention
