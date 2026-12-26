<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../db.php';
require __DIR__ . '/../CmsLoginLink.php';
CmsLoginLink::install();
echo "Email sign-in table ready.\n";
