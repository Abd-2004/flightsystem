<?php
require_once 'config/db.php';

$conn = getDBConnection();

/* Fetch users */
$users = $conn->query("
    SELECT id, email, name, user_type, account_balance
    FROM users
    ORDER BY created_at DESC
");

/* Fetch bookings */
$bookings = $conn->query("
    SELECT
        b.id,
        b.status,
        b.payment_type,
        b.amount_paid,
        u.name AS passenger,
        f.name AS flight
    FROM bookings b
    JOIN users u ON b.passenger_id = u.id
    JOIN flights f ON b.flight_id = f.id
    ORDER BY b.booking_date DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background: #f5f5f5;
        }
        h1, h2 {
            margin-top: 40px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            margin-bottom: 40px;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #eee;
        }
        form {
            margin: 0;
        }
        input[type="number"], select {
            padding: 5px;
            width: 120px;
        }
        button {
            padding: 6px 12px;
            cursor: pointer;
        }
        .approve { background: #4CAF50; color: white; border: none; }
        .reject { background: #f44336; color: white; border: none; }
        .small { font-size: 12px; }
    </style>
</head>
<body>

<h1>Admin Panel</h1>

<!-- ================= USERS ================= -->
<h2>Users</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Email</th>
        <th>Name</th>
        <th>Type</th>
        <th>Balance</th>
        <th>Update Balance</th>
    </tr>

    <?php while ($u = $users->fetch_assoc()): ?>
    <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><?= htmlspecialchars($u['name']) ?></td>
        <td><?= $u['user_type'] ?></td>
        <td><?= number_format($u['account_balance'], 2) ?></td>
        <td>
            <form method="post" action="admin_actions.php">
                <input type="hidden" name="action" value="update_balance">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <input type="number" step="0.01" name="balance" value="<?= $u['account_balance'] ?>">
                <button>Save</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<!-- ================= BOOKINGS ================= -->
<h2>Bookings</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Passenger</th>
        <th>Flight</th>
        <th>Payment</th>
        <th>Amount</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

    <?php while ($b = $bookings->fetch_assoc()): ?>
    <tr>
        <td><?= $b['id'] ?></td>
        <td><?= htmlspecialchars($b['passenger']) ?></td>
        <td><?= htmlspecialchars($b['flight']) ?></td>
        <td><?= $b['payment_type'] ?></td>
        <td><?= number_format($b['amount_paid'], 2) ?></td>
        <td><?= $b['status'] ?></td>
        <td>
            <?php if ($b['status'] === 'pending'): ?>
                <form method="post" action="admin_actions.php" style="display:inline;">
                    <input type="hidden" name="action" value="approve_booking">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <button class="approve">Approve</button>
                </form>

                <form method="post" action="admin_actions.php" style="display:inline;">
                    <input type="hidden" name="action" value="reject_booking">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <button class="reject">Reject</button>
                </form>
            <?php else: ?>
                <span class="small">No actions</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
