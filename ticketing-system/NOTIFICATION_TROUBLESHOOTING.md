# Notification System - Troubleshooting Guide

## Problem
Notifications appear empty even when tickets are assigned or transferred.

## Solution Steps

### Step 1: Verify Database Setup
**Run this script first:**
```
http://yoursite/ticketing-system/scripts/ensure_notifications_table.php
```

This will:
- Check if notifications table exists
- Create it if missing
- Verify all columns are present
- Show current data count

**Expected Output**: "✅ Notifications table is ready!"

---

### Step 2: Run Comprehensive Diagnostic
**Visit:**
```
http://yoursite/ticketing-system/public/full_diagnostic.php
```

This will show:
- ✓ Total notifications in database
- ✓ Notifications specifically for YOU
- ✓ Whether `fetch_notifications()` is working
- ✓ What the API response looks like
- ✓ Whether your database tables are set up correctly

**Look for these sections:**
1. **Notifications for YOU** - Should show a number (not 0 initially)
2. **Your Notifications (All)** - Should list notifications if any exist
3. Click "Create Test Notification" button to test notification creation

---

### Step 3: Test Ticket Assignment Notifications
**If you're an Admin/Superadmin, visit:**
```
http://yoursite/ticketing-system/test_assignment_notifications.php
```

This page lets you:
1. See all pending tickets
2. Assign a ticket to IT staff
3. Watch notifications being created in real-time
4. Verify the API response

**What to look for:**
- After assignment, you should see "✓ Created notification for..." messages
- The page will show all notifications created

---

### Step 4: Manual Notification Testing
**Visit:**
```
http://yoursite/ticketing-system/public/full_diagnostic.php
```

Click "Create Test Notification" button
- This creates a test notification for your current user
- Go back to your Dashboard
- Check notification icon - you should see the test notification appear

---

## Troubleshooting Decision Tree

### Issue: "Notifications for YOU" shows 0
**Possible causes:**
1. No one has created tickets for you to request
2. No one has assigned pending tickets
3. No one has transferred tickets involving you

**Solution:**
- Go to `test_assignment_notifications.php` (as admin)
- Assign a pending ticket
- Notifications should be created automatically

### Issue: "Notifications for YOU" shows a number, but Dashboard shows "No notifications"
**Possible causes:**
1. JavaScript isn't loading them from API
2. API response format issue

**Solution:**
- Open browser Developer Tools (F12)
- Go to Console tab
- Manually test:
  ```javascript
  fetch('../public/get_notifications.php')
    .then(r => r.json())
    .then(data => console.log(data))
  ```
- Check the output - should show notifications array

### Issue: API returns empty notifications array
**Possible causes:**
1. Database table doesn't exist
2. Current user ID doesn't match

**Solution:**
- Run `ensure_notifications_table.php` first
- Run `full_diagnostic.php` and check "Current User ID"
- Make sure you're logged in to the correct account

### Issue: Test Notification Button doesn't work
**Possible causes:**
1. `create_notification()` function failing
2. Database permissions issue

**Solution:**
- Check browser console for errors
- Run `ensure_notifications_table.php` again
- Try assigning a ticket to see if notifications work

---

## Key Files

| File | Purpose |
|------|---------|
| `/scripts/ensure_notifications_table.php` | Create/verify notifications table |
| `/public/full_diagnostic.php` | Complete system diagnostic |
| `/public/get_notifications.php` | API endpoint for fetching notifications |
| `/test_assignment_notifications.php` | Test assignment & notification creation |
| `/config/functions.php` | Contains `create_notification()` and `fetch_notifications()` |

---

## Manual Ticket Assignment Test (For Admins)

1. Go to Admin → Tickets
2. Find a "Pending" status ticket
3. Click the green "Assign" button
4. Select an IT staff member
5. Click Assign

**Expected behavior:**
- Page reloads with success message
- Ticket status changes to "Open"
- IT staff member receives notification
- Ticket requester receives notification

**If notifications don't appear:**
- Run diagnostic: `full_diagnostic.php`
- Check "Notifications for YOU"
- Check database via: `verify_db_structure.php`

---

## How Notifications Work

```
User creates ticket
    ↓
Admin assigns to IT
    ↓
create_notification() called 3 times:
  - Notify IT staff: "Ticket assigned to you"
  - Notify user requester: "Your ticket has been assigned"
  - Notify other admins: "Ticket #X assigned"
    ↓
Notifications stored in database
    ↓
User visits dashboard
    ↓
JavaScript calls get_notifications.php
    ↓
API returns notifications JSON
    ↓
JavaScript displays in dropdown
```

---

## Quick Reset (If issues persist)

1. Run: `ensure_notifications_table.php`
2. Clear browser cache (Ctrl+F5)
3. Log out and log back in
4. Try assigning a ticket again
5. Check notifications

---

## Still Having Issues?

1. **Check database directly:**
   ```sql
   SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10;
   ```

2. **Check if table exists:**
   ```sql
   DESCRIBE notifications;
   ```

3. **Check for MySQL errors:**
   Visit `debug_notifications_db.php` for detailed database info

4. **Verify functions work:**
   Visit `test_notification_creation.php`

---

## Success Indicators

✅ **Notifications are working when:**
- `full_diagnostic.php` shows notification count > 0 for your user
- Clicking "Create Test Notification" shows it in your Dashboard
- Assigning a ticket creates notifications visible in both database and UI
- Transferring tickets shows notifications for all involved parties

