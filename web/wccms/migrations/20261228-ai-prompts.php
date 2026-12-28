<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../../private/db.php';
if (!in_array('--apply', $argv, true)) {
    echo "Create the AI Prompts library (id, title, plain text). Run with --apply.\n";
    exit;
}
DB::connection()->exec("CREATE TABLE IF NOT EXISTS cms_ai_prompts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    text MEDIUMTEXT NOT NULL,
    PRIMARY KEY (id), KEY title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "AI Prompts table ready.\n";
