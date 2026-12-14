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
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    if (!is_string($email) || !is_string($password)) {
        $email = "";
        $password = "";
    }
    // Giới hạn số lần đăng nhập sai trong cùng phiên.
    if (($_SESSION["login_failures"] ?? 0) >= 8 && time() - ($_SESSION["last_failure"] ?? 0) < 300) {
        $error = "Bạn đã thử quá nhiều lần. Vui lòng chờ 5 phút.";
    } else {
        // Tìm theo email và đối chiếu mật khẩu với chuỗi băm trong CSDL.
        $user = one($db, "SELECT * FROM users WHERE email=?", [trim($email)]);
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
        $error = "Email hoặc mật khẩu chưa đúng.";
    }
}
// Trả lỗi và email đã nhập cho frontend; không gửi lại mật khẩu.
send_page("login", [
    "error" => $error,
    "formValues" => ["email" => is_string($_POST["email"] ?? null) ? $_POST["email"] : ""]
]);
