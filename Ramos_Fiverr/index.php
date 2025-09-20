<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = get_logged_in_user();

if ($user) {
    switch ($user['role']) {
        case 'fiverr_administrator':
            header('Location: admin_dashboard.php');
            exit;
        case 'freelancer':
            header('Location: freelancer_dashboard.php');
            exit;
        default:
            // For 'client' or other roles, show a default page.
            // The original content of index.php is a good default for clients.
            break;
    }
}

// Default view for clients or other roles
$mysqli = get_db();
$clients = $mysqli->query('SELECT id, name FROM clients ORDER BY id');
$proposals = $mysqli->query('SELECT id, title, freelancer_name FROM proposals ORDER BY id');
$status = $_GET['status'] ?? '';
$msg = $_GET['msg'] ?? '';

render_header('Fiverr Clone - Submit Offer');
?>

<?php if ($status === 'error' && $msg): ?>
  <div class="alert error">⚠️ <?php echo htmlspecialchars($msg); ?></div>
<?php elseif ($status === 'success' && $msg): ?>
  <div class="alert success">✅ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<div class="grid" style="margin-bottom: 16px;">
  <div class="card">
    <h2 style="margin:0 0 8px 0;">Submit an Offer</h2>
    <div class="muted" style="margin-bottom:12px;">Clients can submit an offer to a freelancer's proposal. Each client may submit only once per proposal.</div>
    <form method="post" action="submit_offer.php">
      <div class="row" style="margin-bottom:10px;">
        <label for="client_id" style="width:160px;">Client</label>
        <select id="client_id" name="client_id" required>
          <option value="">-- Select Client --</option>
          <?php while ($c = $clients->fetch_assoc()): ?>
            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="row" style="margin-bottom:10px;">
        <label for="proposal_id" style="width:160px;">Proposal</label>
        <select id="proposal_id" name="proposal_id" required>
          <option value="">-- Select Proposal --</option>
          <?php while ($p = $proposals->fetch_assoc()): ?>
            <option value="<?php echo (int)$p['id']; ?>"><?php echo htmlspecialchars($p['title'] . ' — ' . $p['freelancer_name']); ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="row" style="margin-bottom:10px;">
        <label for="amount" style="width:160px;">Offer Amount ($)</label>
        <input type="number" id="amount" name="amount" min="1" step="0.01" placeholder="e.g. 500" required />
      </div>
      <div class="row" style="margin-bottom:10px; align-items:flex-start;">
        <label for="message" style="width:160px;">Message</label>
        <textarea id="message" name="message" placeholder="Add a note to the freelancer (optional)"></textarea>
      </div>
      <div class="row" style="justify-content:flex-end;">
        <button class="btn" type="submit">Submit Offer</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 style="margin:0 0 8px 0;">Recent Offers</h2>
    <div class="muted" style="margin-bottom:12px;">Shows the last 10 offers.</div>
    <?php
      $offers = $mysqli->query("SELECT o.id, o.amount, o.created_at, o.message, c.name AS client_name, p.title AS proposal_title, p.freelancer_name FROM offers o JOIN clients c ON c.id = o.client_id JOIN proposals p ON p.id = o.proposal_id ORDER BY o.created_at DESC, o.id DESC LIMIT 10");
      if ($offers && $offers->num_rows > 0):
    ?>
      <div class="muted" style="margin-bottom:8px;"><span class="pill"><?php echo (int)$offers->num_rows; ?> items</span></div>
      <div style="display:flex; flex-direction:column; gap:12px;">
        <?php while ($o = $offers->fetch_assoc()): ?>
          <div class="card" style="padding:12px;">
            <div class="row" style="justify-content:space-between;">
              <div>
                <div style="font-weight:600;">$<?php echo number_format((float)$o['amount'], 2); ?></div>
                <div class="muted">Client: <?php echo htmlspecialchars($o['client_name']); ?> · Proposal: <?php echo htmlspecialchars($o['proposal_title']); ?> (<?php echo htmlspecialchars($o['freelancer_name']); ?>)</div>
              </div>
              <div class="muted"><?php echo htmlspecialchars(date('M d, Y', strtotime($o['created_at']))); ?></div>
            </div>
            <?php if (!empty($o['message'])): ?>
              <div style="margin-top:8px; white-space:pre-wrap;">"<?php echo nl2br(htmlspecialchars($o['message'])); ?>"</div>
            <?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="muted">No offers yet.</div>
    <?php endif; ?>
  </div>
</div>
<?php
render_footer();
