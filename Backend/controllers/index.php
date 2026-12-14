<?php
require APP_ROOT . "/Backend/bootstrap.php";
require_once APP_ROOT . "/Backend/services/metrics.php";
$page = "overview";
// Tổng quan dùng kỳ thống kê chung của hệ thống.
$month = reporting_month();
$period = "week";
$from = $month . "-01";

// Truy vấn các mốc số liệu lũy kế theo tuần; JS tạo nhãn hiển thị.
$values = [];
$daysInMonth = (int) date("t", strtotime($from));
for ($day = 1; $day <= $daysInMonth; $day += 7) {
    $lastDay = min($day + 6, $daysInMonth);
    $cutoff = date("Y-m-d", strtotime(sprintf("%s-%02d +1 day", $month, $lastDay)));
    $values[] = (int) scalar(
        $db,
        "SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND created_at>=? AND created_at<?",
        [$from, $cutoff]
    );
}

// Đếm khách đang hoạt động theo nguồn; không phụ thuộc kỳ thống kê cố định.
$sourceData = all(
    $db,
    "SELECT source,COUNT(*) total FROM customers WHERE deleted_at IS NULL GROUP BY source ORDER BY total DESC"
);

// Ba thẻ thống kê; số liệu biểu đồ được truy vấn riêng.
$statCards = overview_metric_cards($db, $month);


// Gửi một phản hồi JSON để render.overview() dựng toàn bộ nội dung Tổng quan.
send_page($page, compact("month", "period", "from", "statCards", "values", "sourceData"));
