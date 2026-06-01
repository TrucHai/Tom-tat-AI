<?php
/** @var mysqli $conn */
session_start();
include "../php/connect.php"; // Nhúng kết nối DB để lấy dữ liệu mới nhất

$session_user = $_SESSION['user'] ?? null;
$username = $_SESSION['username'] ?? ($session_user['username'] ?? ($session_user['user'] ?? null));

// Bảo mật: Nếu chưa đăng nhập thì đá về login cùng thư mục page/
if (!$username) {
    header("Location: login.html");
    exit;
}

// 🚀 LẤY DỮ LIỆU EMAIL VÀ AVATAR MỚI NHẤT TỪ CSDL
$email = "Chưa cập nhật email";
$avatar = "uploads/default-avatar.png";

$sql = "SELECT email, avatar FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user_db = $result->fetch_assoc()) {
        if (!empty($user_db['email'])) $email = $user_db['email'];
        if (!empty($user_db['avatar'])) $avatar = $user_db['avatar'];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trang cá nhân - AI Summarizer</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/profile.css">
</head>
<body>

<div class="container">
  <div class="topbar">
    <h1>👤 Thông tin cá nhân</h1>
    <a class="btn-back" href="../index.php">⬅ Quay lại</a>
  </div>

  <div class="profile-card">
  
  <div class="avatar-container" onclick="triggerAvatarUpload()">
    <img src="../<?php echo htmlspecialchars($avatar); ?>" alt="Avatar" class="profile-avatar" id="avatarPreview">
    <div class="avatar-overlay">
      <span>📷<br>Thay ảnh</span>
    </div>
  </div>
  
  <input type="file" id="avatarInput" accept="image/*" style="display: none;">
  
  <h2 class="profile-name"><?php echo htmlspecialchars($username); ?></h2>
  <p class="profile-email"><?php echo htmlspecialchars($email); ?></p>
  <div id="avatarMsg" style="font-size: 13px; margin-top: 8px; display: none;"></div>
</div>

  <div class="profile-card">
    <div class="section-title">🔑 Đổi mật khẩu</div>
    
    <form id="changePasswordForm">
  <div class="form-group">
    <label for="oldPassword">Mật khẩu hiện tại</label>
    <div class="password-input-group">
      <input type="password" id="oldPassword" required placeholder="Nhập mật khẩu đang dùng">
      <span class="toggle-password" onclick="togglePasswordVisibility('oldPassword')">👁️</span>
    </div>
  </div>

  <div class="form-group">
    <label for="newPassword">Mật khẩu mới</label>
    <div class="password-input-group">
      <input type="password" id="newPassword" required placeholder="Tối thiểu 6 ký tự">
      <span class="toggle-password" onclick="togglePasswordVisibility('newPassword')">👁️</span>
    </div>
  </div>

  <div class="form-group">
    <label for="confirmPassword">Xác nhận mật khẩu mới</label>
    <div class="password-input-group">
      <input type="password" id="confirmPassword" required placeholder="Nhập lại mật khẩu mới">
      <span class="toggle-password" onclick="togglePasswordVisibility('confirmPassword')">👁️</span>
    </div>
  </div>

  <button type="submit" class="btn-submit">Cập nhật mật khẩu</button>
</form>

    <div id="msgBox" class="message"></div>
  </div>
</div>

<script>

document.addEventListener("DOMContentLoaded", () => {

    const savedTheme = localStorage.getItem("theme");

    if (savedTheme === "dark") {

        document.body.classList.add("dark-mode");

    }

});

</script>
<script src="../js/profile.js"></script>

</body>
</html>