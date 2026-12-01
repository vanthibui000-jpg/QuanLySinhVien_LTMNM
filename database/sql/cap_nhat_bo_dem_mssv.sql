-- Chạy một lần trên database đã nhập SQL gốc, trước khi dùng chức năng cấp MSSV.
-- Bỏ qua nếu bảng khoa đã có cột last_student_sequence.
ALTER TABLE khoa ADD COLUMN last_student_sequence SMALLINT UNSIGNED NOT NULL DEFAULT 0;
