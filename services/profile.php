<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    updateProfile();
} else {
    sendJSON(['success' => false, 'message' => 'Invalid action'], 400);
}

function updateProfile() {
    requireLogin();
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $user_type = getUserType();
    
    $name = sanitize($_POST['name'] ?? '');
    $tel = sanitize($_POST['tel'] ?? '');
    
    if (empty($name) || empty($tel)) {
        sendJSON(['success' => false, 'message' => 'Name and phone are required']);
    }
    
    $conn->begin_transaction();
    
    try {
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET name = ?, tel = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $tel, $user_id);
        $stmt->execute();
        
        if ($user_type === 'company') {
            $bio = sanitize($_POST['bio'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            $location = sanitize($_POST['location'] ?? '');
            
            // Handle logo upload
            $logo_img = null;
            if (isset($_FILES['logo_img']) && $_FILES['logo_img']['error'] === 0) {
                $logo_img = uploadFile($_FILES['logo_img'], 'logos');
            }
            
            if ($logo_img) {
                $stmt = $conn->prepare("UPDATE companies SET bio = ?, address = ?, location = ?, logo_img = ? WHERE user_id = ?");
                $stmt->bind_param("ssssi", $bio, $address, $location, $logo_img, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE companies SET bio = ?, address = ?, location = ? WHERE user_id = ?");
                $stmt->bind_param("sssi", $bio, $address, $location, $user_id);
            }
            $stmt->execute();
        } else {
            // Handle photo upload
            $photo = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
                $photo = uploadFile($_FILES['photo'], 'photos');
            }
            
            // Handle passport upload
            $passport_img = null;
            if (isset($_FILES['passport_img']) && $_FILES['passport_img']['error'] === 0) {
                $passport_img = uploadFile($_FILES['passport_img'], 'passports');
            }
            
            if ($photo && $passport_img) {
                $stmt = $conn->prepare("UPDATE passengers SET photo = ?, passport_img = ? WHERE user_id = ?");
                $stmt->bind_param("ssi", $photo, $passport_img, $user_id);
            } elseif ($photo) {
                $stmt = $conn->prepare("UPDATE passengers SET photo = ? WHERE user_id = ?");
                $stmt->bind_param("si", $photo, $user_id);
            } elseif ($passport_img) {
                $stmt = $conn->prepare("UPDATE passengers SET passport_img = ? WHERE user_id = ?");
                $stmt->bind_param("si", $passport_img, $user_id);
            }
            
            if ($photo || $passport_img) {
                $stmt->execute();
            }
        }
        
        $conn->commit();
        $_SESSION['user_name'] = $name;
        sendJSON(['success' => true, 'message' => 'Profile updated successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        sendJSON(['success' => false, 'message' => 'Failed to update profile']);
    }
}

function uploadFile($file, $folder) {
    $upload_dir = "../uploads/$folder/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        return '';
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