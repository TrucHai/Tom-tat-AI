<?php
/** @var mysqli $conn */
session_start();
include "connect.php";

// Lấy dữ liệu JSON từ request
$data = json_decode(file_get_contents("php://input"), true);

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(["error" => "not logged in"]);
    exit;
}

// Lấy các giá trị mới, bổ sung giá trị mặc định cho type và file_name
$input_text  = $data['input_text'] ?? '';
$output_text = $data['output_text'] ?? '';
$file_name   = $data['file_name'] ?? 'Chưa xác định'; 
$type        = $data['type'] ?? 'SUMMARIZE'; // Mặc định là tóm tắt

// Cập nhật câu lệnh INSERT để thêm file_name và type
$stmt = $conn->prepare("
    INSERT INTO history (user_id, input_text, output_text, file_name, type)
    VALUES (?, ?, ?, ?, ?)
");

// Bind thêm 2 tham số string ("ss")
$stmt->bind_param("issss", $user_id, $input_text, $output_text, $file_name, $type);

if ($stmt->execute()) {
    echo json_encode(["status" => "ok", "id" => $stmt->insert_id]);
} else {
    echo json_encode(["error" => "Lỗi lưu dữ liệu: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>