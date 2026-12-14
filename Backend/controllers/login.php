<?php
require APP_ROOT . "/Backend/bootstrap.php";
// Đã đăng nhập thì chuyển về Tổng quan.
if (!empty($_SESSION["user_id"])) {
    redirect("index.php");
}
$error = "";
// Nhận thông tin đăng nhập và kiểm tra CSRF trước khi tra tài khoản.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $login = $_POST["username"] ?? $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    if (!is_string($login) || !is_string($password)) {
        $login = "";
        $password = "";
    }
    // Giới hạn số lần đăng nhập sai trong cùng phiên.
    if (($_SESSION["login_failures"] ?? 0) >= 8 && time() - ($_SESSION["last_failure"] ?? 0) < 300) {
        $error = "Bạn đã thử quá nhiều lần. Vui lòng chờ 5 phút.";
    } else {
        // Tên đăng nhập của admin mẫu dùng cùng tài khoản với email đã có.
        $identifier = trim($login);
        $user = strcasecmp($identifier, "duckien") === 0
            ? one($db, "SELECT * FROM users WHERE email=? AND role='admin'", ["kien@ketnoi.vn"])
            : one($db, "SELECT * FROM users WHERE email=?", [$identifier]);
        if ($user && password_verify($password, $user["password"])) {
            // Đổi ID phiên sau khi xác thực thành công rồi lưu ID người dùng.
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];
            unset($_SESSION["login_failures"]);
            redirect("index.php");
        }
        // Ghi lại lần thất bại để giới hạn thử mật khẩu trong cùng session.
        $_SESSION["login_failures"] = ($_SESSION["login_failures"] ?? 0) + 1;
        $_SESSION["last_failure"] = time();
        $error = "Tên đăng nhập hoặc mật khẩu chưa đúng.";
    }
}
// Trả lỗi và tên đăng nhập đã nhập cho frontend.
send_page("login", [
    "error" => $error,
    "formValues" => ["username" => $login ?? ""]
]);
