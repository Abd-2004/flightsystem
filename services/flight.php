<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        createFlight();
        break;
    case 'get_company_flights':
        getCompanyFlights();
        break;
    case 'get_flight_details':
        getFlightDetails();
        break;
    case 'search':
        searchFlights();
        break;
    case 'book':
        bookFlight();
        break;
    case 'cancel_flight':
        cancelFlight();
        break;
    case 'get_passenger_flights':
        getPassengerFlights();
        break;
    case 'confirm_pending_passenger':
        confirmPendingPassenger();
        break;
    case 'cancel_booking':
        cancelBooking();
        break;
    case 'get_passenger_profile':
        getPassengerProfile();
        break;
    default:
        sendJSON(['success' => false, 'message' => 'Invalid action'], 400);
}

function createFlight() {
    requireUserType('company');
    $conn = getDBConnection();
    
    $flight_id = sanitize($_POST['flight_id'] ?? '');
    $name = sanitize($_POST['name'] ?? '');
    $itinerary = $_POST['itinerary'] ?? '';
    $fees = floatval($_POST['fees'] ?? 0);
    $max_passengers = intval($_POST['max_passengers'] ?? 0);
    $start_datetime = sanitize($_POST['start_datetime'] ?? '');
    $end_datetime = sanitize($_POST['end_datetime'] ?? '');
    
    if (empty($flight_id) || empty($name) || empty($itinerary) || $fees <= 0 || $max_passengers <= 0) {
        sendJSON(['success' => false, 'message' => 'All fields are required']);
    }
    
    // Validate and decode itinerary JSON
    $itinerary_decoded = json_decode($itinerary, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendJSON(['success' => false, 'message' => 'Invalid itinerary format']);
    }
    
    $company_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO flights (flight_id, name, company_id, itinerary, fees, max_passengers, start_datetime, end_datetime) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssississ", $flight_id, $name, $company_id, $itinerary, $fees, $max_passengers, $start_datetime, $end_datetime);
    
    if ($stmt->execute()) {
        sendJSON(['success' => true, 'message' => 'Flight created successfully']);
    } else {
        if ($conn->errno === 1062) {
            sendJSON(['success' => false, 'message' => 'Flight ID already exists']);
        }
        sendJSON(['success' => false, 'message' => 'Failed to create flight']);
    }
}

function getCompanyFlights() {
    requireUserType('company');
    $conn = getDBConnection();
    
    $company_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("
        SELECT f.*, 
               COUNT(CASE WHEN b.status = 'registered' THEN 1 END) as registered_count,
               COUNT(CASE WHEN b.status = 'pending' THEN 1 END) as pending_count
        FROM flights f
        LEFT JOIN bookings b ON f.id = b.flight_id
        WHERE f.company_id = ?
        GROUP BY f.id
        ORDER BY f.created_at DESC
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $flights = [];
    while ($row = $result->fetch_assoc()) {
        $row['itinerary'] = json_decode($row['itinerary'], true);
        $flights[] = $row;
    }
    
    sendJSON(['success' => true, 'flights' => $flights]);
}

function getFlightDetails() {
    requireLogin();
    $conn = getDBConnection();
    
    $flight_id = intval($_GET['flight_id'] ?? 0);
    
    if ($flight_id <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid flight ID']);
    }
    
    // Get flight details
    $stmt = $conn->prepare("
        SELECT f.*, u.name as company_name, c.logo_img
        FROM flights f
        JOIN users u ON f.company_id = u.id
        LEFT JOIN companies c ON u.id = c.user_id
        WHERE f.id = ?
    ");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Flight not found']);
    }
    
    $flight = $result->fetch_assoc();
    $flight['itinerary'] = json_decode($flight['itinerary'], true);
    
    // Get registered passengers with full details
    $stmt = $conn->prepare("
        SELECT u.id, u.name, u.email, u.tel, b.booking_date, b.status, b.id as booking_id
        FROM bookings b
        JOIN users u ON b.passenger_id = u.id
        WHERE b.flight_id = ? AND b.status = 'registered'
    ");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $registered = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get pending passengers with full details
    $stmt = $conn->prepare("
        SELECT u.id, u.name, u.email, u.tel, b.booking_date, b.status, b.id as booking_id
        FROM bookings b
        JOIN users u ON b.passenger_id = u.id
        WHERE b.flight_id = ? AND b.status = 'pending'
    ");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    sendJSON([
        'success' => true,
        'flight' => $flight,
        'registered_passengers' => $registered,
        'pending_passengers' => $pending
    ]);
}

function searchFlights() {
    requireUserType('passenger');
    $conn = getDBConnection();

    $conn->query("
        UPDATE flights
        SET is_completed = TRUE
        WHERE start_datetime < NOW()
          AND is_completed = FALSE
    ");

    $from = sanitize($_GET['from'] ?? '');
    $to = sanitize($_GET['to'] ?? '');

    $query = "
        SELECT f.*, u.name as company_name, c.logo_img,
               COUNT(b.id) as booked_count
        FROM flights f
        JOIN users u ON f.company_id = u.id
        LEFT JOIN companies c ON u.id = c.user_id
        LEFT JOIN bookings b ON f.id = b.flight_id AND b.status IN ('registered', 'pending')
        WHERE f.is_completed = FALSE
    ";

    $params = [];
    $types = "";

    $query .= " GROUP BY f.id HAVING booked_count < f.max_passengers ORDER BY f.start_datetime ASC";

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();

    $flights = [];
    while ($row = $result->fetch_assoc()) {
        $itinerary = json_decode($row['itinerary'], true);
        $row['itinerary'] = $itinerary;
        $row['available_seats'] = $row['max_passengers'] - $row['booked_count'];

        // Filter by first and last city if search parameters are provided
        if (!empty($from) || !empty($to)) {
            $firstCity = $itinerary[0]['city'] ?? '';
            $lastCity = $itinerary[count($itinerary) - 1]['city'] ?? '';

            // Skip if from is specified and doesn't match first city
            if (!empty($from) && stripos($firstCity, $from) === false) {
                continue;
            }

            // Skip if to is specified and doesn't match last city
            if (!empty($to) && stripos($lastCity, $to) === false) {
                continue;
            }
        }

        $flights[] = $row;
    }

    sendJSON(['success' => true, 'flights' => $flights]);
}

function bookFlight() {
    requireUserType('passenger');
    $conn = getDBConnection();
    
    $flight_id = intval($_POST['flight_id'] ?? 0);
    $payment_type = sanitize($_POST['payment_type'] ?? '');
    
    if ($flight_id <= 0 || !in_array($payment_type, ['account', 'cash'])) {
        sendJSON(['success' => false, 'message' => 'Invalid input']);
    }
    
    $passenger_id = $_SESSION['user_id'];
    
    // Get flight details including company_id
    $stmt = $conn->prepare("SELECT fees, max_passengers, company_id FROM flights WHERE id = ?");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Flight not found']);
    }
    
    $flight = $result->fetch_assoc();
    $fees = $flight['fees'];
    $company_id = $flight['company_id'];
    
    // Check if flight is full (including pending passengers)
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE flight_id = ? AND status IN ('registered', 'pending')");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['count'];
    
    if ($count >= $flight['max_passengers']) {
        sendJSON(['success' => false, 'message' => 'Flight is full']);
    }
    
    // Check if already booked
    $stmt = $conn->prepare("SELECT id FROM bookings WHERE flight_id = ? AND passenger_id = ?");
    $stmt->bind_param("ii", $flight_id, $passenger_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        sendJSON(['success' => false, 'message' => 'You have already booked this flight']);
    }
    
    $conn->begin_transaction();
    
    try {
        if ($payment_type === 'account') {
            // Check balance
            $stmt = $conn->prepare("SELECT account_balance FROM users WHERE id = ?");
            $stmt->bind_param("i", $passenger_id);
            $stmt->execute();
            $balance = $stmt->get_result()->fetch_assoc()['account_balance'];
            
            if ($balance < $fees) {
                throw new Exception('Insufficient balance');
            }
            
            // Deduct from passenger account
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance - ? WHERE id = ?");
            $stmt->bind_param("di", $fees, $passenger_id);
            $stmt->execute();
            
            // Add to company account
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
            $stmt->bind_param("di", $fees, $company_id);
            $stmt->execute();
            
            $status = 'registered';
        } else {
            $status = 'pending';
        }
        
        // Create booking
        $stmt = $conn->prepare("INSERT INTO bookings (flight_id, passenger_id, status, payment_type, amount_paid) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iissd", $flight_id, $passenger_id, $status, $payment_type, $fees);
        $stmt->execute();
        
        $conn->commit();
        sendJSON(['success' => true, 'message' => 'Flight booked successfully', 'status' => $status]);
    } catch (Exception $e) {
        $conn->rollback();
        sendJSON(['success' => false, 'message' => $e->getMessage()]);
    }
}

function cancelFlight() {
    requireUserType('company');
    $conn = getDBConnection();
    
    $flight_id = intval($_POST['flight_id'] ?? 0);
    $company_id = $_SESSION['user_id'];
    
    // Verify ownership
    $stmt = $conn->prepare("SELECT id FROM flights WHERE id = ? AND company_id = ?");
    $stmt->bind_param("ii", $flight_id, $company_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Flight not found or unauthorized']);
    }
    
    // Check company balance
    $stmt = $conn->prepare("
        SELECT SUM(b.amount_paid) as total_refund
        FROM bookings b
        WHERE b.flight_id = ? AND b.status = 'registered'
    ");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $total_refund = $result['total_refund'] ?? 0;
    
    // Check if company has enough balance
    $stmt = $conn->prepare("SELECT account_balance FROM users WHERE id = ?");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $company_balance = $stmt->get_result()->fetch_assoc()['account_balance'];
    
    if ($company_balance < $total_refund) {
        sendJSON(['success' => false, 'message' => 'Insufficient company balance to refund all passengers. Balance: $' . number_format($company_balance, 2) . ', Required: $' . number_format($total_refund, 2)]);
    }
    
    $conn->begin_transaction();
    
    try {
        // Deduct from company balance
        if ($total_refund > 0) {
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance - ? WHERE id = ?");
            $stmt->bind_param("di", $total_refund, $company_id);
            $stmt->execute();
        }
        
        // Refund all registered passengers
        $stmt = $conn->prepare("
            SELECT b.passenger_id, b.amount_paid 
            FROM bookings b 
            WHERE b.flight_id = ? AND b.status = 'registered'
        ");
        $stmt->bind_param("i", $flight_id);
        $stmt->execute();
        $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        foreach ($bookings as $booking) {
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
            $stmt->bind_param("di", $booking['amount_paid'], $booking['passenger_id']);
            $stmt->execute();
        }
        
        // Cancel all bookings
        $stmt = $conn->prepare("DELETE FROM bookings WHERE flight_id = ?");
        $stmt->bind_param("i", $flight_id);
        $stmt->execute();
        
        // Delete flight
        $stmt = $conn->prepare("DELETE FROM flights WHERE id = ?");
        $stmt->bind_param("i", $flight_id);
        $stmt->execute();
        
        $conn->commit();
        sendJSON(['success' => true, 'message' => 'Flight cancelled and refunds processed']);
    } catch (Exception $e) {
        $conn->rollback();
        sendJSON(['success' => false, 'message' => 'Failed to cancel flight: ' . $e->getMessage()]);
    }
}

function getPassengerFlights() {
    requireUserType('passenger');
    $conn = getDBConnection();
    
    $passenger_id = $_SESSION['user_id'];

    $conn->query("
        UPDATE flights
        SET is_completed = TRUE
        WHERE start_datetime < NOW()
          AND is_completed = FALSE
    ");

    $stmt = $conn->prepare("
        SELECT f.*, b.status, b.booking_date, b.id as booking_id, u.name as company_name
        FROM bookings b
        JOIN flights f ON b.flight_id = f.id
        JOIN users u ON f.company_id = u.id
        WHERE b.passenger_id = ?
        ORDER BY b.booking_date DESC
    ");
    $stmt->bind_param("i", $passenger_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $flights = [];
    while ($row = $result->fetch_assoc()) {
        $row['itinerary'] = json_decode($row['itinerary'], true);
        $flights[] = $row;
    }
    
    sendJSON(['success' => true, 'flights' => $flights]);
}

function confirmPendingPassenger() {
    requireUserType('company');
    $conn = getDBConnection();
    
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $company_id = $_SESSION['user_id'];
    
    if ($booking_id <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid booking ID']);
    }
    
    // Verify the booking belongs to company's flight and is pending
    $stmt = $conn->prepare("
        SELECT b.id, b.amount_paid, b.passenger_id, f.company_id
        FROM bookings b
        JOIN flights f ON b.flight_id = f.id
        WHERE b.id = ? AND f.company_id = ? AND b.status = 'pending' AND b.payment_type = 'cash'
    ");
    $stmt->bind_param("ii", $booking_id, $company_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Booking not found or already confirmed']);
    }
    
    $booking = $result->fetch_assoc();
    $amount = $booking['amount_paid'];
    
    $conn->begin_transaction();
    
    try {
        // Update booking status to registered
        $stmt = $conn->prepare("UPDATE bookings SET status = 'registered' WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        
        // Add cash to company balance
        $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
        $stmt->bind_param("di", $amount, $company_id);
        $stmt->execute();
        
        $conn->commit();
        sendJSON(['success' => true, 'message' => 'Passenger confirmed and payment received']);
    } catch (Exception $e) {
        $conn->rollback();
        sendJSON(['success' => false, 'message' => 'Failed to confirm passenger']);
    }
}

function cancelBooking() {
    requireUserType('passenger');
    $conn = getDBConnection();
    
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $passenger_id = $_SESSION['user_id'];
    
    if ($booking_id <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid booking ID']);
    }
    
    // Get booking details
    $stmt = $conn->prepare("
        SELECT b.id, b.status, b.amount_paid, b.payment_type, f.company_id, f.is_completed
        FROM bookings b
        JOIN flights f ON b.flight_id = f.id
        WHERE b.id = ? AND b.passenger_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $passenger_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Booking not found']);
    }
    
    $booking = $result->fetch_assoc();
    
    if ($booking['is_completed']) {
        sendJSON(['success' => false, 'message' => 'Cannot cancel this booking']);
    }
    
    $conn->begin_transaction();
    
    try {
        // If registered and paid via account, refund passenger and deduct from company
        if ($booking['status'] === 'registered' && $booking['payment_type'] === 'account') {
            $amount = $booking['amount_paid'];
            $company_id = $booking['company_id'];
            
            // Check company balance
            $stmt = $conn->prepare("SELECT account_balance FROM users WHERE id = ?");
            $stmt->bind_param("i", $company_id);
            $stmt->execute();
            $company_balance = $stmt->get_result()->fetch_assoc()['account_balance'];
            
            if ($company_balance < $amount) {
                throw new Exception('Cannot process refund due to insufficient company balance');
            }
            
            // Refund passenger
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
            $stmt->bind_param("di", $amount, $passenger_id);
            $stmt->execute();
            
            // Deduct from company
            $stmt = $conn->prepare("UPDATE users SET account_balance = account_balance - ? WHERE id = ?");
            $stmt->bind_param("di", $amount, $company_id);
            $stmt->execute();
        }
        
        // Cancel booking
        $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        
        $conn->commit();
        
        $message = 'Booking cancelled successfully';
        
        sendJSON(['success' => true, 'message' => $message]);
    } catch (Exception $e) {
        $conn->rollback();
        sendJSON(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPassengerProfile() {
    requireUserType('company');
    $conn = getDBConnection();
    
    $passenger_id = intval($_GET['passenger_id'] ?? 0);
    
    if ($passenger_id <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid passenger ID']);
    }
    
    // Get passenger details
    $stmt = $conn->prepare("
        SELECT u.id, u.name, u.email, u.tel, u.account_balance, p.photo, p.passport_img,
               COUNT(DISTINCT b.id) as total_bookings,
               COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) as completed_bookings
        FROM users u
        LEFT JOIN passengers p ON u.id = p.user_id
        LEFT JOIN bookings b ON u.id = b.passenger_id
        WHERE u.id = ? AND u.user_type = 'passenger'
        GROUP BY u.id
    ");
    $stmt->bind_param("i", $passenger_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Passenger not found']);
    }
    
    $passenger = $result->fetch_assoc();
    
    sendJSON(['success' => true, 'passenger' => $passenger]);
}
?>