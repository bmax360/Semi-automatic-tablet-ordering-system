<?php
session_start();

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
}

function checkAdmin() {
    checkLogin();
    if ($_SESSION['role_id'] != 1) {
        die("Access denied");
    }
}

function checkKitchen() {
    checkLogin();
    if ($_SESSION['role_id'] != 2) { 
        die("Access denied");
    }
}

function checkCashier() {
    checkLogin();
    if ($_SESSION['role_id'] != 3) {
        die("Access denied");
    }
}

function checkWaiter() {
    checkLogin();
    if ($_SESSION['role_id'] != 4) {
        die("Access denied");
    }
}

function checkRider() {
    checkLogin();
    if ($_SESSION['role_id'] != 5) {
        die("Access denied");
    }
}

function checkManager() {
    checkLogin();
    if ($_SESSION['role_id'] != 6) {
        die("Access denied");
    }
}

/**
 * Allow multiple roles
 * Example: checkRoles([1,2])
 */
function checkRoles(array $roles) {
    checkLogin();
    if (!in_array($_SESSION['role_id'], $roles)) {
        die("Access denied");
    }
}
