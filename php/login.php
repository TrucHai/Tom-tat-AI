<?php
/** @var mysqli $conn */
session_start();
include "connect.php";
header('Content-Type: application/json; charset=utf-8');

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    echo json_encode(["status"=>"error","message"=>"Thiếu dữ liệu"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, username, avatar, password_hash FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row["password_hash"])) {
        $_SESSION["user"] = [
  "id" => $row["id"],
  "username" => $username,
  "avatar" => $row["avatar"]
];

// thêm dòng này để hỗ trợ history (KHÔNG ảnh hưởng cái khác)
$_SESSION["user_id"] = $row["id"];
        echo json_encode(["status"=>"success","message"=>"Đăng nhập thành công"]);
    } else {
        echo json_encode(["status"=>"error","message"=>"Sai mật khẩu"]);
    }
} else {
    echo json_encode(["status"=>"error","message"=>"Không tìm thấy tài khoản"]);
}

$stmt->close();
$conn->close();
