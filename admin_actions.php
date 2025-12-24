<?php
require_once 'config/db.php';

$conn = getDBConnection();

$action = $_POST['action'] ?? '';

switch ($action) {

    /* =======================
       UPDATE USER BALANCE
       ======================= */
    case 'update_balance':
        $user_id = (int)$_POST['user_id'];
        $balance = (float)$_POST['balance'];

        $stmt = $conn->prepare(
            "UPDATE users SET account_balance = ? WHERE id = ?"
        );
        $stmt->bind_param("di", $balance, $user_id);
        $stmt->execute();
        break;

    /* =======================
       APPROVE BOOKING
       ======================= */
    case 'approve_booking':
        $booking_id = (int)$_POST['booking_id'];

        $stmt = $conn->prepare(
            "UPDATE bookings SET status = 'registered' WHERE id = ?"
        );
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        break;


    /* =======================
       REJECT BOOKING
       ======================= */
    case 'reject_booking':
        $booking_id = (int)$_POST['booking_id'];

        $stmt = $conn->prepare(
            "DROP FROM bookings WHERE id = ?"
        );
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        break;
}

/* Return to admin page */
header('Location: admin.php');
exit;
