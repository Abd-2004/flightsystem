<?php
require_once 'config/db.php';
requireUserType('company');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Flight - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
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
        <div class="card" style="max-width: 800px; margin: 20px auto;">
            <div class="card-header">
                <h2>Add New Flight</h2>
            </div>
            <form id="addFlightForm">
                <div class="form-group">
                    <label>Flight ID *</label>
                    <input type="text" name="flight_id" required placeholder="e.g., FL12345">
                </div>
                <div class="form-group">
                    <label>Flight Name *</label>
                    <input type="text" name="name" required placeholder="e.g., New York Express">
                </div>
                <div class="form-group">
                    <label>Fees (USD) *</label>
                    <input type="number" name="fees" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Maximum Passengers *</label>
                    <input type="number" name="max_passengers" min="1" required>
                </div>
                <div class="card-header" style="margin-top: 20px;">
                    <h3>Itinerary</h3>
                    <p style="font-size: 14px; color: #666;">Add cities in order of travel. Times must be in chronological order.</p>
                </div>
                
                <div id="itineraryList"></div>
                
                <div style="display: grid; grid-template-columns: 2fr 2fr 2fr auto; gap: 10px; margin-bottom: 10px;">
                    <input type="text" id="cityInput" placeholder="City name">
                    <input type="datetime-local" id="cityArrivalTime" placeholder="Arrival (date & time)" disabled>
                    <input type="datetime-local" id="cityDepartureTime" placeholder="Departure (date & time)">
                    <button type="button" class="btn btn-secondary" onclick="addCity()">Add City</button>
                </div>
                
                <div id="alertBox"></div>
                <button type="submit" class="btn btn-primary btn-block">Create Flight</button>
                <a href="company_home.php" class="btn btn-secondary btn-block" style="text-align: center; text-decoration: none; display: block; margin-top: 10px;">Cancel</a>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="js/utils.js"></script>
    <script>
        var itinerary = [];
        
        $(document).ready(function() {

            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
            
            $('#addFlightForm').on('submit', function(e) {
                e.preventDefault();
                
                if (itinerary.length < 2) {
                    showAlert('Please add at least 2 cities to the itinerary', 'error');
                    return;
                }

                // Ensure the last city is the final destination (no departure time)
                var lastCity = itinerary[itinerary.length - 1];
                if (lastCity.departure_time) {
                    showAlert(
                        'The final city must not have a departure time. Please clear the departure time for the last city.',
                        'error'
                    );
                    return;
                }

                var formData = $(this).serializeArray();
                var data = {};
                formData.forEach(function(field) {
                    data[field.name] = field.value;
                });
                data.itinerary = JSON.stringify(itinerary);
                data.action = 'create';

                data.start_datetime = itinerary[0].departure_time;
                data.end_datetime = itinerary[itinerary.length - 1].arrival_time || itinerary[itinerary.length - 1].departure_time;

                $.ajax({
                    url: 'services/flight.php',
                    method: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('Flight created successfully!', 'success');
                            setTimeout(function() {
                                window.location.href = 'company_home.php';
                            }, 1500);
                        } else {
                            showAlert(response.message, 'error');
                        }
                    },
                    error: function() {
                        showAlert('Failed to create flight. Please try again.', 'error');
                    }
                });
            });
        });
        
        function updateArrivalFieldState() {
            if (itinerary.length === 0) {
                $('#cityArrivalTime').prop('disabled', true).val('');
            } else {
                $('#cityArrivalTime').prop('disabled', false);
            }
            if (itinerary.length > 0 && itinerary[itinerary.length - 1].departure_time === null) {
                $('#cityInput, #cityArrivalTime, #cityDepartureTime').prop('disabled', true);
            } else {
                $('#cityInput, #cityDepartureTime').prop('disabled', false);
            }
        }
        
        function addCity() {

            // Do not allow adding cities after a final destination
            if (itinerary.length > 0) {
                var lastCity = itinerary[itinerary.length - 1];
                if (!lastCity.departure_time) {
                    alert('You cannot add another city after the final destination. Remove the last city first.');
                    return;
                }
            }

            var city = $('#cityInput').val().trim();
            var arrivalTime = $('#cityArrivalTime').val();
            var departureTime = $('#cityDepartureTime').val();

            // First city: no arrival time
            if (itinerary.length === 0) {
                arrivalTime = "";
                if (!departureTime) {
                    alert('The first city must have a departure time.');
                    return;
                }
            }

            if (!city) {
                alert('Please enter a city name');
                return;
            }

            // First city: arrival not required
            if (itinerary.length > 0 && !arrivalTime) {
                alert('Arrival time is required for this city');
                return;
            }
            
            // Check if end time is after start time
            if (arrivalTime && departureTime && new Date(departureTime) <= new Date(arrivalTime)) {
                alert('Departure must be after arrival');
                return;
            }
            
            // Check chronological order with previous city
            if (itinerary.length > 0) {
                var lastCity = itinerary[itinerary.length - 1];
                if (lastCity.departure_time && arrivalTime) {
                    var lastDeparture = new Date(lastCity.departure_time);
                    var newArrival = new Date(arrivalTime);

                    if (newArrival <= lastDeparture) {
                        alert("This city's arrival time must occur after the previous city’s departure time");
                        return;
                    }
                }
            }
            
            itinerary.push({
                city: city,
                arrival_time: arrivalTime,
                departure_time: departureTime
            });
            
            updateItineraryDisplay();
            
            $('#cityInput').val('');
            $('#cityArrivalTime').val('');
            $('#cityDepartureTime').val('');

            updateArrivalFieldState();
        }
        
        function removeCity(index) {
            itinerary.splice(index, 1);
            updateItineraryDisplay();
            updateArrivalFieldState();
        }
        
        function updateItineraryDisplay() {
            if (itinerary.length === 0) {
                $('#itineraryList').html('<p style="color: #666; text-align: center;">No cities added yet</p>');
                return;
            }
            
            var html = '<div class="itinerary-timeline">';
            itinerary.forEach(function(item, index) {
                html += '<div class="itinerary-item">';
                html += '  <strong>' + escapeHtml(item.city) + '</strong>';
                html += '<div style="color: #666; font-size: 14px;">' +
                    (item.arrival_time ? 'Arrive: ' + formatDateTime(item.arrival_time) : 'Departure city') +
                    (item.departure_time ? ' | Depart: ' + formatDateTime(item.departure_time) : ' | Final destination') +
                    '</div>';
                if (index === itinerary.length-1) html += '  <button type="button" class="btn btn-danger" style="margin-top: 5px; padding: 5px 10px; font-size: 12px;" onclick="removeCity(' + index + ')">Remove</button>';
                html += '</div>';
            });
            html += '</div>';
            
            $('#itineraryList').html(html);
        }
        
        function showAlert(message, type) {
            var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
            $('#alertBox').html('<div class="alert ' + alertClass + '">' + message + '</div>');
            setTimeout(function() {
                if (type !== 'success') {
                    $('#alertBox').html('');
                }
            }, 8000);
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