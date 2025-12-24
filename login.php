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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/theme.js" defer></script>
</head>
<body>
    <div style="position: fixed; top: 20px; right: 20px; z-index: 1000;">
        <div class="theme-toggle">
            <i class="fas fa-sun"></i>
            <span>Theme</span>
            <div class="theme-toggle-menu">
                <div class="theme-option" data-theme="system"><i class="fas fa-desktop"></i> System</div>
                <div class="theme-option" data-theme="dark"><i class="fas fa-moon"></i> Dark</div>
                <div class="theme-option" data-theme="light"><i class="fas fa-sun"></i> Light</div>
            </div>
        </div>
    </div>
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