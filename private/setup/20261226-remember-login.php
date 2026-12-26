<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../db.php';
require __DIR__ . '/../CmsRememberLogin.php';
CmsRememberLogin::install();
echo "Seven-day CMS login table ready.\n";
