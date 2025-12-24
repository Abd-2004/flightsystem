<?php
require_once 'config/db.php';
if (isLoggedIn()) {
    $redirect = getUserType() === 'company' ? 'company_home.php' : 'passenger_home.php';
    header("Location: $redirect");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="card" style="max-width: 450px; margin: 100px auto;">
            <div class="card-header">
                <h2>Login to Your Account</h2>
            </div>
            <form id="loginForm">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div id="alertBox"></div>
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            <p style="text-align: center; margin-top: 20px;">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: 'services/auth.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=login',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            if (response.user_type === 'company') {
                                window.location.href = 'company_home.php';
                            } else {
                                window.location.href = 'passenger_home.php';
                            }
                        } else {
                            showAlert(response.message, 'error');
                        }
                    },
                    error: function() {
                        showAlert('Login failed. Please try again.', 'error');
                    }
                });
            });
            
            function showAlert(message, type) {
                var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
                $('#alertBox').html('<div class="alert ' + alertClass + '">' + message + '</div>');
            }
        });
    </script>
</body>
</html>