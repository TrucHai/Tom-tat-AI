<?php
/** @var mysqli $conn */
session_start();
include "connect.php";
$file_name = $_GET['file'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id || !$file_name) {
    echo json_encode(["history" => []]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM history WHERE user_id = ? AND file_name = ? ORDER BY created_at ASC");
$stmt->bind_param("is", $user_id, $file_name);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode(["history" => $data]);
?>