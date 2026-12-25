ĐỒ ÁN CƠ SỞ NGÀNH - CÔNG NGHỆ THÔNG TIN
XÂY DỰNG HỆ THỐNG TIẾP NHẬN VÀ THEO DÕI XỬ LÝ HỒ SƠ BẰNG MÃ QR
(Nghiệp vụ: Xây dựng hệ thống tiếp nhận và theo dõi xử lý hồ sơ đăng ký nhập học tại trường mầm non bằng mã QR)

1. Giới thiệu đề tài
Đề tài xây dựng hệ thống hỗ trợ tiếp nhận và theo dõi quá trình xử lý hồ sơ đăng ký nhập học cho trẻ tại trường mầm non bằng mã QR.
Hệ thống được xây dựng nhằm hỗ trợ nhà trường quản lý thông tin phụ huynh, trẻ đăng ký nhập học và hồ sơ tuyển sinh; đồng thời hỗ trợ nhân viên tiếp nhận, phân công, cập nhật trạng thái và theo dõi quá trình xử lý hồ sơ.
Sau khi hồ sơ được tiếp nhận, hệ thống tạo mã hồ sơ và mã QR tương ứng. Phụ huynh hoặc người giám hộ có thể sử dụng mã QR hoặc mã tra cứu để kiểm tra tình trạng xử lý hồ sơ.

2. Mục tiêu và phạm vi
2.1. Mục tiêu
- Tin học hóa quy trình tiếp nhận và quản lý hồ sơ đăng ký nhập học.
- Hỗ trợ quản lý thông tin phụ huynh/người giám hộ và trẻ.
- Tạo mã hồ sơ và mã QR phục vụ tra cứu.
- Theo dõi trạng thái và lịch sử xử lý hồ sơ.
- Hỗ trợ phân công, chuyển hồ sơ giữa các nhân viên hoặc bộ phận.
- Quản lý yêu cầu bổ sung và tài liệu bổ sung.
- Hỗ trợ theo dõi hồ sơ quá hạn và thống kê tình hình xử lý.

2.2. Phạm vi

Hệ thống chỉ quản lý hồ sơ đăng ký nhập học cho trẻ tại trường mầm non.

Các đối tượng sử dụng chính:

Quản trị: Quản lý tài khoản, nhân viên, phòng ban và các danh mục liên quan.

Nhân viên: Tiếp nhận, phân công, xử lý, cập nhật và theo dõi hồ sơ.

Phụ huynh/Người giám hộ: Tra cứu tình trạng xử lý hồ sơ thông qua mã QR hoặc mã tra cứu.

3. Công nghệ sử dụng
Thành phần: 
Công nghệ 

Ngôn ngữ lập trình phía máy chủ: 
PHP 8.4

Giao diện: 
HTML, CSS, JavaScript

Cơ sở dữ liệu: 
MySQL 8.4

Máy chủ web:
Apache

Quản lý thư viện:
Composer

Thư viện gửi email:
PHPMailer

Đóng gói và triển khai:
Docker, Docker Compose

Công cụ quản lý cơ sở dữ liệu:
MySQL Workbench

Quản lý mã nguồn:
Git, GitHub

4. Các chức năng chính
4.1. Quản trị hệ thống
- Đăng nhập và đăng xuất.
- Quản lý tài khoản người dùng.
- Quản lý phòng ban.
- Quản lý loại hồ sơ.
- Quản lý thông tin nhân viên.

4.2. Tiếp nhận và quản lý hồ sơ
- Quản lý thông tin phụ huynh/người giám hộ.
- Quản lý thông tin trẻ đăng ký nhập học.
- Tạo hồ sơ đăng ký nhập học.
- Sinh mã hồ sơ và mã QR phục vụ tra cứu.
- Quản lý thông tin và tài liệu đính kèm.

4.3. Theo dõi và xử lý hồ sơ
- Phân công nhân viên xử lý hồ sơ.
- Chuyển hồ sơ giữa các bộ phận.
- Cập nhật trạng thái xử lý.
- Ghi nhận lịch sử xử lý hồ sơ.
- Gửi yêu cầu bổ sung hồ sơ.
- Tiếp nhận tài liệu bổ sung.
- Theo dõi thời hạn xử lý và hồ sơ quá hạn.
- Cập nhật kết quả xử lý.

4.4. Tra cứu hồ sơ
- Tra cứu bằng mã hồ sơ hoặc mã QR.
- Theo dõi trạng thái hiện tại.
- Xem thông tin và lịch sử xử lý được hệ thống cho phép công khai.

4.5. Thống kê
- Thống kê tổng số hồ sơ.
- Thống kê hồ sơ theo trạng thái.
- Theo dõi hồ sơ yêu cầu bổ sung.
- Theo dõi hồ sơ quá hạn.

5. Cấu trúc thư mục dự án

QLHOSO_NHAPHOC_BANGQR/
│
├── README.md
├── progress-report/
├── thesis/
│   ├── doc/
│   ├── pdf/
│   ├── abs/
│   └── refs/
├── soft/
│
├── setup/
│   └── database/
│       ├── QLHOSO_NHAPHOC_BANGQR.sql
│       └── backup_qlhoso.sql
│
├── app/
│   ├── controllers/
│   ├── models/
│   ├── services/
│   └── views/
│       └── auth/
│
├── config/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── images/
│   │   └── js/
│   └── Các trang PHP
│
├── upload/
│   └── supplements/
│
├── vendor/
│
├── Dockerfile
├── docker-compose.yml
├── composer.json
├── composer.lock
├── .env
├── .gitignore
├── php-upload.ini
└── test_connection.php

Chức năng các thư mục:
- progress-report/: Lưu báo cáo tiến độ thực hiện đồ án.
- thesis/: Lưu báo cáo, slide và tài liệu tham khảo.
- soft/: Lưu thông tin các phần mềm sử dụng trong quá trình thực hiện.
- setup/database/: Lưu tệp SQL phục vụ khởi tạo và sao lưu cơ sở dữ liệu.
- app/: Chứa các thành phần xử lý nghiệp vụ của hệ thống.
- config/: Chứa các tệp cấu hình.
- public/: Chứa các trang truy cập và tài nguyên giao diện.
- upload/: Lưu các tài liệu được tải lên trong quá trình sử dụng hệ thống.
- vendor/: Chứa các thư viện được quản lý bởi Composer.

6. Hướng dẫn cài đặt và chạy dự án bằng Docker
6.1. Yêu cầu môi trường
Cần chuẩn bị: Docker Desktop.
Git (nếu tải mã nguồn bằng Git).
Trình duyệt web.

6.2. Tải mã nguồn
Mở terminal tại thư mục muốn chứa toàn bộ thư mục QLHOSO_NHAPHOC_BANGQR nhập lệnh:c
git clone https://github.com/Tmy-1007/csn-da24ttc-trannguyenthaomy-xdhttnvtdxlhsbmqr.git

6.3. Cấu hình môi trường
Tạo tệp .env tại thư mục gốc dự án dựa trên .env.example.
Điền các thông tin cấu hình tương ứng:
MYSQL_ROOT_PASSWORD=MyDockerPass123!
APP_BASE_URL=http://localhost:8000
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=thaomyda24ttc@gmail.com
SMTP_PASS=thaomyda24ttc@126
SMTP_FROM_NAME=He thong quan ly ho so nhap hoc

6.4. Khởi động hệ thống
Mở Terminal tại thư mục gốc dự án và chạy:
docker compose up -d --build

Kiểm tra các container:
docker compose ps

Xem nhật ký hoạt động khi cần:
docker compose logs -f

6.5. Truy cập hệ thống
Sau khi các container khởi động thành công, truy cập:
http://localhost:8000

6.6. Truy cập hệ thống từ thiết bị khác trong cùng mạng LAN

Ngoài việc truy cập hệ thống trực tiếp trên máy tính chạy Docker, người dùng có thể sử dụng điện thoại hoặc máy tính khác để truy cập hệ thống khi các thiết bị được kết nối cùng một mạng Wi-Fi hoặc mạng LAN.
**Bước 1. Xác định địa chỉ IP của máy tính chạy Docker**
Trên máy tính Windows, mở PowerShell hoặc Command Prompt và nhập lệnh:
ipconfig

Tìm thông tin tại mục **Wireless LAN adapter Wi-Fi** nếu đang sử dụng Wi-Fi, hoặc **Ethernet adapter** nếu đang sử dụng mạng dây.
Tìm dòng:
```text
IPv4 Address
```

Ví dụ:
```text
IPv4 Address. . . . . . . . . . . : 192.168.1.10
```
Trong ví dụ này, địa chỉ IP của máy tính là `192.168.1.10`.

**Bước 2. Cấu hình địa chỉ IP trong tệp .env**
Mở tệp .env tại thư mục gốc dự án và cập nhật:
APP_BASE_URL=http://IP_MAY:8000
Ví dụ:
APP_BASE_URL=http://192.168.1.10:8000

Thay địa chỉ IP ví dụ bằng IP thực tế của máy tính chạy Docker.

**Bước 3. Kiểm tra đường dẫn tạo mã QR trong public/case-detail.php**
Mở tệp public/case-detail.php và kiểm tra đoạn code tạo đường dẫn tra cứu hồ sơ, sau đó đổi đường dẫn theo ip thiết bị.
Đảm bảo đường dẫn QR sử dụng địa chỉ máy chủ phù hợp, không ghi cố định localhost, để thiết bị khác trong mạng LAN có thể truy cập.
Nếu ứng dụng sử dụng biến môi trường APP_BASE_URL, cần bảo đảm code đọc đúng biến này và ghép với đường dẫn tra cứu, mã token của hồ sơ.
Ví dụ về cách lấy địa chỉ cơ sở:

if (
    $host === 'localhost:8000' ||
    $host === '192.168.1.10:8000'
) {
    $baseUrl = 'http://192.168.1.10:8000';
}

Đường dẫn tra cứu có thể được tạo theo dạng:

$trackingUrl = $baseUrl . '/track.php?token='
    . urlencode($case['tracking_token']);

**Bước 4. Khởi động hệ thống**
Mở Terminal tại thư mục dự án và chạy:
Khởi động container:
docker compose up -d

Kiểm tra container:
docker compose ps

**Bước 5. Truy cập từ thiết bị khác**
Trên điện thoại hoặc máy tính khác:
1. Kết nối cùng mạng Wi-Fi/LAN với máy tính chạy Docker.
2. Mở trình duyệt web.
3. Nhập đường dẫn truy cập vừa tạo.
Ví dụ: http://192.168.1.10:8000

http://192.168.1.10:8000

Thay địa chỉ IP ví dụ bằng IP thực tế của máy tính chạy Docker.

**Bước 6. Kiểm tra chức năng mã QR**
- Đăng nhập hệ thống.
- Mở trang chi tiết một hồ sơ tại case-detail.php.
- Kiểm tra đường dẫn tra cứu được tạo từ mã QR.
- Quét mã QR bằng điện thoại.
- Kiểm tra điện thoại có mở được trang tra cứu hồ sơ hay không.

**Lưu ý:**
- Địa chỉ IP trong .env phải là IP của máy tính đang chạy Docker, không phải IP của điện thoại.
- Nếu IP máy tính thay đổi, cần cập nhật lại APP_BASE_URL.
- Sau khi thay đổi cấu hình, cần tạo hoặc kiểm tra lại mã QR để bảo đảm đường dẫn sử dụng địa chỉ mới.
- Mã QR đã tạo trước đó có thể vẫn chứa đường dẫn cũ.
- Nếu không truy cập được, kiểm tra Windows Firewall và cho phép kết nối đến cổng TCP 8000 trên mạng riêng.
- Cách truy cập này chỉ hoạt động trong cùng mạng nội bộ, không phải đường dẫn truy cập công khai trên Internet.

6.7. Dừng hệ thống
Sử dụng lệnh:
docker compose down
Lưu ý: Lệnh trên dừng và xóa các container nhưng giữ lại volume dữ liệu MySQL.

7. Cơ sở dữ liệu
Tên cơ sở dữ liệu: qlhoso_nhaphoc_bangqr

Các tệp SQL được lưu tại:
setup/database/

QLHOSO_NHAPHOC_BANGQR.sql: Tệp SQL phục vụ khởi tạo cơ sở dữ liệu.

backup_qlhoso.sql: Tệp sao lưu cơ sở dữ liệu.

Khi chạy bằng Docker Compose, MySQL được cấu hình tạo cơ sở dữ liệu tự động thông qua biến môi trường MYSQL_DATABASE.
Nếu cần khôi phục dữ liệu từ tệp sao lưu, thực hiện thao tác nhập SQL vào cơ sở dữ liệu tương ứng.

8. Tài khoản đăng nhập thử nghiệm

Các tài khoản dưới đây được sử dụng để kiểm tra những nhóm quyền của hệ thống.

Vai trò: Quản trị viên
Tên đăng nhập: Thảo my
Mật khẩu: 987654321

Vai trò: Quản lý
Tên đăng nhập: Nhân viên 01
Mật khẩu: 123456789

Vai trò: Nhân viên xử lý
Tên đăng nhập: Nhân viên 02
Mật khẩu: 123456789

Vai trò: Nhân viên tiếp nhận
Tên đăng nhập: Nhân viên 03
Mật khẩu: 123456789

9. Kiểm thử hệ thống
Các nội dung kiểm thử dự kiến bao gồm:
Kiểm tra chức năng đăng nhập và phân quyền.
Kiểm tra quản lý thông tin phụ huynh/người giám hộ.
Kiểm tra quản lý thông tin trẻ.
Kiểm tra tiếp nhận và tạo hồ sơ.
Kiểm tra tạo và tra cứu mã QR.
Kiểm tra phân công và chuyển hồ sơ.
Kiểm tra cập nhật trạng thái và lịch sử xử lý. 
Kiểm tra yêu cầu bổ sung và gửi tài liệu bổ sung.
Kiểm tra theo dõi hồ sơ quá hạn.
Kiểm tra thống kê và các chức năng liên quan.
Kết quả kiểm thử chi tiết được cập nhật trong quá trình hoàn thiện đồ án.

10. Tài liệu đồ án
Các tài liệu liên quan được lưu trong thư mục thesis/, bao gồm:
    Báo cáo đồ án.
    Bản PDF báo cáo.
    Slide thuyết trình.
    Tài liệu tham khảo.
    Các báo cáo tiến độ được lưu trong thư mục progress-report/.

11. Thông tin sinh viên thực hiện
Họ và tên: Trần Nguyễn Thảo My
Mã số sinh viên: 110124126
Lớp: DA24TTTC
Trường: Đại học Trà Vinh
Mail sinh viên: 110124126@st.tvu.edu.vn
Email: thaomyntdhtv@gmail.com
Số điện thoại: 0704889368
GitHub: https://github.com/Tmy-1007