# Nội dung sáu chương, được chạy qua generate_report.py.
h1('TỔNG QUAN ĐỀ TÀI',True)
h2('Tên đề tài')
prose(TITLE+'. Tên hệ thống trên mã nguồn và giao diện là Lotus Spa. Website gồm khu vực công khai, tài khoản khách hàng và khu vực quản trị của một cơ sở spa.')
h2('Lý do chọn đề tài')
prose('Đối với dịch vụ chăm sóc da, massage và chăm sóc móng, thời gian phục vụ được xác định theo từng liệu trình. Hai dịch vụ có thể giao cho cùng một người nhưng chiếm những khoảng thời gian khác nhau. Nếu chỉ căn cứ vào giờ bắt đầu, một lịch mới có thể chồng lên phần cuối của lịch đã có. Cần phối hợp danh sách chuyên viên, ca làm và thời lượng khi thực hiện việc đặt lịch.',
      'Khách hàng cần biết trước mức giá, thời lượng và khung giờ có thể đặt. Nhân viên tại quầy cần kiểm tra lịch, ghi nhận khách vãng lai, điều chỉnh trạng thái và thực hiện nghiệp vụ thanh toán. Dữ liệu đặt lịch cần lưu thông tin mức giảm giá và số tiền phải trả để có căn cứ kiểm tra về sau, kể cả khi giá niêm yết đã thay đổi.',
      'Website được sử dụng như một hình thức cung cấp thông tin và tương tác trực tiếp với khách. Cửa sổ tư vấn cho phép trả lời câu hỏi thường gặp về dịch vụ, giá và chỗ trống dựa vào dữ liệu hệ thống. Với những yêu cầu vượt phạm vi, phản hồi hướng khách đến trang phù hợp hoặc giới hạn chủ đề hỗ trợ.')
h2('Mục tiêu đề tài')
prose('Mục tiêu chung là xây dựng hệ thống quản lý lịch hẹn nhất quán từ khâu tra cứu đến khi khách đặt lịch và quản trị thực hiện. Kết quả được đánh giá dựa trên các chức năng có trong mã hiện hành và bằng chứng thử nghiệm.')
table(['Mục tiêu','Tiêu chí đánh giá'],[
 ['Tra cứu dịch vụ','Danh mục active có giá, thời lượng, bộ lọc và thông tin chi tiết.'],
 ['Đặt lịch chính xác','Giờ đủ thời lượng, trong ca làm, không trùng lịch chưa hủy hoặc thời gian nghỉ.'],
 ['Quản lý vận hành','Admin quản lý lịch, chuyên viên, danh mục, khách, giao dịch, gói và phản hồi.'],
 ['Xác thực, phân quyền','Phiên khách và admin được phân biệt, tài nguyên thuộc khách kiểm tra ID; quyền cao kiểm tra role.'],
 ['Giá, thanh toán','Server tính giá, hỗ trợ tiền mặt, VNPay mock và kết nối VNPay tùy cấu hình.'],
 ['Tư vấn','Tra cứu thông tin website và giờ trống qua câu hỏi.'],
 ['Kiểm chứng','Có test case, kết quả HTTP/CSDL, ảnh giao diện và ghi rõ phạm vi chưa kiểm thử.']],[4.5,11.9],title='Mục tiêu và tiêu chí nghiệm thu')
h2('Phương pháp nghiên cứu')
prose('Báo cáo sử dụng phương pháp phân tích mã nguồn và lược đồ dữ liệu. Các điểm vào PHP được liên hệ với bảng CSDL, điều kiện xác thực và logic nghiệp vụ. Tài liệu công nghệ chính thức được tham khảo để giải thích prepared statement, transaction, OAuth, Fetch API và định dạng giao dịch VNPay. Sơ đồ use case, hoạt động, tuần tự và ERD được mô hình hóa từ các quan hệ và luồng đã tìm thấy.',
      'Thực nghiệm sử dụng bản sao mã nguồn tại thư mục tạm với MariaDB và PHP server tách độc lập. CSDL được tạo từ schema.sql rồi thêm bản ghi thử. Playwright thao tác trên Chrome tại localhost. Phương pháp này cho phép đo kết quả HTTP, đối chiếu CSDL và chụp giao diện mà không dùng dữ liệu khách thật.')
h2('Phạm vi nghiên cứu')
prose('Phạm vi chức năng gồm tra cứu, xác thực, quản lý hồ sơ, đặt/dời/hủy lịch, ưu đãi, gói liệu trình, thẻ quà, thanh toán, đánh giá, thông báo, tư vấn, quản trị và báo cáo doanh thu. Lịch hẹn được gắn với một liệu trình và một chuyên viên. Mã nguồn chưa quản lý nhiều tài nguyên phòng, thiết bị hoặc cơ sở chi nhánh đồng thời.',
      'Google OAuth, VNPay và SMTP có điểm vào và cấu hình tương ứng. Thực nghiệm trong báo cáo dùng thanh toán mô phỏng, email nhật ký địa phương và dữ liệu thử. Không có dữ liệu khảo sát định lượng hoặc doanh thu thật được cung cấp. Ví dụ giá và giờ trong kiểm thử lấy từ schema và bản ghi thử.')
h2('Đối tượng nghiên cứu')
prose('Đối tượng nghiệp vụ gồm khách truy cập, khách hàng đã xác thực, chuyên viên thực hiện dịch vụ, nhân viên quản trị, quản trị viên quyền cao và tác vụ nhắc lịch. Chuyên viên là đối tượng được phân công trong bảng staff, còn tài khoản role staff của bảng admins dùng để truy cập giao diện quản trị.',
      'Đối tượng kỹ thuật bao gồm HTTP, session PHP, biểu mẫu động, CSDL quan hệ, kiểm tra lịch bằng khóa và giao dịch, xác minh thanh toán, thông báo và trợ lý hỏi đáp theo quy tắc.')
h2('Khảo sát quy trình nghiệp vụ')
prose('Quy trình đặt lịch bắt đầu bằng chọn dịch vụ, chuyên viên cụ thể hoặc phân công tự động, sau đó chọn ngày và giờ có thể đặt. Khách xác thực trước khi gửi yêu cầu lưu. Admin dùng lịch để tiếp nhận, xác nhận, hoàn thành hoặc xử lý hủy. Với phương thức trực tuyến, payment được tạo riêng để ghi lần thử và số tiền.',
      'Phạm vi khảo sát ở đây là các quy trình cài đặt trong mã, README và phiếu BM-05. Chưa có biên bản phỏng vấn, khảo sát đối thủ hoặc số liệu doanh nghiệp để rút ra kết luận định lượng về thói quen khách hàng.')
h1('CÔNG NGHỆ SỬ DỤNG')
h2('PHP và PDO')
prose('PHP xử lý request HTTP ở máy chủ, đọc GET/POST, quản lý session và kết xuất HTML. Lotus Spa tổ chức điểm vào bằng các tệp PHP như api/book_appointment.php và admin/appointments.php. Tệp đầu xử lý JSON đặt lịch, tệp sau xử lý biểu mẫu và hiển thị lịch quản trị. Các điểm vào nạp cấu hình và hàm nghiệp vụ chung. Dự án hiện dùng PHP thuần, chưa có framework MVC hoặc ORM.',
      'PDO cung cấp giao diện kết nối dữ liệu, hỗ trợ câu lệnh chuẩn bị kèm tham số. Khi dữ liệu đầu vào được truyền qua execute(), giá trị được xử lý tách với câu lệnh SQL [1]. Mã nguồn dùng prepare để tra cứu email, ID và bộ lọc. Các điều kiện động như thứ tự sắp xếp phải chọn từ tập cho phép. PDO cũng cung cấp các thao tác mở, xác nhận và hủy giao dịch để thực hiện nhiều thay đổi liên quan.')
h2('MySQL/MariaDB và InnoDB')
prose('Tệp database/schema.sql tạo spa_booking với charset utf8mb4 và các bảng InnoDB. Khóa chính định danh bản ghi, khóa ngoại liên hệ các bảng, UNIQUE ngăn tạo trùng một số đối tượng. Theo tài liệu MariaDB, khóa ngoại duy trì toàn vẹn tham chiếu cho các bảng liên quan [4]. Ví dụ staff_services kết nối staff với services, còn payments tham chiếu appointments.',
      'Transaction quan trọng khi cần ghi lịch và tiêu thụ ưu đãi hoặc số buổi gói. SELECT ... FOR UPDATE khóa bản ghi trong một giao dịch theo cơ chế InnoDB [3]. Khi tạo lịch, mã khóa chuyên viên trước khi đọc lại giờ trống. Nếu một điều kiện nghiệp vụ thất bại hoặc có lỗi CSDL, rollback giúp tránh cập nhật một phần. Chỉ mục staff_id, appointment_date, status hỗ trợ tra cứu các lịch đã có.')
h2('HTML, CSS, JavaScript và Fetch API')
prose('HTML tổ chức biểu mẫu, bảng và liên kết. CSS trong assets/css/style.css và admin.css định nghĩa bố cục công khai và quản trị. JavaScript trong assets/js/booking.js đồng bộ các lựa chọn dịch vụ, chuyên viên và giờ. Khi khách đổi lựa chọn, giao diện gửi yêu cầu tới API rồi cập nhật phần nội dung cần thiết. Fetch API cung cấp cách gửi yêu cầu HTTP và xử lý phản hồi JSON thông qua Promise [5].',
      'Các trang có viewport và quy tắc CSS responsive. Bằng chứng ảnh trong đợt thử được ghi ở viewport desktop 1440×1000. Cần kiểm thử thêm trên nhiều kích thước thiết bị để đánh giá mức độ tương thích thực tế.')
h2('Phiên đăng nhập và OTP')
prose('PHP session liên kết yêu cầu của trình duyệt với định danh khách hoặc admin. session_regenerate_id thay đổi mã phiên sau khi xác thực [2]. Trong dự án, OTP gồm sáu chữ số được sinh bằng random_int rồi lưu dưới dạng hash trong session cùng email, action, thời hạn 600 giây và số lần nhập. checkOTP kiểm tra các điều kiện và xóa mã sau khi sử dụng thành công.',
      'currentCustomerId kiểm tra khách còn active khi truy cập tài nguyên. Admin có session riêng, lưu admin_id, admin_name và admin_role. Biểu mẫu nghiệp vụ sử dụng CSRF token sinh từ random_bytes, đối chiếu bằng hash_equals. Mỗi điểm vào vẫn cần kiểm tra quyền sở hữu dữ liệu tương ứng.')
h2('Google OAuth')
prose('OAuth trong ứng dụng web sử dụng chuyển hướng đến nhà cung cấp danh tính, nhận code rồi đổi mã lấy token và hồ sơ. Tài liệu Google hướng dẫn ứng dụng xác định redirect URI, quản lý state và token trong luồng ủy quyền [6]. Lotus Spa có includes/google_oauth.php cùng google_login.php, google_callback.php và google_setup_phone.php. Ứng dụng tìm hoặc liên kết tài khoản dựa trên google_id/email, kiểm tra trạng thái và yêu cầu bổ sung số điện thoại nếu thiếu. Chức năng này cần OAuth client và URI hợp lệ để thử nghiệm bên ngoài.')
h2('Cổng thanh toán VNPay')
prose('Kết nối VNPay sử dụng chuyển hướng HTTP giữa website và cổng thanh toán. Tài liệu phiên bản 2.1.0 mô tả cách sắp xếp tham số, tạo HMAC-SHA512 và biểu diễn vnp_Amount bằng số tiền nhân 100 [7]. Mã phản hồi 00 thể hiện thành công [8]. Lotus Spa tạo payment pending, sau đó tạo URL ký hoặc chuyển đến cổng mô phỏng khi VNPAY_MODE=mock.',
      'ketqua-vnpay.php xác minh chữ ký và số tiền rồi cập nhật payment và lịch. Tài liệu VNPay cũng mô tả IPN phía máy chủ [7]. Mã dự án hiện sử dụng Return URL cập nhật DB và chưa thấy điểm vào IPN riêng. Kết quả mock chứng minh luồng nghiệp vụ cục bộ, còn tích hợp thật cần merchant riêng và đối soát.')
h2('Thông báo và tác vụ định kỳ')
prose('cron/send_reminders.php truy vấn lịch chưa nhắc, status pending hoặc confirmed, thời điểm nằm trong 24 giờ tới. Mỗi lịch được đưa vào notifyReminder và cập nhật reminder_sent nếu trả thành công. includes/mailer.php hỗ trợ lưu HTML trong storage/mail, bảng email_logs hoặc gửi SMTP tùy cấu hình. Với chế độ lưu local, thư xuất hiện trong log cho thấy nội dung đã được tạo, chưa chứng minh chuyển phát qua Internet.')
h2('Trợ lý ảo theo dữ liệu website')
prose('Chatbot phục vụ một phạm vi chủ đề xác định. Tại API hiện hành, câu tiếng Việt được chuẩn hóa và đối chiếu các mẫu nhận diện ý định. Với câu hỏi tên dịch vụ, hệ thống đọc giá, thời lượng, mô tả từ danh sách active. Với câu hỏi lịch trống, chatAvailabilityReply tái sử dụng hàm tính khả dụng của quy trình đặt lịch. Các ý định như gói, thành viên và liên hệ dẫn đến dữ liệu hoặc liên kết phù hợp.',
      'api/chat.php đọc sáu tin nhắn gần nhất theo session_id rồi gọi chatSiteReply. Không thấy lời gọi Ollama, Gemini hay LLM trong điểm vào này. Dự án có OLLAMA_URL, OLLAMA_MODEL và ollama-test.php thuộc phần thử nghiệm. Phần trợ lý đang sử dụng hỏi đáp theo quy tắc và truy vấn dữ liệu; việc tích hợp mô hình ngôn ngữ được trình bày như hướng phát triển.')
h2('Môi trường phát triển và công cụ')
table(['Thành phần','Vai trò'],[['PHP/PDO','Logic server, biểu mẫu, API, transaction'],['MariaDB/MySQL','Lưu dữ liệu và toàn vẹn tham chiếu'],['HTML/CSS/JS','Giao diện, tương tác, yêu cầu bất đồng bộ'],['XAMPP/Apache','Môi trường web theo README, bản thử dùng PHP server'],['Visual Studio Code','Làm việc trực tiếp với thư mục dự án'],['Chrome/Playwright','Chụp giao diện và kiểm thử HTTP'],['Word/OpenXML','Tạo và chỉnh sửa báo cáo']],[5,11.4],title='Công nghệ và vai trò')
h1('PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG')
h2('Phân tích yêu cầu chức năng')
prose('Các nhóm yêu cầu được xác định từ điểm vào PHP, biểu mẫu và câu lệnh ghi dữ liệu. Mỗi nhóm có mã để liên hệ đặc tả use case và bảng kiểm thử. Mô tả quy trình bao gồm điều kiện thực thi ở máy chủ, bên cạnh thao tác giao diện.')
table(['Mã','Yêu cầu','Use case'],[
 ['FR01','Tra cứu dịch vụ, chuyên viên và nội dung','UC01, UC06'],
 ['FR02','Đăng ký, đăng nhập OTP/Google, hồ sơ','UC02–UC05'],
 ['FR03','Tra giờ, tạo/dời/hủy lịch, ưu đãi','UC06–UC11'],
 ['FR04','VNPay, tiền mặt, hóa đơn và thông báo','UC12, UC13, UC23, UC25'],
 ['FR05','Gói liệu trình, thẻ quà, voucher','UC08, UC09, UC16, UC22'],
 ['FR06','Đánh giá, liên hệ và bản tin','UC14, UC16, UC24'],
 ['FR07','Trợ lý tư vấn','UC15'],
 ['FR08','Quản trị và báo cáo vận hành','UC17–UC24'],
 ['FR09','Kịch bản trình diễn cục bộ','UC26']],[2,10.5,3.9],title='Yêu cầu chức năng')
h2('Yêu cầu phi chức năng')
prose('Yêu cầu phi chức năng phản ánh thuộc tính cần thiết của website. Một số có cơ chế triển khai rõ trong mã, các yêu cầu hiệu năng, tính khả dụng và an toàn thực tế cần thêm dữ liệu nghiệm thu.')
table(['Mã','Yêu cầu','Cơ chế và phạm vi'],[
 ['NFR01','Toàn vẹn dữ liệu','InnoDB, FK, UNIQUE, khóa row và transaction. Cần thử tải đồng thời.'],
 ['NFR02','Kiểm soát truy cập','Session, customer_id, admin_role và CSRF.'],
 ['NFR03','Khả năng sử dụng','Biểu mẫu, nhãn, bộ lọc, phản hồi lỗi. Mobile chưa kiểm tra đầy đủ.'],
 ['NFR04','Bảo trì','Route theo thư mục, includes dùng chung, schema và migration. PHP và HTML còn ghép gần nhau.'],
 ['NFR05','Bảo mật','Hash mật khẩu, prepare, escape, kiểm tra chữ ký. Cần kiểm tra giới hạn tốc độ, CSRF và log.'],
 ['NFR06','Hiệu năng','Chỉ mục, phân trang, JSON; chưa đo tải và độ trễ.']],[2,5,9.4],title='Yêu cầu phi chức năng')
h2('Tác nhân và phân quyền')
table(['Tác nhân','Quyền và trách nhiệm'],[
 ['Khách truy cập','Xem dịch vụ, bài viết, đội ngũ, hỏi chatbot, liên hệ, bản tin, thẻ quà, đăng ký/đăng nhập.'],
 ['Khách hàng','Đặt lịch, xem hồ sơ/lịch/thông báo, thay đổi lịch của mình, đánh giá, gói và thanh toán.'],
 ['Nhân viên quản trị','Lịch, khách, giao dịch, gói và quà, đánh giá, liên hệ/email.'],
 ['Super admin','Quyền staff cùng dịch vụ/danh mục, chuyên viên/ca/nghỉ, voucher, báo cáo doanh thu và CSV.'],
 ['Tác vụ định kỳ','Đọc lịch đến hạn nhắc và gửi/lưu mail.'],
 ['Hệ thống ngoài','Google OAuth, VNPay và SMTP nếu cấu hình hợp lệ.']],[5,11.4],title='Vai trò trong hệ thống')
figure('14_permissions','Phân quyền quản trị','Quyền được kiểm tra ở server: services.php, staff.php và vouchers.php gọi requireSuperAdmin. Báo cáo doanh thu trên dashboard chỉ truy vấn và cho phép xuất CSV khi isSuperAdmin trả true.')
h2('Thiết kế Use Case')
figure('02_usecase_overview','Use Case tổng quát','Ba nhóm tác nhân chính chia sẻ những nghiệp vụ liên quan lịch hẹn. Tác vụ cron nằm ngoài trình duyệt và được đặc tả ở UC25.')
figure('03_usecase_customer','Use Case khách hàng')
figure('04_usecase_admin','Use Case quản trị','Super admin có các quyền thông thường của tài khoản admin và những chức năng dành cho chủ spa. Đối tượng staff trong CSDL được quản lý theo phân công nghiệp vụ.')
h2('Đặc tả Use Case')
prose('Mỗi bảng xác định tác nhân, mục tiêu, điều kiện, luồng xử lý và điểm vào. Mã use case liên hệ với bảng truy vết của hồ sơ bàn giao.')
for uc in USECASES:
    ident,name,actor,route,logic,data,desc,pre,post,main,alt,exc=uc
    table(['Thuộc tính','Nội dung'],[['Tác nhân/mục tiêu',actor+'\n'+desc],['Điều kiện',pre+'\nKết quả: '+post],['Luồng chính',main],['Thay thế/ngoại lệ',alt+'\n'+exc],['Route, xử lý, dữ liệu',route+'\n'+logic+'; '+data]],[3.5,12.9],title='Đặc tả '+ident+' – '+name,small=True)
h2('Kiến trúc tổng thể và thành phần')
architecture_ref=figure('01_architecture','Kiến trúc hệ thống Lotus Spa','Request được gửi đến ứng dụng PHP. Các tệp route kiểm tra quyền, xử lý HTML hoặc JSON và truy cập nghiệp vụ dùng chung. PDO liên hệ MariaDB; Google, VNPay, mail có cấu hình riêng.')
prose('Có thể phân tích kiến trúc theo trách nhiệm giao diện, xử lý server và lưu trữ. Các tệp PHP hiện vẫn chứa cả truy vấn và kết xuất HTML, vì vậy bảng truy vết dùng tên route, hàm và bảng thực tế thay cho tên lớp controller/model.')
table(['Nhóm mã','Nhiệm vụ'],[['index.php, trang/','Trang công khai, danh mục, đặt lịch và nội dung.'],['khachhang/','Xác thực, hồ sơ, lịch, thông báo.'],['admin/','Màn hình vận hành và quyền.'],['api/','Điểm vào JSON đặt lịch, giờ trống, chatbot, ưu đãi, đánh giá.'],['thanhtoan/','Tạo và mô phỏng thanh toán, Return URL, hóa đơn.'],['includes/','Session, CSRF, logic lịch, mail, OAuth, VNPay, nội dung và chatbot.'],['config/','Cấu hình và kết nối PDO.'],['database/','Schema, seed và migration.'],['assets/, uploads/, storage/','Tài nguyên trang, ảnh, nhật ký mail.'],['cron/','Tác vụ nhắc lịch.']],[5,11.4],title='Thành phần mã nguồn')
h2('Sơ đồ hoạt động và tuần tự')
figure('05_activity_booking','Hoạt động tạo lịch')
figure('06_sequence_booking','Tuần tự tạo lịch và kiểm tra lại giờ','Tra cứu trên giao diện phản ánh giờ trống lúc đọc. Khi khách gửi yêu cầu, server đọc giá và thời lượng, khóa chuyên viên và tính lại điều kiện. Với auto, các ứng viên được khóa và chọn người có số lịch thấp nhất trong ngày.')
figure('08_sequence_otp','Tuần tự xác thực OTP')
figure('07_sequence_payment','Tuần tự thanh toán VNPay/mock')
figure('09_activity_chat','Hoạt động trả lời câu hỏi','Các yêu cầu ngoài phạm vi được chặn theo điều kiện nhận diện từ khóa; chủ đề hỗ trợ được trả phản hồi dữ liệu hoặc liên kết. API hiện không gọi mô hình ngôn ngữ.')
h2('Mô hình trạng thái')
figure('15_state','Trạng thái lịch hẹn','status gồm pending, confirmed, completed và cancelled. payment_status gồm unpaid, paid, refunded. Khi hủy lịch, payment đang pending chuyển failed, buổi gói được hoàn lại nếu có. Chưa thấy luồng hoàn tiền VNPay tự động. Khi trả thành công, lịch pending chuyển confirmed và payment_status thành paid.')
h2('Thiết kế giao diện và API')
prose('Giao diện công khai dẫn tới dịch vụ, khám phá, gói, liên hệ, đặt lịch và tài khoản. Form đặt lịch có các lựa chọn phụ thuộc nhau. Khu vực admin dùng menu dọc, chỉ số, danh sách, bộ lọc và biểu mẫu nghiệp vụ. Ảnh chụp được sử dụng ở Chương 5.')
table(['Điểm vào','Đầu vào','Phản hồi'],[
 ['api/get_staff.php','GET service_id','Danh sách người nhận dịch vụ'],
 ['api/check_availability.php','GET staff_id/auto, service_id, date, suggest','slots, slot_counts khi auto, suggestions'],
 ['api/check_promo.php','GET service_id, code','valid, type, discount, final_price, error'],
 ['api/book_appointment.php','POST service_id, staff_id, date, time, csrf, note, promo_code, customer_package_id, payment_method','success, appointment_id, redirect; 400/401/403/404/409/422/500'],
 ['api/chat.php','POST JSON message, session_id tùy chọn','reply, session_id; lỗi 400/405'],
 ['api/review-actions.php','POST JSON action, review_id, csrf, reply','Kết quả thích/phản hồi hoặc lỗi']],[5,6.6,4.8],title='API và dữ liệu trao đổi',small=True)
h2('Mô hình triển khai')
figure('13_deployment','Sơ đồ triển khai local')
q=p('Quan hệ giữa các thành phần logic được trình bày tại ');field(q,'REF '+architecture_ref+r' \h','Hình 3.5');q.add_run('.')
prose('Triển khai theo README dùng PHP/Apache và MySQL hoặc MariaDB. Bản thử sử dụng cổng riêng, chạy bản sao của hệ thống. Với triển khai thật cần HTTPS, lưu bí mật an toàn, phân quyền tệp upload/log và cấu hình cron. Thông tin xác thực thật không đưa vào báo cáo.')
h1('THIẾT KẾ CƠ SỞ DỮ LIỆU')
h2('Mô hình quan hệ tổng quát')
prose(f'schema.sql tạo {len(TABLES)} bảng, đều dùng InnoDB. Các nhóm chính gồm danh mục, khách, chuyên viên và lịch, gói/ưu đãi, thanh toán, đánh giá và nhật ký. Quan hệ vật lý theo mệnh đề FOREIGN KEY được phân biệt với trường liên kết logic được kiểm tra tại mã ứng dụng.')
figure('10_erd_booking','ERD lịch hẹn, danh mục và phân công')
figure('11_erd_packages','ERD gói liệu trình và ưu đãi','Các cột appointments.customer_package_id, voucher_code và gift_card_code lưu liên hệ logic, chưa khai báo FK đến bảng tương ứng. Điều kiện được thực thi ở transaction booking.')
figure('12_erd_reviews','ERD đánh giá và phản hồi')
figure('16_erd_logs','ERD nhật ký, liên hệ và bản tin')
prose('chat_logs có customer_id tham chiếu customers và có thể NULL cho khách chưa đăng nhập. email_logs giữ customer_id và to_email nhưng không khai báo FK tới customers. contact_messages và subscribers lập các bảng độc lập. Các quyết định này cho phép lưu một số thông tin của người chưa có tài khoản và đặt ra yêu cầu quản lý lịch sử khi xóa dữ liệu.')
h2('Mô hình logic')
table(['Bảng','Vai trò'],[[t,TABLE_DESCRIPTIONS[t]] for t in TABLES],[5,11.4],title='Danh sách tất cả các bảng')
prose('staff_services có khóa chính ghép staff_id, service_id để mỗi cặp phân công tồn tại một lần. review_likes cũng dùng khóa chính ghép giữa review và người thích. service_reviews đặt UNIQUE(customer_id, service_id) nhằm giới hạn một đánh giá cho mỗi khách trên mỗi dịch vụ.',
      'appointments lưu duration_minutes, original_price, discount_amount và final_price tại lúc tạo lịch. Hàm appointmentFinalPrice hỗ trợ dữ liệu cũ bằng cách đọc giá service khi final_price không có. payments lưu từng lần thử và được lập chỉ mục theo transaction_code, status và paid_at. transaction_code chưa có UNIQUE trong DDL.')
h2('Từ điển dữ liệu vật lý')
prose('Các trường sau được trích từ database/schema.sql, gồm kiểu và độ dài nếu có, khóa, NULL/NOT NULL và mặc định. Ký hiệu “—” biểu thị DDL không khai báo DEFAULT tường minh. Điều kiện cấp bảng được ghi sau từng bảng.')
for t,body in TABLES.items():
    table(['Trường','Kiểu/độ dài','Ràng buộc, mặc định','Ý nghĩa'],[[name,typ,keys+(' | DEFAULT '+default if default!='—' else ''),meaning] for name,typ,keys,default,meaning in parse_fields(t,body)],[3.1,3.4,5.2,4.7],title='Từ điển dữ liệu '+t,small=True)
    constraints=[ln.strip().rstrip(',') for ln in body.splitlines() if re.match(r'\s*(?:FOREIGN KEY|PRIMARY KEY|UNIQUE KEY|INDEX|CHECK)\s*',ln)]
    if constraints:
        q=p('Ràng buộc/chỉ mục: '+'; '.join(constraints),align=A.LEFT,size=10.5)
        q.paragraph_format.space_after=Pt(4)
h2('Tính toàn vẹn và thời điểm cạnh tranh')
prose('Khi chuyên viên có lịch 09:00–10:30, một liệu trình 60 phút bắt đầu 10:00 giao với lịch cũ vì 10:00 nhỏ hơn 10:30 và 11:00 lớn hơn 09:00. Giờ bắt đầu 10:30 có thể hợp lệ nếu ca làm còn đủ và không gặp khoảng nghỉ hoặc lịch khác. Quy tắc này coi khoảng thời gian là nửa mở [bắt đầu, kết thúc).',
      'getAvailableSlots duyệt từng ca với bước 30 phút. Mỗi mốc phải kết thúc trong ca, không giao lịch status khác cancelled và không trùng khoảng nghỉ theo staff_id hoặc toàn spa. Nếu là ngày hiện tại thì loại giờ đã qua. API đặt lịch sử dụng lại phép kiểm tra trong transaction, bảo vệ khỏi việc dùng dữ liệu giờ trống đã cũ.',
      'Khóa staff phù hợp với các route cùng tuân thủ quy ước khóa. Để chứng minh không trùng lịch trong mọi tình huống, cần kiểm thử đồng thời giữa booking online, walk-in, đổi lịch và cập nhật ngày nghỉ. Ca TC14 chỉ kiểm tra hai request liên tiếp, nhận 409 ở lần thứ hai.')
h2('Cài mới và nâng cấp dữ liệu')
prose('schema.sql gồm bảng và dữ liệu mẫu cài mới. upgrade_sme_features.sql bổ sung email nullable, ghi chú, ngày nghỉ, gói, thẻ quà, voucher, giá và nguồn đặt lịch. Tệp migration dùng ADD COLUMN IF NOT EXISTS và CREATE INDEX IF NOT EXISTS phù hợp môi trường MariaDB. Một seed gói tham chiếu service_id=4 nên phải đối chiếu dữ liệu dịch vụ khi nâng cấp.',
      'Trong đợt thử, import schema mới thành công. Không có bằng chứng chạy migration trên mọi phiên bản dữ liệu cũ. Khi vận hành cần sao lưu trước nâng cấp và rà soát các dữ liệu được tham chiếu.')
h1('CÀI ĐẶT CHƯƠNG TRÌNH VÀ THỰC NGHIỆM')
h2('Môi trường thực nghiệm')
prose('Máy kiểm thử Windows có PHP 8.0.30 (CLI), MariaDB 10.4.32. Mã nguồn được sao chép sang thư mục tạm, thay cấu hình kết nối ở bản sao và bỏ secrets.php hiện hữu. Cơ sở dữ liệu mới tạo bằng mysql_install_db, chạy mysqld cổng 18767 và PHP server cổng 18765 ở loopback. Tài khoản, voucher và gói kiểm thử được tạo riêng. Không sử dụng dữ liệu hoặc bí mật thật.',
      'Khi cài mới bằng XAMPP, chạy Apache và MySQL, tạo CSDL từ schema.sql, chỉnh config/database.php và SITE_URL, tạo hash mật khẩu admin. Các thiết lập mock cho VNPay và log/file cho email phù hợp trình diễn tại máy local. Thông tin cấu hình ngoài cần do nhà cung cấp cấp.')
table(['Thành phần','Thông số thực tế'],[['Hệ điều hành','Windows'],['PHP CLI','8.0.30'],['MariaDB','10.4.32'],['Trình duyệt','Chrome điều khiển bằng Playwright'],['Dữ liệu','Schema mới, khách/voucher/gói thử'],['Email','Lưu nhật ký local'],['Thanh toán','VNPay mock'],['Ảnh','PNG, viewport desktop 1440×1000']],[5,11.4],title='Môi trường kiểm thử')
h2('Cài đặt các xử lý chính')
h3('Tính khung giờ và lựa chọn chuyên viên')
prose('getAvailableSlots chuyển ngày sang thứ trong tuần và đọc staff_schedule. Lịch đã có và thời gian nghỉ được chuyển thành các khoảng bận. Mỗi mốc bắt đầu trong ca được xét theo bước 30 phút. Mốc chỉ được thêm nếu đủ thời lượng và không giao khoảng bận. Kết quả được sắp xếp và loại trùng.')
codeblock("""// Minh họa điều kiện giao nhau theo includes/functions.php
$slotEnd = $cursor + $durationMinutes * 60;
if ($cursor < $bEnd && $slotEnd > $bStart) {
    $conflict = true;
}
$cursor += 30 * 60;""")
prose('Đoạn mã rút gọn thể hiện phép kiểm tra giao khoảng. Với auto, pickBestAvailableStaff khóa các ứng viên đủ điều kiện theo ID, kiểm tra slot, đếm số appointments có status != cancelled của mỗi người trong ngày. Người có số lịch thấp nhất được chọn. Khi bằng nhau, người được duyệt trước có lợi thế theo thứ tự ID.')
h3('Tính giá và lưu giao dịch')
prose('Giá gốc lấy từ services đang active. Nếu khách có gói hợp lệ, giá cuối bằng 0 và trừ một buổi. Nếu không dùng gói nhưng nhập mã, kiểm tra voucher trước, sau đó thẻ quà. Mã phần trăm tính bằng round(giá × tỷ lệ, -3), giới hạn max_discount nếu có. Mức giảm luôn nằm trong giới hạn giá gốc. Giá cuối bằng max(0, giá gốc − mức giảm).',
      'Ví dụ TC08 và TC13 dùng dịch vụ 350.000 đồng, voucher 10%. Kết quả giảm 35.000 đồng còn 315.000 đồng. TC14 lựa chọn cùng giờ trả 409, TC15 kiểm tra used_count bằng 1. Đây là dữ liệu thử, không phải doanh thu của spa.')
h3('Thanh toán và báo cáo')
prose('vnpay.php kiểm tra lịch thuộc khách, chưa hủy, chưa paid và số tiền dương. Mỗi lần thử tạo payment pending mới, các lần pending cũ của lịch được chuyển failed. Return URL kiểm chữ ký và amount trước khi cập nhật. Nếu payment đã success thì nhánh hiện tại không ghi lại thành công và không gửi thông báo thành công thêm.',
      'Tại quầy, admin/payments.php hoặc admin/appointments.php tạo cash payment success và cập nhật lịch trong transaction. Dashboard nhóm doanh thu payments.status=success theo paid_at. Gói được admin đánh dấu paid trong customer_packages nên tổng payments không tự động bao gồm mọi khoản gói hoặc thẻ quà.')
h3('Xác thực, session và bảo vệ dữ liệu')
prose('Các route khách kiểm tra currentCustomerId và quyền sở hữu trong truy vấn. Admin lưu admin_role khi đăng nhập và requireSuperAdmin trả HTTP 403 cho các route chỉ chủ spa được truy cập. Biểu mẫu nghiệp vụ gửi CSRF token, clean escape ký tự HTML khi hiển thị đầu vào. config/config.php đọc các giá trị môi trường hoặc tệp secrets.php. Báo cáo chỉ nêu tên cấu hình, không ghi bí mật.',
      'OTP dùng hash và thời hạn 600 giây. Để triển khai thật cần giới hạn tốc độ gửi/xác thực, kiểm soát truy cập nhật ký thư chứa OTP và quan sát vòng đời session. Việc kiểm thử bộ ca cục bộ không thay thế đánh giá bảo mật toàn diện.')
h3('Trợ lý ảo và nhật ký')
prose('api/chat.php nhận JSON message và session_id. Câu rỗng hoặc dài quá 1000 ký tự bị trả HTTP 400. Sau khi nạp dịch vụ active và các tin gần nhất, chatSiteReply dùng chatAvailabilityReply cùng mẫu từ khóa để xác định câu hỏi. Khi có tên dịch vụ, trả giá và thời lượng. Khi hỏi trang khác, trả đường dẫn và thông tin phù hợp. Phản hồi và câu hỏi cùng được ghi vào chat_logs.',
      'Câu hỏi diễn đạt ngoài các mẫu có thể nhận phản hồi phạm vi của trợ lý. Tên sender=ai biểu thị phía phản hồi tự động. Điều này không chứng minh sử dụng LLM.')
h2('Giao diện công khai và khách hàng')
prose('Các hình sau minh họa những màn hình và kết quả nghiệp vụ tiêu biểu. Bộ ảnh kiểm thử đầy đủ gồm 34 ảnh, được lưu kèm trong thư mục screenshots.')
h3('Trang chủ, danh mục và chi tiết')
sc('01_trang_chu','Trang chủ Lotus Spa','Trang chủ cung cấp lối vào dịch vụ, đăng nhập, hỏi đáp và đặt lịch. Nút thao tác dẫn đến các trang chi tiết và biểu mẫu.')
sc('02_dich_vu','Danh mục dịch vụ và bộ lọc','Khách lọc theo từ khóa, danh mục, mức giá hoặc thứ tự. Dịch vụ active được đọc từ CSDL; một số ảnh chưa có trong seed cơ bản.')
sc('03_chi_tiet','Chi tiết liệu trình','Chi tiết theo slug cho biết giá, thời lượng, mô tả, chuyên viên và liên kết đánh giá/đặt lịch. Giá trong ảnh thuộc dữ liệu mẫu.')
h3('Đăng ký, đăng nhập và OTP')
sc('05_dang_ky','Biểu mẫu đăng ký','Khách điền họ tên, email, số điện thoại, mật khẩu và xác nhận mật khẩu. Dữ liệu được lưu tạm để xác thực OTP.')
sc('04_dang_nhap','Đăng nhập khách hàng','Biểu mẫu có email, mật khẩu và lựa chọn tiếp tục với Google. Bộ ca thực nghiệm chạy mật khẩu và OTP cục bộ.')
sc('10_otp','Xác thực OTP','TC11 lấy OTP từ email log của tài khoản thử và hoàn thành đăng nhập. Mã OTP cụ thể không đưa vào báo cáo.')
h3('Tài khoản, đặt lịch và thông báo')
sc('11_tai_khoan','Hồ sơ khách hàng','Trang hiển thị thông tin hồ sơ, lịch gần đây và các thông báo. Dữ liệu là tài khoản Test Customer.')
sc('12_dat_lich','Biểu mẫu tạo lịch','Khách chọn liệu trình, chuyên viên, ngày, giờ và phương thức thanh toán. Giao diện lấy giờ từ server và backend kiểm tra lại tại lần ghi.')
sc('13_lich_hen','Lịch hẹn của khách','Bộ lọc cho lịch sắp tới, hoàn thành và hủy. Dời/hủy trực tuyến cần còn ít nhất bốn giờ. Ảnh xuất hiện sau ca đặt lịch TC13.')
sc('17_thong_bao','Thông báo khách hàng','Danh sách thư của tài khoản lấy từ email_logs. Mã nguồn hỗ trợ log local và SMTP.')
sc('34_chatbot','Cửa sổ trợ lý ảo đang tư vấn','TC36 thao tác trực tiếp qua widget, hỏi tên dịch vụ mẫu và nhận giá 350.000 đồng.')
h3('Gói liệu trình, thành viên, quà và liên hệ')
sc('06_goi','Danh sách gói liệu trình','Gói hiển thị số buổi, giá và hiệu lực. Đăng ký tạo customer_packages chưa thanh toán, admin xác nhận đã trả.')
sc('32_goi_lich','Gói đã dùng một buổi','TC33 đăng ký gói ba buổi, quản trị xác nhận thanh toán, đặt lịch bằng gói và đọc số buổi còn lại là hai.')
sc('07_qua_tang','Biểu mẫu thẻ quà tặng','Yêu cầu thẻ tạo gift_cards pending và thông điệp liên hệ để quản trị xác nhận.')
sc('09_thanh_vien','Chương trình thành viên','Nội dung các hạng thành viên nằm trong includes/content.php. Schema chưa có bảng hội viên riêng.')
sc('08_lien_he','Biểu mẫu liên hệ','Form lưu contact_messages. Thành phần bản đồ nhúng là tài nguyên bên ngoài, không tải được trong ngữ cảnh chụp có giới hạn mạng. Phần biểu mẫu được chụp từ hệ thống.')
h3('Thanh toán mô phỏng và phiếu thanh toán')
sc('14_thanh_toan_mock','Cổng VNPay mô phỏng','Trang thử nghiệm địa phương có hai nút thành công/thất bại để sinh phản hồi ký. Không có giao dịch tiền thật.')
sc('15_ket_qua_thanh_toan','Kết quả thanh toán mock','TC18 kiểm tra lịch confirmed, paid và payment success trên DB thử.')
sc('16_hoa_don','Phiếu thanh toán','Phiếu hiển thị dịch vụ, khách, lịch, số tiền, trạng thái và nút in. Đây là phiếu giao diện của ứng dụng.')
sc('33_viet_danh_gia','Biểu mẫu đánh giá dịch vụ','TC31 cập nhật lịch thử sang completed qua admin, mở biểu mẫu và gửi điểm 5, nội dung thử. Bản ghi có is_verified=1, status=approved.')
h2('Giao diện quản trị')
h3('Đăng nhập và dashboard')
sc('18_admin_login','Đăng nhập quản trị','Admin có thể nhập username hoặc email và mật khẩu. Role được gán khi xác thực.')
sc('19_dashboard','Dashboard và thống kê','Dashboard đọc số lịch, số khách, lịch trong ngày, doanh thu theo giao dịch success. Số tiền 350.000 đồng trên ảnh phát sinh từ mock TC18.')
h3('Quản lý lịch và khách')
sc('20_admin_lich','Lịch hẹn quản trị','Bộ lọc theo thời gian, chuyên viên và trạng thái. Giao diện có thao tác tạo lịch walk-in tại quầy, dời lịch và cập nhật trạng thái.')
sc('31_walkin','Kết quả lập lịch cho khách tại quầy','TC34 ghi nhận nguồn walk_in, lịch confirmed/paid và giao dịch cash success. Kết quả được xác minh bằng SQL trên DB thử.')
sc('23_admin_khach','Quản lý khách hàng','Quản trị theo dõi danh sách, lịch sử và ghi chú chăm sóc. Toggle status khóa hoặc mở quyền truy cập khách.')
h3('Quản lý dịch vụ và chuyên viên')
sc('21_admin_dich_vu','Quản lý dịch vụ/danh mục','Super admin khai báo tên, slug, giá, thời lượng, danh mục và trạng thái phục vụ.')
sc('22_admin_staff','Nhân viên, dịch vụ nhận và ca làm','Super admin chọn các dịch vụ phù hợp, ngày và khung làm việc. Khoảng nghỉ được dùng khi tính lịch trống.')
h3('Gói, thẻ quà, voucher')
sc('24_admin_goi','Quản lý gói và thẻ quà','Quản trị tạo gói, ghi nhận thanh toán gói, trạng thái và thẻ quà.')
sc('25_admin_voucher','Quản lý voucher','Khai báo loại giảm, giá trị, thời gian, giới hạn tối thiểu và lượt. Voucher thử dùng trong TC08/TC13.')
h3('Thanh toán, đánh giá, liên hệ, email và demo')
sc('26_admin_thanh_toan','Lịch sử giao dịch','Danh sách giao dịch theo mã, phương thức, số tiền và trạng thái. Có thao tác xác nhận tiền mặt hoặc đánh dấu pending thất bại.')
sc('27_admin_danh_gia','Quản lý đánh giá/phản hồi','Bộ lọc điểm, dịch vụ, trạng thái. Dữ liệu thử đang rỗng tại lúc chụp. admin/reviews.php có nhánh kiểm duyệt và reply.')
sc('28_admin_tin_nhan','Liên hệ và đăng ký bản tin','Trang đọc contact_messages và subscribers; danh sách trống tại lúc chụp kiểm thử.')
sc('29_admin_email','Nhật ký email','Hiển thị các thư phát sinh OTP, đặt/dời/hủy và thanh toán. Chế độ lưu local có trạng thái logged.')
sc('30_admin_demo','Quản lý kịch bản demo','Chỉ được bật khi mock và truy cập loopback. Có thao tác tạo hồ sơ demo theo admin phục vụ minh họa.')
h2('Phương pháp kiểm thử và kết quả')
prose('Bộ ca kiểm tra cú pháp, import schema, API, nhập liệu, xác thực, nghiệp vụ lịch, thanh toán mock, tư vấn và phân quyền. Playwright thao tác trên trình duyệt và HTTP client. Truy vấn CSDL riêng đối chiếu trạng thái và số tiền. Các ca chưa chạy được đánh dấu Chưa thực hiện.',
      f'Tổng cộng {len(CASES)} ca trong testing/test_cases.xlsx gồm {COUNTS["PASS"]} PASS, {COUNTS["FAIL"]} FAIL và {COUNTS["Chưa thực hiện"]} Chưa thực hiện. PASS chỉ thể hiện ca cụ thể đã chạy đúng mong đợi. Ca trùng lịch thử tuần tự, chưa đo tải hoặc số người dùng tối đa.')
table(['Trạng thái','Số ca','Ý nghĩa'],[['PASS',COUNTS['PASS'],'Kết quả phù hợp điều kiện kiểm tra.'],['FAIL',COUNTS['FAIL'],'Kết quả không phù hợp sau lần chạy cuối.'],['Chưa thực hiện',COUNTS['Chưa thực hiện'],'Chưa có bằng chứng thực nghiệm.']],[4,2.2,10.2],title='Tổng hợp kết quả')
table(['Mã, chức năng','Điều kiện/đầu vào, bước','Mong đợi','Thực tế/trạng thái'],[[r[0]+'\n'+r[1],r[2]+', '+r[3]+'\n'+r[4],r[5],r[6][:150]+'\n'+r[7]] for r in CASES],[3.1,5.1,3.5,4.7],title='Bảng kiểm thử TC01–TC36',small=True)
prose('Khi chuẩn bị thử, bộ chạy gặp một số lỗi như đếm nhầm số bảng, selector nút trùng, hash mật khẩu thử chứa cảnh báo PHP và regex OTP nhận nhầm mã màu HTML. Các lỗi được sửa rồi chạy lại. Kết quả cuối ghi từ lần chạy đã sửa, những lỗi riêng của bộ chạy không được ghi như lỗi nghiệp vụ.',
      'Ảnh bổ sung nên thu thập gồm câu hỏi giờ trống trong chatbot, tương tác lượt thích và phản hồi đánh giá, form điều chỉnh ngày nghỉ, ảnh responsive điện thoại và giao diện Google/VNPay thật khi có cấu hình hợp lệ.')
h1('KẾT LUẬN VÀ KIẾN NGHỊ')
h2('Kết quả đạt được')
prose(f'Lotus Spa hỗ trợ xác thực, chọn và quản lý lịch, phân công chuyên viên, ưu đãi, thanh toán, vận hành và tư vấn theo quy tắc. Bản sao cài mới schema thành công với {COUNTS["PASS"]}/{len(CASES)} ca đạt. Đề tài vận dụng CSDL quan hệ, API JSON, session, prepared statements và transaction vào các xử lý nghiệp vụ.')
h2('Ưu điểm')
prose('Đặt lịch auto cân bằng số lịch trong ngày và kiểm tra lại khung giờ trước khi lưu. Giá, voucher và gói được xử lý trong transaction. Giao diện quản trị hỗ trợ bộ lọc và phân quyền; mock thanh toán, log mail phục vụ trình diễn.')
h2('Hạn chế và phần chưa hoàn thành')
table(['Nhóm','Hạn chế quan sát được'],[
 ['Trợ lý','Route hiện dùng quy tắc/biểu thức, chưa dùng LLM; câu khác mẫu có thể nhận trả lời giới hạn.'],
 ['Thanh toán','Return URL cập nhật DB; chưa có IPN riêng và hoàn tiền tự động. Mock chưa chứng minh sandbox thật.'],
 ['Đồng thời','Có khóa transaction, nhưng ca chống trùng đang kiểm tra tuần tự. Cần thử online, walk-in, đổi lịch và ngày nghỉ.'],
 ['Ưu đãi','Hủy lịch hoàn buổi gói; chưa thấy khôi phục lượt voucher hoặc số dư thẻ ở nhánh hủy.'],
 ['Dữ liệu','Liên hệ ưu đãi/gói trong appointments chưa là FK, transaction_code chưa UNIQUE.'],
 ['Bảo mật','Cần kiểm tra giới hạn tốc độ OTP/chat, quyền truy cập nhật ký và cấu hình cookie/HTTPS thực tế.'],
 ['Thực nghiệm','Google OAuth/VNPay sandbox, SMTP, hiệu năng và mobile chưa kiểm thử đầy đủ.']],[4.7,11.7],title='Hạn chế và bằng chứng')
h2('Kiến nghị và hướng phát triển')
prose('Ưu tiên kiểm thử đồng thời, thống nhất khóa/cập nhật lịch, bổ sung ràng buộc mã giao dịch, IPN và đối soát hoàn tiền, voucher, thẻ quà. Cần xác minh lịch cũ khi sửa ca/nghỉ, tách doanh thu dịch vụ, gói, thẻ và hoàn tiền; có thể mở rộng nhiều phòng hoặc cơ sở.',
      'Có thể tích hợp mô hình ngôn ngữ cho câu hỏi tự nhiên, duy trì xác thực và kiểm soát dữ liệu ở backend. Tiếp tục đo chất lượng trả lời, hoàn thiện ca kiểm thử và các biểu mẫu còn thiếu.')
