<?php
require_once 'config/db.php';
requireUserType('company');

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get company info
$stmt = $conn->prepare("
    SELECT u.*, c.bio, c.address, c.location, c.logo_img
    FROM users u
    LEFT JOIN companies c ON u.id = c.user_id
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$company = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Dashboard - Flight Booking</title>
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
                    <li><a href="company_home.php">Home</a></li>
                    <li><a href="add_flight.php">Add Flight</a></li>
                    <li><a href="company_profile.php">Profile</a></li>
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
                <?php if ($company['logo_img']): ?>
                    <img src="<?php echo htmlspecialchars($company['logo_img']); ?>" class="logo-img" alt="Company Logo">
                <?php endif; ?>
                <h1><?php echo htmlspecialchars($company['name']); ?></h1>
                <?php if ($company['bio']): ?>
                    <p><?php echo htmlspecialchars($company['bio']); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Your Flights</h2>
            </div>
            <div id="flightsList">
                <p style="text-align: center; color: #a1a1aa;">Loading flights...</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            loadFlights();
            
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
        });
        
        function loadFlights() {
            $.ajax({
                url: 'services/flight.php',
                method: 'POST',
                data: {action: 'get_company_flights'},
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayFlights(response.flights);
                    } else {
                        $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">Failed to load flights</p>');
                    }
                },
                error: function() {
                        $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">Error loading flights</p>');
                }
            });
        }
        
        function displayFlights(flights) {
            if (flights.length === 0) {
                $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">No flights yet. <a href="add_flight.php">Add your first flight</a></p>');
                return;
            }
            
            var html = '<div class="flight-list">';
            flights.forEach(function(flight) {
                var itinerary = flight.itinerary.map(function(i) { return i.city; }).join(' → ');
                var status = flight.is_completed ? 'Completed' : 'Active';
                var badgeClass = flight.is_completed ? 'badge-success' : 'badge-info';
                
                html += '<div class="flight-item" onclick="viewFlight(' + flight.id + ')">';
                html += '  <div class="flight-header">';
                html += '    <div class="flight-name">' + escapeHtml(flight.name) + '</div>';
                html += '    <span class="badge ' + badgeClass + '">' + status + '</span>';
                html += '  </div>';
                html += '  <div class="flight-details">';
                html += '    <p><strong>Flight ID:</strong> ' + escapeHtml(flight.flight_id) + '</p>';
                html += '    <p><strong>Route:</strong> ' + escapeHtml(itinerary) + '</p>';
                html += '    <p><strong>Passengers:</strong> ' + flight.registered_count + ' registered, ' + flight.pending_count + ' pending / ' + flight.max_passengers + ' total</p>';
                html += '    <p><strong>Fees:</strong> $' + parseFloat(flight.fees).toFixed(2) + '</p>';
                html += '  </div>';
                html += '</div>';
            });
            html += '</div>';
            
            $('#flightsList').html(html);
        }
        
        function viewFlight(id) {
            window.location.href = 'flight_details.php?id=' + id;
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