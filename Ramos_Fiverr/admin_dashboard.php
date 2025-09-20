<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = get_logged_in_user();
if (!$user || $user['role'] !== 'fiverr_administrator') {
    header('Location: index.php');
    exit;
}

$mysqli = get_db();

// Fetch data for the customer-like offer submission form
$clients = $mysqli->query('SELECT id, name FROM clients ORDER BY id');
$proposals = $mysqli->query('SELECT p.id, p.title, p.freelancer_name, c.name as category_name 
                            FROM proposals p 
                            JOIN categories c ON p.category_id = c.id 
                            ORDER BY p.title');

// Fetch all categories with their subcategories
$categories = [];
$catRes = $mysqli->query('SELECT * FROM categories ORDER BY name');
if ($catRes) {
    while ($cat = $catRes->fetch_assoc()) {
        $category = [
            'id' => $cat['id'],
            'name' => $cat['name'],
            'subcategories' => []
        ];
        
        // Get subcategories for this category using prepared statement
        $subStmt = $mysqli->prepare("SELECT * FROM subcategories WHERE category_id = ? ORDER BY name");
        $subStmt->bind_param('i', $cat['id']);
        $subStmt->execute();
        $subRes = $subStmt->get_result();
        
        if ($subRes) {
            while ($sub = $subRes->fetch_assoc()) {
                $category['subcategories'][] = [
                    'id' => $sub['id'],
                    'name' => $sub['name']
                ];
            }
        }
        $subStmt->close();
        
        $categories[] = $category;
    }
}

render_header('Admin Dashboard');
?>

<style>
    .tabs {
        display: flex;
        border-bottom: 1px solid #232c5a;
        margin-bottom: 24px;
    }
    .tab-button {
        padding: 12px 20px;
        cursor: pointer;
        background: none;
        border: none;
        color: #a9b3d5;
        font-size: 16px;
        border-bottom: 2px solid transparent;
        transition: all 0.2s ease-in-out;
    }
    .tab-button.active {
        color: #fff;
        border-bottom-color: #4a90e2;
        font-weight: 600;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    .category-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }
    .category-card {
        background: #121936;
        padding: 16px;
        border-radius: 8px;
        border: 1px solid #1e2a52;
        display: flex;
        flex-direction: column;
    }
    .category-card h3 {
        margin: 0 0 12px 0;
        color: #4a90e2;
        font-size: 1.1em;
    }
    .category-card ul {
        margin: 0;
        padding-left: 0;
        list-style-type: none;
        flex-grow: 1;
    }
    .category-card li {
        padding: 8px 0;
        border-bottom: 1px solid #1e2a52;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.95em;
    }
    .category-card li:last-child {
        border-bottom: none;
    }
    .card-actions {
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .form-row {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }
    .form-row label {
        width: 160px;
        flex-shrink: 0;
    }
    .form-row select,
    .form-row input,
    .form-row textarea {
        flex-grow: 1;
    }
</style>

<div class="tabs">
    <button class="tab-button active" onclick="openTab(event, 'categories')">Category Management</button>
    <button class="tab-button" onclick="openTab(event, 'submit-offer')">Submit Offer</button>
</div>

<div id="categories" class="tab-content active">
    <div class="card">
        <div style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h2 style="margin:0;">Categories & Subcategories</h2>
            <a href="admin_categories.php" class="btn">+ Add New Category</a>
        </div>

        <?php if (!empty($categories)): ?>
            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <div class="category-card">
                        <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                        <?php if (!empty($category['subcategories'])): ?>
                            <ul>
                                <?php foreach ($category['subcategories'] as $subcategory): ?>
                                    <li><span><?php echo htmlspecialchars($subcategory['name']); ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="muted" style="flex-grow: 1; display: flex; align-items: center; justify-content: center;">No subcategories</div>
                        <?php endif; ?>
                        <div class="card-actions">
                            <a href="#" class="btn btn-small">Edit</a>
                            <form action="delete_category.php" method="post" onsubmit="return confirm('Are you sure you want to delete this category and all its subcategories? This action cannot be undone.');" style="display: inline;">
                                <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                <button type="submit" class="btn btn-small btn-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="muted">No categories found. You can add one using the button above.</div>
        <?php endif; ?>
    </div>
</div>

<div id="submit-offer" class="tab-content">
    <div class="card">
        <h2 style="margin:0 0 8px 0;">Submit an Offer on Behalf of a Client</h2>
        <p class="muted" style="margin-bottom:24px;">As an administrator, you can submit an offer for any proposal as if you were a registered client.</p>
        <form method="post" action="submit_offer.php" onsubmit="return validateAdminOffer()">
            <!-- Hidden field to identify admin submissions -->
            <input type="hidden" name="is_admin_submission" value="1">
            <div class="form-row">
                <label for="client_id">Client Identity</label>
                <select id="client_id" name="client_id" required onchange="checkExistingOffer()">
                    <option value="">-- Select a Client Persona --</option>
                    <?php 
                    $clients->data_seek(0); // Reset pointer to beginning
                    while ($c = $clients->fetch_assoc()): 
                    ?>
                        <option value="<?php echo (int)$c['id']; ?>">
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="proposal_id">Proposal</label>
                <select id="proposal_id" name="proposal_id" required onchange="checkExistingOffer()">
                    <option value="">-- Select Proposal --</option>
                    <?php 
                    $proposals->data_seek(0); // Reset pointer to beginning
                    while ($p = $proposals->fetch_assoc()): 
                    ?>
                        <option value="<?php echo (int)$p['id']; ?>">
                            <?php echo htmlspecialchars($p['title'] . ' — ' . $p['freelancer_name'] . ' (' . $p['category_name'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div id="offer-status" style="margin-top: 5px; font-size: 14px; color: #ff5566; display: none;">
                    This client has already submitted an offer for this proposal.
                </div>
            </div>
            <div class="form-row">
                <label for="amount">Offer Amount ($)</label>
                <input type="number" id="amount" name="amount" min="1" step="0.01" placeholder="e.g. 500" required />
            </div>
            <div class="form-row" style="align-items:flex-start;">
                <label for="message">Message</label>
                <textarea id="message" name="message" placeholder="Add a note to the freelancer (optional)"></textarea>
            </div>
            <div class="form-row" style="justify-content:flex-end;">
                <button class="btn" type="submit" id="submit-btn">Submit Offer</button>
            </div>
        </form>
        
        <script>
        // Check if an offer already exists for the selected client and proposal
        async function checkExistingOffer() {
            const clientId = document.getElementById('client_id').value;
            const proposalId = document.getElementById('proposal_id').value;
            const statusDiv = document.getElementById('offer-status');
            const submitBtn = document.getElementById('submit-btn');
            
            if (!clientId || !proposalId) {
                statusDiv.style.display = 'none';
                submitBtn.disabled = false;
                return;
            }
            
            try {
                const response = await fetch(`check_offer.php?client_id=${clientId}&proposal_id=${proposalId}`);
                const data = await response.json();
                
                if (data.exists) {
                    statusDiv.style.display = 'block';
                    submitBtn.disabled = true;
                } else {
                    statusDiv.style.display = 'none';
                    submitBtn.disabled = false;
                }
            } catch (error) {
                console.error('Error checking offer status:', error);
                statusDiv.style.display = 'none';
                submitBtn.disabled = false;
            }
        }
        
        // Validate the form before submission
        function validateAdminOffer() {
            const clientId = document.getElementById('client_id').value;
            const proposalId = document.getElementById('proposal_id').value;
            const amount = document.getElementById('amount').value;
            
            if (!clientId || !proposalId || !amount) {
                alert('Please fill in all required fields.');
                return false;
            }
            
            return confirm('Are you sure you want to submit this offer on behalf of the selected client?');
        }
        </script>
    </div>
</div>

<?php
render_footer();
?>

<script>
    function openTab(evt, tabName) {
        let i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tab-button");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";
    }
</script>
