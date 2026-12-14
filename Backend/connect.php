<?php
// Kết nối MySQL bằng PDO. Setup dùng $selectDatabase=false để tạo CSDL lần đầu.
function connect_database(array $config, bool $selectDatabase = true): PDO
{
    // Ghép địa chỉ, cổng, tên CSDL và bảng mã cho kết nối PDO.
    $dsn = "mysql:host=" . $config["host"] . ";port=" . $config["port"];
    if ($selectDatabase) {
        $dsn .= ";dbname=" . $config["database"];
    }
    $dsn .= ";charset=utf8mb4";
    // Trả lỗi bằng exception, đọc dòng dạng mảng và dùng prepared statement thật.
    return new PDO($dsn, $config["username"], $config["password"], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 3,
        // Báo lỗi dữ liệu bị cắt/ép kiểu; thống nhất giờ SQL với giờ PHP của ứng dụng.
        PDO::MYSQL_ATTR_INIT_COMMAND =>
            "SET SESSION sql_mode=CONCAT_WS(',',@@SESSION.sql_mode,'STRICT_TRANS_TABLES'), time_zone='+07:00'"
    ]);
}
