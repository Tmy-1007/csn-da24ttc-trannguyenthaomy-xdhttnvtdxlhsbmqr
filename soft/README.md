# HƯỚNG DẪN CÀI ĐẶT PHẦN MỀM

## Dự án: Hệ thống tiếp nhận và theo dõi xử lý hồ sơ bằng mã QR

Tài liệu này hướng dẫn cài đặt các phần mềm, công cụ và môi trường cần thiết để phát triển, quản lý và triển khai dự án trên máy tính Windows khác.

Các bộ cài được lưu trong thư mục `soft` của dự án. Người tiếp nhận có thể sử dụng bộ cài có sẵn hoặc truy cập trang chủ của nhà phát triển để tải phiên bản phù hợp.

## 1. Danh sách phần mềm và công cụ sử dụng

### 1.1. PHP

- Phiên bản PHP sử dụng trên Windows: **8.4.27**.
- Phiên bản PHP chạy trong Docker: **8.4.28**.
- Mục đích: Ngôn ngữ lập trình phía máy chủ, xử lý nghiệp vụ và kết nối cơ sở dữ liệu.
- Bộ cài lưu tại: `soft/PHP/`.
- Trang tải chính thức: https://www.php.net/downloads.php?os=windows

**Lưu ý:** Dự án hiện sử dụng PHP chạy trong Docker. Bộ PHP dành cho Windows được lưu để tham khảo hoặc phục vụ nhu cầu cài đặt riêng.

### 1.2. Docker Desktop

- Phiên bản Docker Engine đang sử dụng: **29.9.3**.
- Mục đích: Quản lý môi trường chạy ứng dụng và các dịch vụ của hệ thống.
- Bộ cài lưu tại: `soft/Docker Desktop/`.
- Trang tải chính thức: https://www.docker.com/products/docker-desktop/

Docker Desktop cung cấp môi trường để chạy các container của dự án, bao gồm PHP Apache và MySQL.

### 1.3. Docker Compose

- Phiên bản đang sử dụng: **5.7.0**.
- Mục đích: Khai báo và khởi chạy các dịch vụ của dự án thông qua tệp `docker-compose.yml`.
- Docker Compose được sử dụng kèm Docker Desktop, không cần cài đặt bộ cài riêng trong thư mục `soft`.

### 1.4. MySQL Server

- Phiên bản cài đặt trên Windows: **8.4.13**.
- Phiên bản sử dụng trong Docker: **MySQL 8.4**.
- Mục đích: Quản lý và lưu trữ dữ liệu của hệ thống.
- Bộ cài lưu tại: `soft/MySQL/`.
- Trang tải chính thức: https://dev.mysql.com/downloads/mysql/

Khi triển khai bằng Docker, MySQL được khởi chạy trong container riêng. Không bắt buộc cài MySQL Server trực tiếp trên Windows nếu chỉ sử dụng môi trường Docker của dự án.

### 1.5. MySQL Workbench

- Phiên bản đang sử dụng: **26.10.0**.
- Mục đích: Thiết kế mô hình cơ sở dữ liệu, thực hiện câu lệnh SQL và quản lý dữ liệu MySQL.
- Bộ cài lưu tại: `soft/MySQL Workbench/`.
- Trang tải chính thức: https://dev.mysql.com/downloads/workbench/

MySQL Workbench có thể kết nối đến MySQL trong Docker để xem, truy vấn và quản lý cơ sở dữ liệu.

### 1.6. Visual Studio Code

- Phiên bản đang sử dụng: **1.151.1**.
- Phiên bản bộ cài được lưu trong thư mục dự án: **1.108.2**.
- Mục đích: Soạn thảo, chỉnh sửa và quản lý mã nguồn PHP, CSS, JavaScript, HTML và các tệp cấu hình.
- Bộ cài lưu tại: `soft/Visual Studio Code/`.
- Trang tải chính thức: https://code.visualstudio.com/Download

Lưu ý: Phiên bản đang cài trên máy phát triển và phiên bản bộ cài lưu trữ trong dự án không giống nhau.

### 1.7. Git

- Phiên bản đang sử dụng: **2.52.0.windows.1**.
- Mục đích: Quản lý phiên bản mã nguồn, theo dõi thay đổi và hỗ trợ đồng bộ dự án với GitHub.
- Bộ cài lưu tại: `soft/Git/`.
- Trang tải chính thức: https://git-scm.com/downloads/win

### 1.8. Composer

- Phiên bản đang sử dụng trong Docker: **2.11.3**.
- Mục đích: Quản lý các thư viện và gói phụ thuộc của PHP.
- Trang tải chính thức: https://getcomposer.org/download/

Composer được sử dụng trong môi trường Docker của dự án. Không cần cài Composer riêng trên Windows nếu chỉ triển khai dự án theo cấu hình Docker hiện tại.

### 1.9. SAP PowerDesigner

- Phiên bản sử dụng: **16.1.0.3637**.
- Mục đích: Phân tích, thiết kế và xây dựng mô hình dữ liệu phục vụ quá trình thiết kế cơ sở dữ liệu.
- Bộ cài lưu tại: `soft/PowerDesigner/`.
- Trang thông tin sản phẩm: https://www.sap.com/products/technology-platform/powerdesigner-data-modeling-tools.html

Lưu ý: Bộ cài lưu trữ là tệp nén RAR. Việc cài đặt có thể yêu cầu giải nén và thực hiện theo hướng dẫn đi kèm bộ cài. Quyền sử dụng phụ thuộc vào giấy phép phần mềm.

### 1.10. Các công cụ và thư viện khác

Ngoài những phần mềm trên, dự án còn sử dụng:

- **Apache:** Máy chủ web được tích hợp trong Docker image `php:8.4-apache`, không cần cài đặt riêng.
- **PHPMailer 7.5.0:** Thư viện PHP hỗ trợ chức năng gửi email, được quản lý thông qua Composer.
- **GitHub:** Nền tảng lưu trữ và quản lý mã nguồn trực tuyến tại https://github.com/.

---

## 2. Cấu trúc thư mục phần mềm

Thư mục `soft` được tổ chức như sau:

```text
soft/
│
├── PHP/
│
├── Docker Desktop/
│
├── MySQL/
│
├── MySQL Workbench/
│
├── Visual Studio Code/
│
├── Git/
│
├── PowerDesigner/
│
└── README.md
```

Mỗi thư mục chứa bộ cài hoặc tài liệu liên quan đến phần mềm tương ứng. Các công cụ được tích hợp trong Docker như Apache và Composer không có thư mục bộ cài riêng.

---

## 3. Hướng dẫn cài đặt trên máy tính mới

### Bước 1. Cài đặt Docker Desktop

1. Mở thư mục `soft/Docker Desktop/`.
2. Chạy tệp cài đặt Docker Desktop.
3. Thực hiện các bước cài đặt theo hướng dẫn trên màn hình.
4. Khởi động Docker Desktop và chờ Docker hoạt động hoàn tất.
5. Mở PowerShell và kiểm tra:

```powershell
docker --version
docker compose version
```

Nếu cả hai lệnh hiển thị phiên bản, Docker đã sẵn sàng để sử dụng.

### Bước 2. Cài đặt Visual Studio Code

1. Mở thư mục `soft/Visual Studio Code/`.
2. Chạy tệp cài đặt VS Code.
3. Thực hiện cài đặt theo hướng dẫn.
4. Sau khi cài đặt, mở VS Code.
5. Chọn **File → Open Folder** và mở thư mục mã nguồn của dự án.

### Bước 3. Cài đặt MySQL Workbench

1. Mở thư mục `soft/MySQL Workbench/`.
2. Chạy bộ cài đặt MySQL Workbench.
3. Thực hiện các bước cài đặt theo hướng dẫn.
4. Sau khi cài đặt, mở MySQL Workbench để chuẩn bị kết nối cơ sở dữ liệu.

### Bước 4. Cài đặt Git

1. Mở thư mục `soft/Git/`.
2. Chạy bộ cài đặt Git.
3. Có thể giữ các lựa chọn mặc định trong quá trình cài đặt.
4. Mở PowerShell và kiểm tra:

```powershell
git --version
```

### Bước 5. Cài đặt các công cụ bổ sung

Tùy theo nhu cầu sử dụng, có thể cài đặt thêm PHP trên Windows, MySQL Server hoặc SAP PowerDesigner từ các bộ cài tương ứng trong thư mục `soft`.

Đối với việc chạy ứng dụng theo cấu hình hiện tại, các thành phần PHP, Apache, MySQL và Composer đã được chuẩn bị trong môi trường Docker. Không cần cài đặt riêng từng thành phần này trên Windows.

## 4. Cấu hình và chạy dự án

### Bước 1. Chuẩn bị mã nguồn

Sao chép toàn bộ thư mục dự án vào máy tính cần triển khai.

Mở thư mục gốc của dự án bằng Visual Studio Code hoặc PowerShell.

### Bước 2. Kiểm tra cấu hình môi trường

Tại thư mục gốc, kiểm tra các tệp:

- `Dockerfile`
- `docker-compose.yml`
- `.env`
- `composer.json`
- `composer.lock`

Tệp `.env` chứa các thông tin cấu hình kết nối và vận hành hệ thống. Khi chuyển dự án sang máy tính khác, cần kiểm tra và điều chỉnh các thông tin phù hợp với môi trường triển khai.

### Bước 3. Khởi chạy Docker

Mở PowerShell tại thư mục gốc của dự án và thực hiện:

```powershell
docker compose up -d --build
```

Lệnh này sẽ xây dựng image và khởi chạy các dịch vụ được khai báo trong `docker-compose.yml`.

Kiểm tra trạng thái container:

```powershell
docker compose ps
```

### Bước 4. Truy cập ứng dụng

Sau khi các container khởi chạy thành công, mở trình duyệt và truy cập:

```text
http://localhost:8000 hoặc http://IP_MAY:8000
```

Đây là địa chỉ truy cập ứng dụng trên chính máy tính đang chạy Docker.

### Bước 5. Kết nối cơ sở dữ liệu bằng MySQL Workbench

Mở MySQL Workbench và tạo kết nối mới với các thông tin theo cấu hình Docker hiện tại:

- Hostname: `127.0.0.1`
- Port: `3307`
- Username: `root`
- Password: MyDockerPass123!

Tên cơ sở dữ liệu sử dụng:

```text
qlhoso_nhaphoc_bangqr
```

Lưu ý: Các thông tin kết nối trên áp dụng cho cấu hình Docker hiện tại. Nếu thay đổi cổng hoặc thông tin trong `docker-compose.yml` và `.env`, cần cập nhật lại kết nối tương ứng.

### Bước 6. Dừng hệ thống

Khi không tiếp tục sử dụng ứng dụng, mở PowerShell tại thư mục dự án và thực hiện:

```powershell
docker compose down
```

Lệnh này dừng và gỡ các container của dự án. Dữ liệu cơ sở dữ liệu được lưu giữ hay không phụ thuộc vào cấu hình volume trong `docker-compose.yml`. Vì vậy, cần kiểm tra cấu hình lưu trữ và sao lưu dữ liệu trước khi triển khai hoặc thay đổi môi trường.

## 5. Lưu ý khi triển khai trên máy tính khác

- Cần cài đặt và khởi động Docker Desktop trước khi chạy dự án.
- Cần sao chép đầy đủ mã nguồn và các tệp cấu hình cần thiết.
- Kiểm tra tệp `.env` để bảo đảm thông tin kết nối cơ sở dữ liệu phù hợp.
- Nếu máy tính mới chưa có dữ liệu, cần thực hiện khôi phục hoặc nhập cơ sở dữ liệu từ tệp SQL sao lưu của dự án.
- Không tự ý thay đổi tên cơ sở dữ liệu, cổng kết nối hoặc cấu hình dịch vụ nếu chưa cập nhật các thành phần liên quan.
- Nếu sử dụng chức năng gửi email, cần kiểm tra lại cấu hình SMTP trước khi vận hành.
- Nếu muốn truy cập ứng dụng từ máy tính khác trong cùng mạng LAN, cần cấu hình địa chỉ truy cập phù hợp, cập nhật `APP_BASE_URL` và cho phép kết nối qua tường lửa của Windows.
- Nên sao lưu cơ sở dữ liệu định kỳ để tránh mất dữ liệu trong quá trình sử dụng.

---

Thư mục `soft` cung cấp các bộ cài và tài liệu cần thiết phục vụ quá trình cài đặt, cấu hình và triển khai dự án trên máy tính khác.

Dự án ưu tiên sử dụng Docker để thống nhất môi trường chạy PHP, Apache và MySQL, giúp hạn chế sự khác biệt về cấu hình giữa các máy tính. MySQL Workbench được sử dụng để quản lý cơ sở dữ liệu, Visual Studio Code phục vụ chỉnh sửa mã nguồn và Git hỗ trợ quản lý phiên bản dự án.