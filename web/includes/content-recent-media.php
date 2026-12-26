<?php
// Recent media uses the shared media cards with the content block's limit.
$mediaLimit = max(1, (int) ($rowcontent['qtyrecords'] ?? 4));
include __DIR__ . '/content-media-home.php';
unset($mediaLimit);
