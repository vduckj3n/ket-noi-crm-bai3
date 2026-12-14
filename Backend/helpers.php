<?php
// Hàm dùng chung: truy vấn PDO, phiên đăng nhập, CSRF và danh mục.
// Chạy SELECT và lấy toàn bộ các dòng; giá trị được truyền riêng qua tham số PDO.
function all(PDO $db, string $sql, array $params = []): array
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

// Lấy một dòng dữ liệu; trả null nếu không tìm thấy.
function one(PDO $db, string $sql, array $params = []): ?array
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

// Lấy một giá trị, thường dùng cho COUNT hoặc SUM.
function scalar(PDO $db, string $sql, array $params = [])
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchColumn();
}

// Chạy INSERT, UPDATE hoặc DELETE bằng câu lệnh có tham số.
function execute(PDO $db, string $sql, array $params = []): void
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
}

// Giá trị URL phải là chuỗi; bỏ qua các tham số dạng mảng như q[]=... .
function query_param(string $key, string $default = ""): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

// Tạo token ngẫu nhiên một lần và giữ trong session cho các form.
function csrf(): string
{
    return $_SESSION["csrf"] ??= bin2hex(random_bytes(32));
}

// So sánh token gửi từ form; trả JSON lỗi nếu token không hợp lệ.
function check_csrf(): void
{
    if (!is_string($_POST["csrf"] ?? null) || !hash_equals(csrf(), $_POST["csrf"])) {
        send_json(["ok" => false, "message" => "Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại."], 403);
    }
}

// Lưu thông báo để trang sau hiển thị khi tải lại dữ liệu.
function flash(string $message, string $type = "success"): void
{
    $_SESSION["flash"] = [$message, $type];
}

// Chuyển sang URL khác; fetch sẽ theo chuyển hướng để lấy phản hồi mới.
function redirect(string $page): never
{
    header("Location: " . APP_BASE . ltrim($page, "/"));
    exit();
}

// Danh sách phân loại khách hàng dùng để kiểm tra dữ liệu và gửi frontend.
function groups(): array
{
    return ["Mới", "Tiềm năng", "Thân thiết", "VIP"];
}

// Kỳ cố định dùng chung cho Tổng quan và Báo cáo.
function reporting_month(): string
{
    return "2026-12";
}

// Các nguồn khách hàng được ứng dụng chấp nhận.
function sources(): array
{
    return ["Website", "Giới thiệu", "Mạng xã hội", "Khác"];
}

// Các giai đoạn giao dịch; hai giai đoạn cuối là đã đóng.
function stages(): array
{
    return ["Mới tiếp nhận", "Đang tư vấn", "Đã gửi báo giá", "Đàm phán", "Thành công", "Thất bại"];
}

// Trả JSON cho JavaScript. PHP không dựng HTML giao diện.
function send_json(array $data, int $status = 200): never
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit();
}

// Controller chỉ truyền những biến cần thiết, không truyền toàn bộ biến cục bộ.
function send_page(string $page, array $data = []): never
{
    global $currentUser;
    $user = null;
    if (isset($currentUser)) {
        $user = ["id" => $currentUser["id"], "name" => $currentUser["name"], "role" => $currentUser["role"]];
    }
    // Lấy thông báo và dữ liệu form lỗi một lần rồi xóa khỏi session.
    $session = [];
    foreach (["flash", "old_input"] as $key) {
        if (isset($_SESSION[$key])) {
            $session[$key] = $_SESSION[$key];
            unset($_SESSION[$key]);
        }
    }
    // Gửi dữ liệu chung của giao diện cùng dữ liệu riêng của trang trong khóa data.
    send_json([
        "ok" => true,
        "page" => $page,
        "csrf" => csrf(),
        "currentUser" => $user,
        "today" => date("Y-m-d"),
        "catalogs" => ["groups" => groups(), "sources" => sources(), "stages" => stages()],
        "session" => (object) $session,
        "data" => $data
    ]);
}
