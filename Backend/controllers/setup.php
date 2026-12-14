<?php
require APP_ROOT . "/Backend/bootstrap.php";
$error = "";
$installed = false;
// Có tài khoản trong bảng users nghĩa là đã cài đặt; không chạy seed lại.
if (isset($db)) {
    try {
        $installed = (int) scalar($db, "SELECT COUNT(*) FROM users") > 0;
    } catch (PDOException $ex) {
    }
}
// Chỉ cho khởi tạo khi chưa cài đặt và POST có CSRF hợp lệ.
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$installed) {
    check_csrf();
    try {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $config["database"])) {
            throw new RuntimeException("Tên CSDL chỉ được chứa chữ, số và dấu gạch dưới.");
        }
        // Kết nối chưa chọn CSDL để tạo database và các bảng từ schema.sql.
        $db = connect_database($config, false);
        $db->exec(
            "CREATE DATABASE IF NOT EXISTS `" .
                $config["database"] .
                "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $db->exec("USE `" . $config["database"] . "`");
        $db->exec(file_get_contents(APP_ROOT . "/Backend/database/schema.sql"));
        require APP_ROOT . "/Backend/database/seed.php";
        // Thêm dữ liệu mẫu trong giao dịch; chỉ ghi nhận khi hoàn tất.
        $db->beginTransaction();
        seed_database($db);
        $db->commit();
        flash("Khởi tạo thành công. Đăng nhập để bắt đầu sử dụng.");
        redirect("login.php");
    // Có lỗi thì hoàn tác dữ liệu mẫu chưa commit và trả thông báo cài đặt.
    } catch (Throwable $ex) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        $error =
            "Chưa thể khởi tạo. Kiểm tra MySQL đã chạy và thông tin trong Backend/config.php. Chi tiết: " .
            $ex->getMessage();
    }
}
// Trả trạng thái cài đặt và tên CSDL; không gửi mật khẩu kết nối.
send_page("setup", [
    "error" => $error,
    "installed" => $installed,
    "config" => ["database" => $config["database"]]
]);
