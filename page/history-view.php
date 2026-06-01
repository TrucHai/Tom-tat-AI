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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lịch sử tóm tắt</title>
  <link rel="stylesheet" href="../css/history.css">
<link rel="stylesheet" href="../css/history.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <h1>📜 Lịch sử tóm tắt</h1>
    <a class="btn-back" href="../index.php">⬅ Quay lại</a>
  </div>

  <?php if (empty($history)): ?>
    <div class="empty" style="text-align: center; color: #9ca3af; padding: 40px 0;">Chưa có lịch sử 😢</div>
  <?php else: ?>
    <?php foreach ($history as $row): 
    // Xác định loại để hiển thị nhãn và màu sắc khác nhau
    $isQA = ($row['type'] === 'QA');
    $label = $isQA ? '💬 Hỏi đáp (QA)' : '📝 Tóm tắt';
    $labelColor = $isQA ? '#2563eb' : '#6b21a8'; // Xanh cho QA, Tím cho Tóm tắt
?>
  <div class="card" id="card-<?= $row['id'] ?>">
    
    <div style="font-size: 0.85em; color: <?= $labelColor ?>; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
        <?= $label ?> <?= !empty($row['file_name']) ? " | 📁 " . htmlspecialchars($row['file_name']) : "" ?>
    </div>

    <div class="label" style="font-weight: bold; color: #4b5563; margin-bottom: 5px;">
        <?= $isQA ? '❓ Câu hỏi:' : '🟣 Input:' ?>
    </div>
    <div class="text-container" id="input-<?= $row['id'] ?>"><?= htmlspecialchars($row['input_text']) ?></div>
    
    <div style="margin: 15px 0; border-top: 1px dashed #ccc;"></div>

    <div class="label" style="font-weight: bold; color: #166534; margin-bottom: 5px;">
        🟢 <?= $isQA ? 'AI trả lời:' : 'Output:' ?>
    </div>
    <div class="text-container" id="output-<?= $row['id'] ?>"><?= htmlspecialchars($row['output_text']) ?></div>

    <div class="card-footer" style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
        <div class="time" style="font-size: 0.8em; color: #666;">🕒 <?= $row['created_at'] ?></div>
        <div class="actions" style="display: flex; gap: 10px;">
            <button class="btn-action btn-copy" onclick="copyText('output-<?= $row['id'] ?>', this)">📋 Copy</button>
            <button class="btn-action btn-delete" onclick="deleteHistory(<?= $row['id'] ?>)">🗑️ Xóa</button>
            <button class="btn-action btn-continue" 
        onclick="continueChat('<?= htmlspecialchars($row['file_name']) ?>')"
        style="background: #059669; color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 4px;">
    💬 Chat tiếp
</button>
        </div>
    </div>
  </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
// 1. Logic Đóng / Mở rộng văn bản dài
function toggleText(id, btn) {
    const container = document.getElementById(id);
    if (container.classList.contains('expanded')) {
        container.classList.remove('expanded');
        btn.innerText = "Xem thêm ▼";
    } else {
        container.classList.add('expanded');
        btn.innerText = "Thu gọn ▲";
    }
}

// 2. Logic Copy text nhanh vào bộ nhớ tạm
// 2. Logic Copy text nhanh vào bộ nhớ tạm
function copyText(id, btn) {
    const text = document.getElementById(id).innerText;

    // Kiểm tra xem trình duyệt có hỗ trợ Clipboard API và đang ở chế độ bảo mật không
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showCopySuccess(btn);
        }).catch(err => {
            console.error("Clipboard API lỗi, dùng cách dự phòng", err);
            fallbackCopy(text, btn);
        });
    } else {
        // Cách dự phòng cho HTTP / IP nội bộ
        fallbackCopy(text, btn);
    }
}

// Hàm dự phòng khi không dùng được Clipboard API
function fallbackCopy(text, btn) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed"; // Đưa ra ngoài màn hình
    textArea.style.left = "-9999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        showCopySuccess(btn);
    } catch (err) {
        alert("Trình duyệt không hỗ trợ sao chép tự động!");
    }
    document.body.removeChild(textArea);
}

// Hiệu ứng thay đổi nút sau khi copy
function showCopySuccess(btn) {
    const originalText = btn.innerHTML;
    btn.innerHTML = "✅ Đã copy!";
    btn.disabled = true;
    setTimeout(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }, 1500);
}

// 3. Logic Xóa lịch sử bằng Fetch API không cần tải lại trang
async function deleteHistory(id) {
    if (!confirm("Bạn có chắc chắn muốn xóa mục lịch sử này không?")) return;

    try {
        const response = await fetch("../php/delete_history.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: id })
        });

        const data = await response.json();
        if (data.success) {
            // Xóa hiệu ứng card khỏi màn hình mượt mà
            const card = document.getElementById(`card-${id}`);
            card.style.opacity = '0';
            setTimeout(() => card.remove(), 300);
        } else {
            alert(data.error || "Xóa thất bại");
        }
    } catch (err) {
        console.error("Lỗi:", err);
        alert("Có lỗi xảy ra khi xóa!");
    }
}
// ============================
// LOAD DARK MODE
// ============================

document.addEventListener("DOMContentLoaded", () => {

    const savedTheme = localStorage.getItem("theme");

    if (savedTheme === "dark") {

        document.body.classList.add("dark-mode");

    }

});
function continueChat(fileName) {
    if (!fileName || fileName === 'Chưa xác định') {
        alert("Không tìm thấy thông tin tài liệu để tiếp tục!");
        return;
    }
    // Lưu tên file vào bộ nhớ để trang index nhận diện
    localStorage.setItem("resumeFile", fileName);
    window.location.href = "../index.php";
}

</script>
</body>
</html>