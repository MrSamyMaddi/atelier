<?php
// tools/add_created_at.php
// Usage (CLI): php tools/add_created_at.php

require_once __DIR__ . '/../includes/db.php';

$tables = ['clients','vehicles','employees','expenses','interventions'];
$candidates = ['created_at','created','date','start_date','expense_date','created_on'];

function columnExists(PDO $pdo, $table, $col) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([DB_NAME, $table, $col]);
    return $stmt->fetchColumn() > 0;
}

foreach ($tables as $t) {
    echo "Checking table: $t\n";
    if (columnExists($pdo, $t, 'created_at')) {
        echo " - created_at already exists\n";
        continue;
    }

    // add nullable first
    try {
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN created_at DATETIME NULL");
        echo " - added created_at (nullable)\n";
    } catch (Exception $e) {
        echo " - failed to add column: " . $e->getMessage() . "\n";
        continue;
    }

    // try to populate from best candidate
    $found = null;
    foreach ($candidates as $c) {
        if (columnExists($pdo, $t, $c)) { $found = $c; break; }
    }
    try {
        if ($found) {
            echo " - populating created_at from $found\n";
            $pdo->exec("UPDATE `$t` SET created_at = COALESCE(`$found`, NOW()) WHERE created_at IS NULL");
        } else {
            echo " - no candidate date column found, setting NOW() for existing rows\n";
            $pdo->exec("UPDATE `$t` SET created_at = NOW() WHERE created_at IS NULL");
        }
    } catch (Exception $e) {
        echo " - failed to populate values: " . $e->getMessage() . "\n";
    }

    // make column NOT NULL with default CURRENT_TIMESTAMP
    try {
        $pdo->exec("ALTER TABLE `$t` MODIFY created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        echo " - set NOT NULL DEFAULT CURRENT_TIMESTAMP\n";
    } catch (Exception $e) {
        echo " - failed to set not null/default: " . $e->getMessage() . "\n";
    }
}

echo "Done.\n";
