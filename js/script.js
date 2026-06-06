const fileInput = document.getElementById("fileInput");
const originalDisplay = document.getElementById("original");
const summaryDisplay = document.getElementById("summary");
const inputText = document.getElementById("inputText");

const API_URL = "http://192.168.0.104:3000";

let currentText = "";
let isLoading = false;

// ============================
// PDF WORKER
// ============================

pdfjsLib.GlobalWorkerOptions.workerSrc =
  "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js";

// ============================
// TEXTAREA INPUT
// ============================

inputText.addEventListener("input", () => {

  const text = inputText.value.trim();

  if (text.length > 0) {

    currentText = text;

    originalDisplay.innerHTML = `
  <div class="preview-text">
    ${text.slice(0, 600)}
  </div>
`;

  } else {

    currentText = "";

    originalDisplay.innerHTML = `
      <p class="placeholder">
        Dán nội dung văn bản vào đây...
      </p>
    `;
  }

});

// ============================
// FILE UPLOAD
// ============================

fileInput.addEventListener("change", async (e) => {

  const file = e.target.files[0];

  if (!file) return;

  const fileName = file.name;
  const fileExt = file.name.split(".").pop().toUpperCase();
  const fileSize = (file.size / 1024).toFixed(1) + " KB";

  originalDisplay.innerHTML = "⏳ Đang xử lý file...";

  try {

    let text = "";

    // PDF
    if (file.type === "application/pdf") {

      text = await readPdf(file);

    }

    // DOCX / DOC
    else if (
      fileName.endsWith(".docx") ||
      fileName.endsWith(".doc")
    ) {

      const arrayBuffer = await file.arrayBuffer();

      const result =
        await mammoth.extractRawText({
          arrayBuffer
        });

      text = result.value;

    }

    // TXT
    else {

      text = await file.text();

    }

    // SAVE TEXT
    currentText = text;

    // RESET TEXTAREA
    inputText.value = "";
    inputText.blur();

    // FILE UI
    originalDisplay.innerHTML = `
      <div class="file-card">

        <div class="file-icon">
          📄
        </div>

        <div class="file-info">

          <div class="file-name" title="${fileName}">
            ${fileName}
          </div>

          <div class="file-meta">
            <span class="badge">${fileExt}</span>
            <span>•</span>
            <span>${fileSize}</span>
          </div>

        </div>

      </div>

      <p class="file-status">
        ✓ Upload thành công
      </p>
    `;

    // AUTO SUMMARIZE
    summarize("normal", text);

  } catch (err) {

    console.error(err);

    originalDisplay.innerHTML =
      "❌ Lỗi đọc file";

  }

});

// ============================
// SUMMARIZE
// ============================

async function summarize(
  mode = "normal",
  manualText = null
) {

  if (isLoading) return;

  const btn =
    document.getElementById("btnSummarize");

  let activeMode = mode;

  let text = manualText;

  // VALIDATE MODE
  if (
    activeMode !== "normal" &&
    activeMode !== "short" &&
    activeMode !== "detail"
  ) {

    activeMode = "normal";

  }

  // GET TEXT
  text =
    text ||
    currentText ||
    inputText.value?.trim() ||
    "";

  if (!text) {

    alert("Vui lòng nhập nội dung hoặc chọn file!");

    return;

  }

  isLoading = true;

  inputText.value = "";
  inputText.blur();

  summaryDisplay.innerHTML = `
    ⏳ Đang tóm tắt 
    [${
      activeMode === "short"
        ? "Ngắn gọn"
        : activeMode === "detail"
        ? "Chi tiết"
        : "Tự động"
    }]
    bằng AI...
  `;

  if (btn) btn.disabled = true;

  try {

    const res = await fetch(
      `${API_URL}/summarize`,
      {
        method: "POST",

        headers: {
          "Content-Type": "application/json"
        },

        body: JSON.stringify({
          text: text,
          mode: activeMode
        })
      }
    );

    const data = await res.json();

    console.log("Response:", data);

    summaryDisplay.style.whiteSpace =
      "pre-wrap";

    summaryDisplay.innerText =
      data.summary || "❌ Không có kết quả";

    // SHOW QA SECTION
    const qaSection =
      document.getElementById("qaSection");

    if (qaSection) {

      qaSection.style.display = "block";

      qaSection.classList.add("active");

      qaSection.scrollIntoView({
        behavior: "smooth"
      });

    }

    // SAVE HISTORY
    if (data.summary) {
      localStorage.setItem("cachedText", text);
      try {

        await saveHistory(
          text,
          data.summary
        );

        console.log("Saved history OK");

      } catch (err) {

        console.error(
          "Save history failed:",
          err
        );

      }

    }

  } catch (err) {

    console.error(err);

    summaryDisplay.innerHTML = `
      <span style="color:red">
        ❌ Lỗi: ${err.message}
      </span>
    `;

  } finally {

    isLoading = false;

    if (btn) btn.disabled = false;

  }

}

// ============================
// READ PDF
// ============================

async function readPdf(file) {

  const arrayBuffer =
    await file.arrayBuffer();

  const pdf =
    await pdfjsLib
      .getDocument({
        data: arrayBuffer
      })
      .promise;

  let fullText = "";

  for (let i = 1; i <= pdf.numPages; i++) {

    const page = await pdf.getPage(i);

    const content =
      await page.getTextContent();

    fullText +=
      content.items
        .map(item => item.str)
        .join(" ") + "\n";

  }

  return fullText;

}

// ============================
// SAVE HISTORY
// ============================

async function saveHistory(
  input,
  output
) {

  await fetch("./php/save_history.php", {

    method: "POST",

    headers: {
      "Content-Type": "application/json"
    },

    body: JSON.stringify({
      input_text: input,
      output_text: output
    })

  });

}

// ============================
// LOGIN
// ============================

function goLogin() {

  window.location.href =
    "./page/login.html";

}

function logout() {

  localStorage.removeItem("currentUser");

  localStorage.removeItem("isLoggedIn");

  const loginBtn =
    document.getElementById("loginBtn");

  const userAvatar =
    document.getElementById("userAvatar");

  if (loginBtn) {
    loginBtn.style.display = "block";
  }

  if (userAvatar) {
    userAvatar.style.display = "none";
  }

  window.location.href =
    "./page/login.html";

}

function isLoggedIn() {

  return (
    localStorage.getItem("isLoggedIn")
    === "true"
  );

}

function updateLoginUI() {

  document
    .querySelectorAll(".login-only")
    .forEach(btn => {

      btn.style.display =
        isLoggedIn()
          ? "inline-block"
          : "none";

    });

}

// ============================
// DOM LOADED
// ============================

document.addEventListener(
  "DOMContentLoaded",
  () => {

    const btn =
      document.querySelector(".settings-btn");

    const menu =
      document.querySelector(".dropdown-menu");

    // DROPDOWN
    if (btn && menu) {

      btn.addEventListener(
        "click",
        (e) => {

          e.stopPropagation();

          menu.classList.toggle("show");

        }
      );

      menu.addEventListener(
        "click",
        (e) => {

          e.stopPropagation();

        }
      );

      document.addEventListener(
        "click",
        () => {

          menu.classList.remove("show");

        }
      );

      document.addEventListener(
        "keydown",
        (e) => {

          if (e.key === "Escape") {

            menu.classList.remove("show");

          }

        }
      );

    }

    // LOAD THEME
    loadTheme();

    // THEME BUTTON
    const themeBtn =
      document.getElementById(
        "themeToggleBtn"
      );

    if (themeBtn) {

      themeBtn.addEventListener(
        "click",
        (e) => {

          e.stopPropagation();

          toggleTheme();

        }
      );

    }

    // LOGIN UI
    updateLoginUI();

  }
);

// ============================
// ASK QUESTION
// ============================

async function askQuestion() {
  const questionInput = document.getElementById("questionInput");
  const qaHistory = document.getElementById("qaHistory");
  const question = questionInput.value.trim();
  
  // 1. TỰ ĐỘNG KHÔI PHỤC NGỮ CẢNH CƯỠNG BỨC
  if (!currentText || currentText.trim() === "") {
      const cached = localStorage.getItem("cachedText");
      if (cached) {
          currentText = cached;
          console.log("Đã khôi phục currentText từ LocalStorage");
      }
  }

  // 2. KHAI BÁO BIẾN TÊN FILE (ĐÂY LÀ CHỖ THIẾU CỦA BẠN)
  const fileNameElement = document.querySelector(".file-name");
  // Nếu không tìm thấy element .file-name, lấy tạm từ localStorage hoặc để trống
  const currentFileName = fileNameElement ? fileNameElement.innerText : (localStorage.getItem("lastFileName") || "Không có file");

  // 3. KIỂM TRA DỮ LIỆU ĐẦU VÀO
  if (!question) return alert("Vui lòng nhập câu hỏi!");
  
  if (!currentText || currentText.trim() === "") {
      console.error("DEBUG: currentText rỗng!");
      return alert("Dữ liệu tài liệu không tìm thấy. Hãy chọn lại file!");
  }

  // 4. THU THẬP LỊCH SỬ CHAT
  const chatMessages = Array.from(qaHistory.querySelectorAll('.chat-message')).map(div => {
      return {
          role: div.classList.contains('user-message') ? 'user' : 'assistant',
          content: div.innerText.replace('Bạn: ', '').replace('AI: ', '')
      };
  });

  // 5. HIỂN THỊ TIN NHẮN NGƯỜI DÙNG
  qaHistory.innerHTML += `
    <div class="chat-message user-message">
      <b>Bạn:</b> ${question}
    </div>
  `;
  questionInput.value = "";

  const loadingId = "loading-" + Date.now();
  qaHistory.innerHTML += `<p id="${loadingId}"><i>AI đang suy nghĩ...</i></p>`;
  qaHistory.scrollTop = qaHistory.scrollHeight;

  try {
    const res = await fetch(`${API_URL}/ask`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        question: question,
        documentContent: currentText,
        history: chatMessages 
      })
    });

    const data = await res.json();
    document.getElementById(loadingId)?.remove();

    if (data.answer) {
        qaHistory.innerHTML += `
          <div class="chat-message ai-message">
            <b>AI:</b> ${data.answer}
          </div>
        `;
        
        // Bây giờ currentFileName đã tồn tại, lưu thoải mái
        await saveQAHistory(question, data.answer, currentFileName);
    } else {
        throw new Error(data.error || "Không có phản hồi từ AI");
    }
  } catch (err) {
    document.getElementById(loadingId)?.remove();
    qaHistory.innerHTML += `<p style="color:red">❌ Lỗi: ${err.message}</p>`;
  }
  
  qaHistory.scrollTop = qaHistory.scrollHeight;
}

// ============================
// THEME
// ============================

function loadTheme() {

  const savedTheme =
    localStorage.getItem("theme");

  if (savedTheme === "dark") {

    document.body.classList.add(
      "dark-mode"
    );

    const themeBtn =
      document.getElementById(
        "themeToggleBtn"
      );

    if (themeBtn) {

      themeBtn.innerHTML =
        "☀️ Chế độ sáng";

    }

  }

}

function toggleTheme() {

  const themeBtn =
    document.getElementById(
      "themeToggleBtn"
    );

  document.body.classList.toggle(
    "dark-mode"
  );

  // DARK
  if (
    document.body.classList.contains(
      "dark-mode"
    )
  ) {

    localStorage.setItem(
      "theme",
      "dark"
    );

    if (themeBtn) {

      themeBtn.innerHTML =
        "☀️ Chế độ sáng";

    }

  }

  // LIGHT
  else {

    localStorage.setItem(
      "theme",
      "light"
    );

    if (themeBtn) {

      themeBtn.innerHTML =
        "🌙 Chế độ tối";

    }

  }

}
// ============================
// SAVE QA HISTORY
// ============================
async function saveQAHistory(question, answer, fileName) {
  try {
    await fetch("./php/save_history.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        input_text: question,
        output_text: answer,
        file_name: fileName, // Truyền tên file để sau này truy xuất ngược
        type: 'QA'           // Đánh dấu đây là tương tác QA
      })
    });
  } catch (err) {
    console.error("Lưu lịch sử QA thất bại:", err);
  }
}