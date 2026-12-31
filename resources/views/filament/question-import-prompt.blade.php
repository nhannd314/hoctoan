<details>
    <summary style="cursor: pointer; font-weight: 600">Prompt mẫu để gửi cho AI</summary>
    <textarea readonly rows="16" onclick="this.select()" style="width: 100%; margin-top: 8px; padding: 8px; border: 1px solid #9ca3af; border-radius: 8px; background: transparent; font: 13px/20px monospace">Hãy soạn 10 câu hỏi toán cho học sinh về chủ đề: [ĐIỀN CHỦ ĐỀ, LỚP].
Chỉ trả về một khối mã JSON là một danh sách câu hỏi, không giải thích thêm. Theo đúng mẫu sau:

[
  {"type": "fill", "question": "Hình bên có ___ hình tam giác.", "svg": "<svg viewBox='0 0 200 120'><polygon points='100,10 20,110 180,110' fill='none' stroke='black' stroke-width='3'/></svg>", "answers": ["1", "một"], "explanation": "Chỉ có một tam giác."},
  {"type": "choice", "question": "Hình nào là hình vuông?", "options": [{"svg": "<svg viewBox='0 0 100 100'><circle cx='50' cy='50' r='40'/></svg>"}, {"svg": "<svg viewBox='0 0 100 100'><rect x='10' y='10' width='80' height='80'/></svg>", "correct": true}]},
  {"type": "choice", "question": "8 × 3 = ?", "options": ["21", {"text": "24", "correct": true}, "32", "16"]}
]

Quy tắc:
- "fill" là câu điền từ: "question" có đúng một chỗ trống ___ và "answers" là mọi cách viết được chấp nhận.
- "choice" là câu chọn đáp án: "options" có từ 2 đến 4 lựa chọn khác nhau (ưu tiên 4 lựa chọn), đúng một lựa chọn có "correct": true.
- Câu hỏi và mỗi lựa chọn có thể có một hình: "svg" (mã SVG) hoặc "image" (link ảnh .png, .jpg có thật, không tự bịa link). Chỉ thêm hình khi cần.
- Mã SVG viết trên một dòng, thuộc tính dùng nháy đơn, bắt buộc có viewBox, không dùng script, font hay ảnh bên ngoài.
- Viết công thức bằng ký tự thường (×, :, ², ½), không dùng LaTeX.
- "explanation" là lời giải thích ngắn, có thể bỏ.</textarea>
</details>
