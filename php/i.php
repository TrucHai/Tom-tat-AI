<?php
session_start();
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Document Summarizer</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script src="https://unpkg.com/mammoth/mammoth.browser.min.js"></script>

  <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header class="header">
  <div class="left">
    <div class="logo">AI Summarizer</div>
  </div>
  
  <div class="center">
    <?php if ($user): ?>
      <div id="userAvatar" style="display: flex; align-items: center; gap: 10px;">
        <span id="userInfo">
          Xin chào, <?php echo htmlspecialchars($user['username']); ?>
        </span>
        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
             alt="Avatar"
             class="avatar-icon"
             style="width:32px; height:32px; border-radius:50%;">
      </div>
    <?php endif; ?>
  </div>
  
  <div class="right" style="display: flex; align-items: center; gap: 15px;">

    <?php if (!$user): ?>
      <!-- CHƯA LOGIN -->
      <div id="loginBtn" class="auth" onclick="goLogin()">Login</div>
    <?php else: ?>
      <!-- ĐÃ LOGIN -->
      <div class="settings-dropdown">
        <div class="settings-btn">⚙️ Cài đặt</div>
        
        <div class="dropdown-menu" id="dropdownMenu">
          <a href="profile.php">👤 Trang cá nhân</a>
          <a href="#" onclick="logout()">🚪 Đăng xuất</a>
        </div>
      </div>
    <?php endif; ?>

  </div>
</header>



<main class="container">

  <!-- UPLOAD SECTION -->
  <section class="upload-box">
    <h2>Upload tài liệu</h2>
    <p>Hỗ trợ PDF, DOCX, TXT</p>

    <button onclick="document.getElementById('fileInput').click()">
      Chọn file để tóm tắt
    </button>

    <input type="file" id="fileInput" accept=".pdf,.doc,.docx,.txt" hidden />
  </section>

  <div class="or-text">— hoặc —</div>

  <!-- INPUT TEXT -->
  <section>
    <textarea id="inputText" placeholder="Dán nội dung văn bản vào đây..."></textarea>
  </section>

  <!-- ACTION -->
  <div class="action">
    <button id="btnSummarize"
        onclick="summarize()">
  ✨ Tóm tắt bằng AI
</button>
  </div>

  <!-- RESULT -->
  <section class="result">

    <div class="box">
      <h4>📄 Nội dung gốc</h4>
      <div id="original" class="content">
        <p class="placeholder">Chưa có dữ liệu</p>
      </div>
    </div>

    <div class="box">
      <h4>🤖 Tóm tắt AI</h4>
      <div id="summary" class="content">
        <p class="placeholder">Chờ AI xử lý...</p>
      </div>
    </div>

  </section>

</main>

<script src="./js/script.js"></script>

</body>
</html>

<?php
/** @var mysqli $conn */

session_start();
include "../php/connect.php";


$user_id = $_SESSION["user_id"] ?? null;

if (!$user_id) {
  die("Bạn chưa đăng nhập");
}


$sql = "SELECT * FROM history WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$history = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Lịch sử tóm tắt</title>
  <link rel="stylesheet" href="../css/history.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <h1>📜 Lịch sử tóm tắt</h1>
    <a class="btn" href="../index.php">⬅ Quay lại</a>
  </div>

  <?php if (empty($history)): ?>
    <div class="empty">Chưa có lịch sử 😢</div>
  <?php else: ?>
    <?php foreach ($history as $row): ?>
      <div class="card">
        <div class="label">🟣 Input:</div>
        <div class="text"><?= htmlspecialchars($row['input_text']) ?></div>

        <div class="label">🟢 Output:</div>
        <div class="text"><?= htmlspecialchars($row['output_text']) ?></div>

        <div class="time">🕒 <?= $row['created_at'] ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</body>
</html>
