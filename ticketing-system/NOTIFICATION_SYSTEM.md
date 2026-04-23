# Comprehensive Notification System Implementation

## Overview
The ticketing system now includes a complete notification system that notifies users, IT staff, admins, and superadmins of all ticket activities including assignments, transfers, status changes, and comments.

## Notification Types Implemented

### 1. User (Ticket Requester) Notifications

#### When Ticket is Assigned
- **Trigger**: Admin/Superadmin assigns a ticket (pending or any status)
- **Recipient**: The ticket requester (user)
- **Type**: `ticket_assigned_to_user`
- **Message**: "Your ticket has been assigned to an IT specialist: [Ticket Title]"
- **Location**: User Dashboard / Notifications
- **Affected Files**: 
  - `views/admin_tickets.php` (Quick assign & bulk update handlers)

#### When Ticket is Transferred
- **Trigger**: IT staff initiates a transfer to another IT member
- **Recipient**: The ticket requester (user)
- **Type**: `ticket_transfer_initiated`
- **Message**: "Your ticket is being transferred to another IT specialist: [Ticket Title]"
- **Location**: User Dashboard / Notifications

#### When Transfer is Accepted
- **Trigger**: Receiving IT member accepts a transfer
- **Recipient**: The ticket requester (user)
- **Type**: `ticket_reassigned`
- **Message**: "Your ticket has been reassigned: [Ticket Title]"
- **Location**: User Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Accept transfer handler)

#### When Transfer is Rejected
- **Trigger**: Receiving IT member rejects a transfer with reason
- **Recipient**: The ticket requester (user)
- **Type**: `ticket_transfer_rejected`
- **Message**: "Ticket transfer was rejected, still assigned to original IT: [Ticket Title]"
- **Location**: User Dashboard / Notifications
- **Note**: Rejection reason is stored in database for audit trail

#### When Status Changes
- **Trigger**: IT staff changes ticket status via ticket detail page
- **Recipient**: The ticket requester (user)
- **Type**: `ticket_status_update`
- **Message**: "Your ticket status has been updated to [Status]"
- **Location**: User Dashboard / Notifications
- **Affected Files**: 
  - `views/it_ticket_detail.php` (Status change handler)

#### When Comments are Added
- **Trigger**: IT staff adds a comment to ticket
- **Recipient**: The ticket requester (user)
- **Type**: `comment`
- **Message**: "[IT Name] updated Ticket #[ID]: [Comment Preview]"
- **Location**: User Dashboard / Notifications

---

### 2. IT Staff Notifications

#### When Ticket is Assigned to Them
- **Trigger**: Admin assigns a pending or any ticket directly to IT member
- **Recipient**: The assigned IT staff member
- **Type**: `ticket_assigned`
- **Message**: "Ticket assigned to you: [Ticket Title]"
- **Location**: IT Dashboard / Notifications
- **Affected Files**: 
  - `views/admin_tickets.php` (Quick assign & bulk update handlers)

#### When Transfer Request Received
- **Trigger**: Another IT member initiates a transfer to this IT member
- **Recipient**: The receiving IT staff member
- **Type**: `ticket_transfer_request`
- **Message**: "Ticket transfer request: [Ticket Title]"
- **Location**: IT Dashboard / Notifications (Pending/Open Ticket Tables)
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Request transfer handler)

#### When Transfer is Rejected
- **Trigger**: Receiving IT member rejects the transfer they received
- **Recipient**: The IT member who initiated the transfer
- **Type**: `ticket_transfer_rejected`
- **Message**: "Transfer rejected by [IT Name]: [Rejection Reason]"
- **Location**: IT Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Reject transfer handler)

#### When Transfer is Accepted
- **Trigger**: Receiving IT member accepts the transfer
- **Recipient**: The IT member who initiated the transfer
- **Type**: `ticket_transfer_accepted`
- **Message**: "Transfer accepted by [IT Name] for: [Ticket Title]"
- **Location**: IT Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Accept transfer handler)

#### When Status Changes
- **Trigger**: Admin or IT staff changes ticket status
- **Recipient**: The IT member assigned to the ticket
- **Type**: `ticket_status_update`
- **Message**: "Ticket #[ID] status changed to [Status]"
- **Location**: IT Dashboard / Notifications

#### When Comments are Added
- **Trigger**: Admin adds a comment in admin detail page
- **Recipient**: Assigned IT staff member
- **Type**: `comment`
- **Message**: "[Admin Name] updated Ticket #[ID]: [Comment Preview]"
- **Location**: IT Dashboard / Notifications

---

### 3. Admin & Superadmin Notifications

#### When Ticket is Updated
- **Trigger**: Admin assigns a ticket or changes status/priority/category
- **Recipient**: All other admins and superadmins (excluding actor)
- **Type**: `ticket_update`
- **Message**: "[Activity Description] - Ticket #[ID]: [Ticket Title]"
- **Example Activities**: "Status changed to open, Reassigned", "Ticket #45 assigned"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `views/admin_tickets.php` (Update ticket handler)

#### When Quick Assign Occurs
- **Trigger**: Admin quick-assigns a pending ticket to IT
- **Recipient**: All other admins and superadmins (excluding actor)
- **Type**: `ticket_update`
- **Message**: "Ticket #[ID] assigned - [Ticket Title]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `views/admin_tickets.php` (Quick assign handler)

#### When Transfer Request is Made
- **Trigger**: IT staff initiates a transfer to another IT member
- **Recipient**: All admins and superadmins
- **Type**: `ticket_transfer_activity`
- **Message**: "Ticket transfer request - [Ticket Title]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Request transfer handler)

#### When Transfer is Accepted
- **Trigger**: IT staff accepts an incoming transfer
- **Recipient**: All admins and superadmins
- **Type**: `ticket_transfer_activity`
- **Message**: "Transfer accepted by [IT Name] - Ticket #[ID]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Accept transfer handler)

#### When Transfer is Rejected
- **Trigger**: IT staff rejects an incoming transfer
- **Recipient**: All admins and superadmins
- **Type**: `ticket_transfer_activity`
- **Message**: "Transfer rejected by [IT Name] - Ticket #[ID]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `controllers/ticket_transfer.php` (Reject transfer handler)

#### When Status Changes
- **Trigger**: IT staff or admin changes ticket status
- **Recipient**: All admins and superadmins
- **Type**: `ticket_status_update`
- **Message**: "Ticket #[ID] status changed to [Status]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `views/it_ticket_detail.php` (Status change handler)
  - `views/admin_ticket_detail.php` (Status change handler)

#### When Comments are Added
- **Trigger**: IT staff or admin adds a comment
- **Recipient**: All admins and superadmins
- **Type**: `comment`
- **Message**: "[Name] updated Ticket #[ID]: [Comment Preview]"
- **Location**: Admin Dashboard / Notifications
- **Affected Files**: 
  - `views/admin_ticket_detail.php` (Comment handler)

---

## Notification Flow Diagram

```
Ticket Assignment
├─ Admin assigns pending ticket
├─ Notification → User: "Your ticket has been assigned"
├─ Notification → IT: "Ticket assigned to you"
└─ Notification → Admins/Superadmins: "Ticket #X assigned"

Transfer Request
├─ IT initiates transfer
├─ Notification → Receiving IT: "Transfer request received"
├─ Notification → User: "Ticket being transferred"
└─ Notification → Admins/Superadmins: "Transfer request made"

Transfer Acceptance
├─ Receiving IT accepts
├─ Notification → Original IT: "Transfer accepted"
├─ Notification → User: "Ticket reassigned"
└─ Notification → Admins/Superadmins: "Transfer accepted"

Transfer Rejection
├─ Receiving IT rejects with reason
├─ Notification → Original IT: "Transfer rejected: [reason]"
├─ Notification → User: "Transfer rejected, still with original IT"
└─ Notification → Admins/Superadmins: "Transfer rejected"

Status Change
├─ IT/Admin changes status
├─ Notification → User: "Status updated to [status]"
├─ Notification → Assigned IT/Other Staff: "Status changed"
└─ Notification → Admins/Superadmins: "Status changed to [status]"

Comment Added
├─ IT/Admin adds comment
├─ Notification → User: "Comment added: [preview]"
├─ Notification → Assigned IT: "Comment added: [preview]"
└─ Notification → Admins/Superadmins: "Comment added: [preview]"
```

---

## Database Structure

### Notifications Table
```sql
id: INT PRIMARY KEY
user_id: INT (recipient of notification)
actor_id: INT (who performed the action)
type: VARCHAR (notification type)
message: TEXT (notification message)
url: VARCHAR (link to related page)
ticket_id: INT (related ticket)
is_read: BOOLEAN (read status)
created_at: TIMESTAMP
```

### Notification Types in System
- `ticket_assigned` - Ticket assigned to IT
- `ticket_assigned_to_user` - Ticket assigned (user perspective)
- `ticket_transfer_request` - Transfer request received
- `ticket_transfer_initiated` - Transfer initiated (user receives)
- `ticket_transfer_accepted` - Transfer accepted
- `ticket_reassigned` - Ticket reassigned (user perspective)
- `ticket_transfer_rejected` - Transfer rejected
- `ticket_transfer_activity` - Transfer activity (admin perspective)
- `ticket_status_update` - Status changed
- `ticket_update` - General ticket update
- `comment` - Comment added

---

## How Notifications Work

### Creation
Notifications are created using the `create_notification()` function in `config/functions.php`:
```php
create_notification(
    $recipient_id,     // Who receives the notification
    $actor_id,         // Who performed the action
    $type,             // Type of notification
    $message,          // Notification message
    $url,              // Link to related page
    $ticket_id         // Related ticket ID
);
```

### Retrieval
Users can view notifications via the notification system with:
- **Unread count** via `get_unread_notification_count($user_id)`
- **Notification list** via `fetch_notifications($user_id, $limit)`
- **Mark as read** via `mark_notification_read($notif_id)`

### Display
Notifications are displayed in:
- Dashboard notifications dropdown
- Notification bell icon count
- Activity feed (if implemented)

---

## Files Modified

1. **views/admin_tickets.php**
   - Updated: Quick assign handler (3 new notifications)
   - Updated: Ticket update handler (4 new notifications)

2. **controllers/ticket_transfer.php**
   - Updated: Request transfer (3 new notifications)
   - Updated: Accept transfer (additional admin notification)
   - Updated: Reject transfer (4 new notifications)

3. **views/it_ticket_detail.php**
   - Updated: Comment & status update handler (4 new notifications)

4. **views/admin_ticket_detail.php**
   - Updated: Comment & status update handler (4 new notifications)

---

## Testing

Run the notification test script:
```bash
php test_notifications.php
```

This will display:
- Total notification count
- Breakdown by notification type
- Unread notifications per user
- Transfer activity summary
- Assignment notifications summary
- Last 5 notifications created

---

## Summary of Notification Coverage

| Activity | User Notified | IT Notified | Admin Notified | Superadmin Notified |
|----------|---------------|-------------|----------------|---------------------|
| Ticket Assignment | ✅ | ✅ | ✅ | ✅ |
| Transfer Request | ✅ | ✅ | ✅ | ✅ |
| Transfer Acceptance | ✅ | ✅ | ✅ | ✅ |
| Transfer Rejection | ✅ | ✅ | ✅ | ✅ |
| Status Change | ✅ | ✅ | ✅ | ✅ |
| Comments | ✅ | ✅ | ✅ | ✅ |
| Admin Updates | varies | ✅ | ✅ | ✅ |

---

## Future Enhancement Opportunities

1. **Email Notifications**: Send email for critical notifications
2. **Slack Integration**: Post notifications to Slack channels
3. **SMS Alerts**: Critical alerts via SMS
4. **Notification Preferences**: Let users customize which notifications they receive
5. **Notification Templates**: Customizable notification messages
6. **Notification Batching**: Group similar notifications
7. **Notification Archiving**: Archive old notifications instead of deleting
8. **Notification Analytics**: Track notification effectiveness

