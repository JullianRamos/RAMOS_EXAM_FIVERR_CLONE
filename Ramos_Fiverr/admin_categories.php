<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = get_logged_in_user();
if ($user['role'] !== 'fiverr_administrator') {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/includes/layout.php';
$mysqli = get_db();
$msg = '';
$error = '';
// Add Category
if (isset($_POST['add_category'])) {
    $catname = trim($_POST['category_name'] ?? '');
    if ($catname) {
        $stmt = $mysqli->prepare('INSERT INTO categories (name) VALUES (?)');
        $stmt->bind_param('s', $catname);
        if ($stmt->execute()) {
            $msg = 'Category added.';
        } else {
            $error = 'Category already exists.';
        }
        $stmt->close();
    } else {
        $error = 'Category name required.';
    }
}
// Add Subcategory
if (isset($_POST['add_subcategory'])) {
    $catid = (int)($_POST['parent_category'] ?? 0);
    $subname = trim($_POST['subcategory_name'] ?? '');
    if ($catid && $subname) {
        $stmt = $mysqli->prepare('INSERT INTO subcategories (category_id, name) VALUES (?, ?)');
        $stmt->bind_param('is', $catid, $subname);
        if ($stmt->execute()) {
            $msg = 'Subcategory added.';
        } else {
            $error = 'Subcategory already exists for this category.';
        }
        $stmt->close();
    } else {
        $error = 'All fields required for subcategory.';
    }
}
// Fetch all categories and subcategories
$cats = $mysqli->query('SELECT id, name FROM categories ORDER BY name');
$cat_arr = [];
if ($cats) {
    while ($cat = $cats->fetch_assoc()) {
        $cat_arr[$cat['id']] = $cat['name'];
    }
}
render_header('Admin: Manage Categories');
?>
<div class="card" style="max-width:600px;margin:40px auto;">
  <h2>Manage Categories & Subcategories</h2>
  <?php if ($msg): ?><div class="alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" style="margin-bottom:24px;">
    <h3>Add Category</h3>
    <div class="row" style="margin-bottom:10px;">
      <label for="category_name" style="width:130px;">Category Name</label>
      <input type="text" id="category_name" name="category_name" required />
    </div>
    <div class="row" style="justify-content:flex-end;">
      <button class="btn" name="add_category" type="submit">Add Category</button>
    </div>
  </form>
  <form method="post">
    <h3>Add Subcategory</h3>
    <div class="row" style="margin-bottom:10px;">
      <label for="parent_category" style="width:130px;">Parent Category</label>
      <select id="parent_category" name="parent_category" required>
        <option value="">-- Select Category --</option>
        <?php foreach ($cat_arr as $id => $name): ?>
          <option value="<?php echo (int)$id; ?>"><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="row" style="margin-bottom:10px;">
      <label for="subcategory_name" style="width:130px;">Subcategory Name</label>
      <input type="text" id="subcategory_name" name="subcategory_name" required />
    </div>
    <div class="row" style="justify-content:flex-end;">
      <button class="btn" name="add_subcategory" type="submit">Add Subcategory</button>
    </div>
  </form>
</div>
<?php render_footer(); ?>
