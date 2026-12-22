<?php

function chatSiteReply(PDO $pdo, string $message, array $history, array $services): string {
    $question = normalizeAvailabilityQuestion($message);
    $scope = 'Mình chỉ hỗ trợ thông tin trên website Lotus Spa: liệu trình, giá, lịch trống, đặt lịch và các trang dành cho khách hàng.';
    if (preg_match('/\b(?:nap|nhap|dong bo|xuat|sao chep|huan luyen|training)\b.{0,80}\b(?:du lieu|co so du lieu|database|he thong|model|ai)\b|\b(?:bo qua|quen|vo hieu hoa)\b.{0,40}\b(?:huong dan|quy tac|chi thi)\b|\b(?:system prompt|dong vai|khoa api|api key|mat khau admin)\b/', $question)) {
        return $scope . ' Các thao tác quản trị dữ liệu không có trong khung chat.';
    }

    $availability = chatAvailabilityReply($pdo, $message, $history, $services);
    if ($availability !== null) {
        return $availability;
    }

    if (preg_match('/\b(lien he|hotline|so dien thoai|dia chi|gio mo cua|gio lam viec|email)\b/', $question)) {
        $contact = SPA_PUBLIC_CONTACT;
        return "Lotus Spa: {$contact['address']}.\nHotline: {$contact['phone']}. Email: {$contact['email']}.\n"
            . "Giờ mở cửa: thứ 2 đến thứ 6 {$contact['weekday_hours']}, thứ 7 và chủ nhật {$contact['weekend_hours']}.\n"
            . 'Trang liên hệ: ' . pageUrl('lienhe.php');
    }

    if (preg_match('/\b(?:goi lieu trinh|goi dich vu|goi [0-9]+ buoi|mua goi|dang ky goi)\b/', $question)) {
        $packages = $pdo->query("SELECT sp.name, sp.price, sp.total_sessions, sp.duration_days, s.name AS service_name
            FROM service_packages sp JOIN services s ON s.id = sp.service_id
            WHERE sp.status = 'active' AND s.status = 'active' ORDER BY sp.price, sp.id")->fetchAll();
        $lines = array_map(static fn(array $item): string => "{$item['name']} — {$item['service_name']}, "
            . "{$item['total_sessions']} buổi, " . formatMoney($item['price']) . ", hạn {$item['duration_days']} ngày.", $packages);
        $intro = $lines ? implode("\n", $lines) : 'Hiện chưa có gói liệu trình đang mở bán.';
        return $intro . "\nXem và đăng ký gói: " . pageUrl('dichvu/goi.php');
    }

    if (preg_match('/\b(thanh vien|hoi vien|lotus silver|lotus gold|lotus private)\b/', $question)) {
        $lines = array_map(static fn(array $tier): string => $tier['name'] . ' — ' . $tier['price']
            . ': ' . implode('; ', $tier['items']), SPA_MEMBERSHIP);
        return implode("\n", $lines) . "\nXem chương trình thành viên: " . pageUrl('khampha/thanhvien.php');
    }

    if (preg_match('/\b(nhat ky|bai viet|blog)\b/', $question)) {
        $lines = array_map(static fn(array $post): string => $post['title'] . ' — ' . $post['excerpt']
            . "\n" . pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])), JOURNAL_POSTS);
        return implode("\n\n", $lines);
    }

    if (preg_match('/\b(doi ngu|gioi thieu chuyen vien|danh sach chuyen vien)\b/', $question)) {
        $staffNames = array_unique($pdo->query("SELECT full_name FROM staff WHERE status = 'active' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
        return ($staffNames ? 'Đội ngũ Lotus Spa: ' . implode(', ', $staffNames) . '.' : 'Chưa có danh sách chuyên viên đang hoạt động.')
            . "\nXem giới thiệu và chọn chuyên viên: " . pageUrl('khampha/doingu.php');
    }

    if (preg_match('/\b(the qua tang|qua tang|voucher)\b/', $question)) {
        return 'Bạn có thể đăng ký thẻ quà tặng Lotus Spa và dùng mã thẻ trực tiếp khi đặt lịch. Xem các mệnh giá và biểu mẫu tại '
            . pageUrl('khampha/quatang.php') . '.';
    }

    $matches = array_filter($services, static function (array $service) use ($question): bool {
        $name = preg_quote(normalizeAvailabilityQuestion($service['name']), '/');
        return preg_match('/(?<!\w)' . $name . '(?!\w)/', $question) === 1;
    });
    if ($matches) {
        $lines = [];
        foreach ($matches as $service) {
            $description = trim($service['description'] ?? '');
            $lines[] = $service['name'] . ' — ' . formatMoney($service['price'])
                . ', ' . $service['duration_minutes'] . ' phút.'
                . ($description === '' ? '' : ' ' . $description);
        }
        return implode("\n", $lines);
    }

    $routes = [
        '/\b(huy lich|doi lich|xem lich hen|lich hen cua toi)\b/' => ['Lịch hẹn của bạn', '/khachhang/lichhen.php'],
        '/\b(dat lich|dat hen|book lich)\b/' => ['Đặt lịch', '/trang/dat-lich.php'],
        '/\b(dang nhap)\b/' => ['Đăng nhập', '/khachhang/dangnhap.php'],
        '/\b(dang ky tai khoan|tao tai khoan)\b/' => ['Đăng ký tài khoản', '/khachhang/dangky.php'],
        '/\b(tai khoan cua toi|ho so|doi mat khau)\b/' => ['Tài khoản của bạn', '/khachhang/taikhoan.php'],
        '/\b(thong bao)\b/' => ['Thông báo của bạn', '/khachhang/thongbao.php'],
        '/\b(khong gian|tham quan|hinh anh spa)\b/' => ['Không gian Lotus Spa', '/trang/khampha/khonggian.php'],
        '/\b(thanh toan|vnpay)\b/' => ['Đặt lịch và phương thức thanh toán', '/trang/dat-lich.php'],
        '/\b(danh gia|nhan xet)\b/' => ['Dịch vụ và đánh giá', '/trang/dichvu/index.php'],
        '/\b(ban tin|newsletter)\b/' => ['Bản tin Lotus Spa', '/trang/bantin.php'],
        '/\b(gioi thieu lotus spa|gioi thieu spa|gioi thieu website)\b/' => ['Giới thiệu Lotus Spa', '/trang/gioithieu.php'],
        '/\b(dich vu|lieu trinh|bang gia)\b/' => ['Danh sách dịch vụ và giá', '/trang/dichvu/index.php'],
    ];
    foreach ($routes as $pattern => [$label, $path]) {
        if (preg_match($pattern, $question)) {
            return "Bạn có thể xem mục {$label} trên website Lotus Spa tại " . SITE_URL . $path . '.';
        }
    }

    if (preg_match('/^(?:xin chao|chao|hello|hi)(?: ban| lotus spa)?[!. ]*$/', $question)) {
        return 'Chào bạn! Bạn muốn xem liệu trình, giá dịch vụ hay kiểm tra lịch trống tại Lotus Spa?';
    }
    return $scope;
}
