$(document).ready(function() {
    let userType = '';
    
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: 'services/auth.php',
            method: 'POST',
            data: $(this).serialize() + '&action=register',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    userType = response.user_type;
                    
                    if (response.needs_profile_completion) {
                        showProfileModal(userType);
                    } else {
                        redirectToHome(userType);
                    }
                } else {
                    showAlert(response.message, 'error');
                }
            },
            error: function() {
                showAlert('Registration failed. Please try again.', 'error');
            }
        });
    });
    
    $('#profileForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        formData.append('action', 'complete_profile');
        
        $.ajax({
            url: 'services/auth.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    redirectToHome(userType);
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert('Failed to complete profile.');
            }
        });
    });
    
    function showProfileModal(type) {
        if (type === 'company') {
            $('#companyFields').show();
            $('#passengerFields').hide();
            $('#modalTitle').text('Complete Your Company Profile');
        } else {
            $('#companyFields').hide();
            $('#passengerFields').show();
            $('#modalTitle').text('Complete Your Passenger Profile');
        }
        $('#profileModal').show();
    }
    
    function showAlert(message, type) {
        var alertClass = type === 'error' ? 'alert-error' : 'alert-success';
        $('#alertBox').html('<div class="alert ' + alertClass + '">' + message + '</div>');
        setTimeout(function() {
            $('#alertBox').html('');
        }, 5000);
    }
    
    function redirectToHome(type) {
        if (type === 'company') {
            window.location.href = 'company_home.php';
        } else {
            window.location.href = 'passenger_home.php';
        }
    }
});

function skipProfile() {
    var type = $('select[name="user_type"]').val();
    if (type === 'company') {
        window.location.href = 'company_home.php';
    } else {
        window.location.href = 'passenger_home.php';
    }
}