<?php
require APP_ROOT . "/Backend/bootstrap.php";

// Chỉ chấp nhận POST; kiểm tra CSRF trước khi xóa phiên đăng nhập.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit();
}

check_csrf();

// Xóa cả dữ liệu phiên trên máy chủ và cookie phiên trong trình duyệt.
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $params["path"],
        "domain" => $params["domain"],
        "secure" => $params["secure"],
        "httponly" => $params["httponly"],
        "samesite" => $params["samesite"] ?? "Lax"
    ]);
}
session_destroy();

// Sau khi hủy session, chuyển về đăng nhập bằng phản hồi 303.
header("Cache-Control: no-store, private");
header("Location: " . APP_BASE . "login.php", true, 303);
exit();
