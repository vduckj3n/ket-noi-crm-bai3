<?php
require APP_ROOT . "/Backend/bootstrap.php";
$page = "calendar";

// Lịch mới chỉ hiển thị danh sách theo ngày, không có chế độ tuần/tháng.
$calendarDate = query_param("date", date("Y-m-d"));
$check = DateTime::createFromFormat("!Y-m-d", $calendarDate);
if (!$check || $check->format("Y-m-d") !== $calendarDate) {
    $calendarDate = date("Y-m-d");
}
$view = "day";
$start = $calendarDate;
$end = date("Y-m-d", strtotime($start . " +1 day"));

// 2. Lấy lịch hẹn giao với khoảng thời gian đang xem.
$where = ["c.deleted_at IS NULL", "a.starts_at < ?", "a.ends_at > ?"];
$params = [$end, $start];
$events = all(
    $db,
    "SELECT a.*,c.name customer_name,c.company,u.name staff_name
            FROM appointments a
            JOIN customers c ON c.id=a.customer_id
            JOIN users u ON u.id=a.assigned_to
            WHERE " .
        implode(" AND ", $where) .
        " ORDER BY a.starts_at",
    $params
);
// Danh sách khách hàng và nhân viên cho form tạo/sửa.
$staff = all($db, "SELECT id,name FROM users WHERE role='staff' ORDER BY id");
$formCustomers = all($db, "SELECT id,name,company FROM customers WHERE deleted_at IS NULL ORDER BY name");


// Trả lịch của ngày đang chọn và dữ liệu form cho frontend.
send_page(
    $page,
    compact(
        "view",
        "start",
        "events",
        "calendarDate",
        "staff",
        "formCustomers"
    )
);
