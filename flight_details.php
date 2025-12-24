<?php
require_once 'config/db.php';
requireUserType('company');

$flight_id = intval($_GET['id'] ?? 0);
if ($flight_id <= 0) {
    header('Location: company_home.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flight Details - Flight Booking</title>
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
        <div id="flightDetails">
            <p style="text-align: center; padding: 50px;">Loading flight details...</p>
        </div>
    </div>

    <!-- Passenger Profile Modal -->
    <div id="passengerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePassengerModal()">&times;</span>
            <h2>Passenger Profile</h2>
            <div id="passengerProfileContent">
                <p style="text-align: center;">Loading...</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/utils.js"></script>
    <script>
        $(document).ready(function() {
            loadFlightDetails();
            
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
        });
        
        function loadFlightDetails() {
            $.ajax({
                url: 'services/flight.php',
                method: 'GET',
                data: {
                    action: 'get_flight_details',
                    flight_id: <?php echo $flight_id; ?>
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayFlightDetails(response.flight, response.registered_passengers, response.pending_passengers);
                    } else {
                        $('#flightDetails').html('<div class="card"><p style="text-align: center; color: #dc3545;">Flight not found or unauthorized</p></div>');
                    }
                },
                error: function() {
                    $('#flightDetails').html('<div class="card"><p style="text-align: center; color: #dc3545;">Error loading flight details</p></div>');
                }
            });
        }
        
        function displayFlightDetails(flight, registered, pending) {
            var html = '<div class="card">';
            html += '<div class="card-header">';
            html += '  <h2>' + escapeHtml(flight.name) + '</h2>';
            html += '</div>';
            
            html += '<div class="info-grid">';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Flight ID</div>';
            html += '    <div class="info-value">' + escapeHtml(flight.flight_id) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Price</div>';
            html += '    <div class="info-value">$' + parseFloat(flight.fees).toFixed(2) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Capacity</div>';
            html += '    <div class="info-value">' + (registered.length + pending.length) + ' / ' + flight.max_passengers + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Status</div>';
            html += '    <div class="info-value">' + (flight.is_completed ? 'Completed' : 'Active') + '</div>';
            html += '  </div>';
            html += '</div>';
            
            html += '<h3 style="margin: 20px 0 10px;">Itinerary</h3>';
            html += '<div class="itinerary-timeline">';
            flight.itinerary.forEach(function(stop) {
                html += '<div class="itinerary-item">';
                html += '  <strong>' + escapeHtml(stop.city) + '</strong>';
                html +=
                    '  <div style="color: #666; font-size: 14px;">' +
                    formatDateTime(stop.arrival_time) +
                    (stop.arrival_time && stop.departure_time ? ' – ' : '') +
                    formatDateTime(stop.departure_time) +
                    '</div>';
                html += '</div>';
            });
            html += '</div>';
            html += '</div>';
            
            // Registered Passengers
            html += '<div class="card">';
            html += '<div class="card-header">';
            html += '  <h3>Registered Passengers (' + registered.length + ')</h3>';
            html += '</div>';
            
            if (registered.length > 0) {
                html += '<table class="table table-clickable">';
                html += '<thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Booking Date</th><th>Action</th></tr></thead>';
                html += '<tbody>';
                registered.forEach(function(p) {
                    html += '<tr>';
                    html += '  <td><a href="#" onclick="viewPassengerProfile(' + p.id + '); return false;" style="color: #667eea; text-decoration: none;">' + escapeHtml(p.name) + '</a></td>';
                    html += '  <td>' + escapeHtml(p.email) + '</td>';
                    html += '  <td>' + escapeHtml(p.tel) + '</td>';
                    html += '  <td>' + formatDateTime(p.booking_date) + '</td>';
                    html += '  <td><span class="badge badge-success">Confirmed</span></td>';
                    html += '</tr>';
                });
                html += '</tbody></table>';
            } else {
                html += '<p style="text-align: center; color: #666; padding: 20px;">No registered passengers yet</p>';
            }
            html += '</div>';
            
            // Pending Passengers
            html += '<div class="card">';
            html += '<div class="card-header">';
            html += '  <h3>Pending Passengers (Cash Payment) (' + pending.length + ')</h3>';
            html += '</div>';
            
            if (pending.length > 0) {
                html += '<table class="table">';
                html += '<thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Booking Date</th><th>Action</th></tr></thead>';
                html += '<tbody>';
                pending.forEach(function(p) {
                    html += '<tr>';
                    html += '  <td><a href="#" onclick="viewPassengerProfile(' + p.id + '); return false;" style="color: #667eea; text-decoration: none;">' + escapeHtml(p.name) + '</a></td>';
                    html += '  <td>' + escapeHtml(p.email) + '</td>';
                    html += '  <td>' + escapeHtml(p.tel) + '</td>';
                    html += '  <td>' + formatDateTime(p.booking_date) + '</td>';
                    html += '  <td><button class="btn btn-success" style="padding: 5px 15px; font-size: 14px;" onclick="confirmPassenger(' + p.booking_id + ')">Confirm Payment</button></td>';
                    html += '</tr>';
                });
                html += '</tbody></table>';
            } else {
                html += '<p style="text-align: center; color: #666; padding: 20px;">No pending passengers</p>';
            }
            html += '</div>';
            
            // Cancel Flight Button
            if (!flight.is_completed) {
                html += '<div class="card">';
                html += '  <button onclick="cancelFlight(' + flight.id + ')" class="btn btn-danger btn-block">Cancel Flight & Refund All Passengers</button>';
                html += '  <p style="text-align: center; color: #666; margin-top: 10px; font-size: 14px;">Note: Refunds will be deducted from your company balance</p>';
                html += '</div>';
            }
            
            $('#flightDetails').html(html);
        }
        
        function confirmPassenger(bookingId) {
            if (!confirm('Confirm that you have received cash payment from this passenger?')) {
                return;
            }
            
            $.ajax({
                url: 'services/flight.php',
                method: 'POST',
                data: {
                    action: 'confirm_pending_passenger',
                    booking_id: bookingId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        loadFlightDetails(); // Reload to show updated status
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to confirm passenger');
                }
            });
        }
        
        function viewPassengerProfile(passengerId) {
            $.ajax({
                url: 'services/flight.php',
                method: 'GET',
                data: {
                    action: 'get_passenger_profile',
                    passenger_id: passengerId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayPassengerProfile(response.passenger);
                        $('#passengerModal').show();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to load passenger profile');
                }
            });
        }
        
        function displayPassengerProfile(passenger) {
            var html = '';
            
            if (passenger.photo) {
                html += '<div style="text-align: center; margin: 20px 0;">';
                html += '<img src="' + escapeHtml(passenger.photo) + '" class="profile-img" alt="Profile Photo">';
                html += '</div>';
            }
            
            html += '<div class="info-grid">';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Full Name</div>';
            html += '    <div class="info-value">' + escapeHtml(passenger.name) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Email</div>';
            html += '    <div class="info-value">' + escapeHtml(passenger.email) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Phone</div>';
            html += '    <div class="info-value">' + escapeHtml(passenger.tel) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Account Balance</div>';
            html += '    <div class="info-value">$' + parseFloat(passenger.account_balance).toFixed(2) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Total Bookings</div>';
            html += '    <div class="info-value">' + passenger.total_bookings + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Completed Flights</div>';
            html += '    <div class="info-value">' + passenger.completed_bookings + '</div>';
            html += '  </div>';
            html += '</div>';
            
            if (passenger.passport_img) {
                html += '<div style="margin: 20px 0; text-align: center;">';
                html += '<h3 style="color: #667eea;">Passport Document</h3>';
                html += '<img src="' + escapeHtml(passenger.passport_img) + '" style="max-width: 100%; max-height: 400px; border: 2px solid #ddd; border-radius: 5px; margin-top: 10px;" alt="Passport">';
                html += '</div>';
            }
            
            $('#passengerProfileContent').html(html);
        }
        
        function closePassengerModal() {
            $('#passengerModal').hide();
        }
        
        function cancelFlight(flightId) {
            if (!confirm('Are you sure you want to cancel this flight? All registered passengers will be refunded from your company balance.')) {
                return;
            }
            
            $.ajax({
                url: 'services/flight.php',
                method: 'POST',
                data: {
                    action: 'cancel_flight',
                    flight_id: flightId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        window.location.href = 'company_home.php';
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to cancel flight');
                }
            });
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