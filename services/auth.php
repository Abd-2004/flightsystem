<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'register':
        register();
        break;
    case 'login':
        login();
        break;
    case 'logout':
        logout();
        break;
    case 'complete_profile':
        completeProfile();
        break;
    default:
        sendJSON(['success' => false, 'message' => 'Invalid action'], 400);
}

function register() {
    $conn = getDBConnection();
    
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $tel = sanitize($_POST['tel'] ?? '');
    $user_type = sanitize($_POST['user_type'] ?? '');
    
    if (empty($email) || empty($password) || empty($name) || empty($tel) || empty($user_type)) {
        sendJSON(['success' => false, 'message' => 'All fields are required']);
    }
    
    if (!in_array($user_type, ['company', 'passenger'])) {
        sendJSON(['success' => false, 'message' => 'Invalid user type']);
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJSON(['success' => false, 'message' => 'Invalid email format']);
    }
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        sendJSON(['success' => false, 'message' => 'Email already registered']);
    }
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO users (email, password, name, tel, user_type) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $email, $hashed_password, $name, $tel, $user_type);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Create extended profile record
        if ($user_type === 'company') {
            $stmt = $conn->prepare("INSERT INTO companies (user_id) VALUES (?)");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO passengers (user_id) VALUES (?)");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }
        
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_type'] = $user_type;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        
        sendJSON([
            'success' => true,
            'message' => 'Registration successful',
            'user_type' => $user_type,
            'needs_profile_completion' => true
        ]);
    } else {
        sendJSON(['success' => false, 'message' => 'Registration failed']);
    }
}

function login() {
    $conn = getDBConnection();
    
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        sendJSON(['success' => false, 'message' => 'Email and password are required']);
    }
    
    $stmt = $conn->prepare("SELECT id, password, name, user_type FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Invalid email or password']);
    }
    
    $user = $result->fetch_assoc();
    
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $email;
        
        sendJSON([
            'success' => true,
            'message' => 'Login successful',
            'user_type' => $user['user_type']
        ]);
    } else {
        sendJSON(['success' => false, 'message' => 'Invalid email or password']);
    }
}

function logout() {
    session_destroy();
    sendJSON(['success' => true, 'message' => 'Logged out successfully']);
}

function completeProfile() {
    requireLogin();
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $user_type = getUserType();
    
    if ($user_type === 'company') {
        $bio = sanitize($_POST['bio'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $location = sanitize($_POST['location'] ?? '');
        
        // Handle logo upload
        $logo_img = '';
        if (isset($_FILES['logo_img']) && $_FILES['logo_img']['error'] === 0) {
            $logo_img = uploadFile($_FILES['logo_img'], 'logos');
        }
        
        $stmt = $conn->prepare("UPDATE companies SET bio = ?, address = ?, location = ?, logo_img = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $bio, $address, $location, $logo_img, $user_id);
    } else {
        // Handle photo upload
        $photo = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $photo = uploadFile($_FILES['photo'], 'photos');
        }
        
        // Handle passport upload
        $passport_img = '';
        if (isset($_FILES['passport_img']) && $_FILES['passport_img']['error'] === 0) {
            $passport_img = uploadFile($_FILES['passport_img'], 'passports');
        }
        
        $stmt = $conn->prepare("UPDATE passengers SET photo = ?, passport_img = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $photo, $passport_img, $user_id);
    }
    
    if ($stmt->execute()) {
        sendJSON(['success' => true, 'message' => 'Profile completed successfully']);
    } else {
        sendJSON(['success' => false, 'message' => 'Failed to complete profile']);
    }
}

function uploadFile($file, $folder) {
    $upload_dir = "../uploads/$folder/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid() . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return "uploads/$folder/$file_name";
    }
    return '';
}
?>