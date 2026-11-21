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
            <a href="{{ route('home') }}" class="wordmark">
                <img src="{{ asset('images/huit-emblem.svg') }}" alt="" aria-hidden="true">
                HUIT
            </a>
            <nav aria-label="Điều hướng chính">
                <a href="#su-mang">Sứ mạng</a>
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
                        <a href="{{ route('login') }}" class="btn btn-link">Vào Cổng Đào tạo</a>
                    </div>
                    <p class="hero-term"><i class="bi bi-geo-alt" aria-hidden="true"></i> 140 Lê Trọng Tấn, phường Tây Thạnh, TP.HCM</p>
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
                    <h2>Tầm nhìn</h2>
                    <blockquote>Trở thành đại học nghiên cứu ứng dụng và đổi mới sáng tạo có vị thế trên thế giới, tiên phong trong lĩnh vực Công Thương.</blockquote>
                </div>
                <div class="mission-text">
                    <h3>Sứ mạng</h3>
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
                        <li><span class="year">{{ $year }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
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
                        <p>{{ $openSemester->name }} đang mở đăng ký môn học. Đăng nhập để chọn môn, xem điểm danh và bảng điểm.</p>
                    @else
                        <p>Đăng nhập để xem môn đã đăng ký, điểm danh và bảng điểm.</p>
                    @endif
                    <a href="{{ route('login') }}" class="btn btn-on-dark">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer" id="lien-he">
        <div class="container">
            <div class="footer-mast">Trường Đại học Công Thương TP.HCM</div>
            <address class="footer-contact">
                <span><i class="bi bi-geo-alt" aria-hidden="true"></i>140 Lê Trọng Tấn, phường Tây Thạnh, TP.HCM</span>
                <span><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:+842838163318">0283 8163 318</a></span>
                <span><i class="bi bi-envelope" aria-hidden="true"></i><a href="mailto:info@huit.edu.vn">info@huit.edu.vn</a></span>
                <span><i class="bi bi-globe2" aria-hidden="true"></i><a href="https://huit.edu.vn" target="_blank" rel="noopener">huit.edu.vn</a></span>
            </address>
            <p class="footer-legal">&copy; {{ date('Y') }} Trường Đại học Công Thương TP.HCM. Nội dung giới thiệu theo huit.edu.vn.</p>
            <p class="footer-credits" data-credits>
                Ảnh minh họa từ Wikimedia Commons:
                <a href="https://commons.wikimedia.org/wiki/File:Students_listen_to_Doug_Ellin_(5568274458).jpg" target="_blank" rel="noopener">Tulane Public Relations</a> (CC BY 2.0),
                <a href="https://commons.wikimedia.org/wiki/File:HackNY_2012_students_at_NYU_2012-10-01.jpg" target="_blank" rel="noopener">hackNY.org</a> (CC BY-SA 2.0).
            </p>
        </div>
    </footer>
</body>
</html>
