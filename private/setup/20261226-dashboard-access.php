<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../db.php';
DB::connection()->exec("CREATE TABLE IF NOT EXISTS cms_dashboard_access (
    role_name VARCHAR(32) NOT NULL,
    feature VARCHAR(32) NOT NULL,
    allowed TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (role_name, feature)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "Dashboard access table ready.\n";
