// js/login.js

document.addEventListener("DOMContentLoaded", () => {
    // ==========================================
    // 1. KHỞI TẠO SỰ KIỆN CHUYỂN TAB MẶC ĐỊNH
    // ==========================================
    const loginTab = document.getElementById("loginTab");
    const registerTab = document.getElementById("registerTab");

    if (loginTab) loginTab.addEventListener("click", showLogin);
    if (registerTab) registerTab.addEventListener("click", showRegister);
});

// ==========================================
// 2. HÀM ĐỒNG BỘ NÚT CON MẮT (ẨN/HIỆN MẬT KHẨU)
// ==========================================
function togglePasswordVisibility(inputId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = passwordInput.nextElementSibling;

    if (passwordInput && toggleIcon) {
        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            toggleIcon.innerText = "🙈"; // Đổi icon khi hiện chữ
        } else {
            passwordInput.type = "password";
            toggleIcon.innerText = "👁️"; // Đổi lại icon khi ẩn chữ
        }
    }
}

// ==========================================
// 3. CÁC HÀM CHUYỂN ĐỔI TAB FORM MƯỢT MÀ
// ==========================================
function showRegister() {
    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");
    const loginTab = document.getElementById("loginTab");
    const registerTab = document.getElementById("registerTab");

    if (loginForm) loginForm.classList.add("hidden");
    if (registerForm) registerForm.classList.remove("hidden");
    if (loginTab) loginTab.classList.remove("active");
    if (registerTab) registerTab.classList.add("active");
    clearMsg();
}

function showLogin() {
    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");
    const loginTab = document.getElementById("loginTab");
    const registerTab = document.getElementById("registerTab");

    if (registerForm) registerForm.classList.add("hidden");
    if (loginForm) loginForm.classList.remove("hidden");
    if (registerTab) registerTab.classList.remove("active");
    if (loginTab) loginTab.classList.add("active");
    clearMsg();
}

function clearMsg() {
    const msgBox = document.getElementById("msgBox");
    if (msgBox) {
        msgBox.style.display = "none";
        msgBox.className = "message";
    }
}

// ==========================================
// 4. XỬ LÝ ĐĂNG NHẬP (GIỮ NGUYÊN FORMDATA + LOCALSTORAGE)
// ==========================================
function login() {
    const username = document.getElementById("loginUsername").value.trim();
    const password = document.getElementById("loginPassword").value;
    const btnSubmit = document.getElementById("btnLoginSubmit");

    clearMsg();

    if (!username || !password) {
        showMsg("❌ Vui lòng nhập đầy đủ tài khoản và mật khẩu!", "error");
        return;
    }

    // Khóa nút tránh người dùng spam click liên tục
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerText = "⏳ Đang đăng nhập...";
    }

    // Giữ nguyên FormData theo cấu trúc PHP cũ của bạn
    const formData = new FormData();
    formData.append("username", username);
    formData.append("password", password);

    fetch("../php/login.php", {
        method: "POST",
        body: formData // Gửi dạng dữ liệu Form
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            showMsg("✅ Đăng nhập thành công! Đang chuyển hướng...", "success");

            // Lưu trạng thái đăng nhập vào trình duyệt theo logic cũ của bạn
            localStorage.setItem("isLoggedIn", "true");
            localStorage.setItem("currentUser", username);

            setTimeout(() => {
                window.location.href = "../index.php";
            }, 1200);
        } else {
            showMsg("❌ " + (data.message || "Sai tài khoản hoặc mật khẩu!"), "error");
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerText = "Đăng nhập";
            }
        }
    })
    .catch(err => {
        console.error(err);
        showMsg("❌ Lỗi kết nối đến máy chủ!", "error");
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerText = "Đăng nhập";
        }
    });
}

// ==========================================
// 5. XỬ LÝ ĐĂNG KÝ (GIỮ NGUYÊN FORMDATA THEO CODE CŨ)
// ==========================================
function register() {
    const username = document.getElementById("registerUsername").value.trim();
    const email = document.getElementById("registerEmail").value.trim();
    const password = document.getElementById("registerPassword").value;
    const btnSubmit = document.getElementById("btnRegisterSubmit");

    clearMsg();

    if (!username || !email || !password) {
        showMsg("❌ Vui lòng nhập đầy đủ thông tin đăng ký!", "error");
        return;
    }

    if (password.length < 6) {
        showMsg("❌ Mật khẩu đăng ký phải từ 6 ký tự trở lên!", "error");
        return;
    }

    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerText = "⏳ Đang xử lý...";
    }

    const formData = new FormData();
    formData.append("username", username);
    formData.append("email", email);
    formData.append("password", password);

    fetch("../php/register.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            showMsg("✅ Đăng ký tài khoản thành công! Chuẩn bị đăng nhập...", "success");
            setTimeout(() => {
                showLogin();
                const loginUserField = document.getElementById("loginUsername");
                if (loginUserField) loginUserField.value = username;
            }, 2000);
        } else if (data.status === "error" && data.message === "Username or email already exists") {
            showMsg("❌ Tài khoản hoặc Email này đã tồn tại trên hệ thống!", "error");
        } else {
            showMsg("❌ " + (data.message || "Có lỗi xảy ra trên hệ thống!"), "error");
        }
    })
    .catch(err => {
        console.error(err);
        showMsg("❌ Lỗi kết nối đăng ký máy chủ!", "error");
    })
    .finally(() => {
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerText = "Đăng ký";
        }
    });
}

// ==========================================
// 6. HÀM HIỂN THỊ HỘP THÔNG BÁO (THAY THẾ ALERT)
// ==========================================
function showMsg(text, type) {
    const msgBox = document.getElementById("msgBox");
    if (msgBox) {
        msgBox.innerText = text;
        msgBox.className = "message " + type;
        msgBox.style.display = "block";
    }
}