<?php
require_once 'config/db.php';
requireUserType('passenger');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Flights - Flight Booking</title>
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
            <div class="card-header">
                <h2>Search Flights</h2>
            </div>
            <form id="searchForm" class="search-form">
                <div class="form-group">
                    <label>From</label>
                    <input type="text" name="from" id="fromCity" placeholder="Departure city">
                </div>
                <div class="form-group">
                    <label>To</label>
                    <input type="text" name="to" id="toCity" placeholder="Destination city">
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Available Flights</h2>
            </div>
            <div id="flightsList">
                <p style="text-align: center; color: #a1a1aa;">Enter search criteria to find flights</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script>
        $(document).ready(function() {
            // Load all flights initially
            searchFlights('', '');
            
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
            
            $('#searchForm').on('submit', function(e) {
                e.preventDefault();
                var from = $('#fromCity').val();
                var to = $('#toCity').val();
                searchFlights(from, to);
            });
            
            // Autocomplete for cities
            var cities = [];
            $('#fromCity, #toCity').autocomplete({
                source: cities,
                minLength: 2
            });
        });
        
        function searchFlights(from, to) {
                $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">Searching...</p>');
            
            $.ajax({
                url: 'services/flight.php',
                method: 'GET',
                data: {
                    action: 'search',
                    from: from,
                    to: to
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayFlights(response.flights);
                    } else {
                        $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">Failed to search flights</p>');
                    }
                },
                error: function() {
                        $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">Error searching flights</p>');
                }
            });
        }
        
        function displayFlights(flights) {
            if (flights.length === 0) {
                $('#flightsList').html('<p style="text-align: center; color: #a1a1aa;">No flights found matching your search</p>');
                return;
            }
            
            var html = '<div class="flight-list">';
            flights.forEach(function(flight) {
                var itinerary = flight.itinerary.map(function(i) { return i.city; }).join(' → ');
                
                html += '<div class="flight-item" onclick="viewFlight(' + flight.id + ')">';
                html += '  <div class="flight-header">';
                html += '    <div class="flight-name">' + escapeHtml(flight.name) + '</div>';
                html += '    <span class="badge badge-info">' + flight.available_seats + ' seats left</span>';
                html += '  </div>';
                html += '  <div class="flight-details">';
                html += '    <p><strong>Company:</strong> ' + escapeHtml(flight.company_name) + '</p>';
                html += '    <p><strong>Flight ID:</strong> ' + escapeHtml(flight.flight_id) + '</p>';
                html += '    <p><strong>Route:</strong> ' + escapeHtml(itinerary) + '</p>';
                html += '    <p><strong>Departure:</strong> ' + formatDateTime(flight.start_datetime) + '</p>';
                html += '    <p><strong>Arrival:</strong> ' + formatDateTime(flight.end_datetime) + '</p>';
                html += '    <p><strong>Price:</strong> $' + parseFloat(flight.fees).toFixed(2) + '</p>';
                html += '  </div>';
                html += '</div>';
            });
            html += '</div>';
            
            $('#flightsList').html(html);
        }
        
        function viewFlight(id) {
            window.location.href = 'flight_info.php?id=' + id;
        }
        
        function formatDateTime(dateStr) {
            var date = new Date(dateStr);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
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