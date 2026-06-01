<?php
/** @var mysqli $conn */
include "connect.php";
header('Content-Type: application/json; charset=utf-8');

$username = trim($_POST["username"] ?? "");
$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $email === "" || $password === "") {
    echo json_encode(["status"=>"error","message"=>"Thiếu dữ liệu"]);
    exit;
}

// kiểm tra tồn tại
$stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
$stmt->bind_param("ss", $username, $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["status"=>"error","message"=>"Username or email already exists"]);
    exit;
}

// hash mật khẩu
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// avatar mặc định
$defaultAvatar = "./img/default-avatar.png";

// insert thêm cột avatar
$stmt = $conn->prepare("INSERT INTO users (username,email,password_hash,avatar,created_at) VALUES (?,?,?,?,NOW())");
$stmt->bind_param("ssss", $username, $email, $passwordHash, $defaultAvatar);

if ($stmt->execute()) {
    echo json_encode(["status"=>"success","message"=>"Đăng ký thành công"]);
} else {
    echo json_encode(["status"=>"error","message"=>"Lỗi khi thêm dữ liệu"]);
}

$stmt->close();
$conn->close();
