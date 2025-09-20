<?php
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

// Get client and proposal IDs from query parameters
$clientId = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
$proposalId = isset($_GET['proposal_id']) ? (int)$_GET['proposal_id'] : 0;

if ($clientId <= 0 || $proposalId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid client or proposal ID']);
    exit;
}

$mysqli = get_db();

// Check if an offer already exists for this client and proposal
$stmt = $mysqli->prepare('SELECT id FROM offers WHERE client_id = ? AND proposal_id = ? LIMIT 1');
$stmt->bind_param('ii', $clientId, $proposalId);
$stmt->execute();
$result = $stmt->get_result();
$exists = $result->num_rows > 0;

// Return the result as JSON
echo json_encode(['exists' => $exists]);
?>
