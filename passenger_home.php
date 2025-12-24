<?php
require_once 'config/db.php';
requireUserType('passenger');

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT u.*, p.photo, p.passport_img
    FROM users u
    LEFT JOIN passengers p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$passenger = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Dashboard - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/theme.js" defer></script>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Flight Booking</div>
            <nav>
                <ul>
                    <li><a href="passenger_home.php">Home</a></li>
                    <li><a href="search_flight.php">Search Flights</a></li>
                    <li><a href="passenger_profile.php">Profile</a></li>
                    <li><a href="messages.php">Messages</a></li>
                    <li>
                        <div class="theme-toggle">
                            <i class="fas fa-sun"></i>
                            <span>Theme</span>
                            <div class="theme-toggle-menu">
                                <div class="theme-option" data-theme="system"><i class="fas fa-desktop"></i> System</div>
                                <div class="theme-option" data-theme="dark"><i class="fas fa-moon"></i> Dark</div>
                                <div class="theme-option" data-theme="light"><i class="fas fa-sun"></i> Light</div>
                            </div>
                        </div>
                    </li>
                    <li><a href="#" id="logoutBtn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="card">
            <div style="text-align: center; padding: 20px;">
                <?php if ($passenger['photo']): ?>
                    <img src="<?php echo htmlspecialchars($passenger['photo']); ?>" class="profile-img" alt="Profile Photo">
                <?php endif; ?>
                <h1>Welcome, <?php echo htmlspecialchars($passenger['name']); ?>!</h1>
                <p><?php echo htmlspecialchars($passenger['email']); ?> | <?php echo htmlspecialchars($passenger['tel']); ?></p>
                <p><strong>Account Balance:</strong> $<?php echo number_format($passenger['account_balance'], 2); ?></p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Your Bookings</h2>
            </div>
            <div id="bookingsList">
                <p style="text-align: center; color: #a1a1aa;">Loading bookings...</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            loadBookings();
            
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
        });
        
        function loadBookings() {
            $.ajax({
                url: 'services/flight.php',
                method: 'POST',
                data: {action: 'get_passenger_flights'},
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayBookings(response.flights);
                    } else {
                        $('#bookingsList').html('<p style="text-align: center; color: #a1a1aa;">Failed to load bookings</p>');
                    }
                },
                error: function() {
                        $('#bookingsList').html('<p style="text-align: center; color: #a1a1aa;">Error loading bookings</p>');
                }
            });
        }
        
        function displayBookings(bookings) {
            if (bookings.length === 0) {
                $('#bookingsList').html('<p style="text-align: center; color: #a1a1aa;">No bookings yet. <a href="search_flight.php">Search for flights</a></p>');
                return;
            }
            
            var html = '<div class="flight-list">';
            bookings.forEach(function(booking) {
                var itinerary = booking.itinerary.map(function(i) { return i.city; }).join(' → ');
                var statusBadge = getStatusBadge(booking.status);
                var canCancel = !booking.is_completed;

                html += '<div class="flight-item">';
                html += '  <div class="flight-header">';
                html += '    <div class="flight-name">' + escapeHtml(booking.name) + '</div>';
                html += '    <span class="' + statusBadge.class + '">' + statusBadge.text + '</span>';
                html += '  </div>';
                html += '  <div class="flight-details">';
                html += '    <p><strong>Company:</strong> ' + escapeHtml(booking.company_name) + '</p>';
                html += '    <p><strong>Flight ID:</strong> ' + escapeHtml(booking.flight_id) + '</p>';
                html += '    <p><strong>Route:</strong> ' + escapeHtml(itinerary) + '</p>';
                html += '    <p><strong>Booked:</strong> ' + formatDate(booking.booking_date) + '</p>';
                
                
                if (canCancel) {
                    html += '    <div style="margin-top: 10px;">';
                    html += '      <button class="btn btn-danger" style="padding: 8px 20px;" onclick="cancelBooking(' + booking.booking_id + ')">Cancel Booking</button>';
                    if (booking.status === 'registered') {
                        html += '      <span style="color: #a1a1aa; font-size: 12px; margin-left: 10px;">Refund will be processed</span>';
                    }
                    html += '    </div>';
                }
                
                html += '  </div>';
                html += '</div>';
            });
            html += '</div>';
            
            $('#bookingsList').html(html);
        }

        function cancelBooking(bookingId) {
            if (!confirm('Are you sure you want to cancel this booking? If you paid via account balance, you will be refunded.')) {
                return;
            }
            
            $.ajax({
                url: 'services/flight.php',
                method: 'POST',
                data: {
                    action: 'cancel_booking',
                    booking_id: bookingId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        loadBookings(); // Reload bookings
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to cancel booking');
                }
            });
        }
        
        function getStatusBadge(status) {
            var badges = {
                'pending': {class: 'badge badge-warning', text: 'Pending Payment'},
                'registered': {class: 'badge badge-info', text: 'Confirmed'},
                'completed': {class: 'badge badge-success', text: 'Completed'},
            };
            return badges[status] || {class: 'badge', text: status};
        }
        
        function formatDate(dateStr) {
            var date = new Date(dateStr);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }
        
        function escapeHtml(text) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    </script>
</body>
</html>