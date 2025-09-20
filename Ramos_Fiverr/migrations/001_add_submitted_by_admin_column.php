<?php
/**
 * Migration to add submitted_by_admin column to offers table
 */

require_once __DIR__ . '/../includes/db.php';

$mysqli = get_db();

// Check if the column already exists
$checkColumn = $mysqli->query("SHOW COLUMNS FROM offers LIKE 'submitted_by_admin'");

if ($checkColumn->num_rows === 0) {
    // Add the new column with a foreign key constraint
    $alterTable = "ALTER TABLE offers 
                  ADD COLUMN submitted_by_admin INT UNSIGNED DEFAULT NULL AFTER message,
                  ADD CONSTRAINT fk_offers_admin 
                  FOREIGN KEY (submitted_by_admin) 
                  REFERENCES users(id) 
                  ON DELETE SET NULL 
                  ON UPDATE CASCADE";
    
    if ($mysqli->query($alterTable)) {
        echo "Successfully added submitted_by_admin column to offers table.\n";
    } else {
        echo "Error adding submitted_by_admin column: " . $mysqli->error . "\n";
        // Try without foreign key constraint if it fails
        $alterSimple = "ALTER TABLE offers 
                      ADD COLUMN submitted_by_admin INT UNSIGNED DEFAULT NULL AFTER message";
        
        if ($mysqli->query($alterSimple)) {
            echo "Successfully added submitted_by_admin column without foreign key constraint.\n";
        } else {
            echo "Error adding submitted_by_admin column: " . $mysqli->error . "\n";
        }
    }
} else {
    echo "submitted_by_admin column already exists in offers table.\n";
}

echo "Migration completed.\n";
