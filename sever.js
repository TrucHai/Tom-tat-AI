import express from "express";
import cors from "cors";
import dotenv from "dotenv";
import OpenAI from "openai";
import multer from "multer";
import mammoth from "mammoth";

dotenv.config();

const app = express();
const PORT = 3000;

app.use(cors());
app.use(express.json({ limit: "10mb" }));

// =====================
// GROQ SETUP
// =====================
const client = new OpenAI({
  apiKey: process.env.GROQ_API_KEY,
  baseURL: "https://api.groq.com/openai/v1",
});

if (!process.env.GROQ_API_KEY) {
  console.error("❌ Thiếu GROQ_API_KEY");
  process.exit(1);
}

// =====================
// MULTER SETUP
// =====================
const upload = multer({ dest: "uploads/" });

// =====================
// CHUNK TEXT
// =====================
function splitText(text, chunkSize = 3000) {
  const chunks = [];
  for (let i = 0; i < text.length; i += chunkSize) {
    chunks.push(text.slice(i, i + chunkSize));
  }
  return chunks;
}

// =====================
// CALL AI
// =====================
async function callAI(text, mode = "normal") {
  try {
    let instruction;
    let maxTokens;

    if (mode === "short") {
      instruction =
        "Hãy tóm tắt văn bản NGẮN GỌN bằng tiếng Việt. Chỉ nêu 3-5 câu ý chính, bỏ hết chi tiết phụ, không giải thích thêm.";
      maxTokens = 120;
    } else if (mode === "detail") {
      instruction =
        "Hãy tóm tắt văn bản CHI TIẾT bằng tiếng Việt. Giữ đầy đủ ý, giải thích rõ ràng, có ví dụ minh họa, trình bày thành nhiều đoạn rõ ràng.";
      maxTokens = 900;
    } else {
      instruction =
        "Hãy tóm tắt văn bản bằng tiếng Việt. Giữ đủ ý chính, độ dài vừa phải, khoảng 1 đoạn văn.";
      maxTokens = 400;
    }

    const res = await client.chat.completions.create({
      model: "llama-3.3-70b-versatile",
      messages: [
        { role: "system", content: "Bạn là AI chuyên tóm tắt văn bản tiếng Việt." },
        { role: "user", content: `${instruction}\n\n${text}` },
      ],
      temperature: 0.3,
      max_tokens: maxTokens,
    });

    return res.choices[0].message.content;
  } catch (err) {
    console.log("❌ AI error:", err.message);
    return null;
  }
}

// =====================
// SMART SUMMARIZE
// =====================
async function summarize(text, mode) {
  mode = (mode || "normal").toLowerCase();

  console.log("🤖 MODE:", mode);

  if (text.length <= 3000) {
    return (await callAI(text, mode)) || "❌ Không thể tóm tắt";
  }

  const chunks = splitText(text);
  let results = [];

  for (const chunk of chunks) {
    const r = await callAI(chunk, mode);
    if (r) results.push(r);
  }

  if (results.length === 0) {
    return "❌ Không thể tóm tắt nội dung";
  }

  const combined = results.join("\n");

  return (await callAI(combined, mode)) || combined;
}

// =====================
// ROUTES
// =====================

// Upload file DOCX và tóm tắt chi tiết
app.post("/upload", upload.single("file"), async (req, res) => {
  try {
    if (!req.file) {
      return res.status(400).json({ success: false, error: "Chưa có file tải lên" });
    }

    const filePath = req.file.path;
    const result = await mammoth.extractRawText({ path: filePath });
    const text = result.value.trim();

    if (!text) {
      return res.status(400).json({
        success: false,
        error: "File không có nội dung văn bản để tóm tắt",
      });
    }

    const summary = await summarize(text, "detail");

    res.json({
      success: true,
      mode: "detail",
      summary,
    });
  } catch (err) {
    res.status(500).json({ success: false, error: err.message });
  }
});

// Tóm tắt theo chế độ tùy chọn
app.post("/summarize", async (req, res) => {
  try {
    let { text, mode } = req.body;

    mode = (mode || "normal").toLowerCase();

    if (!text || !text.trim()) {
      return res.status(400).json({
        success: false,
        error: "Thiếu văn bản",
      });
    }

    text = text.slice(0, 50000);

    const summary = await summarize(text, mode);

    return res.json({
      success: true,
      mode,
      summary,
    });
  } catch (err) {
    return res.status(500).json({
      success: false,
      error: err.message,
    });
  }
});

// Endpoint riêng cho tóm tắt ngắn
app.post("/summarize-short", async (req, res) => {
  try {
    let { text } = req.body;
    if (!text || !text.trim()) {
      return res.status(400).json({ success: false, error: "Thiếu văn bản" });
    }
    text = text.slice(0, 50000);
    const summary = await summarize(text, "short");
    return res.json({ success: true, mode: "short", summary });
  } catch (err) {
    return res.status(500).json({ success: false, error: err.message });
  }
});

// Endpoint riêng cho tóm tắt chi tiết
app.post("/summarize-detail", async (req, res) => {
  try {
    let { text } = req.body;
    if (!text || !text.trim()) {
      return res.status(400).json({ success: false, error: "Thiếu văn bản" });
    }
    text = text.slice(0, 50000);
    const summary = await summarize(text, "detail");
    return res.json({ success: true, mode: "detail", summary });
  } catch (err) {
    return res.status(500).json({ success: false, error: err.message });
  }
});
// Thêm route /ask để giải quyết lỗi 404
// =====================
// ROUTE ASK (HỖ TRỢ LỊCH SỬ CHAT)
// =====================
app.post("/ask", async (req, res) => {
    try {
        const { question, documentContent, history } = req.body;
        
        if (!question || !documentContent) {
            return res.status(400).json({ success: false, error: "Thiếu câu hỏi hoặc nội dung văn bản" });
        }

        // 1. Khởi tạo mảng thông điệp cho AI
        let messages = [
            { 
                role: "system", 
                content: "Bạn là trợ lý AI thông minh. Hãy trả lời câu hỏi của người dùng dựa trên nội dung văn bản được cung cấp bên dưới. Nếu thông tin không có trong văn bản, hãy trả lời dựa trên kiến thức của bạn một cách trung thực." 
            },
            { 
                role: "system", 
                content: `Nội dung tài liệu:\n${documentContent.slice(0, 15000)}` 
            }
        ];

        // 2. Thêm lịch sử trò chuyện cũ vào mảng (nếu có)
        if (history && Array.isArray(history)) {
            // Chỉ lấy tối đa 10 tin nhắn gần nhất để tránh tràn token
            const recentHistory = history.slice(-10); 
            messages.push(...recentHistory);
        }

        // 3. Thêm câu hỏi mới nhất của người dùng
        messages.push({ role: "user", content: question });

        // 4. Gọi API với context đầy đủ
        const response = await client.chat.completions.create({
            model: "llama-3.3-70b-versatile",
            messages: messages,
            temperature: 0.5,
        });

        res.json({ answer: response.choices[0].message.content });
    } catch (err) {
        console.error("❌ Ask error:", err.message);
        res.status(500).json({ success: false, error: "Lỗi kết nối AI" });
    }
});
// =====================
app.get("/", (req, res) => {
  res.send("🚀 Groq AI Summarizer Running OK");
});

app.listen(PORT, () => {
  console.log(`🚀 Server running: http://localhost:${PORT}`);
});
