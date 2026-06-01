// js/profile.js
document.addEventListener("DOMContentLoaded", () => {
    
    // ==========================================
    // 1. XỬ LÝ ĐỔI MẬT KHẨU
    // ==========================================
    const changePasswordForm = document.getElementById("changePasswordForm");
    if (changePasswordForm) {
        changePasswordForm.addEventListener("submit", async (e) => {
            e.preventDefault();

            const oldPassword = document.getElementById("oldPassword").value;
            const newPassword = document.getElementById("newPassword").value;
            const confirmPassword = document.getElementById("confirmPassword").value;
            const msgBox = document.getElementById("msgBox");

            // Khởi tạo lại trạng thái hộp thông báo
            msgBox.style.display = "none";
            msgBox.className = "message";

            // Kiểm tra nhanh ở Client
            if (newPassword.length < 6) {
                msgBox.innerText = "❌ Mật khẩu mới phải từ 6 ký tự trở lên!";
                msgBox.classList.add("error");
                msgBox.style.display = "block";
                return;
            }

            if (newPassword !== confirmPassword) {
                msgBox.innerText = "❌ Mật khẩu mới và Xác nhận mật khẩu không khớp trùng nhau!";
                msgBox.classList.add("error");
                msgBox.style.display = "block";
                return;
            }

            try {
                // Gửi yêu cầu lên Backend
                const res = await fetch("../php/change_password.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        old_password: oldPassword,
                        new_password: newPassword
                    })
                });

                const textData = await res.text();
                let data;
                
                try {
                    data = JSON.parse(textData);
                } catch(pErr) {
                    console.error("Nội dung lỗi thực tế từ PHP:", textData);
                    msgBox.innerText = "❌ Máy chủ phản hồi dữ liệu không hợp lệ!";
                    msgBox.classList.add("error");
                    msgBox.style.display = "block";
                    return;
                }

                if (data.success) {
                    msgBox.innerText = "✅ Đổi mật khẩu thành công!";
                    msgBox.classList.add("success");
                    msgBox.style.display = "block";
                    changePasswordForm.reset();
                } else {
                    msgBox.innerText = "❌ " + (data.error || "Có lỗi xảy ra");
                    msgBox.classList.add("error");
                    msgBox.style.display = "block";
                }
            } catch (err) {
                console.error("Lỗi kết nối Fetch:", err);
                msgBox.innerText = "❌ Lỗi kết nối đến máy chủ!";
                msgBox.classList.add("error");
                msgBox.style.display = "block";
            }
        });
    }

    // ==========================================
    // 2. XỬ LÝ THAY ĐỔI ẢNH ĐẠI DIỆN (AVATAR)
    // ==========================================
    const avatarInput = document.getElementById("avatarInput");
    if (avatarInput) {
        avatarInput.addEventListener("change", async () => {
            const file = avatarInput.files[0];
            if (!file) return;

            const avatarMsg = document.getElementById("avatarMsg");
            const avatarPreview = document.getElementById("avatarPreview");

            // Tạo FormData để đóng gói tệp tin gửi lên PHP
            const formData = new FormData();
            formData.append("avatar", file);

            // Hiển thị trạng thái chờ
            avatarMsg.style.display = "block";
            avatarMsg.style.color = "#4b5563";
            avatarMsg.innerText = "⏳ Đang tải ảnh lên...";

            try {
                const res = await fetch("../php/upload_avatar.php", {
                    method: "POST",
                    body: formData // Gửi trực tiếp formData chứa file
                });
                
                const data = await res.json();

                if (data.success) {
                    // Cập nhật ảnh mới lên giao diện ngay lập tức
                    // Thêm tham số `?t=` để ép trình duyệt xóa cache ảnh cũ
                    avatarPreview.src = "../" + data.avatar_url + "?t=" + new Date().getTime();
                    avatarMsg.style.color = "#16a34a";
                    avatarMsg.innerText = "✅ Cập nhật ảnh đại diện thành công!";
                } else {
                    avatarMsg.style.color = "#dc2626";
                    avatarMsg.innerText = "❌ Lỗi: " + data.error;
                }
            } catch (err) {
                console.error("Lỗi Fetch Upload:", err);
                avatarMsg.style.color = "#dc2626";
                avatarMsg.innerText = "❌ Lỗi kết nối máy chủ!";
            }
        });
    }
});

// Hàm kích hoạt sự kiện click gián tiếp vào thẻ input file bị ẩn
function triggerAvatarUpload() {
    const input = document.getElementById("avatarInput");
    if (input) input.click();
}
// Hàm xử lý ẩn / hiện mật khẩu và thay đổi icon con mắt linh hoạt
function togglePasswordVisibility(inputId) {
    const passwordInput = document.getElementById(inputId);
    // Tìm icon con mắt nằm ngay bên cạnh ô input đó
    const toggleIcon = passwordInput.nextElementSibling;

    if (passwordInput && toggleIcon) {
        if (passwordInput.type === "password") {
            // Hiển thị mật khẩu
            passwordInput.type = "text";
            toggleIcon.innerText = "🙈"; // Đổi thành icon nhắm mắt khi đang hiện chữ
        } else {
            // Ẩn mật khẩu
            passwordInput.type = "password";
            toggleIcon.innerText = "👁️"; // Đổi lại thành icon mở mắt khi đang ẩn
        }
    }
}