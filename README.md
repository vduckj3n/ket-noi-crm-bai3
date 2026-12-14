# Kết Nối CRM

Frontend dùng HTML, CSS, JavaScript và Bootstrap. Toàn bộ PHP nằm trong Backend để xử lý session, phân quyền, kiểm tra dữ liệu, PDO. Không cần Composer hoặc npm để chạy ứng dụng.

## Chạy ứng dụng

1. Clone hoặc giải nén dự án vào thư mục `htdocs/bai3` của XAMPP rồi bật Apache và MySQL.
2. Mở `http://localhost/bai3/setup.php` và bấm **Khởi tạo ứng dụng**. Setup tạo cơ sở dữ liệu và nạp dữ liệu mẫu, gồm 186 lịch chăm sóc và số liệu báo cáo tháng 12/2026.
3. Đăng nhập tài khoản quản trị mẫu `duckien` với mật khẩu `12345678`. Để xem lịch mẫu, chọn một ngày trong tháng 12/2026 hoặc mở `calendar.php?date=2026-12-14`.

Apache cần mod_rewrite và cho phép `.htaccess`. PHP 8.1 trở lên cần pdo_mysql và mbstring. Cấu hình mặc định dùng MySQL tại `127.0.0.1:3306`, tài khoản `root`, mật khẩu trống và CSDL `ketnoi_crm_bai3`. Có thể đặt `CRM_DB_HOST`, `CRM_DB_PORT`, `CRM_DB_NAME`, `CRM_DB_USER` và `CRM_DB_PASS` hoặc sửa `Backend/config.php` tại máy cài.

Setup giữ dữ liệu và mật khẩu của bản đã cài. Bootstrap 5.3.8 và phông Inter có sẵn trong dự án; giao diện tải các tệp CSS, JavaScript và phông từ máy cài.

## Tìm file

```text
Frontend/
  index.html          HTML khởi động, Bootstrap và CSS chung
  pages/
    landing.html      Trang giới thiệu công khai
    overview.html     Tổng quan
    customers.html    Khách hàng
    opportunities.html Giao dịch
    calendar.html     Lịch chăm sóc
    reports.html      Báo cáo
    login.html        Đăng nhập
    setup.html        Cài đặt
  shared/             Mẫu dùng chung: layout, trạng thái form, thẻ và biểu đồ
  assets/css/         CSS chung và CSS riêng từng trang
  assets/js/
    api.js            Gửi HTTP, đọc JSON và receiveAndRenderPage() dựng lại trang
    navigation.js     Điều hướng, nhận submit và gọi các hàm dùng chung trong api.js
    pages/            Mỗi trang: dựng HTML, form và xử lý nút riêng
    view-helpers.js   Điền mẫu, escape HTML, định dạng ngày/tiền
    interface.js      Khởi tạo thành phần chung và nút theo trang
    ui.js             Công cụ DOM, modal, khôi phục form, phân trang
    charts.js         Vẽ biểu đồ
  assets/fonts/       Font Inter và giấy phép
Backend/
  index.php           Router PHP, trả JSON cho frontend
  controllers/        Đọc URL, SELECT và trả dữ liệu trang
  actions/            Kiểm tra/lưu/xóa dữ liệu
  services/           Hàm đọc dữ liệu khách hàng và tính thống kê
  database/           Schema và seed
  bootstrap.php       Session, kết nối và kiểm tra đăng nhập
  helpers.php         PDO, CSRF, thông báo, chuyển hướng, trả JSON
  validation.php      Kiểm tra trường biểu mẫu
  config.php          Cấu hình MySQL
  connect.php         Tạo kết nối PDO
```

`.htaccess` giữ các URL `index.php`, `customers.php`, `calendar.php`, `actions/save.php` nhưng chuyển xử lý đến `Backend/index.php`. Yêu cầu thường nhận HTML khởi động; fetch với `Accept: application/json` nhận JSON. Frontend dựng giao diện, giữ sidebar và hỗ trợ Back/Forward mà không tải lại document.

Các file HTML của hệ thống trong pages/shared là mẫu giao diện, được api.js gọi view-helpers.loadTemplates() tải khi mở trang; landing.html là trang giới thiệu HTML độc lập. Các vị trí `{{customer_name}}` được JS điền bằng dữ liệu đã escape; không có PHP, eval hoặc câu SQL trong Frontend.

## Lần theo một chức năng

| Trang / URL | Frontend dựng trang và nút | Backend đọc dữ liệu | Backend lưu dữ liệu |
| --- | --- | --- | --- |
| Tổng quan `index.php` | `pages/overview.js` | `controllers/index.php` | Không có form ghi dữ liệu |
| Khách hàng `customers.php` | `pages/customers.js` | `controllers/customers.php` | `actions/customers.php` — `customer_save`, `customer_delete` |
| Giao dịch `opportunities.php` | `pages/opportunities.js` | `controllers/opportunities.php` | `actions/opportunities.php` — `opportunity_save`, `opportunity_delete` |
| Lịch `calendar.php` | `pages/calendar.js` | `controllers/calendar.php` | `actions/appointments.php` — `appointment_save` |
| Báo cáo `reports.php` | `pages/reports.js` | `controllers/reports.php` | Không có form ghi dữ liệu hoặc xuất CSV |

Đường dẫn JS trong bảng tính từ `Frontend/assets/js/`; PHP tính từ `Backend/`. HTML tương ứng nằm trong `Frontend/pages/`.

Mở trang: `navigation.js → loadPage() → api.requestBackend() → Backend/index.php → controller → send_page() → api.receiveAndRenderPage() → render.<tên trang>()`.

Lưu form: tìm `id` của nút/form trong HTML → tìm cùng `id` hoặc `data-*` trong JS của trang → `navigation.handleFormSubmit()` → `api.postForm()` → `Backend/actions/save.php` chọn `action` → hàm xử lý trong file nghiệp vụ → chuyển về controller đọc dữ liệu mới → JSON → dựng lại trang. Lịch chỉ dùng `appointment_save`; chọn Hoàn thành/Đã hủy trong form sửa rồi Lưu.

## Dữ liệu và chức năng

5 bảng: users, customers, customer_activities, opportunities, appointments. Khách hàng không có người phụ trách; giao dịch/lịch hẹn giao cho staff. Admin/staff cùng xem/sửa dữ liệu đội; chỉ admin xóa khách hàng/giao dịch. Khách hàng xóa mềm, giao dịch xóa thật; lịch chăm sóc dùng trạng thái Đã hủy thay cho xóa. Trang Khách hàng không có thùng rác, khôi phục hoặc xóa nhiều.

Phân loại: Mới, Tiềm năng, Thân thiết, VIP. Chi tiêu là tổng giá trị giao dịch Thành công; chưa có bảng thanh toán. Ứng dụng có tìm kiếm, lọc nhóm khách hàng, quản lý giao dịch, lịch chăm sóc theo ngày và báo cáo tháng 12/2026. Báo cáo tổng hợp cố định tháng 12/2026, không có tab, chọn kỳ hoặc xuất CSV.

Trang Tổng quan cố định tháng 12/2026, gồm ba thẻ thống kê và hai biểu đồ; không có danh sách hoạt động/công việc hoặc chuông thông báo.

Trang Khách hàng dùng bảng toàn chiều rộng; đã gỡ nhập/xuất khách hàng, bộ lọc mở rộng, hồ sơ nhanh và lịch chăm sóc bên cạnh. Lọc nhóm dùng ô chọn cạnh tìm kiếm; chọn nhóm rồi bấm Tìm kiếm để gửi GET q/group và về trang 1. Không còn tab hoặc truy vấn đếm từng nhóm.

Trang Giao dịch hiển thị bảng danh sách, tìm kiếm, lọc giai đoạn và phân trang 6 dòng; đổi giai đoạn trong form sửa giao dịch.


## Đọc luồng xử lý

- `Frontend/pages/*.html` và `Frontend/shared/*.html`: comment ngắn chỉ tên ô nhập, ô chọn, nút hoặc liên kết. Luồng xử lý được đọc trong các file JS/PHP tương ứng.
- `Frontend/assets/js/pages/*.js`: dựng HTML và gắn sự kiện riêng. `api.js` gửi request, đọc JSON và render trang; `navigation.js` xử lý submit/Back/Forward; `interface.js` xử lý modal, xác nhận xóa và menu mobile. PHP chỉ xác thực/kiểm tra dữ liệu/truy vấn rồi trả JSON.

Bảng `customer_activities` hiện giữ lịch sử cũ, không còn giao diện tạo/xem hoạt động. Không xóa lịch sử này hoặc hồ sơ xóa mềm khi dọn dữ liệu kiểm thử.


## Tìm đoạn gửi dữ liệu tới backend

- Mở `Frontend/assets/js/api.js`: `requestBackend()` gọi `fetch`; `postForm()` gửi POST kèm `FormData` và cookie đăng nhập; `readBackendResult()` đọc JSON và kiểm tra lỗi backend.
- Trong `navigation.js`, `handleFormSubmit()` lấy dữ liệu form, `loadPage()` gọi `postForm()` khi là POST, sau đó gọi `receiveAndRenderPage()` trong `api.js` để đọc kết quả và dựng lại trang.
- Khách hàng (`customer_save`, `customer_delete`), Giao dịch (`opportunity_save`, `opportunity_delete`) và Lịch chăm sóc (`appointment_save`) đều dùng chung. Form HTML khai báo URL/action; không cần mỗi trang viết lại fetch.
- `view-helpers.js` có một fetch riêng để tải mẫu HTML tĩnh, không phải request thêm/sửa/xóa dữ liệu PHP.

Luồng nhận và hiển thị: `receiveAndRenderPage()` → `readBackendResult()` → dữ liệu JSON → `render[data.page](data)` → thay nội dung DOM → phát `crm:page-loaded`.


## Lịch chăm sóc

`calendar.php` hiện dùng danh sách công việc theo ngày. Chọn ngày tự tải dữ liệu; bấm Tạo để mở form mới, bấm nút cây bút của từng công việc để sửa. Đổi trạng thái trong form rồi Lưu. Không còn lưới ngày/tuần/tháng, lịch nhỏ bên phải hoặc bản thử riêng. URL `calendar-simple.php` trước đây chuyển về `calendar.php` để liên kết cũ vẫn dùng được.

Giao diện, CSS và JS nằm trong `Frontend/pages/calendar.html`, `Frontend/assets/css/calendar.css`, `Frontend/assets/js/pages/calendar.js`. Backend đọc đúng một ngày; form gửi `appointment_save` và `return_date` để giữ ngày khi lưu lỗi.

## Kỳ dữ liệu hiện tại

Kỳ thống kê cố định là tháng 12/2026, khai báo một lần trong `reporting_month()` tại `Backend/helpers.php`. Tổng quan, Báo cáo và chuỗi thẻ thống kê dùng kỳ này. Biểu đồ Báo cáo hiển thị các tuần trong tháng 12. Lịch chăm sóc vẫn xem theo ngày được chọn.

Dữ liệu nghiệp vụ trên bản cài cũ từng được chuyển từ tháng 10 sang tháng 11/2026 bằng `Backend/database/migrate-november-2026.php`. Script này chỉ chạy qua CLI. Setup tạo bộ dữ liệu mẫu riêng cho cài mới.

Lịch mẫu sau đó được dời từ ngày 17–30/11 sang 01–14/11 để có dữ liệu ngay đầu tháng. Giữ nguyên giờ, thời lượng, nhắc lịch và trạng thái; không có nút gợi ý ngày có lịch tiếp theo.

Giá trị các giao dịch mẫu được điều chỉnh về 10–30 triệu đồng/giao dịch. Các hàm seed cũng dùng khoảng tiền này; tổng trên các thẻ và báo cáo vẫn cộng từ những giao dịch phù hợp.

## Hàm lấy dữ liệu Khách hàng

`Backend/services/customers.php` chứa `count_customers($db, $q, $group)` và `get_customers($db, $q, $group, $limit, $offset)`. Mỗi hàm có câu SQL đầy đủ, execute và fetch ngay bên trong. Controller kiểm tra bộ lọc, tính phân trang, gọi các hàm này rồi `send_page()` trả JSON. Sau thêm/sửa/xóa, chuyển hướng về controller cũng đọc lại bằng `get_customers()`. Các hàm PDO dùng chung trong helpers.php vẫn phục vụ các phần khác.
