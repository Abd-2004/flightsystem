<?php
require_once 'config/db.php';

if (isLoggedIn()) {
    if (getUserType() === 'company') {
        header('Location: company_home.php');
    } else {
        header('Location: passenger_home.php');
    }
    exit();
} else {
    header('Location: login.php');
    exit();
}
?>