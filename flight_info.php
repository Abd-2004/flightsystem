<?php
require_once 'config/db.php';
requireUserType('passenger');

$flight_id = intval($_GET['id'] ?? 0);
if ($flight_id <= 0) {
    header('Location: search_flight.php');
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
        <div id="flightDetails">
            <p style="text-align: center; padding: 50px;">Loading flight details...</p>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeBookingModal()">&times;</span>
            <h2>Book This Flight</h2>
            <form id="bookingForm">
                <input type="hidden" name="flight_id" id="modal_flight_id">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_type" required>
                        <option value="">Select Payment Method</option>
                        <option value="account">Pay from Account Balance</option>
                        <option value="cash">Pay Cash (Pending Approval)</option>
                    </select>
                </div>
                <div id="bookingAlert"></div>
                <button type="submit" class="btn btn-success btn-block">Confirm Booking</button>
            </form>
        </div>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeMessageModal()">&times;</span>
            <h2>Message Company</h2>
            <form id="messageForm">
                <input type="hidden" name="receiver_id" id="company_id">
                <input type="hidden" name="flight_id" id="msg_flight_id">
                <div class="form-group">
                    <label>Your Message</label>
                    <textarea name="message" rows="5" required></textarea>
                </div>
                <div id="messageAlert"></div>
                <button type="submit" class="btn btn-primary btn-block">Send Message</button>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/utils.js"></script>
    <script>
        var currentFlight = null;
        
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
            
            $('#bookingForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: 'services/flight.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=book',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showBookingAlert('Flight booked successfully!', 'success');
                            setTimeout(function() {
                                window.location.href = 'passenger_home.php';
                            }, 1500);
                        } else {
                            showBookingAlert(response.message, 'error');
                        }
                    },
                    error: function() {
                        showBookingAlert('Booking failed. Please try again.', 'error');
                    }
                });
            });
            
            $('#messageForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: 'services/message.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=send',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showMessageAlert('Message sent successfully!', 'success');
                            setTimeout(function() {
                                closeMessageModal();
                                $('#messageForm')[0].reset();
                            }, 1500);
                        } else {
                            showMessageAlert(response.message, 'error');
                        }
                    },
                    error: function() {
                        showMessageAlert('Failed to send message.', 'error');
                    }
                });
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
                        currentFlight = response.flight;
                        displayFlightDetails(response.flight);
                    } else {
                        $('#flightDetails').html('<div class="card"><p style="text-align: center; color: #a1a1aa;">Flight not found</p></div>');
                    }
                },
                error: function() {
                    $('#flightDetails').html('<div class="card"><p style="text-align: center; color: #a1a1aa;">Error loading flight details</p></div>');
                }
            });
        }
        
        function displayFlightDetails(flight) {
            var itinerary = flight.itinerary.map(function(i) { return i.city; }).join(' → ');
            
            var html = '<div class="card">';
            html += '<div class="card-header">';
            html += '  <h2>' + escapeHtml(flight.name) + '</h2>';
            html += '</div>';
            
            html += '<div class="info-grid">';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Company</div>';
            html += '    <div class="info-value">' + escapeHtml(flight.company_name) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Flight ID</div>';
            html += '    <div class="info-value">' + escapeHtml(flight.flight_id) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Price</div>';
            html += '    <div class="info-value">$' + parseFloat(flight.fees).toFixed(2) + '</div>';
            html += '  </div>';
            html += '  <div class="info-item">';
            html += '    <div class="info-label">Available Seats</div>';
            html += '    <div class="info-value">' + flight.max_passengers + ' total</div>';
            html += '  </div>';
            html += '</div>';
            
            html += '<h3 style="margin: 20px 0 10px;">Itinerary</h3>';
            html += '<div class="itinerary-timeline">';
            flight.itinerary.forEach(function(stop) {
                html += '<div class="itinerary-item">';
                html += '  <strong>' + escapeHtml(stop.city) + '</strong>';
                html +=
                    '  <div style="color: #a1a1aa; font-size: 14px;">' +
                    formatDateTime(stop.arrival_time) +
                    (stop.arrival_time && stop.departure_time ? ' – ' : '') +
                    formatDateTime(stop.departure_time) +
                    '</div>';
                html += '</div>';
            });
            html += '</div>';
            
            if (!flight.is_completed) {
                html += '<div style="margin-top: 30px; display: grid; gap: 10px;">';
                html += '  <button onclick="openBookingModal()" class="btn btn-success btn-block">Book This Flight</button>';
                html += '  <button onclick="openMessageModal()" class="btn btn-secondary btn-block">Message Company</button>';
                html += '</div>';
            } else {
                html += '<div class="alert alert-info" style="margin-top: 20px;">This flight has been completed</div>';
            }
            
            html += '</div>';
            
            $('#flightDetails').html(html);
        }
        
        function openBookingModal() {
            $('#modal_flight_id').val(currentFlight.id);
            $('#bookingModal').show();
        }
        
        function closeBookingModal() {
            $('#bookingModal').hide();
            $('#bookingAlert').html('');
        }
        
        function openMessageModal() {
            $('#company_id').val(currentFlight.company_id);
            $('#msg_flight_id').val(currentFlight.id);
            $('#messageModal').show();
        }
        
        function closeMessageModal() {
            $('#messageModal').hide();
            $('#messageAlert').html('');
        }
        
        function showBookingAlert(message, type) {
            var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
            $('#bookingAlert').html('<div class="alert ' + alertClass + '">' + message + '</div>');
        }
        
        function showMessageAlert(message, type) {
            var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
            $('#messageAlert').html('<div class="alert ' + alertClass + '">' + message + '</div>');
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