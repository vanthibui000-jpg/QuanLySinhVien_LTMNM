<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trường Đại học Công Thương TP.HCM | HUIT</title>
    <meta name="description" content="Giới thiệu Trường Đại học Công Thương TP.HCM (HUIT): lịch sử từ năm 1982, sứ mạng, tầm nhìn, các khoa và viện, thông tin liên hệ.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/huit-emblem.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;700&family=Noto+Serif:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/landing/landing.css') }}" rel="stylesheet">
</head>

<body>
    @php
    // Thông tin lấy từ huit.edu.vn (trang Lịch sử phát triển, Sứ mạng - Tầm nhìn, menu Khoa - Viện), đọc ngày 22/11/2026
    $milestones = [
    ['1982', 'Thành lập', 'Ngày 9/9/1982, Bộ Công nghiệp Thực phẩm ra quyết định thành lập trường đào tạo cán bộ kinh tế kỹ thuật ngành thực phẩm tại TP.HCM.'],
    ['1986', 'Trung học', 'Nâng cấp thành Trường Trung học Công nghiệp Thực phẩm TP.HCM.'],
    ['2001', 'Cao đẳng', 'Nâng cấp thành Trường Cao đẳng Công nghiệp Thực phẩm TP.HCM.'],
    ['2010', 'Đại học', 'Từ ngày 23/2/2010, trở thành Trường Đại học Công nghiệp Thực phẩm TP.HCM.'],
    ['2023', 'Tên mới', 'Từ ngày 1/7/2023, mang tên Trường Đại học Công Thương TP.HCM (HUIT).'],
    ];
    $units = [
    'Công nghệ Cơ khí', 'Công nghệ Điện - Điện tử', 'Công nghệ Hóa học',
    'Công nghệ May và Thời trang', 'Công nghệ Thông tin', 'Công nghệ Thực phẩm',
    'Du lịch và Ẩm thực', 'Giáo dục thể chất và Quốc phòng An ninh', 'Khoa học ứng dụng',
    'Kinh tế và Quản lý công nghiệp', 'Luật', 'Lý luận Chính trị',
    'Ngoại ngữ', 'Quản trị Kinh doanh', 'Sinh học và Môi trường',
    'Tài chính - Kế toán', 'Thương mại',
    ];
    @endphp

    <header class="site-nav">
        <div class="container">
            <a href="{{ route('home') }}" class="wordmark" aria-label="HUIT — Trang chủ">
                <img src="{{ asset('images/huit-wordmark.svg') }}" width="760" height="168"
                    alt="HUIT — Trường Đại học Công Thương TP. Hồ Chí Minh">
            </a>
            <nav aria-label="Điều hướng chính">
                <a href="#su-mang">Đào tạo</a>
                <a href="#lich-su">Lịch sử</a>
                <a href="#khoa-vien">Khoa - Viện</a>
                <a href="#lien-he">Liên hệ</a>
                <a href="{{ route('login') }}" class="btn btn-primary">Cổng Đào tạo</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- Hero: tên trường và ảnh giảng đường -->
        <section class="hero">
            <div class="container grid-12">
                <div class="hero-text">
                    <h1>Trường Đại học Công Thương TP.HCM</h1>
                    <p class="lead">Đại học công lập trực thuộc Bộ Công Thương, đào tạo từ năm 1982.</p>
                    <div class="hero-actions">
                        <a href="#lich-su" class="btn btn-primary">Tìm hiểu về trường</a>
                    </div>
                </div>
                <figure class="shot hero-shot hero-photo">
                    <img src="{{ asset('images/teaching/giang-duong-1.jpg') }}" width="1920" height="1280"
                        alt="Sinh viên ngồi nghe giảng trong giảng đường (ảnh minh họa)" fetchpriority="high">
                </figure>
            </div>
        </section>

        <!-- Sứ mạng và tầm nhìn -->
        <section class="section" id="su-mang">
            <div class="container grid-12 mission">
                <div class="mission-vision">

                    <blockquote>Trở thành đại học nghiên cứu ứng dụng và đổi mới sáng tạo có vị thế trên thế giới, tiên phong trong lĩnh vực Công Thương.</blockquote>
                </div>
                <div class="mission-text">
                    <h3>Mục tiêu đào tạo</h3>
                    <p>Đào tạo nguồn nhân lực có đạo đức, kiến thức và kỹ năng đáp ứng nhu cầu của xã hội; nghiên cứu khoa học, chuyển giao công nghệ và phát triển công nghiệp, thương mại, dịch vụ đa ngành, đa lĩnh vực; thực hiện trách nhiệm xã hội, phục vụ cộng đồng và xã hội.</p>
                </div>
            </div>
        </section>

        <!-- Lịch sử: các mốc -->
        <section class="section" id="lich-su">
            <div class="container grid-12 term-flow">
                <div class="section-head">
                    <h2>Hơn bốn mươi năm, năm lần đổi tên</h2>
                </div>
                <ol class="term-steps timeline">
                    @foreach($milestones as [$year, $title, $text])
                    <li><span class="year">{{ $year }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <!-- Khoa và viện -->
        <section class="section" id="khoa-vien">
            <div class="container">
                <div class="section-head">
                    <h2>Các khoa và viện</h2>
                    <p class="lead">Từ thực phẩm, hóa học, cơ khí đến kinh tế, luật và du lịch.</p>
                </div>
                <ul class="units">
                    @foreach($units as $unit)
                    <li><span class="unit-kind">Khoa</span>{{ $unit }}</li>
                    @endforeach
                    <li><span class="unit-kind">Viện</span>Quốc tế</li>
                    <li><span class="unit-kind">Viện</span>Nghiên cứu chiến lược</li>
                </ul>
            </div>
        </section>

        <!-- Đoạn kết: Cổng Đào tạo cho sinh viên -->
        <section class="close-band">
            <div class="container grid-12">
                <figure class="close-photo">
                    <img src="{{ asset('images/teaching/giang-duong-3.jpg') }}" width="1920" height="1280" loading="lazy"
                        alt="Sinh viên trong một giảng đường (ảnh minh họa)">
                </figure>
                <div class="close-text">
                    <h2>Cổng Đào tạo cho sinh viên</h2>
                    @if($openSemester)
                    <p>{{ $openSemester->name }} đang mở đăng ký môn học. Theo dõi môn học, điểm danh và kết quả học tập tại Cổng Đào tạo.</p>
                    @else
                    <p>Theo dõi môn đã đăng ký, điểm danh và kết quả học tập tại Cổng Đào tạo.</p>
                    @endif
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer" id="lien-he" aria-label="Thông tin trường và liên hệ">
        <div class="container">
            <div class="footer-main">
                <section class="footer-contact-section" aria-labelledby="footer-contact-title">
                    <h2 id="footer-contact-title" class="footer-heading">Thông tin liên hệ</h2>

                    <address class="footer-contact">
                        <div class="footer-contact-item">
                            <i class="bi bi-house-door" aria-hidden="true"></i>
                            <span>Trường Đại học Công Thương TP. Hồ Chí Minh</span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span>140 Lê Trọng Tấn, phường Tây Thạnh, TP.HCM</span>
                        </div>
                        <a class="footer-contact-item" href="tel:+842838163318">
                            <i class="bi bi-telephone" aria-hidden="true"></i><span>0283 8163 318</span>
                        </a>
                        <a class="footer-contact-item" href="mailto:info@huit.edu.vn">
                            <i class="bi bi-envelope" aria-hidden="true"></i><span>info@huit.edu.vn</span>
                        </a>
                        <a class="footer-contact-item" href="https://huit.edu.vn" target="_blank" rel="noopener">
                            <i class="bi bi-globe2" aria-hidden="true"></i><span>huit.edu.vn</span>
                        </a>
                    </address>
                </section>

                <nav class="footer-navigation" aria-labelledby="footer-nav-title">
                    <h2 id="footer-nav-title" class="footer-heading">Khám phá HUIT</h2>
                    <ul class="footer-links">
                        <li><a href="#su-mang">Mục tiêu đào tạo &amp; tầm nhìn</a></li>
                        <li><a href="#lich-su">Lịch sử phát triển</a></li>
                        <li><a href="#khoa-vien">Các khoa &amp; viện</a></li>
                    </ul>
                </nav>

                <section class="footer-map" aria-labelledby="footer-map-title">
                    <div class="footer-map-header">
                        <h2 id="footer-map-title" class="footer-heading">Bản đồ đến trường</h2>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query=140+L%C3%AA+Tr%E1%BB%8Dng+T%E1%BA%A5n%2C+T%C3%A2y+Th%E1%BA%A1nh%2C+TP.HCM"
                            class="footer-map-link" target="_blank" rel="noopener">
                            Mở Google Maps <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                    {{-- Bản đồ địa chỉ 140 Lê Trọng Tấn, dùng mã nhúng từ footer huit.edu.vn. --}}
                    <iframe class="footer-map-frame"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.0624636398747!2d106.62643337487016!3d10.806527989344023!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752be2804c5ea3%3A0x299b8ad71d268338!2zMTQwIEzDqiBUcuG7jW5nIFThuqVuLCBUw6J5IFRo4bqhbmgsIEjhu5MgQ2jDrSBNaW5oIDcwMDAwMCwgVmlldG5hbQ!5e0!3m2!1sen!2ssg!4v1775812934788!5m2!1sen!2ssg&amp;hl=vi"
                        title="Bản đồ Trường Đại học Công Thương TP. Hồ Chí Minh — 140 Lê Trọng Tấn"
                        width="440" height="240" loading="lazy" allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                </section>
            </div>

            <div class="footer-bottom">
                <a href="#" class="footer-back-top">Về đầu trang <i class="bi bi-arrow-up" aria-hidden="true"></i></a>
            </div>
        </div>
    </footer>
</body>

</html>