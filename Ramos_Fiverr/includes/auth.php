<?php
// includes/auth.php
// Handles session, login, registration, and role checks
session_start();
require_once __DIR__ . '/db.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function get_logged_in_user() {
    if (!is_logged_in()) return null;
    $mysqli = get_db();
    $stmt = $mysqli->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user;
}

function login($username, $password) {
    $mysqli = get_db();
    $stmt = $mysqli->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        return true;
    }
    return false;
}

function register($username, $password, $role_name) {
    $mysqli = get_db();
    $stmt = $mysqli->prepare('SELECT id FROM roles WHERE name = ?');
    $stmt->bind_param('s', $role_name);
    $stmt->execute();
    $role = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$role) return 'Invalid role.';
    $role_id = $role['id'];
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $mysqli->prepare('INSERT INTO users (username, password_hash, role_id) VALUES (?, ?, ?)');
    $stmt->bind_param('ssi', $username, $password_hash, $role_id);
    if ($stmt->execute()) {
        $_SESSION['user_id'] = $stmt->insert_id;
        $stmt->close();
        return true;
    } else {
        $err = $mysqli->errno === 1062 ? 'Username already exists.' : 'Registration failed.';
        $stmt->close();
        return $err;
    }
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}
