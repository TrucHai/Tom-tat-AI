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
      <div class="user-profile-brand">
        <span class="user-welcome">Xin chào, <b><?php echo htmlspecialchars($user['username']); ?></b></span>
        <div class="avatar-wrapper">
          <img src="<?php echo htmlspecialchars($user['avatar'] ?? 'uploads/default-avatar.png'); ?>" 
               alt="Avatar" 
               class="avatar-icon">
        </div>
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
        <button class="settings-btn">⚙️ <span>Cài đặt</span></button>

        <div class="dropdown-menu">
          <a href="page/profile.php">👤 Trang cá nhân</a>
          <!-- NÚT ĐỔI CHỦ ĐỀ -->
        <button id="themeToggleBtn" class="theme-toggle-btn">
          🌙 Chế độ tối
        </button>

          <a href="page/history-view.php">📜 Lịch sử</a>
          <a href="php/logout.php">🚪 Đăng xuất</a>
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
    <!-- Đã đăng nhập: Server PHP sinh ra hai nút tính năng cao cấp -->
    <?php if ($user): ?>
      <button class="login-only" id="btnSummarizeShort" onclick="summarize('short')">
        ✨ Tóm tắt ngắn
      </button>

      <button class="login-only" id="btnSummarizeDetail" onclick="summarize('detail')">
        📚 Tóm tắt chi tiết
      </button>
    <?php endif; ?>

    <!-- Nút tóm tắt mặc định dành cho tất cả mọi người -->
    <button id="btnSummarize" onclick="summarize()">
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
      <!-- PHẦN HỎI ĐÁP -->
  <section class="qa-section" id="qaSection">
    <div class="box">
      <h4>💬 Hỏi - Đáp về tài liệu</h4>
      <div id="qaHistory" class="content">
        <!-- Chat hiển thị ở đây -->
      </div>
      
      <!-- Thêm class input-area để CSS hoạt động -->
      <div class="input-area">
        <input type="text" id="questionInput" placeholder="Nhập câu hỏi của bạn...">
        <button onclick="askQuestion()">Gửi</button>
      </div>
    </div>
  </section>
</main>

<script src="./js/script.js"></script>
<script src="https://unpkg.com/vconsole@latest/dist/vconsole.min.js"></script>

<script>
// Kiểm tra nếu thư viện đã sẵn sàng thì mới chạy
  if (typeof VConsole !== 'undefined') {
      var vConsole = new VConsole();
  }
// Sử dụng hàm duy nhất để xử lý khôi phục
async function restoreChatSession() {
    const resumeFile = localStorage.getItem("resumeFile");
    if (!resumeFile) return;

    localStorage.removeItem("resumeFile");
    console.log("Khôi phục session cho:", resumeFile);

    const original = document.getElementById('original');
    const qaHistory = document.getElementById("qaHistory");
    const qaSection = document.getElementById("qaSection");

    try {
        const response = await fetch(`./php/get_chat_history.php?file=${encodeURIComponent(resumeFile)}`);
        const data = await response.json();

        if (data.history && data.history.length > 0) {
            qaHistory.innerHTML = ""; // Xóa placeholder

            data.history.forEach(msg => {
                const isAI = msg.type === 'QA';
                qaHistory.innerHTML += `
                    <div class="chat-message ${isAI ? 'ai-message' : 'user-message'}">
                        <b>${isAI ? 'AI' : 'Bạn'}:</b> ${isAI ? msg.output_text : msg.input_text}
                    </div>
                `;
            });

            if (qaSection) {
                qaSection.style.display = "block";
                qaSection.classList.add("active");
            }
            if (original) original.innerHTML = `📄 Đang làm việc với file: <b>${resumeFile}</b>`;

            // Khôi phục ngữ cảnh (nếu có cache)
            const cachedText = localStorage.getItem("cachedText");
            if (cachedText) {
                if (typeof window.currentText !== 'undefined') {
                    window.currentText = cachedText;
                }
            }
        }
    } catch (err) {
        console.error("Lỗi:", err);
    }
}

// Chạy hàm này khi trang đã tải xong
window.addEventListener("load", restoreChatSession);
</script>
</body>
</html>