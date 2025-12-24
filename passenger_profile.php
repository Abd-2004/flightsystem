<?php
require_once 'config/db.php';
requireUserType('passenger');

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT u.*, p.photo, p.passport_img,
           COUNT(DISTINCT b.id) as total_bookings
    FROM users u
    LEFT JOIN passengers p ON u.id = p.user_id
    LEFT JOIN bookings b ON u.id = b.passenger_id
    WHERE u.id = ?
    GROUP BY u.id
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
    <title>My Profile - Flight Booking</title>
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
        <div class="card" style="max-width: 800px; margin: 20px auto;">
            <div class="card-header">
                <h2>My Profile</h2>
            </div>
            
            <div style="text-align: center; padding: 20px;">
                <?php if ($passenger['photo']): ?>
                    <img src="<?php echo htmlspecialchars($passenger['photo']); ?>" class="profile-img" alt="Profile Photo">
                <?php else: ?>
                    <div style="width: 150px; height: 150px; margin: 10px auto; background: #f0f0f0; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <span style="font-size: 60px;">👤</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($passenger['name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($passenger['email']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($passenger['tel']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Total Bookings</div>
                    <div class="info-value"><?php echo $passenger['total_bookings']; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Account Balance</div>
                    <div class="info-value">$<?php echo number_format($passenger['account_balance'], 2); ?></div>
                </div>
            </div>
            
            <?php if ($passenger['passport_img']): ?>
                <div style="margin: 20px 0; text-align: center;">
                    <h3 style="color: #667eea;">Passport Document</h3>
                    <img src="<?php echo htmlspecialchars($passenger['passport_img']); ?>" style="max-width: 300px; border: 2px solid #ddd; border-radius: 5px;" alt="Passport">
                </div>
            <?php endif; ?>
            
            <button onclick="toggleEditMode()" class="btn btn-secondary btn-block">Edit Profile</button>
        </div>
        
        <div class="card" id="editForm" style="display: none; max-width: 800px; margin: 20px auto;">
            <div class="card-header">
                <h2>Edit Profile</h2>
            </div>
            
            <form id="updateProfileForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($passenger['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="tel" value="<?php echo htmlspecialchars($passenger['tel']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Update Profile Photo</label>
                    <input type="file" name="photo" accept="image/*">
                </div>
                <div class="form-group">
                    <label>Update Passport Image</label>
                    <input type="file" name="passport_img" accept="image/*">
                </div>
                <div id="alertBox"></div>
                <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
                <button type="button" onclick="toggleEditMode()" class="btn btn-secondary btn-block">Cancel</button>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
            
            $('#updateProfileForm').on('submit', function(e) {
                e.preventDefault();
                
                var formData = new FormData(this);
                formData.append('action', 'update_profile');
                
                $.ajax({
                    url: 'services/profile.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('Profile updated successfully!', 'success');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showAlert(response.message, 'error');
                        }
                    },
                    error: function() {
                        showAlert('Failed to update profile', 'error');
                    }
                });
            });
        });
        
        function toggleEditMode() {
            $('#editForm').toggle();
        }
        
        function showAlert(message, type) {
            var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
            $('#alertBox').html('<div class="alert ' + alertClass + '">' + message + '</div>');
        }
    </script>
</body>
</html>