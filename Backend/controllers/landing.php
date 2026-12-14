<?php
// Trang giới thiệu công khai, không truy vấn CSDL hoặc yêu cầu đăng nhập.
if (!in_array($_SERVER["REQUEST_METHOD"], ["GET", "HEAD"], true)) {
    header("Allow: GET, HEAD");
    http_response_code(405);
    exit();
}
header("Content-Type: text/html; charset=utf-8");
readfile(APP_ROOT . "/Frontend/pages/landing.html");
