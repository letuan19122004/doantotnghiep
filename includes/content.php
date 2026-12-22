<?php
/**
 * Nội dung tĩnh cho giao diện public (hình ảnh, gói liệu trình, nhật ký...)
 */

const SPA_PUBLIC_CONTACT = [
    'address' => '123 Đường Hoa Sen, Quận 1, TP. Hồ Chí Minh',
    'phone' => '1900 1234',
    'email' => 'cskh@spa.vn',
    'weekday_hours' => '08:00 — 21:00',
    'weekend_hours' => '09:00 — 21:00',
];

const SPA_IMG = [
    'hero'        => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef',
    'hero_inner'  => 'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2',
    'about'       => 'https://images.unsplash.com/photo-1515377905703-c4788e51af15',
    'about2'      => 'https://images.unsplash.com/photo-1507652313519-d4e9174996dd',
    'ritual'      => 'https://tse1.mm.bing.net/th/id/OIP.rXDOEcqi-ss5YgFsopUlLQHaEK?r=0&rs=1&pid=ImgDetMain&o=7&rm=3',
    'tea'         => 'https://images.unsplash.com/photo-1556679343-c7306c197c82',
    'pool'        => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874',
    'gold'        => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2',
    'nails'       => 'https://images.unsplash.com/photo-1610992015732-2449b76344bc',
    'couple'      => 'https://www.vintage-hotels.com/wp-content/uploads/2022/09/Couples-Spa-Day-1024x681.jpg',
    'aroma'       => 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108',
    'stone'       => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874',
    'facial'      => 'https://images.unsplash.com/photo-1570172616993-54ff1e5f4d8a',
    'body'        => 'https://images.unsplash.com/photo-1519824145371-296894a0daa9',
    'bath'        => 'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
    'towels'      => 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8',
    'lotus'       => 'https://images.unsplash.com/photo-1502780402662-acc0191714e0',
    'gallery1'    => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef',
    'gallery2'    => 'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2',
    'gallery3'    => 'https://images.unsplash.com/photo-1515377905703-c4788e51af15',
    'gallery4'    => 'https://images.unsplash.com/photo-1570172616993-54ff1e5f4d8a',
    'gallery5'    => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874',
    'gallery6'    => 'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
    'gallery7'    => 'https://images.unsplash.com/photo-1519823551278-64ac92734f1b',
    'gallery8'    => 'https://images.unsplash.com/photo-1507652313519-d4e9174996dd',
    'gallery9'    => 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8',
    'booking'     => 'https://images.unsplash.com/photo-1596178065887-1198b6148b7b',
];

const SPA_MEMBERSHIP = [
    [
        'name'  => 'Lotus Silver',
        'price' => '1.200.000đ / năm',
        'perk'  => 'Dành cho khách ghé định kỳ',
        'items' => ['Giảm 10% mọi dịch vụ', 'Sinh nhật tặng 1 facial cơ bản', 'Ưu tiên đổi lịch 12 giờ', 'Newsletter liệu trình theo mùa'],
    ],
    [
        'name'  => 'Lotus Gold',
        'price' => '3.900.000đ / năm',
        'perk'  => 'Được yêu thích nhất',
        'featured' => true,
        'items' => ['Giảm 18% + 2 liệu trình Signature', 'Phòng ưu tiên giờ vàng', 'Tặng 1 thẻ quà 500.000đ', 'Chuyên viên cố định theo hồ sơ da', 'Invite đêm Private Ritual'],
    ],
    [
        'name'  => 'Lotus Private',
        'price' => '9.800.000đ / năm',
        'perk'  => 'Trải nghiệm concierge',
        'items' => ['Giảm 25% toàn bộ menu', '4 buổi Private Couple / năm', 'Đón tiễn trong bán kính 8km', 'Hồ sơ da & liệu trình cá nhân hoá', 'Đường dây concierge 24/7'],
    ],
];

const SPA_TESTIMONIALS = [
    [
        'name' => 'Lan Phương',
        'role' => 'Thành viên Gold · 3 năm',
        'text' => 'Không gian im đến mức nghe được hơi thở của mình. Gold facial khiến da căng mướt suốt cả tuần họp. Lotus là nơi tôi “tắt máy”.',
    ],
    [
        'name' => 'Minh Khang',
        'role' => 'Massage trị liệu',
        'text' => 'Hot stone của anh Huy giải được cơn đau cổ sau 10 tiếng laptop. Không có nhạc ồn, không upsell — đúng chất spa trị liệu.',
    ],
    [
        'name' => 'Ngọc Hà',
        'role' => 'Private Couple',
        'text' => 'Đặt phòng đôi cho kỷ niệm cưới. Sen tươi, khăn thêu, trà Ô long. Chồng tôi vốn không thích spa mà ngồi im đến phút cuối.',
    ],
    [
        'name' => 'Thuỳ Dương',
        'role' => 'Chăm sóc da · Bridal',
        'text' => 'Liệu trình cô dâu 3 buổi trước ngày trọng đại. Makeup artist khen da “glass skin”. Đội ngũ nhớ cả loại kem tôi dị ứng.',
    ],
];

const SPA_GALLERY = [
    ['key' => 'gallery1', 'label' => 'Phòng thư giãn khoáng'],
    ['key' => 'gallery2', 'label' => 'Liệu trình hot stone'],
    ['key' => 'gallery3', 'label' => 'Góc hương liệu'],
    ['key' => 'gallery4', 'label' => 'Chăm sóc da mặt'],
    ['key' => 'gallery5', 'label' => 'Massage trị liệu'],
    ['key' => 'gallery6', 'label' => 'Phòng tắm thảo mộc'],
    ['key' => 'gallery7', 'label' => 'Nghi thức chào đón'],
    ['key' => 'gallery8', 'label' => 'Nến & đá muối'],
    ['key' => 'gallery9', 'label' => 'Không gian khăn lanh'],
];

const SPA_TIMELINE = [
    ['year' => '2016', 'title' => 'Khởi nguồn', 'text' => 'Lotus mở căn phòng đầu tiên trên Đường Hoa Sen với 2 giường và một vườn sen nhỏ.'],
    ['year' => '2019', 'title' => 'Maison', 'text' => 'Chuyển về biệt thự 3 tầng, bổ sung khoáng lạnh, phòng couple và phòng trà.'],
    ['year' => '2022', 'title' => 'Liệu trình vàng', 'text' => 'Ra mắt Gold Ritual — kết hợp vàng 24K, tảo biển Nha Trang và đá nóng Himalaya.'],
    ['year' => '2026', 'title' => 'Concierge', 'text' => 'Lotus Private: hồ sơ da cá nhân, đón tiễn, và trợ lý AI hỗ trợ đặt lịch 24/7.'],
];

const JOURNAL_POSTS = [
    [
        'slug'  => 'nghi-thuc-sen-buoi-sang',
        'title' => 'Nghi thức sen buổi sáng: 12 phút trước khi thành phố thức',
        'date'  => '2026-08-12',
        'tag'   => 'Ritual',
        'image' => 'lotus',
        'excerpt' => 'Một nghi thức ngắn với trà sen, hơi nước và dầu trầm — giúp hệ thần kinh hạ nhiệt trước ngày dài.',
        'body'  => '<p>Trước 8 giờ sáng, Maison chưa mở cửa cho khách walk-in. Đó là lúc các chuyên viên pha trà sen Huế, làm ấm khăn lanh và nhỏ một giọt dầu trầm vào đá muối.</p><p>Bạn không cần 90 phút. Mười hai phút cũng đủ: rửa mặt bằng nước ấm, xoa dầu lên huyệt thái dương, hít vào bốn nhịp, thở ra sáu nhịp. Sen không trị liệu da — sen trị liệu nhịp thở.</p><p>Khi đặt Ritual Signature buổi sáng, chúng tôi giữ phòng im hơn 30% so với khung giờ chiều. Không nhạc beat, chỉ có tiếng nước và gió qua giếng trời.</p>',
    ],
    [
        'slug'  => 'da-sau-mua-nang',
        'title' => 'Phục hồi da sau mùa nắng: peel sinh học thay vì tẩy mạnh',
        'date'  => '2026-07-28',
        'tag'   => 'Chăm sóc da',
        'image' => 'facial',
        'excerpt' => 'Nắng Sài Gòn làm hàng rào da mỏng. Peel enzyme đu đủ + rau má giúp bong nhẹ mà không tăng nhạy cảm.',
        'body'  => '<p>Tẩy da chết hạt và retinol mạnh sau kỳ nghỉ biển thường khiến da đỏ, rát, tăng sắc tố. Lotus dùng peel enzyme (đu đủ, dứa) kết hợp rau má và panthenol.</p><p>Liệu trình 45 phút: làm sạch dầu, chiếu ánh sáng vàng, đắp mặt nạ sinh học, kết thúc bằng kem phục hồi hàng rào. Không kim, không lăn, không downtime.</p><p>Nên cách 10–14 ngày/lần trong 6 tuần đầu mùa thu. Kết hợp kem chống nắng vật lý SPF50 — chúng tôi tư vấn đúng loại theo undertone da bạn.</p>',
    ],
    [
        'slug'  => 'hot-stone-va-giac-ngu',
        'title' => 'Vì sao đá nóng Himalaya giúp ngủ sâu hơn massage dầu',
        'date'  => '2026-07-04',
        'tag'   => 'Massage',
        'image' => 'stone',
        'excerpt' => 'Nhiệt ổn định từ đá bazan giữ cơ giãn lâu hơn dầu lạnh, kích hoạt thần kinh phó giao cảm.',
        'body'  => '<p>Massage dầu thư giãn da nhưng nhiệt tan nhanh. Đá bazan Himalaya giữ nhiệt 40–42°C, truyền vào lớp cơ sâu quanh vai, thắt lưng — nơi dân văn phòng tích tụ cortisol.</p><p>Sau 75 phút hot stone, nhịp tim giảm trung bình 8–12 nhịp. Nhiều khách của Lotus ngủ ngay trên giường trị liệu. Chúng tôi để phòng tối 10 phút cuối, không đánh thức đột ngột.</p><p>Không nên dùng đá nóng nếu bạn đang sốt, mang thai ba tháng đầu, hoặc có vấn đề tim mạch — hãy nói với chuyên viên khi đặt lịch.</p>',
    ],
    [
        'slug'  => 'qua-tang-khong-vo-lo',
        'title' => 'Thẻ quà Lotus: món quà không cần đoán size, màu, mùi',
        'date'  => '2026-06-18',
        'tag'   => 'Quà tặng',
        'image' => 'tea',
        'excerpt' => 'Một phong thư ép kim, một mã số, và quyền chọn liệu trình — thay cho bó hoa tàn sau ba ngày.',
        'body'  => '<p>Sinh nhật, thôi nôi, closing deal, xin lỗi. Thẻ quà Lotus được in trên giấy cotton, ép kim vàng nhạt, bỏ trong hộp gỗ thông. Người nhận tự chọn ngày, chuyên viên, liệu trình.</p><p>Mệnh giá 500.000đ, 1.500.000đ hoặc 3.000.000đ. Có thể dùng cộng dồn. Thời hạn 12 tháng. Giao trong nội thành HCM trong 4 giờ (khung 10:00–18:00).</p><p>Nếu muốn, chúng tôi viết tay lời chúc theo giọng bạn — không template.</p>',
    ],
];
