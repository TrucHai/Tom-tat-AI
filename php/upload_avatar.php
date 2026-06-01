<?php
/** @var mysqli $conn */
session_start();
include "connect.php";

header("Content-Type: application/json");

$session_user = $_SESSION['user'] ?? null;
$username = $_SESSION['username'] ?? ($session_user['username'] ?? ($session_user['user'] ?? null));

if (!$username) {
    echo json_encode(["success" => false, "error" => "Phiên đăng nhập hết hạn!"]);
    exit;
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "error" => "Không nhận được file ảnh!"]);
    exit;
}

$file = $_FILES['avatar'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'gif'];

if (!in_array($ext, $allowed)) {
    echo json_encode(["success" => false, "error" => "Chỉ chấp nhận ảnh JPG, PNG, GIF!"]);
    exit;
}

// Đặt tên ảnh mới tránh trùng lặp
$new_filename = "avatar_" . md5($username . time()) . "." . $ext;
$target_dir = "../uploads/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

if (move_uploaded_file($file['tmp_name'], $target_dir . $new_filename)) {
    $db_save_path = "uploads/" . $new_filename;

    // Cập nhật cột avatar vào CSDL
    $sql = "UPDATE users SET avatar = ? WHERE username = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ss", $db_save_path, $username);
        $stmt->execute();
        $stmt->close();

        // Cập nhật lại session hiện tại
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['avatar'] = $db_save_path;
        }

        echo json_encode(["success" => true, "avatar_url" => $db_save_path]);
    } else {
        echo json_encode(["success" => false, "error" => "Lỗi CSDL: " . $conn->error]);
    }
} else {
    echo json_encode(["success" => false, "error" => "Không thể lưu file vào thư mục server!"]);
}
$conn->close();