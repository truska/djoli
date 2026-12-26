<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../db.php';
DB::query("CREATE TABLE IF NOT EXISTS cms_site_settings (name varchar(64) PRIMARY KEY, value text NOT NULL, modified timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("INSERT IGNORE INTO cms_site_settings(name,value) VALUES ('header',?)", [json_encode(['tagline'=>'Communication is life','image'=>'','alt'=>''])]);
echo "Header settings ready.\n";
