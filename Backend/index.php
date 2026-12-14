<?php
// Điểm vào duy nhất. Chỉ cho phép các trang/chức năng đã khai báo bên dưới.
define("APP_ROOT", dirname(__DIR__));
$scriptDirectory = str_replace(chr(92), "/", dirname($_SERVER["SCRIPT_NAME"]));
$baseDirectory = preg_replace("#/Backend$#", "", $scriptDirectory);
define("APP_BASE", rtrim($baseDirectory, "/") . "/");

// Ánh xạ URL sang controller đọc dữ liệu hoặc action xử lý thao tác.
$routes = [
    "landing" => "Backend/controllers/landing.php",
    "index" => "Backend/controllers/index.php",
    "customers" => "Backend/controllers/customers.php",
    "opportunities" => "Backend/controllers/opportunities.php",
    "calendar" => "Backend/controllers/calendar.php",
    "reports" => "Backend/controllers/reports.php",
    "login" => "Backend/controllers/login.php",
    "logout" => "Backend/controllers/logout.php",
    "setup" => "Backend/controllers/setup.php",
    "actions/save" => "Backend/actions/save.php"
];
// Nhận route do .htaccess chuyển vào; từ chối route ngoài danh sách.
$route = $_GET["_route"] ?? "landing";
unset($_GET["_route"]);
if (!is_string($route) || !isset($routes[$route])) {
    http_response_code(404);
    exit("Không tìm thấy trang.");
}
define("APP_ROUTE", $route);
// Trình duyệt nhận HTML khởi động; fetch với Accept: application/json nhận dữ liệu.
// Trang dữ liệu kiểm tra đăng nhập ở bootstrap.php; landing là trang HTML công khai.
$viewPages = ["index", "customers", "opportunities", "calendar", "reports", "login", "setup"];
header("Cache-Control: no-store, private");
header("Vary: Accept");
if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    in_array($route, $viewPages, true) &&
    !str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json")
) {
    readfile(APP_ROOT . "/Frontend/index.html");
    exit();
}
// Yêu cầu JSON hoặc thao tác POST được chuyển tới file xử lý đã chọn.
require APP_ROOT . "/" . $routes[$route];
