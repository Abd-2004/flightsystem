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
    <title>Register - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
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
        <div class="card" style="max-width: 500px; margin: 50px auto;">
            <div class="card-header">
                <h2>Create Account</h2>
            </div>
            <form id="registerForm">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="tel" required>
                </div>
                <div class="form-group">
                    <label>Account Type *</label>
                    <select name="user_type" required>
                        <option value="">Select Type</option>
                        <option value="passenger">Passenger</option>
                        <option value="company">Company</option>
                    </select>
                </div>
                <div id="alertBox"></div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            <p style="text-align: center; margin-top: 20px;">
                Already have an account? <a href="login.php">Login here</a>
            </p>
        </div>
    </div>

    <!-- Profile Completion Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Complete Your Profile</h2>
            <form id="profileForm" enctype="multipart/form-data">
                <!-- Company fields -->
                <div id="companyFields" style="display: none;">
                    <div class="form-group">
                        <label>Company Bio</label>
                        <textarea name="bio"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Location (Optional)</label>
                        <input type="text" name="location">
                    </div>
                    <div class="form-group">
                        <label>Company Logo</label>
                        <input type="file" name="logo_img" accept="image/*">
                    </div>
                </div>
                
                <!-- Passenger fields -->
                <div id="passengerFields" style="display: none;">
                    <div class="form-group">
                        <label>Profile Photo</label>
                        <input type="file" name="photo" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label>Passport Image</label>
                        <input type="file" name="passport_img" accept="image/*">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Complete Profile</button>
                <button type="button" class="btn btn-secondary btn-block" onclick="skipProfile()">Skip for Now</button>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="js/register.js"></script>
</body>
</html>