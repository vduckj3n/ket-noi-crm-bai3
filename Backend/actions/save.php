<?php
require APP_ROOT . "/Backend/bootstrap.php";
require APP_ROOT . "/Backend/validation.php";
require __DIR__ . "/customers.php";
require __DIR__ . "/opportunities.php";
require __DIR__ . "/appointments.php";

// 1. Chỉ nhận POST hợp lệ và kiểm tra token CSRF.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit();
}
check_csrf();
$action = $_POST["action"] ?? "";
$page = "index.php";

// 2. Chọn hàm xử lý. Mỗi hàm trả về đường dẫn, không tự chuyển trang.
try {
    // Đọc ID một lần rồi chuyển action tới đúng hàm khách hàng, giao dịch hoặc lịch.
    $id = (int) field("id", 20);
    switch ($action) {
        case "customer_save":
        case "customer_delete":
            $page = "customers.php";
            $page = handle_customer_action($db, $action, $id, $currentUser);
            break;
        case "opportunity_save":
        case "opportunity_delete":
            $page = "opportunities.php";
            $page = handle_opportunity_action($db, $action, $id, $currentUser);
            break;
        case "appointment_save":
            $page = "calendar.php";
            $returnDate = $_POST["return_date"] ?? "";
            if (is_string($returnDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDate)) {
                $page .= "?date=" . urlencode($returnDate);
            }
            $page = handle_appointment_save($db, $id);
            break;
        default:
            send_json(["ok" => false, "message" => "Thao tác không hợp lệ."], 400);
    }
} catch (Throwable $ex) {
    // 3. Nếu lỗi, hủy giao dịch và giữ dữ liệu người dùng vừa nhập.
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $message =
        $ex instanceof InvalidArgumentException
            ? $ex->getMessage()
            : "Chưa thể lưu dữ liệu. Vui lòng thử lại.";
    // Giữ dữ liệu biểu mẫu để người dùng sửa lỗi mà không nhập lại.
    $_SESSION["old_input"] = $_POST;
    flash($message, "error");
}
// Form thành công/lỗi đều trở về controller để lấy JSON mới.
redirect($page);
