<?php
declare(strict_types=1);
date_default_timezone_set("Asia/Ho_Chi_Minh");

// 1. Mở phiên làm việc.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"
    ]);
    session_start();
}
require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/connect.php";
$config = require __DIR__ . "/config.php";

// 2. Chỉ chuyển sang cài đặt khi CSDL chưa tồn tại; lỗi máy chủ/quyền phải báo đúng nguyên nhân.
try {
    $db = connect_database($config);
} catch (PDOException $exception) {
    $databaseError = (int) ($exception->errorInfo[1] ?? $exception->getCode());
    if ($databaseError === 1049) {
        // MySQL kết nối được nhưng chưa có CSDL, cho phép cài đặt lần đầu.
        if (APP_ROUTE !== "setup") {
            redirect("setup.php");
        }
    } else {
        if (in_array($databaseError, [1045, 1130], true)) {
            $message = "MySQL từ chối quyền kết nối (lỗi " . $databaseError . "). Kiểm tra tài khoản/quyền MySQL và Backend/config.php. Không cần chạy lại setup.";
        } else {
            $message = "Chưa kết nối được MySQL. Kiểm tra MySQL trong XAMPP và Backend/config.php. Không cần chạy lại setup.";
        }
        send_json(["ok" => false, "message" => $message], 503);
    }
}

// 3. Chỉ đăng nhập và cài đặt là các trang công khai.
if (!in_array(APP_ROUTE, ["login", "setup"], true)) {
    if (empty($_SESSION["user_id"])) {
        redirect("login.php");
    }
    $currentUser = one($db, "SELECT id,name,email,role FROM users WHERE id=?", [$_SESSION["user_id"]]);
    if (!$currentUser) {
        session_destroy();
        redirect("login.php");
    }
}
