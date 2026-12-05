# Cổng Đào tạo – Website Quản lý Sinh viên HUIT

Đồ án môn Lập trình mã nguồn mở: website quản lý sinh viên, lớp, môn học, đăng ký học phần, điểm danh và điểm cho Trường Đại học Công Thương TP.HCM (HUIT). Viết bằng Laravel 12.

Hệ thống có ba vai trò:

- **Quản trị viên (Phòng Đào tạo)** quản lý danh mục và tài khoản giảng viên, mở lớp học phần, phân công, duyệt đăng ký, duyệt và công bố điểm, xử lý ngoại lệ và xuất báo cáo.
- **Giảng viên** xem lịch dạy và danh sách lớp phụ trách, điểm danh theo buổi, gửi thông báo cho lớp, nhập điểm nháp và gửi Phòng Đào tạo duyệt.
- **Sinh viên** đăng ký môn trong học kỳ đang mở, xem thời khóa biểu, điểm danh, bảng điểm, GPA và thông báo.

## Chức năng

| Nhóm | Quản trị viên | Giảng viên | Sinh viên |
|---|---|---|---|
| Tài khoản và danh mục | Quản lý khoa, lớp hành chính, môn học, sinh viên và giảng viên | Đăng nhập vào cổng giảng viên | Cập nhật hồ sơ, đổi mật khẩu |
| Học kỳ và lớp học phần | Mở hoặc khóa đăng ký, tạo lớp, cấu hình lịch và sĩ số, phân công giảng dạy | Xem lịch dạy và các lớp được phân công | Xem lớp đang mở và thời khóa biểu |
| Đăng ký học phần | Thêm, duyệt, chuyển hoặc hủy theo điều kiện hồ sơ | Xem danh sách đã duyệt | Đăng ký lớp, theo dõi trạng thái, hủy khi chờ duyệt |
| Điểm danh | Xem thống kê, điều chỉnh kèm lý do | Điểm danh theo buổi và theo dõi chuyên cần của lớp | Xem lịch sử và cảnh báo cá nhân |
| Bảng điểm | Duyệt, trả lại, công bố, sửa điểm đã công bố kèm lý do | Nhập nháp, gửi duyệt, yêu cầu sửa điểm công bố | Xem điểm đã công bố, GPA và tín chỉ tích lũy |
| Thông báo và báo cáo | Đăng thông báo chung, xuất Excel tổng hợp | Gửi thông báo và theo dõi lớp | Xem thông báo và xuất bảng điểm cá nhân |

Mã sinh viên do hệ thống cấp tự động theo khoa: CNTT `200123xxxx`, Kinh tế `200112xxxx`, Công nghệ thực phẩm `200331xxxx`, Công nghệ hóa học `200322xxxx`, Ngoại ngữ `200231xxxx`. Mã lớp chỉ gồm chữ in hoa.

Khách chưa đăng nhập vào `/` sẽ thấy trang giới thiệu trường (lịch sử, sứ mạng, tầm nhìn, các khoa và viện).

## Công nghệ

- PHP 8.2+, Laravel 12, Blade, Eloquent ORM
- MySQL / MariaDB (XAMPP)
- Bootstrap 5.3, Bootstrap Icons, Chart.js
- PhpSpreadsheet (xuất Excel)
- PHPUnit (SQLite trong bộ nhớ theo cấu hình mặc định)

## Cơ sở dữ liệu

| Bảng | Nội dung |
|---|---|
| `tai_khoan` | Tài khoản đăng nhập, vai trò `admin` / `lecturer` / `student` |
| `giang_vien` | Hồ sơ, mã giảng viên, khoa và tài khoản đăng nhập |
| `lop_hoc_phan` | Lần mở môn trong một học kỳ, giảng viên phụ trách, lịch, sĩ số và trạng thái bảng điểm |
| `buoi_hoc` | Ngày học theo lớp học phần |
| `nhat_ky_lop_hoc_phan` | Lịch sử phân công, đăng ký, duyệt và điều chỉnh điểm |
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

- 5 khoa, 8 học kỳ (HK1 đang mở đăng ký), 113 học phần chương trình khung ngành CNTT, 16 lớp CNTT và 900 sinh viên khi chạy seeder trên cơ sở dữ liệu mới.
- Dữ liệu demo cho lớp CNTT02 và CNTT03 trong HK1 gồm đăng ký môn theo ca giảng viên, điểm danh và bảng điểm. Lớp CNTT02 có đủ 3 cột điểm, lớp CNTT03 chưa có điểm cuối kỳ.

Thay cho `--seed`, có thể import `database/sql/du_lieu_mau.sql` (chỉ gồm lệnh INSERT INTO) sau khi chạy `php artisan migrate`.

## Tài khoản trên bản local

Quản trị viên có thể tạo tài khoản giảng viên và sinh viên, sau đó phân công lớp học phần trong Cổng Quản trị. Giảng viên và sinh viên đăng nhập bằng email của tài khoản được cấp.

Ở môi trường `local`, có thể bật nút đăng nhập nhanh trên `localhost` hoặc `127.0.0.1` bằng cách đặt cặp `LOCAL_LOGIN_<VAI_TRÒ>_EMAIL` và `LOCAL_LOGIN_<VAI_TRÒ>_PASSWORD` trong `.env`. Thay `<VAI_TRÒ>` bằng `ADMIN`, `LECTURER` hoặc `STUDENT`.

Sidebar Cổng Giảng viên có các mục Tổng quan, Lịch dạy, Danh sách lớp, Điểm danh, Bảng điểm và Thông báo. Các lớp có nhãn **Mẫu Git** trong bản local được liên kết từ `database/sql/du_lieu_mau.sql` của commit `78a6c3a`. Trạng thái công bố của các lớp này giữ khả năng xem điểm như dữ liệu gốc.

### Dữ liệu vận hành HK1 khóa CNTT 2026

Chạy `php artisan migrate` và `php artisan db:seed --class=FirstSemesterOperationsSeeder` trên MySQL local đã có chương trình khung, phân công và hồ sơ sinh viên. Seeder giữ lượt đăng ký, điểm và điểm danh có sẵn. Các ca cũ đủ điều kiện được gắn vào lớp để giảng viên tra cứu. Seeder bổ sung lớp đã xếp cho tân sinh viên, lịch học, phòng, lịch thi, điểm danh, bảng điểm và thông báo mô phỏng. Các tài khoản giảng viên mới dùng địa chỉ đăng nhập local `@congdaotao.test`. Quản trị viên cấp mật khẩu riêng tại **Giảng viên → Sửa**.

Nguồn tham khảo gồm [thời khóa biểu và danh sách lớp mở HK1](https://sinhvien.huit.edu.vn/sinh-vien/tin-tuc/thoi-khoa-bieu-du-kien-hoc-ky-1-nam-hoc-2026-2026-he-dai-hoc-chinh-quy.html?pIDDanhMuc=426), [nhân sự Khoa CNTT](https://fit.huit.edu.vn/gioi-thieu/nhan-su-cac-bo-mon) và [thông báo thi cuối kỳ đợt 2](https://sinhvien.huit.edu.vn/sinh-vien/tin-tuc/thong-bao-ve-viec-to-chuc-thi-cuoi-ky-hoc-ky-1-nam-hoc-2026-2027-dot-2-he-dai-hoc-chinh-quy.html?pIDDanhMuc=426). Giờ và phòng thi cá nhân trong bộ dữ liệu mô phỏng dành cho bản local.

### Quy tắc lớp học phần

- Một giảng viên phụ trách mỗi lớp. Quản trị viên có thể đổi phân công kèm lý do. Môn, kỳ và lịch học được khóa khi lớp đã có đăng ký.
- Mỗi lớp dùng một khung tiết cố định theo tuần. Giảng viên điểm danh các đăng ký đã duyệt trong vòng 7 ngày sau buổi học. Cảnh báo tính khi số lượt vắng vượt 20% số buổi đã điểm danh, đi muộn vẫn tính đi học. Quản trị viên điều chỉnh kèm lý do.
- Điểm tổng kết áp dụng tỷ trọng 10% chuyên cần, 30% giữa kỳ, 60% cuối kỳ. Cần đủ ba đầu điểm cho toàn bộ sinh viên đã duyệt để gửi bảng điểm. Bảng điểm đi qua Nháp → Chờ duyệt → Đã duyệt → Đã công bố. Sau công bố, điều chỉnh của quản trị viên ghi giá trị trước, sau và lý do.
- Quản trị viên có thể chuyển hoặc hủy đăng ký của lớp đang ở trạng thái nháp khi chưa có điểm hoặc điểm danh. Chuyển giữa hai lớp cùng môn và học kỳ.
- Khi nâng bản local có dữ liệu cũ, chạy `php artisan migrate`. Các bản ghi cũ vẫn hiển thị theo dữ liệu hiện có. Trong trang chi tiết **Lớp học phần**, quản trị viên có thể liên kết đăng ký cũ cùng môn và kỳ đã đối soát, miễn là đăng ký chưa có lịch sử điểm hoặc điểm danh.

### Đăng ký theo đợt

Trong **Quản lý học kỳ → Đợt đăng ký**, Phòng Đào tạo bật chế độ theo lớp học phần và cấu hình đợt chính, đợt bổ sung, đợt rút theo giờ Việt Nam. Có thể giới hạn một đợt theo năm nhập học. Học kỳ đầu có thể để trống lịch tự đăng ký và xếp lớp cho sinh viên từ mục **Lớp học phần**. Quy trình và điều kiện tham chiếu [Quyết định 5199/QĐ-DCT, Điều 18–19](https://huit.edu.vn/thong-bao/quyet-dinh-so-5199qd-dct-ve-viec-ban-hanh-quy-che-dao-tao-dai-hoc-theo-he-thong-tin-chi-ap-dung-tu-nam-2026) và [Thông báo đăng ký HK2 năm học 2026–2027](https://ts.huit.edu.vn/thong-bao/thong-bao-ve-viec-dang-ky-hoc-phan-hoc-ky-ii-nam-hoc-2026-2027-he-dai-hoc-chinh-quy).

- Đợt chính cho thêm hoặc hủy lớp, đợt bổ sung chỉ cho thêm. Hệ thống giữ chỗ ngay khi đăng ký hợp lệ, kiểm tra trùng môn, trùng tiết, sĩ số, tiên quyết và giới hạn tín chỉ đã cấu hình. Học lại và cải thiện điểm đi qua cùng luồng nếu môn có lớp trong kỳ khác.
- Quản trị viên có thể hủy lớp chưa có buổi học hoặc bảng điểm. Các lượt đăng ký được lưu trong lịch sử và sinh viên có thể chọn lớp khác khi có đợt phù hợp. Khi lớp đầy, chưa mở hoặc có vướng mắc, sinh viên có thể gửi nhu cầu để Phòng Đào tạo tổng hợp và phản hồi. Đây là kênh hỗ trợ của dự án, không giữ chỗ tự động. [Cách HUIT tiếp nhận nhu cầu đối với học phần chưa mở lớp](https://pdaotao.huit.edu.vn/thong-bao/thoi-khoa-bieu-du-kien-va-danh-sach-cac-hoc-phan-co-mo-trong-hk2-2026-2027-trinh-do-dai-hoc).
- Điều kiện cá nhân và xác nhận học phí được Phòng Đào tạo nhập sau khi đối soát. Mức tín chỉ tối thiểu được hiển thị để sinh viên theo dõi. Học phần tiên quyết được nhập ở danh mục môn học theo chương trình được duyệt.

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
