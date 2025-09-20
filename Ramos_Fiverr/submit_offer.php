<?php
require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$mysqli = get_db();

// Get the current user (if logged in)
$current_user = get_logged_in_user();
$is_admin_submission = isset($_POST['is_admin_submission']) && $current_user && $current_user['role'] === 'fiverr_administrator';

$client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
$proposal_id = isset($_POST['proposal_id']) ? (int)$_POST['proposal_id'] : 0;
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
$message = isset($_POST['message']) ? trim((string)$_POST['message']) : '';

// Basic validation
$errors = [];
if ($client_id <= 0) { $errors[] = 'Please select a client.'; }
if ($proposal_id <= 0) { $errors[] = 'Please select a proposal.'; }
if ($amount <= 0) { $errors[] = 'Please enter a valid offer amount greater than 0.'; }

// Validate that client and proposal exist
if ($client_id > 0) {
    $res = $mysqli->query('SELECT id FROM clients WHERE id = ' . (int)$client_id . ' LIMIT 1');
    if (!$res || $res->num_rows === 0) { $errors[] = 'Selected client does not exist.'; }
}
if ($proposal_id > 0) {
    $res = $mysqli->query('SELECT id FROM proposals WHERE id = ' . (int)$proposal_id . ' LIMIT 1');
    if (!$res || $res->num_rows === 0) { $errors[] = 'Selected proposal does not exist.'; }
}

if (!empty($errors)) {
    $msg = urlencode(implode(' ', $errors));
    $redirect = $is_admin_submission ? 'admin_dashboard.php' : 'index.php';
    header("Location: $redirect?status=error&msg=$msg");
    exit;
}

// Check if offer already exists
$check = $mysqli->prepare('SELECT id FROM offers WHERE proposal_id = ? AND client_id = ?');
$check->bind_param('ii', $proposal_id, $client_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    $msg = urlencode('This client has already submitted an offer to this proposal.');
    $redirect = $is_admin_submission ? 'admin_dashboard.php' : 'index.php';
    header("Location: $redirect?status=error&msg=$msg");
    exit;
}
$check->close();

// If we get here, no existing offer was found - proceed with creating a new one
$stmt = $mysqli->prepare('INSERT INTO offers (proposal_id, client_id, amount, message, submitted_by_admin) VALUES (?, ?, ?, ?, ?)');
$admin_id = $is_admin_submission ? $current_user['id'] : null;
$stmt->bind_param('iidsi', $proposal_id, $client_id, $amount, $message, $admin_id);

if ($stmt->execute()) {
    $success_msg = $is_admin_submission 
        ? 'Offer submitted successfully on behalf of the client.' 
        : 'Offer submitted successfully!';
    $redirect = $is_admin_submission ? 'admin_dashboard.php' : 'index.php';
    header('Location: ' . $redirect . '?status=success&msg=' . urlencode($success_msg));
} else {
    // Log the error for debugging
    error_log('Failed to insert offer: ' . $stmt->error);
    $error_msg = 'Failed to submit offer. Please try again later.';
    $redirect = $is_admin_submission ? 'admin_dashboard.php' : 'index.php';
    header('Location: ' . $redirect . '?status=error&msg=' . urlencode($error_msg));
}
$stmt->close();
exit;
