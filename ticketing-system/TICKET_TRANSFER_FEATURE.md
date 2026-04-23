# Ticket Transfer Feature Documentation

## Overview

The Ticket Transfer feature allows IT staff to transfer tickets to other IT members for reassignment. The receiving IT member can accept or reject the transfer request with an optional reason for rejection.

## Database Schema

### `ticket_transfers` Table

```sql
CREATE TABLE ticket_transfers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  transferred_by INT NOT NULL,
  transferred_to INT NOT NULL,
  status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
  rejection_reason TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (transferred_to) REFERENCES users(id) ON DELETE CASCADE
);
```

## Workflow

### 1. **Transfer Request Creation**

**Who:** IT staff member assigned to a ticket or Admin
**Where:** IT Ticket Detail page
**How:**
- Click "TRANSFER TO IT" button
- Select the IT member to transfer to
- (Optional) Add a message about the ticket
- Click "Send Transfer Request"

**What happens:**
- Transfer request is created with `status='pending'`
- Target IT member receives notification
- Transfer appears in target IT's "Pending Transfer Requests" section on dashboard

### 2. **Accepting Transfer Request**

**Who:** The IT member who received the transfer request
**Where:** IT Dashboard - "Pending Transfer Requests" section OR Transfer acceptance modal
**How:**
- Click "ACCEPT" button on the transfer request
- Confirm in the acceptance modal
- Click "Accept Ticket"

**What happens:**
- Transfer status changes to `status='accepted'`
- Ticket is assigned to the accepting IT member
- Original IT member receives notification
- Ticket requester is notified of reassignment
- Transfer request disappears from pending list

### 3. **Rejecting Transfer Request**

**Who:** The IT member who received the transfer request
**Where:** IT Dashboard - "Pending Transfer Requests" section OR Transfer rejection modal
**How:**
- Click "REJECT" button on the transfer request
- Enter a reason for rejection (required)
- Click "Reject Transfer"

**What happens:**
- Transfer status changes to `status='rejected'`
- Rejection reason is stored in database
- Original IT member receives notification with reason
- Ticket remains with original assignee
- Transfer request disappears from pending list

## Key Features

### Automatic Notifications

- **Transfer Request:** Notifies receiving IT when transfer is sent
- **Transfer Accepted:** Notifies sending IT and ticket requester
- **Transfer Rejected:** Notifies sending IT with rejection reason

### Access Control

- Only assigned IT member or Admin can initiate transfer
- Only receiving IT member can accept/reject transfer
- IT members can only transfer to other IT members in same department (regular IT) or any IT (Admin)

### UI Components

#### Transfer Button (IT Ticket Detail)
```
[TRANSFER TO IT] button in ticket sidebar
Opens modal to select recipient IT member
```

#### Transfer Modal
```
- Select IT Member (dropdown)
- Optional Message textarea
- Send/Cancel buttons
```

#### Pending Transfer Requests Section (IT Dashboard)
```
Shows list of pending transfer requests
Each request shows:
- Ticket ID and title
- From (sending IT member name)
- Department
- Priority
- Accept/Reject buttons
```

#### Accept Modal
```
Shows ticket details and confirmation
[Cancel] [Accept Ticket] buttons
```

#### Reject Modal
```
Text area for rejection reason (required)
[Cancel] [Reject Transfer] buttons
```

## Files Modified/Created

### New Files
- `/controllers/ticket_transfer.php` - Transfer request handler
- `/scripts/create_ticket_transfers_table.php` - Database migration
- `/test_ticket_transfer.php` - Test and verification script

### Modified Files
- `/views/it_ticket_detail.php` - Added transfer button and modal
- `/views/dashboard_it.php` - Added pending transfers section
- `/views/it_sidebar.php` - Added transfer requests link with counter

## Installation

1. **Run Migration Script:**
   ```bash
   php scripts/create_ticket_transfers_table.php
   ```
   This creates the `ticket_transfers` table in the database.

2. **Test Installation:**
   ```bash
   php test_ticket_transfer.php
   ```
   This verifies all components are in place.

3. **Access the Feature:**
   - Go to IT Dashboard
   - Click on a ticket to view details
   - Click "TRANSFER TO IT" button
   - Or check "Transfer Requests" in sidebar if you have pending requests

## Database Queries

### Get Pending Transfer Requests for IT Member
```sql
SELECT tt.*, t.title, u.name as requester, sender.name as transferred_by_name
FROM ticket_transfers tt
JOIN tickets t ON tt.ticket_id = t.id
JOIN users u ON t.user_id = u.id
JOIN users sender ON tt.transferred_by = sender.id
WHERE tt.transferred_to = ? AND tt.status = 'pending'
ORDER BY tt.created_at DESC;
```

### Get All Transfers for a Ticket
```sql
SELECT tt.*, sender.name as transferred_by_name, receiver.name as transferred_to_name
FROM ticket_transfers tt
JOIN users sender ON tt.transferred_by = sender.id
JOIN users receiver ON tt.transferred_to = receiver.id
WHERE tt.ticket_id = ?
ORDER BY tt.created_at DESC;
```

### Count Pending Transfers for an IT Member
```sql
SELECT COUNT(*) FROM ticket_transfers 
WHERE transferred_to = ? AND status = 'pending';
```

## Troubleshooting

### Transfer Button Not Showing
- Check user role is 'it' or 'admin'
- Verify ticket is assigned to current user or user is admin
- Reload the page

### Can't See Transfer Requests in Dashboard
- Check if you have pending transfers (`status='pending'`)
- The section only appears if you have pending requests
- Check notifications bell for transfer notification

### Can't Select IT Member
- Verify at least 2 IT members exist in system
- For regular IT users, verify they're in same department
- Admins can select any IT member

## Notifications

Transfer events generate notifications with these types:
- `ticket_transfer_request` - Transfer sent to IT member
- `ticket_transfer_accepted` - Transfer accepted by IT member
- `ticket_transfer_rejected` - Transfer rejected with reason

Notifications appear in:
- Header notification bell
- Dashboard notifications page
- Email (if email notifications configured)

## Limitations & Future Enhancements

### Current Limitations
- Only single-level transfer (no multi-hop transfers)
- Rejection reason is stored but not displayed in list view
- No bulk transfer operations
- No transfer history view in ticket detail

### Possible Enhancements
- Transfer comment/chat history
- Auto-reassign if rejected with specific reasons
- Transfer timeout (auto-accept/reject after X days)
- Transfer queue for multiple pending requests
- Admin approval for transfers
- Department-level transfer statistics
- Transfer performance metrics (acceptance/rejection rates)

## Security Considerations

### Permission Checks
- ✅ Only assigned IT or Admin can send transfer
- ✅ Only receiving IT can accept/reject
- ✅ Foreign key constraints prevent orphaned records
- ✅ Transaction rollback on errors

### Data Validation
- ✅ Recipient must be IT role user
- ✅ Rejection reason required
- ✅ Only pending transfers can be accepted/rejected
- ✅ CSRF protected with session

## API Endpoints

### POST `/controllers/ticket_transfer.php`

**Transfer Request:**
```
action=request_transfer
ticket_id=123
transfer_to_id=5
transfer_message=Optional message
```

**Accept Transfer:**
```
action=accept_transfer
transfer_id=42
```

**Reject Transfer:**
```
action=reject_transfer
transfer_id=42
rejection_reason=I'm currently overloaded
```

## Performance Considerations

- Transfer queries use indexed `transferred_to` and `status` columns
- Dashboard transfer list is paginated
- Sidebar counter uses COUNT query (efficient)
- Database triggers could be used to auto-update ticket assignment

## Examples

### Example 1: Basic Transfer Workflow
```
1. IT Member A receives ticket #42
2. A clicks "TRANSFER TO IT" on ticket detail page
3. A selects "IT Member B" and sends
4. B sees transfer in dashboard "Pending Transfer Requests"
5. B clicks "ACCEPT"
6. Ticket #42 now assigned to B
7. A receives notification "Ticket transfer accepted"
```

### Example 2: Transfer Rejection
```
1. IT Member A sends ticket #50 to Member B
2. B checks dashboard and sees transfer request
3. B clicks "REJECT"
4. B types reason: "Required specialist knowledge I don't have"
5. B submits rejection
6. A receives notification with rejection reason
7. A can reassign elsewhere or keep ticket
```

## Support

For issues with this feature:
1. Check test output: `php test_ticket_transfer.php`
2. Verify database migration ran successfully
3. Check PHP error logs
4. Verify IT users exist in system (need minimum 2 for transfers)
5. Check database permissions on INSERT/UPDATE operations
