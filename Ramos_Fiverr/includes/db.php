<?php
// includes/db.php
// Database connection and bootstrapper: ensures DB and tables exist and seeds demo data

function get_db(): mysqli {
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $dbName = 'fiverr_clone';

    // First, connect to MySQL server (no DB) to ensure database exists
    $conn = @new mysqli($host, $user, $pass);
    if ($conn->connect_errno) {
        http_response_code(500);
        die('Database connection failed: ' . $conn->connect_error);
    }

    // Create database if it doesn't exist
    if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        http_response_code(500);
        die('Failed to ensure database: ' . $conn->error);
    }
    $conn->close();

    // Now connect to the specific database
    $mysqli = @new mysqli($host, $user, $pass, $dbName);
    if ($mysqli->connect_errno) {
        http_response_code(500);
        die('Database select failed: ' . $mysqli->connect_error);
    }

    // Ensure required tables exist
    $schemaSql = [
        // Clients
        "CREATE TABLE IF NOT EXISTS clients (\n" .
        "  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n" .
        "  name VARCHAR(100) NOT NULL\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        // Categories
        "CREATE TABLE IF NOT EXISTS categories (\n" .
        "  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n" .
        "  name VARCHAR(100) NOT NULL\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        // Subcategories
        "CREATE TABLE IF NOT EXISTS subcategories (\n" .
        "  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n" .
        "  name VARCHAR(100) NOT NULL,\n" .
        "  category_id INT UNSIGNED NOT NULL,\n" .
        "  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE ON UPDATE CASCADE\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        // Proposals from freelancers
        "CREATE TABLE IF NOT EXISTS proposals (\n" .
        "  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n" .
        "  title VARCHAR(255) NOT NULL,\n" .
        "  description TEXT,\n" .
        "  freelancer_name VARCHAR(100) NOT NULL,\n" .
        "  category_id INT UNSIGNED NOT NULL,\n" .
        "  subcategory_id INT UNSIGNED NOT NULL,\n" .
        "  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,\n" .
        "  FOREIGN KEY (subcategory_id) REFERENCES subcategories(id) ON DELETE RESTRICT ON UPDATE CASCADE\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        // Offers submitted by clients to proposals
        "CREATE TABLE IF NOT EXISTS offers (\n" .
        "  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n" .
        "  proposal_id INT UNSIGNED NOT NULL,\n" .
        "  client_id INT UNSIGNED NOT NULL,\n" .
        "  amount DECIMAL(10,2) UNSIGNED NOT NULL,\n" .
        "  message TEXT,\n" .
        "  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
        "  UNIQUE KEY uniq_offer (proposal_id, client_id),\n" .
        "  INDEX idx_offer_proposal (proposal_id),\n" .
        "  INDEX idx_offer_client (client_id),\n" .
        "  CONSTRAINT fk_offers_proposal FOREIGN KEY (proposal_id) REFERENCES proposals(id) ON DELETE CASCADE ON UPDATE CASCADE,\n" .
        "  CONSTRAINT fk_offers_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE ON UPDATE CASCADE\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    ];

    foreach ($schemaSql as $sql) {
        if (!$mysqli->query($sql)) {
            http_response_code(500);
            die('Failed to ensure schema: ' . $mysqli->error);
        }
    }

    // Seed demo data if empty
    $res = $mysqli->query('SELECT COUNT(*) AS cnt FROM clients');
    $row = $res ? $res->fetch_assoc() : ['cnt' => 0];
    if ((int)$row['cnt'] === 0) {
        $mysqli->query("INSERT INTO clients (name) VALUES ('Acme Corp'), ('Globex LLC')");
    }

    $res = $mysqli->query('SELECT COUNT(*) AS cnt FROM proposals');
    $row = $res ? $res->fetch_assoc() : ['cnt' => 0];
    if ((int)$row['cnt'] === 0) {
        $mysqli->query("INSERT INTO proposals (title, description, freelancer_name) VALUES\n            ('Build a Marketing Website', 'I will build a modern responsive marketing website.', 'Jane Freelancer'),\n            ('Mobile App UI/UX Design', 'I will design a sleek UI/UX for your mobile app.', 'John Designer')");
    }

    return $mysqli;
}
