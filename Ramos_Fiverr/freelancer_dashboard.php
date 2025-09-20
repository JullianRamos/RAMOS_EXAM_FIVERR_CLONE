<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = get_logged_in_user();
if (!$user || $user['role'] !== 'freelancer') {
    header('Location: index.php');
    exit;
}

$mysqli = get_db();

// Fetch proposals created by the current freelancer
$proposals_stmt = $mysqli->prepare("SELECT p.title, p.description, c.name as category_name, s.name as subcategory_name FROM proposals p JOIN categories c ON p.category_id = c.id JOIN subcategories s ON p.subcategory_id = s.id WHERE p.freelancer_name = ? ORDER BY p.id DESC");
$proposals_stmt->bind_param('s', $user['username']);
$proposals_stmt->execute();
$proposals_result = $proposals_stmt->get_result();

render_header('Freelancer Dashboard');
?>

<div class="grid">
    <div class="card">
        <h2 style="margin:0 0 16px 0;">Freelancer Actions</h2>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <a href="create_proposal.php" class="btn">Create New Proposal</a>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 16px 0;">Your Proposals</h2>
        <?php if ($proposals_result && $proposals_result->num_rows > 0): ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php while ($p = $proposals_result->fetch_assoc()): ?>
                    <div class="card" style="padding:12px;">
                        <div style="font-weight:600;"><?php echo htmlspecialchars($p['title']); ?></div>
                        <div class="muted"><?php echo htmlspecialchars($p['category_name']); ?> > <?php echo htmlspecialchars($p['subcategory_name']); ?></div>
                        <p style="margin-top:8px; white-space:pre-wrap;"><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="muted">You have not created any proposals yet.</div>
        <?php endif; ?>
    </div>
</div>

<?php
render_footer();
?>
