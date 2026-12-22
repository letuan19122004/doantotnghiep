# Đối chiếu chức năng và mã nguồn

PHP thuần, mỗi tệp điểm vào đồng thời xử lý hoặc kết xuất. Không có controller/model độc lập theo framework. Cột xử lý và dữ liệu chỉ các hàm và bảng dữ liệu thật thay cho lớp giả định.

| UC | Tên chức năng | Tác nhân | Route / giao diện | Hàm xử lý | Bảng dữ liệu |
| --- | --- | --- | --- | --- | --- |
| UC01 | Tra cứu danh mục và chi tiết dịch vụ | Khách truy cập, khách hàng | trang/dichvu/index.php; trang/dichvu/chitiet.php | PDO, truy vấn danh mục, đánh giá; includes/content.php | service_categories, services, service_reviews, staff_services, staff |
| UC02 | Đăng ký và xác thực tài khoản | Khách truy cập | khachhang/dangky.php; trang/xac-thuc-otp.php | startEmailOTP, checkOTP, password_hash, sendSpaMail | customers, email_logs |
| UC03 | Đăng nhập bằng mật khẩu và OTP | Khách hàng | khachhang/dangnhap.php; trang/xac-thuc-otp.php | password_verify, checkOTP, safeRedirectUrl | customers, email_logs |
| UC04 | Đăng nhập bằng Google | Khách truy cập | khachhang/google_login.php; khachhang/google_callback.php; khachhang/google_setup_phone.php | includes/google_oauth.php | customers |
| UC05 | Quản lý hồ sơ và ảnh đại diện | Khách hàng | khachhang/taikhoan.php; khachhang/sua-avatar.php | currentCustomerId, verifyCsrf, getCustomerAvatarUrl | customers, appointments, customer_packages, email_logs |
| UC06 | Tra cứu chuyên viên và giờ khả dụng | Khách truy cập, khách hàng, nhân viên quản trị | api/get_staff.php; api/check_availability.php | getEligibleStaffForService, getAvailableSlots, getAggregatedAvailableSlots | services, staff, staff_services, staff_schedule, staff_time_off, appointments |
| UC07 | Tạo lịch trực tuyến | Khách hàng | trang/dat-lich.php; api/book_appointment.php | lockAppointmentStaff, pickBestAvailableStaff, getAvailableSlots, notifyBookingCreated | appointments, services, staff_services, staff_schedule, staff_time_off, customers, vouchers, gift_cards, customer_packages |
| UC08 | Áp dụng mã giảm giá hoặc thẻ quà | Khách hàng | api/check_promo.php; api/book_appointment.php | evaluatePromoCode, consumePromoCode | vouchers, gift_cards, appointments |
| UC09 | Đăng ký và sử dụng gói liệu trình | Khách hàng, nhân viên quản trị | trang/dichvu/goi.php; api/book_appointment.php; admin/packages.php | PDO, transaction, SELECT FOR UPDATE | service_packages, customer_packages, appointments |
| UC10 | Xem và dời lịch hẹn | Khách hàng | khachhang/lichhen.php | canCustomerModifyAppointment, lockAppointmentStaff, getAvailableSlots, notifyRescheduled | appointments, services, staff, email_logs |
| UC11 | Hủy lịch | Khách hàng | khachhang/lichhen.php | canCustomerModifyAppointment, notifyCancelled | appointments, payments, customer_packages |
| UC12 | Thanh toán VNPay và hóa đơn | Khách hàng | thanhtoan/vnpay.php; thanhtoan/thu-nghiem.php; thanhtoan/ketqua-vnpay.php; thanhtoan/hoadon.php | appointmentFinalPrice, vnpaySign, vnpayVerify | appointments, payments |
| UC13 | Xem thông báo | Khách hàng | khachhang/thongbao.php | sendSpaMail, mailLayout | email_logs, customers |
| UC14 | Đánh giá dịch vụ và tương tác | Khách hàng, khách truy cập | trang/dichvu/danhgia.php; trang/dichvu/viet-danhgia.php; api/review-actions.php | PDO, kiểm tra rating, ảnh, CSRF | service_reviews, review_images, review_likes, review_replies, appointments |
| UC15 | Trợ lý tư vấn và tra cứu lịch trống | Khách truy cập, khách hàng | api/chat.php; assets/js/chatbot.js | chatSiteReply, chatAvailabilityReply, normalizeAvailabilityQuestion | chat_logs, services, service_packages, staff, appointments, staff_schedule, staff_time_off |
| UC16 | Liên hệ, bản tin và yêu cầu thẻ quà | Khách truy cập, khách hàng | trang/lienhe.php; trang/bantin.php; trang/khampha/quatang.php | PDO, filter_var | contact_messages, subscribers, gift_cards |
| UC17 | Đăng nhập và đăng xuất quản trị | Nhân viên quản trị, Super admin | admin/login.php; admin/logout.php | password_verify, requireAdminLogin, isSuperAdmin | admins |
| UC18 | Quản lý lịch và khách vãng lai | Nhân viên quản trị, Super admin | admin/appointments.php | lockAppointmentStaff, getAvailableSlots, transaction | appointments, staff, services, customers, customer_packages, payments |
| UC19 | Quản lý danh mục và dịch vụ | Super admin | admin/services.php | requireSuperAdmin, makeSlug, PDO | services, service_categories, staff_services |
| UC20 | Quản lý chuyên viên và thời gian nghỉ | Super admin | admin/staff.php | requireSuperAdmin, transaction | staff, staff_services, staff_schedule, staff_time_off |
| UC21 | Quản lý khách hàng | Nhân viên quản trị, Super admin | admin/customers.php | PDO, verifyCsrf | customers, appointments |
| UC22 | Quản lý gói, thẻ quà và voucher | Nhân viên quản trị, Super admin | admin/packages.php; admin/vouchers.php | verifyCsrf, requireSuperAdmin tại vouchers | service_packages, customer_packages, gift_cards, vouchers |
| UC23 | Quản lý thanh toán và báo cáo doanh thu | Nhân viên quản trị, Super admin | admin/payments.php; admin/index.php | appointmentFinalPrice, PDO, fputcsv | payments, appointments, services, staff |
| UC24 | Kiểm duyệt đánh giá, xem liên hệ và mail | Nhân viên quản trị, Super admin | admin/reviews.php; admin/messages.php; admin/email_logs.php | PDO, verifyCsrf | service_reviews, review_replies, contact_messages, subscribers, email_logs |
| UC25 | Gửi nhắc lịch định kỳ | Tác vụ cron | cron/send_reminders.php | notifyReminder, sendSpaMail | appointments, customers, services, email_logs |
| UC26 | Kịch bản demo địa phương | Quản trị | admin/demo.php; includes/demo.php | isLocalDemoEnabled, createDemoScenario, deleteDemoScenario | customers, appointments, payments |

## Các trang hỗ trợ nội dung

index.php, trang/gioithieu.php, trang/khampha/doingu.php, khonggian.php, thanhvien.php, trang/nhatky/index.php, baiviet.php cung cấp nội dung và điều hướng. includes/content.php là nguồn nội dung tĩnh. trang/khoitao.php nạp cấu hình; .htaccess chuyển hướng URL cũ sang route hiện hành.

## Các điểm vào đã khảo sát

| Tệp PHP | Bảng truy vấn trực tiếp (trích bằng regex; không bao gồm quan hệ gián tiếp) |
| --- | --- |
| admin/appointments.php | appointments, customer_packages, customers, payments, services, staff, staff_schedule, staff_services |
| admin/customers.php | appointments, customers, services |
| admin/demo.php | admins, appointments, payments, services |
| admin/email_logs.php | email_logs |
| admin/includes/admin_layout_bottom.php | Gián tiếp / không truy vấn trực tiếp |
| admin/includes/admin_layout_top.php | Gián tiếp / không truy vấn trực tiếp |
| admin/index.php | appointments, customers, payments, services, staff |
| admin/login.php | admins |
| admin/logout.php | Gián tiếp / không truy vấn trực tiếp |
| admin/messages.php | contact_messages, subscribers |
| admin/packages.php | customer_packages, customers, gift_cards, service_packages, services |
| admin/payments.php | appointments, customers, payments, services |
| admin/reviews.php | admins, customers, review_replies, service_reviews, services |
| admin/services.php | service_categories, services |
| admin/staff.php | services, staff, staff_schedule, staff_services, staff_time_off |
| admin/vouchers.php | vouchers |
| api/book_appointment.php | appointments, customer_packages, customers, service_packages, services, staff, staff_services |
| api/chat.php | chat_logs, services |
| api/check_availability.php | services, staff, staff_services |
| api/check_promo.php | services |
| api/get_staff.php | staff, staff_services |
| api/review-actions.php | review_likes, review_replies, service_reviews |
| config/config.php | Gián tiếp / không truy vấn trực tiếp |
| config/database.php | Gián tiếp / không truy vấn trực tiếp |
| cron/send_reminders.php | appointments, customers, services |
| includes/chat_availability.php | Gián tiếp / không truy vấn trực tiếp |
| includes/chat_site_reply.php | service_packages, services, staff |
| includes/content.php | Gián tiếp / không truy vấn trực tiếp |
| includes/demo.php | appointments, chat_logs, customers, email_logs, payments, review_images, service_reviews, services, staff, staff_services |
| includes/footer.php | Gián tiếp / không truy vấn trực tiếp |
| includes/functions.php | appointments, customers, gift_cards, staff, staff_schedule, staff_services, staff_time_off, vouchers |
| includes/google_oauth.php | customers |
| includes/header.php | customers |
| includes/mailer.php | email_logs |
| includes/vnpay.php | Gián tiếp / không truy vấn trực tiếp |
| khachhang/dangky.php | customers |
| khachhang/dangnhap.php | customers |
| khachhang/dangxuat.php | Gián tiếp / không truy vấn trực tiếp |
| khachhang/google_callback.php | Gián tiếp / không truy vấn trực tiếp |
| khachhang/google_login.php | Gián tiếp / không truy vấn trực tiếp |
| khachhang/google_setup_phone.php | customers |
| khachhang/lichhen.php | appointments, customer_packages, customers, payments, service_packages, service_reviews, services, staff |
| khachhang/sua-avatar.php | customers |
| khachhang/taikhoan.php | appointments, customer_packages, customers, email_logs, service_packages, services, staff |
| khachhang/thongbao.php | customers, email_logs |
| thanhtoan/hoadon.php | appointments, customers, payments, services, staff |
| thanhtoan/ketqua-vnpay.php | appointments, customers, payments, services |
| thanhtoan/thu-nghiem.php | appointments, payments, services |
| thanhtoan/vnpay.php | appointments, payments, services |
| trang/bantin.php | subscribers |
| trang/dat-lich.php | customer_packages, customers, service_packages, services |
| trang/dichvu/chitiet.php | service_categories, service_reviews, services, staff, staff_services |
| trang/dichvu/danhgia.php | admins, appointments, customers, review_images, review_likes, review_replies, service_categories, service_reviews, services |
| trang/dichvu/goi.php | customer_packages, service_packages, services |
| trang/dichvu/index.php | service_categories, service_reviews, services |
| trang/dichvu/viet-danhgia.php | appointments, customers, review_images, service_reviews, services |
| trang/gioithieu.php | Gián tiếp / không truy vấn trực tiếp |
| trang/khampha/doingu.php | staff |
| trang/khampha/khonggian.php | Gián tiếp / không truy vấn trực tiếp |
| trang/khampha/quatang.php | contact_messages, gift_cards |
| trang/khampha/thanhvien.php | Gián tiếp / không truy vấn trực tiếp |
| trang/khoitao.php | Gián tiếp / không truy vấn trực tiếp |
| trang/lienhe.php | contact_messages |
| trang/nhatky/baiviet.php | Gián tiếp / không truy vấn trực tiếp |
| trang/nhatky/index.php | Gián tiếp / không truy vấn trực tiếp |
| trang/xac-thuc-otp.php | customers |
