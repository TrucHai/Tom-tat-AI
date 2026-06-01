<?php
/** @var mysqli $conn */
session_start();
include "connect.php"; // Đảm bảo đúng đường dẫn đến file kết nối database của bạn

header("Content-Type: application/json");

// 1. Lấy thông tin tài khoản đăng nhập từ Session
$session_user = $_SESSION['user'] ?? null;
$username = $_SESSION['username'] ?? ($session_user['username'] ?? ($session_user['user'] ?? null));

if (!$username) {
    echo json_encode(["success" => false, "error" => "Phiên đăng nhập hết hạn hoặc bạn chưa đăng nhập!"]);
    exit;
}

// 2. Đọc dữ liệu JSON gửi từ file js/profile.js
$data = json_decode(file_get_contents("php://input"), true);
$old_password = $data["old_password"] ?? "";
$new_password = $data["new_password"] ?? "";

if (empty($old_password) || empty($new_password)) {
    echo json_encode(["success" => false, "error" => "Vui lòng nhập đầy đủ thông tin"]);
    exit;
}

if (strlen($new_password) < 6) {
    echo json_encode(["success" => false, "error" => "Mật khẩu mới phải từ 6 ký tự trở lên"]);
    exit;
}

// Kiểm tra biến kết nối cơ sở dữ liệu
if (!isset($conn) || !$conn) {
    echo json_encode(["success" => false, "error" => "Kết nối cơ sở dữ liệu thất bại! Vui lòng kiểm tra file connect.php"]);
    exit;
}

// =========================================================================
// 🛠️ ĐOẠN CẤU HÌNH TÊN CỘT ĐỂ TRÁNH LỖI (HÃY THAY ĐỔI TẠI ĐÂY NẾU KHÁC DATABASE)
// =========================================================================
$table_name = "users";       // Tên bảng chứa thành viên của bạn
$col_username = "username";  // Tên cột lưu tài khoản (Ví dụ: username, user_name, taikhoan...)
$col_password = "password_hash";  // Tên cột lưu mật khẩu (Ví dụ: password, matkhau, pass...)

// =========================================================================
// TRUY VẤN KIỂM TRA MẬT KHẨU CŨ (Đã bẫy lỗi chặn đứng tình trạng sập hệ thống)
// =========================================================================
$sql = "SELECT `$col_password` FROM `$table_name` WHERE `$col_username` = ?";
$stmt = $conn->prepare($sql);

// 🔥 BẪY LỖI CHẶN ĐỨNG: Nếu tên bảng hoặc tên cột sai, PHP sẽ dừng ở đây và xuất thông báo đẹp đẽ
if (!$stmt) {
    echo json_encode([
        "success" => false, 
        "error" => "Lỗi cấu trúc Database! Câu lệnh SQL không chạy được. Chi tiết từ MySQL: " . $conn->error . ". Vui lòng kiểm tra lại tên bảng hoặc tên cột trong file PHP."
    ]);
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user_db = $result->fetch_assoc();
$stmt->close();

if (!$user_db) {
    echo json_encode(["success" => false, "error" => "Không tìm thấy tài khoản '$username' trong bảng '$table_name'."]);
    exit;
}

// 3. Đối chiếu mật khẩu cũ (Hỗ trợ cả chuỗi băm BCrypt, chuỗi MD5 hoặc mật khẩu viết thô không băm)
$db_password_hash = $user_db[$col_password];
if (!password_verify($old_password, $db_password_hash) && $old_password !== $db_password_hash && md5($old_password) !== $db_password_hash) {
    echo json_encode(["success" => false, "error" => "Mật khẩu hiện tại không chính xác"]);
    exit;
}

// 4. Băm mật khẩu mới bằng BCRYPT (Chuẩn bảo mật cao nhất của PHP)
$hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

$update_stmt = $conn->prepare("UPDATE `$table_name` SET `$col_password` = ? WHERE `$col_username` = ?");
if (!$update_stmt) {
    echo json_encode(["success" => false, "error" => "Lỗi cú pháp SQL khi cập nhật mật khẩu mới: " . $conn->error]);
    exit;
}

$update_stmt->bind_param("ss", $hashed_password, $username);

if ($update_stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "Lỗi thực thi dữ liệu: Không thể cập nhật vào Database."]);
}

$update_stmt->close();
$conn->close();