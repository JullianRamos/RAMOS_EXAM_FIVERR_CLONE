<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = get_logged_in_user();
if (!$user || $user['role'] !== 'fiverr_administrator') {
    header('Location: index.php');
    exit;
}

$mysqli = get_db();
$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_id'])) {
    $category_id = (int)$_POST['category_id'];

    // 1. Check if any proposals are using this category
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM proposals WHERE category_id = ?');
    $stmt->bind_param('i', $category_id);
    $stmt->execute();
    $stmt->bind_result($proposal_count);
    $stmt->fetch();
    $stmt->close();

    if ($proposal_count > 0) {
        $error_msg = 'Cannot delete this category because it is being used by ' . $proposal_count . ' proposal(s). Please reassign them first.';
    } else {
        // 2. If no proposals are linked, proceed with deletion
        // The `subcategories` table has ON DELETE CASCADE, so they will be removed automatically.
        $delete_stmt = $mysqli->prepare('DELETE FROM categories WHERE id = ?');
        $delete_stmt->bind_param('i', $category_id);
        if ($delete_stmt->execute()) {
            $success_msg = 'Category and its subcategories have been deleted successfully.';
        } else {
            $error_msg = 'An error occurred while trying to delete the category.';
        }
        $delete_stmt->close();
    }
} else {
    $error_msg = 'Invalid request.';
}

// Redirect back to the admin dashboard with a status message
$redirect_url = 'admin_dashboard.php?';
if (!empty($success_msg)) {
    $redirect_url .= 'status=success&msg=' . urlencode($success_msg);
} else {
    $redirect_url .= 'status=error&msg=' . urlencode($error_msg);
}

header('Location: ' . $redirect_url);
exit;
?>
