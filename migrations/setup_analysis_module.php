<?php
// migrations/setup_analysis_module.php
// Idempotent setup for Information Analysis privilege, per-user privilege overrides, and performance indexes.
require_once __DIR__ . '/../core/config.php';

function indexExists(PDO $pdo, string $table, string $indexName): bool {
    $stmt = $pdo->prepare("SHOW INDEX FROM `$table` WHERE Key_name = ?");
    $stmt->execute([$indexName]);
    return (bool)$stmt->fetch();
}

function addIndexIfMissing(PDO $pdo, string $table, string $indexName, string $columns): void {
    if (!indexExists($pdo, $table, $indexName)) {
        $pdo->exec("ALTER TABLE `$table` ADD INDEX `$indexName` ($columns)");
        echo "Added index $indexName on $table ($columns)\n";
    } else {
        echo "Index $indexName already exists on $table\n";
    }
}

try {
    // 1. Register privilege
    $stmt = $pdo->prepare("
        INSERT INTO privileges (privilege_key, privilege_name, category, description)
        VALUES ('tile_information_analysis', 'Tile: Information Analysis', 'Dashboard', 'View Information Analysis page with Level 1-5 drill-down and top 10 institutes.')
        ON DUPLICATE KEY UPDATE
            privilege_name = VALUES(privilege_name),
            category = VALUES(category),
            description = VALUES(description)
    ");
    $stmt->execute();
    echo "Registered privilege: tile_information_analysis\n";

    // 2. Grant to admin role by default
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO role_privileges (role_key, privilege_key)
        VALUES ('admin', 'tile_information_analysis')
    ");
    $stmt->execute();
    echo "Ensured admin role has tile_information_analysis\n";

    // 3. Create per-user privilege override table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_privileges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            privilege_key VARCHAR(50) NOT NULL,
            is_allowed TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_user_priv (user_id, privilege_key),
            KEY idx_user_priv_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "Ensured user_privileges table exists\n";

    // 4. Performance indexes for fast large-database analytics
    addIndexIfMissing($pdo, 'provincial_offices', 'idx_office_level_parent', 'office_level, parent_office_id');
    addIndexIfMissing($pdo, 'sections', 'idx_sections_office_id', 'office_id');
    addIndexIfMissing($pdo, 'officers', 'idx_officers_office_id', 'office_id');
    addIndexIfMissing($pdo, 'visits', 'idx_visits_section_dt_status', 'section_id, visit_datetime, status');
    addIndexIfMissing($pdo, 'visits', 'idx_visits_datetime_status', 'visit_datetime, status');

    echo "Done.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
