<?php
require APP_ROOT . "/Backend/bootstrap.php";
require_once APP_ROOT . "/Backend/services/metrics.php";
$page = "reports";
// Báo cáo dùng cùng kỳ thống kê với Tổng quan.
$month = reporting_month();
$from = $month . "-01";
$to = date("Y-m-t", strtotime($from));
$until = date("Y-m-d", strtotime($from . " +1 month"));

// Chỉ vẽ các tuần thuộc tháng đang báo cáo, không hiển thị các tháng cũ.
$values = [];
$labels = [];
$daysInMonth = (int) date("t", strtotime($from));
for ($day = 1; $day <= $daysInMonth; $day += 7) {
    $weekFrom = sprintf("%s-%02d", $month, $day);
    $lastDay = min($day + 6, $daysInMonth);
    $weekUntil = date("Y-m-d", strtotime(sprintf("%s-%02d +1 day", $month, $lastDay)));
    $labels[] = "Tuần " . (count($labels) + 1);
    $values[] = (float) scalar(
        $db,
        "SELECT COALESCE(SUM(o.value),0)
         FROM opportunities o
         JOIN customers c ON c.id=o.customer_id
         WHERE c.deleted_at IS NULL AND o.stage='Thành công'
           AND o.closed_at>=? AND o.closed_at<?",
        [$weekFrom, $weekUntil]
    );
}

// Mỗi nhân viên có 4 chỉ số. Dùng các truy vấn ngắn để dễ theo dõi khi báo cáo.
$people = all($db, "SELECT id,name FROM users WHERE role='staff' ORDER BY id");
$performance = [];
foreach ($people as $person) {
    $parameters = [$person["id"], $from, $until];
    $person["deals"] = (int) scalar(
        $db,
        "SELECT COUNT(*)
        FROM opportunities o
        JOIN customers c ON c.id=o.customer_id
        WHERE o.assigned_to=? AND c.deleted_at IS NULL AND o.created_at>=? AND o.created_at<?",
        $parameters
    );
    $person["revenue"] = scalar(
        $db,
        "SELECT COALESCE(SUM(o.value),0)
        FROM opportunities o
        JOIN customers c ON c.id=o.customer_id
        WHERE o.assigned_to=? AND c.deleted_at IS NULL AND o.stage='Thành công' AND o.closed_at>=? AND o.closed_at<?",
        $parameters
    );
    $person["tasks"] = (int) scalar(
        $db,
        "SELECT COUNT(*)
        FROM appointments a
        JOIN customers c ON c.id=a.customer_id
        WHERE a.assigned_to=? AND c.deleted_at IS NULL AND a.starts_at>=? AND a.starts_at<?",
        $parameters
    );
    $person["completed"] = (int) scalar(
        $db,
        "SELECT COUNT(*)
        FROM appointments a
        JOIN customers c ON c.id=a.customer_id
        WHERE a.assigned_to=? AND c.deleted_at IS NULL AND a.status='Hoàn thành' AND a.starts_at>=? AND a.starts_at<?",
        $parameters
    );
    $performance[] = $person;
}

// Phân bố giai đoạn của giao dịch được tạo trong kỳ báo cáo.
$stageCounts = all(
    $db,
    "SELECT o.stage,COUNT(*) total
        FROM opportunities o
        JOIN customers c ON c.id=o.customer_id
        WHERE c.deleted_at IS NULL AND o.created_at>=? AND o.created_at<?
        GROUP BY o.stage",
    [$from, $until]
);

// Tính bốn thẻ và so sánh với kỳ liền trước có cùng số ngày.
$statCards = report_metric_cards($db, $from, $until);


// Trả dữ liệu cho một trang báo cáo tổng hợp, không nhận tab từ URL.
send_page(
    $page,
    compact(
        "from",
        "to",
        "statCards",
        "values",
        "labels",
        "stageCounts",
        "performance"
    )
);
