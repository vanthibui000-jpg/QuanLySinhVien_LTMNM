-- =====================================================================
-- DỮ LIỆU MẪU - HỆ THỐNG QUẢN LÝ SINH VIÊN (CSDL: qlsinhvien_lophoc)
-- Chạy sau khi đã chạy migrate + db:seed (đã có admin, SV001, CNTT01, LTMNM01, CSDL01, HK1-2026, HK2-2026).
-- Mật khẩu của mọi tài khoản sinh viên mới: Student@123
-- =====================================================================
SET NAMES utf8mb4;
START TRANSACTION;

-- 1. KHOA
INSERT INTO khoa (id, department_code, name, created_at, updated_at) VALUES
(3, 'CNTP', 'Khoa Công nghệ Thực phẩm', NOW(), NOW()),
(4, 'CNHH', 'Khoa Công nghệ Hóa học', NOW(), NOW()),
(5, 'NN', 'Khoa Ngoại ngữ', NOW(), NOW());

-- 2. LỚP HỌC
INSERT INTO lop_hoc (id, class_code, name, department_id, created_at, updated_at) VALUES
(2, 'CNTT02', 'Công nghệ thông tin 02', 1, NOW(), NOW()),
(3, 'KT01', 'Kế toán 01', 2, NOW(), NOW()),
(4, 'CNTP01', 'Công nghệ thực phẩm 01', 3, NOW(), NOW()),
(5, 'CNHH01', 'Công nghệ kỹ thuật hóa học 01', 4, NOW(), NOW()),
(6, 'NN01', 'Ngôn ngữ Anh 01', 5, NOW(), NOW());

-- 3. MÔN HỌC
INSERT INTO mon_hoc (id, subject_code, name, credits, created_at, updated_at) VALUES
(4, 'CTDL01', 'Cấu trúc dữ liệu và giải thuật', 3, NOW(), NOW()),
(5, 'MMT01', 'Mạng máy tính', 3, NOW(), NOW()),
(6, 'PTTK01', 'Phân tích thiết kế hệ thống', 3, NOW(), NOW()),
(7, 'KTVM01', 'Kinh tế vi mô', 3, NOW(), NOW()),
(8, 'TACB01', 'Tiếng Anh cơ bản', 2, NOW(), NOW()),
(9, 'HHDC01', 'Hóa học đại cương', 3, NOW(), NOW());

-- 4. HỌC KỲ (HK2-2025 là học kỳ đã kết thúc, khóa đăng ký)
INSERT INTO hoc_ky (id, code, name, start_date, end_date, is_registration_open, created_at, updated_at) VALUES
(3, 'HK2-2025', 'Học kỳ 2 năm học 2025-2026', '2026-02-16', '2026-06-30', 0, NOW(), NOW());

-- 5. TÀI KHOẢN (role = student)
INSERT INTO tai_khoan (id, name, email, password, role, created_at, updated_at) VALUES
(3, 'Trần Thị Bích Ngọc', 'sv002@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(4, 'Lê Minh Khang', 'sv003@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(5, 'Phạm Gia Huy', 'sv004@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(6, 'Võ Thị Thanh Trúc', 'sv005@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(7, 'Đặng Quốc Bảo', 'sv006@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(8, 'Huỳnh Ngọc Hân', 'sv007@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(9, 'Bùi Anh Tuấn', 'sv008@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(10, 'Ngô Thị Mỹ Duyên', 'sv009@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(11, 'Đỗ Hoàng Phúc', 'sv010@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(12, 'Trương Thảo Vy', 'sv011@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(13, 'Lý Thành Đạt', 'sv012@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW()),
(14, 'Phan Khánh Linh', 'sv013@qlsv.test', '$2y$12$zSjeI5MaqXUGQpVsFV9zrOpj9z6MoGBMr5ePN6zM4HttW4SrI8C7O', 'student', NOW(), NOW());

-- 6. SINH VIÊN
INSERT INTO sinh_vien (id, user_id, class_id, student_code, dob, phone, created_at, updated_at) VALUES
(2, 3, 1, 'SV002', '2004-03-12', '0912345602', NOW(), NOW()),
(3, 4, 1, 'SV003', '2004-07-25', '0912345603', NOW(), NOW()),
(4, 5, 2, 'SV004', '2004-11-02', '0912345604', NOW(), NOW()),
(5, 6, 2, 'SV005', '2004-01-19', '0912345605', NOW(), NOW()),
(6, 7, 2, 'SV006', '2003-09-08', '0912345606', NOW(), NOW()),
(7, 8, 3, 'SV007', '2004-05-30', '0912345607', NOW(), NOW()),
(8, 9, 3, 'SV008', '2004-12-14', '0912345608', NOW(), NOW()),
(9, 10, 4, 'SV009', '2004-02-27', '0912345609', NOW(), NOW()),
(10, 11, 4, 'SV010', '2004-08-06', '0912345610', NOW(), NOW()),
(11, 12, 5, 'SV011', '2004-10-21', '0912345611', NOW(), NOW()),
(12, 13, 6, 'SV012', '2004-04-03', '0912345612', NOW(), NOW()),
(13, 14, 6, 'SV013', '2004-06-17', '0912345613', NOW(), NOW());

-- 7. ĐĂNG KÝ MÔN HỌC
INSERT INTO dang_ky_mon_hoc (id, student_id, subject_id, semester, status, created_at, updated_at) VALUES
(2, 1, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(3, 1, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(4, 2, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(5, 2, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(6, 3, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(7, 3, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(8, 4, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(9, 4, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(10, 5, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(11, 5, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(12, 6, 4, 'HK2-2025', 'approved', NOW(), NOW()),
(13, 6, 3, 'HK2-2025', 'approved', NOW(), NOW()),
(14, 7, 7, 'HK2-2025', 'approved', NOW(), NOW()),
(15, 7, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(16, 8, 7, 'HK2-2025', 'approved', NOW(), NOW()),
(17, 8, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(18, 9, 9, 'HK2-2025', 'approved', NOW(), NOW()),
(19, 9, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(20, 10, 9, 'HK2-2025', 'approved', NOW(), NOW()),
(21, 10, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(22, 11, 9, 'HK2-2025', 'approved', NOW(), NOW()),
(23, 11, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(24, 12, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(25, 13, 8, 'HK2-2025', 'approved', NOW(), NOW()),
(26, 1, 5, 'HK1-2026', 'approved', NOW(), NOW()),
(27, 2, 2, 'HK1-2026', 'approved', NOW(), NOW()),
(28, 2, 5, 'HK1-2026', 'approved', NOW(), NOW()),
(29, 3, 2, 'HK1-2026', 'approved', NOW(), NOW()),
(30, 3, 5, 'HK1-2026', 'approved', NOW(), NOW()),
(31, 4, 2, 'HK1-2026', 'approved', NOW(), NOW()),
(32, 4, 5, 'HK1-2026', 'approved', NOW(), NOW()),
(33, 5, 2, 'HK1-2026', 'approved', NOW(), NOW()),
(34, 5, 5, 'HK1-2026', 'pending', NOW(), NOW()),
(35, 6, 2, 'HK1-2026', 'pending', NOW(), NOW()),
(36, 6, 5, 'HK1-2026', 'pending', NOW(), NOW()),
(37, 7, 6, 'HK1-2026', 'pending', NOW(), NOW()),
(38, 8, 6, 'HK1-2026', 'pending', NOW(), NOW()),
(39, 9, 7, 'HK1-2026', 'approved', NOW(), NOW()),
(40, 10, 7, 'HK1-2026', 'pending', NOW(), NOW()),
(41, 11, 7, 'HK1-2026', 'pending', NOW(), NOW());

-- 8. ĐIỂM (total_score = CC*10% + GK*30% + CK*60%, làm tròn 1 chữ số; thiếu điểm thì NULL)
INSERT INTO diem (id, student_id, subject_id, semester, attendance_score, midterm_score, final_score, total_score, created_at, updated_at) VALUES
(1, 1, 4, 'HK2-2025', 8.0, 10.0, 8.5, 8.9, NOW(), NOW()),
(2, 1, 3, 'HK2-2025', 9.5, 9.5, 8.5, 8.9, NOW(), NOW()),
(3, 2, 4, 'HK2-2025', 9.5, 5.0, 6.0, 6.1, NOW(), NOW()),
(4, 2, 3, 'HK2-2025', 9.5, 5.5, 4.0, 5.0, NOW(), NOW()),
(5, 3, 4, 'HK2-2025', 7.5, 9.5, 8.0, 8.4, NOW(), NOW()),
(6, 3, 3, 'HK2-2025', 9.0, 4.0, 4.0, 4.5, NOW(), NOW()),
(7, 4, 4, 'HK2-2025', 9.5, 9.0, 7.0, 7.9, NOW(), NOW()),
(8, 4, 3, 'HK2-2025', 9.0, 6.5, 8.0, 7.7, NOW(), NOW()),
(9, 5, 4, 'HK2-2025', 8.5, 8.5, 8.0, 8.2, NOW(), NOW()),
(10, 5, 3, 'HK2-2025', 7.0, 8.0, 6.5, 7.0, NOW(), NOW()),
(11, 6, 4, 'HK2-2025', 7.5, 6.5, 5.0, 5.7, NOW(), NOW()),
(12, 6, 3, 'HK2-2025', 8.5, 9.0, 9.5, 9.3, NOW(), NOW()),
(13, 7, 7, 'HK2-2025', 8.0, 5.0, 6.5, 6.2, NOW(), NOW()),
(14, 7, 8, 'HK2-2025', 8.5, 6.0, 5.5, 6.0, NOW(), NOW()),
(15, 8, 7, 'HK2-2025', 9.5, 5.0, 3.5, 4.6, NOW(), NOW()),
(16, 8, 8, 'HK2-2025', 9.0, 3.5, 2.5, 3.5, NOW(), NOW()),
(17, 9, 9, 'HK2-2025', 9.5, 7.5, 9.0, 8.6, NOW(), NOW()),
(18, 9, 8, 'HK2-2025', 9.0, 7.0, 7.0, 7.2, NOW(), NOW()),
(19, 10, 9, 'HK2-2025', 8.5, 7.5, 6.0, 6.7, NOW(), NOW()),
(20, 10, 8, 'HK2-2025', 9.5, 4.5, 4.0, 4.7, NOW(), NOW()),
(21, 11, 9, 'HK2-2025', 7.0, 5.5, 8.5, 7.5, NOW(), NOW()),
(22, 11, 8, 'HK2-2025', 9.5, 6.5, 4.5, 5.6, NOW(), NOW()),
(23, 12, 8, 'HK2-2025', 8.0, 8.5, 8.5, 8.5, NOW(), NOW()),
(24, 13, 8, 'HK2-2025', 9.5, 5.0, 6.5, 6.4, NOW(), NOW()),
(25, 1, 2, 'HK1-2026', 10.0, 8.5, NULL, NULL, NOW(), NOW()),
(26, 2, 2, 'HK1-2026', 9.5, 6.5, NULL, NULL, NOW(), NOW()),
(27, 3, 2, 'HK1-2026', 10.0, 5.5, NULL, NULL, NOW(), NOW()),
(28, 4, 2, 'HK1-2026', 9.5, 8.5, NULL, NULL, NOW(), NOW()),
(29, 5, 2, 'HK1-2026', 9.0, 7.0, NULL, NULL, NOW(), NOW());

-- 9. ĐIỂM DANH (môn LTMNM01, các buổi thứ Hai)
INSERT INTO diem_danh (id, student_id, subject_id, date, status, created_at, updated_at) VALUES
(2, 1, 2, '2026-10-26', 'absent', NOW(), NOW()),
(3, 2, 2, '2026-10-26', 'absent', NOW(), NOW()),
(4, 3, 2, '2026-10-26', 'late', NOW(), NOW()),
(5, 4, 2, '2026-10-26', 'present', NOW(), NOW()),
(6, 5, 2, '2026-10-26', 'present', NOW(), NOW()),
(7, 1, 2, '2026-11-02', 'present', NOW(), NOW()),
(8, 2, 2, '2026-11-02', 'present', NOW(), NOW()),
(9, 3, 2, '2026-11-02', 'present', NOW(), NOW()),
(10, 4, 2, '2026-11-02', 'present', NOW(), NOW()),
(11, 5, 2, '2026-11-02', 'present', NOW(), NOW()),
(12, 1, 2, '2026-11-09', 'present', NOW(), NOW()),
(13, 2, 2, '2026-11-09', 'present', NOW(), NOW()),
(14, 3, 2, '2026-11-09', 'present', NOW(), NOW()),
(15, 4, 2, '2026-11-09', 'present', NOW(), NOW()),
(16, 5, 2, '2026-11-09', 'absent', NOW(), NOW()),
(17, 2, 2, '2026-11-16', 'present', NOW(), NOW()),
(18, 3, 2, '2026-11-16', 'late', NOW(), NOW()),
(19, 4, 2, '2026-11-16', 'present', NOW(), NOW()),
(20, 5, 2, '2026-11-16', 'present', NOW(), NOW());

-- 10. THÔNG BÁO (user_id = 1 là tài khoản Admin)
INSERT INTO thong_bao (id, user_id, title, content, is_pinned, created_at, updated_at) VALUES
(2, 1, 'Lịch thi giữa kỳ HK1-2026', 'Thi giữa kỳ diễn ra từ ngày 01/12 đến 07/12/2026. Sinh viên xem phòng thi trên bảng tin của khoa và mang theo thẻ sinh viên.', 0, '2026-11-18 08:00:00', '2026-11-18 08:00:00'),
(3, 1, 'Công bố điểm học kỳ 2 năm học 2025-2026', 'Điểm tổng kết HK2-2025 đã được cập nhật. Sinh viên vào mục Bảng điểm để xem và phản hồi trước ngày 30/11/2026 nếu có sai sót.', 0, '2026-11-10 09:30:00', '2026-11-10 09:30:00'),
(4, 1, 'Nhắc nhở chuyên cần', 'Sinh viên vắng quá 20% số buổi của một học phần sẽ không được dự thi cuối kỳ. Vui lòng theo dõi mục Điểm danh thường xuyên.', 0, '2026-11-05 14:00:00', '2026-11-05 14:00:00');

COMMIT;
