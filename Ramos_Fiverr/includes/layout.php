<?php
// includes/layout.php
function render_header(string $title = 'Fiverr Clone Demo'): void {
    echo "<!DOCTYPE html>\n";
    echo "<html lang=\"en\">\n";
    echo "<head>\n";
    echo "  <meta charset=\"UTF-8\">\n";
    echo "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n";
    echo "  <title>" . htmlspecialchars($title) . "</title>\n";
    echo "  <link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
    echo "  <link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
    echo "  <link href=\"https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap\" rel=\"stylesheet\">\n";
    echo "  <style>\n";
    echo "    :root { --bg: #0b1020; --card: #121936; --text: #e6e8f0; --muted:#9aa4bf; --accent:#4f8cff; --danger:#ff5566; --success:#35c48a; }\n";
    echo "    * { box-sizing: border-box; }\n";
    echo "    body { margin: 0; font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: linear-gradient(180deg, #0b1020 0%, #0e1430 100%); color: var(--text); }\n";
    echo "    header { padding: 16px 24px; border-bottom: 1px solid #1e274d; background: rgba(10, 14, 40, 0.6); backdrop-filter: blur(6px); position: sticky; top: 0; z-index: 10; }\n";
    echo "    .container { max-width: 1000px; margin: 24px auto; padding: 0 16px; }\n";
    echo "    .title { font-size: 20px; font-weight: 600; }\n";
    echo "    .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }\n";
    echo "    .card { background: linear-gradient(180deg, #121936 0%, #101634 100%); border: 1px solid #1e274d; border-radius: 14px; padding: 16px; box-shadow: 0 6px 16px rgba(0,0,0,0.25); }\n";
    echo "    .muted { color: var(--muted); font-size: 14px; }\n";
    echo "    .row { display: flex; align-items: center; gap: 12px; }\n";
    echo "    label { font-size: 14px; color: var(--muted); }\n";
    echo "    input[type=number], select, textarea { width: 100%; padding: 10px 12px; background: #0d1330; color: var(--text); border: 1px solid #232c5a; border-radius: 10px; outline: none; }\n";
    echo "    textarea { min-height: 80px; resize: vertical; }\n";
    echo "    .btn { display: inline-flex; align-items: center; gap: 8px; background: var(--accent); color: white; border: none; padding: 10px 14px; border-radius: 10px; cursor: pointer; font-weight: 600; }\n";
    echo "    .btn:disabled { opacity: .6; cursor: not-allowed; }\n";
    echo "    .alert { padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; border: 1px solid transparent; }\n";
    echo "    .alert.error { background: rgba(255, 85, 102, .1); border-color: rgba(255, 85, 102, .3); color: #ffb3bb; }\n";
    echo "    .alert.success { background: rgba(53, 196, 138, .1); border-color: rgba(53, 196, 138, .3); color: #b7f3dc; }\n";
    echo "    footer { padding: 24px; color: var(--muted); text-align: center; }\n";
    echo "    .pill { display:inline-block; padding:4px 8px; background:#0d1330; border:1px solid #232c5a; border-radius:999px; font-size:12px; color:var(--muted);}\n";
    echo "    .dropdown { position: relative; display: inline-block; }\n";
    echo "    .dropdown-btn { background: none; font-weight: normal; padding: 8px 12px; }\n";
    echo "    .dropdown-content { display: none; position: absolute; background: #1a2245; border: 1px solid #232c5a; box-shadow: 0 4px 12px rgba(0,0,0,0.2); border-radius: 8px; min-width: 200px; z-index: 99; margin-top: 4px; overflow: hidden; }\n";
    echo "    .dropdown-content .category-header { padding: 10px 16px; font-size: 1em; font-weight: 600; color: #fff; background-color: #161d3c; border-bottom: 1px solid #232c5a; }\n";
    echo "    .dropdown-content a { color: #c0c8e7; padding: 10px 24px; text-decoration: none; display: block; font-size: 14px; border-bottom: 1px solid #232c5a; }\n";
    echo "    .dropdown-content a:last-child { border-bottom: none; }\n";
    echo "    .dropdown-content a:hover { background: #2d365a; color: #fff; }\n";
    echo "    .dropdown:hover .dropdown-content { display: block; }\n";
    echo "  </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "<header><div class=\"title\">Fiverr Clone — Offer Submission</div></header>\n";
    if (function_exists('is_logged_in') && is_logged_in()) {
        $user = get_logged_in_user();
        $mysqli = get_db();
        // Fetch categories and subcategories
        $catres = $mysqli->query('SELECT id, name FROM categories ORDER BY name');
        $categories = [];
        if ($catres) {
            while ($cat = $catres->fetch_assoc()) {
                $categories[$cat['id']] = ['name' => $cat['name'], 'subcategories' => []];
            }
            $subres = $mysqli->query('SELECT id, category_id, name FROM subcategories ORDER BY name');
            if ($subres) {
                while ($sub = $subres->fetch_assoc()) {
                    if (isset($categories[$sub['category_id']])) {
                        $categories[$sub['category_id']]['subcategories'][] = $sub['name'];
                    }
                }
            }
        }
        echo "<nav style='padding: 0 24px; background:#181e3a; border-bottom:1px solid #232c5a; display:flex; align-items:center; gap:16px; height: 60px;'>";
        echo "<a href='index.php' class='title' style='font-size:18px; text-decoration: none; color: var(--text);'>Fiverr Clone</a>";

        // Categories dropdown menu
        echo "<div style='margin-left: 24px; border-left: 1px solid #232c5a; padding-left: 24px; height: 100%; display: flex; align-items: center;'>";
        echo "<div class='dropdown'>";
        echo "<button class='btn dropdown-btn'>Categories <span style='font-size: 10px; margin-left: 4px;'>&#x25BC;</span></button>";
        echo "<div class='dropdown-content'>";
        foreach ($categories as $cat) {
            echo "<div class='category-header'>".htmlspecialchars($cat['name'])."</div>";
            if (count($cat['subcategories'])) {
                foreach ($cat['subcategories'] as $sub) {
                    echo "<a href='#'>".htmlspecialchars($sub)."</a>";
                }
            } else {
                echo "<span style='padding: 10px 24px; display: block; color: #888; font-style: italic; font-size: 14px;'>No subcategories</span>";
            }
        }
        echo "</div></div>";
        echo "</div>";

        echo "<div style='margin-left:auto;display:flex;align-items:center;gap:16px;'>";
        // Role-specific links
        if ($user['role'] === 'fiverr_administrator') {
            echo "<a href='admin_dashboard.php' class='btn' style='background:none;font-weight:normal;'>Admin Dashboard</a>";
        } elseif ($user['role'] === 'freelancer') {
            echo "<a href='create_proposal.php' class='btn' style='background:none;font-weight:normal;'>Create Proposal</a>";
        }

        if (!empty($user) && isset($user['username'], $user['role'])) {
            echo "<span class='muted'>".htmlspecialchars($user['username'])." <span class='pill'>".htmlspecialchars($user['role'])."</span></span> ";
        } else {
            echo "<span class='muted'>(Not logged in)</span> ";
        }
        echo "<a href='logout.php' class='btn' style='background:var(--danger);'>Logout</a>";
        echo "</div>";
        echo "</nav>";
    }
    echo "<div class=\"container\">\n";
}

function render_footer(): void {
    echo "</div>\n";
    echo "<footer>Demo environment for validating one-offer-per-client-per-proposal rule</footer>\n";
    echo "</body></html>\n";
}
