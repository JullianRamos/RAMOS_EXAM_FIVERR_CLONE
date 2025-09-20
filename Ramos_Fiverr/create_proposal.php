<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = get_logged_in_user();
if ($user['role'] !== 'freelancer') {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/includes/layout.php';
$mysqli = get_db();
$msg = '';
$error = '';
// Fetch categories and subcategories
$catres = $mysqli->query('SELECT id, name FROM categories ORDER BY name');
$categories = [];
if ($catres) {
    while ($cat = $catres->fetch_assoc()) {
        $categories[$cat['id']] = $cat['name'];
    }
}
$subs = [];
if (count($categories)) {
    $subres = $mysqli->query('SELECT id, category_id, name FROM subcategories ORDER BY name');
    while ($sub = $subres->fetch_assoc()) {
        $subs[$sub['category_id']][] = $sub;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $catid = (int)($_POST['category_id'] ?? 0);
    $subid = (int)($_POST['subcategory_id'] ?? 0);
    if ($title && $desc && $catid && $subid) {
        // Insert proposal with category and subcategory
        $stmt = $mysqli->prepare('INSERT INTO proposals (title, description, freelancer_name, category_id, subcategory_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssii', $title, $desc, $user['username'], $catid, $subid);
        if ($stmt->execute()) {
            $msg = 'Proposal created!';
        } else {
            $error = 'Failed to create proposal.';
        }
        $stmt->close();
    } else {
        $error = 'All fields are required.';
    }
}
render_header('Create Proposal');
?>
<div class="card" style="max-width:600px;margin:40px auto;">
  <h2>Create Proposal</h2>
  <?php if ($msg): ?><div class="alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post">
    <div class="row" style="margin-bottom:10px;">
      <label for="title" style="width:130px;">Title</label>
      <input type="text" id="title" name="title" required />
    </div>
    <div class="row" style="margin-bottom:10px;">
      <label for="description" style="width:130px;">Description</label>
      <textarea id="description" name="description" required></textarea>
    </div>
    <div class="row" style="margin-bottom:10px;">
      <label for="category_id" style="width:130px;">Category</label>
      <select id="category_id" name="category_id" required onchange="updateSubcategories()">
        <option value="">-- Select Category --</option>
        <?php foreach ($categories as $id => $name): ?>
          <option value="<?php echo (int)$id; ?>"><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="row" style="margin-bottom:10px;">
      <label for="subcategory_id" style="width:130px;">Subcategory</label>
      <select id="subcategory_id" name="subcategory_id" required>
        <option value="">-- Select Subcategory --</option>
        <?php foreach ($subs as $catid => $sublist): foreach ($sublist as $sub): ?>
          <option value="<?php echo (int)$sub['id']; ?>" data-cat="<?php echo (int)$catid; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
        <?php endforeach; endforeach; ?>
      </select>
    </div>
    <div class="row" style="justify-content:flex-end;">
      <button class="btn" type="submit">Create Proposal</button>
    </div>
  </form>
</div>
<script>
function updateSubcategories() {
  var cat = document.getElementById('category_id').value;
  var sub = document.getElementById('subcategory_id');
  for (var i = 0; i < sub.options.length; i++) {
    var opt = sub.options[i];
    if (!opt.value) continue;
    opt.style.display = (opt.getAttribute('data-cat') === cat) ? '' : 'none';
  }
  sub.value = '';
}
</script>
<?php render_footer(); ?>
