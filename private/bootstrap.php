<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Deliberately assign in the caller's scope, including standalone endpoints.
$conn = DB::connection();
