# Cổng Đào tạo – Website Quản lý Sinh viên HUIT

Đồ án môn Lập trình mã nguồn mở: website quản lý sinh viên, lớp, môn học, đăng ký học phần, điểm danh và điểm cho Trường Đại học Công Thương TP.HCM (HUIT). Viết bằng Laravel 12.

Hệ thống có hai vai trò:

- **Quản trị viên (Phòng Đào tạo)** quản lý danh mục, mở hoặc khóa học kỳ, duyệt đăng ký, điểm danh, nhập điểm và xuất báo cáo Excel.
- **Sinh viên** đăng ký môn trong học kỳ đang mở, xem thời khóa biểu, điểm danh, bảng điểm, GPA và thông báo.

## Chức năng

| Nhóm | Quản trị viên | Sinh viên |
|---|---|---|
| Tài khoản | Đăng nhập, phân quyền theo vai trò | Đăng nhập, cập nhật hồ sơ, đổi mật khẩu |
| Danh mục | Khoa, lớp, sinh viên, môn học (CRUD, tìm kiếm, phân trang) | |
| Học kỳ | Tạo học kỳ, mở/khóa đăng ký (mở học kỳ mới thì học kỳ cũ tự khóa) | |
| Đăng ký học phần | Duyệt đăng ký (chờ duyệt → đã duyệt), thêm hoặc xóa đăng ký | Đăng ký môn của học kỳ đang mở, chọn giảng viên, hệ thống chặn trùng tiết; hủy khi còn chờ duyệt |
| Lịch học | Khung tiết HUIT (tiết 1–16, thứ 2–7), mỗi môn nhiều giảng viên dạy lệch buổi | Trang thời khóa biểu theo tuần |
| Điểm danh | Điểm danh theo buổi, cảnh báo sinh viên vắng quá 20% số buổi | Xem lịch sử điểm danh, tỷ lệ chuyên cần |
| Điểm | Nhập điểm cả lớp; tổng kết = 10% chuyên cần + 30% giữa kỳ + 60% cuối kỳ; điểm chữ A–F | Bảng điểm, GPA hệ 4 và hệ 10, tín chỉ tích lũy |
| Thông báo | Đăng, ghim thông báo | Xem thông báo |
| Báo cáo | Xuất danh sách sinh viên và bảng điểm ra Excel (.xlsx) | Xuất bảng điểm cá nhân ra Excel |

Mã sinh viên do hệ thống cấp tự động theo khoa: CNTT `200123xxxx`, Kinh tế `200112xxxx`, Công nghệ thực phẩm `200331xxxx`, Công nghệ hóa học `200322xxxx`, Ngoại ngữ `200231xxxx`. Mã lớp chỉ gồm chữ in hoa.

Khách chưa đăng nhập vào `/` sẽ thấy trang giới thiệu trường (lịch sử, sứ mạng, tầm nhìn, các khoa và viện).

## Công nghệ

- PHP 8.2+, Laravel 12, Blade, Eloquent ORM
- MySQL / MariaDB (XAMPP)
- Bootstrap 5.3, Bootstrap Icons, Chart.js
- PhpSpreadsheet (xuất Excel)
- PHPUnit (14 bài test chạy trên SQLite trong bộ nhớ)

## Cơ sở dữ liệu

| Bảng | Nội dung |
|---|---|
| `tai_khoan` | Tài khoản đăng nhập, vai trò `admin` / `student` |
| `khoa` | Khoa, số thứ tự mã sinh viên cuối cùng đã cấp |
| `lop_hoc` | Lớp, thuộc một khoa |
| `sinh_vien` | Hồ sơ sinh viên, thuộc một lớp và một tài khoản |
| `hoc_ky` | Học kỳ, trạng thái mở đăng ký |
| `mon_hoc` | Học phần: tín chỉ, số tiết lý thuyết/thực hành, học kỳ, lịch học, giảng viên |
| `dang_ky_mon_hoc` | Đăng ký học phần: học kỳ, giảng viên, thứ và tiết học, trạng thái duyệt |
| `diem_danh` | Điểm danh theo buổi |
| `diem` | Điểm chuyên cần, giữa kỳ, cuối kỳ và tổng kết |
| `thong_bao` | Thông báo, có thể ghim |

## Cài đặt

Yêu cầu: PHP 8.2+, Composer, MySQL (ví dụ XAMPP).

```bash
git clone https://github.com/vanthibui000-jpg/QuanLySinhVien_LTMNM.git
cd QuanLySinhVien_LTMNM
composer install
cp .env.example .env
php artisan key:generate
```

Tạo database rỗng `qlsinhvien_lophoc` (utf8mb4) trong phpMyAdmin. File `.env.example` đã đặt sẵn kết nối XAMPP mặc định; nếu MySQL của bạn khác thì sửa trong `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=qlsinhvien_lophoc
DB_USERNAME=root
DB_PASSWORD=
```

Tạo bảng, nạp dữ liệu mẫu và chạy:

```bash
php artisan migrate --seed
php artisan serve
```

Mở http://127.0.0.1:8000.

Dữ liệu mẫu gồm:

- 5 khoa, 8 học kỳ (HK1 đang mở đăng ký), 106 học phần chương trình khung ngành CNTT, 16 lớp CNTT, 901 sinh viên.
- Dữ liệu demo cho lớp CNTT01–CNTT03 (121 sinh viên) trong HK1: đăng ký môn theo ca giảng viên không trùng tiết (một phần còn chờ duyệt), điểm danh hằng tuần từ đầu học kỳ, điểm của lớp CNTT01–CNTT02 đủ 3 cột, lớp CNTT03 chưa có điểm cuối kỳ. Một số sinh viên vắng quá 20% để hiện cảnh báo chuyên cần.

Thay cho `--seed`, có thể import `database/sql/du_lieu_mau.sql` (chỉ gồm lệnh INSERT INTO) sau khi chạy `php artisan migrate`.

## Tài khoản dùng thử

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@gmail.com` | `Admin@123` |
| Sinh viên (MSSV 2001230001, lớp CNTT01) | `student@gmail.com` | `Student@123` |
| Sinh viên lớp CNTT02–CNTT16 | `<MSSV>@huit.edu.vn`, từ `2001230002@huit.edu.vn` đến `2001230901@huit.edu.vn` | `Student@123` |

Trang đăng nhập có nút điền sẵn hai tài khoản đầu để tiện demo.

## Chạy test

```bash
php artisan test
```

Test dùng SQLite trong bộ nhớ (cấu hình trong `phpunit.xml`), không ảnh hưởng database MySQL.

## Cấu trúc chính

```
app/Http/Controllers   Controller cho từng chức năng
app/Http/Middleware    RoleMiddleware phân quyền admin / student
app/Models             Model Eloquent (Grade tính điểm chữ và GPA, Attendance tính cảnh báo vắng)
app/Support            ExcelExporter (xuất .xlsx), StudentNumber (cấp mã sinh viên)
database/migrations    Cấu trúc bảng
database/seeders       Dữ liệu mẫu
resources/views        Giao diện Blade
public/css             university.css (giao diện hệ thống), landing/ (trang giới thiệu)
tests/Feature          Test đăng ký học phần, học kỳ, mã sinh viên và mã lớp
```

## Ghi chú

- Màu và logo theo Bộ nhận diện thương hiệu HUIT 2023. Nội dung trang giới thiệu lấy từ huit.edu.vn.
- Ảnh giảng đường là ảnh minh họa từ Wikimedia Commons, ghi nguồn ở chân trang.
