<?php require '../config/db.php';
if (empty($_SESSION['admin'])) { http_response_code(403); exit; }
header('Content-Type: application/json');
echo json_encode(q("SELECT COALESCE(MAX(id),0) terakhir, COALESCE(SUM(status='dicek'),0) cek FROM orders")->fetch());
