<?php
/** @var mysqli $conn */
session_start();
include "connect.php";

header("Content-Type: application/json");

$user_id = $_SESSION["user_id"] ?? null;
if (!$user_id) {
    echo json_encode(["success" => false, "error" => "Chưa đăng nhập"]);
    exit;
}

// Lấy dữ liệu JSON gửi lên từ JS
$data = json_decode(file_get_contents("php://input"), true);
$history_id = $data["id"] ?? null;

if (!$history_id) {
    echo json_encode(["success" => false, "error" => "Thiếu ID mục cần xóa"]);
    exit;
}

// Xóa lịch sử nhưng phải check đúng user_id để tránh người dùng hack xóa lịch sử của người khác
$sql = "DELETE FROM history WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $history_id, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "Không tìm thấy mục dữ liệu hợp lệ để xóa"]);
}

$stmt->close();
$conn->close();