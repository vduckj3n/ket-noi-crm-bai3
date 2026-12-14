<?php
require APP_ROOT . "/Backend/bootstrap.php";
require_once APP_ROOT . "/Backend/services/metrics.php";
$page = "opportunities";
// Đọc từ khóa và giai đoạn cần lọc trên URL.
$q = trim(query_param("q", ""));
$stage = query_param("stage", "");
if (!in_array($stage, stages(), true)) {
    $stage = "";
}
$where = ["c.deleted_at IS NULL"];
$params = [];
// Tìm theo tiêu đề giao dịch, tên khách hàng hoặc công ty.
if ($q !== "") {
    $where[] = "(o.title LIKE ? OR c.name LIKE ? OR c.company LIKE ?)";
    $params = array_fill(0, 3, "%" . $q . "%");
}
// Lọc theo giai đoạn hợp lệ.
if ($stage !== "") {
    $where[] = "o.stage=?";
    $params[] = $stage;
}
// Đếm kết quả tìm kiếm để phân trang danh sách.
$total = (int) scalar($db, "SELECT COUNT(*) FROM opportunities o JOIN customers c ON c.id=o.customer_id WHERE " . implode(" AND ", $where), $params);
$perPage = 6;
$pages = max(1, (int) ceil($total / $perPage));
$p = min($pages, max(1, (int) query_param("p", "1")));
$offset = ($p - 1) * $perPage;
// Danh sách giao dịch kèm khách hàng và người phụ trách, phân trang tại backend.
$deals = all(
    $db,
    "SELECT o.*,c.name customer_name,c.company,u.name staff_name
            FROM opportunities o
            JOIN customers c ON c.id=o.customer_id
            JOIN users u ON u.id=o.assigned_to
            WHERE " .
        implode(" AND ", $where) .
        " ORDER BY o.id DESC LIMIT " . $perPage . " OFFSET " . $offset,
    $params
);
// Dữ liệu cho danh sách chọn trong biểu mẫu.
$staff = all($db, "SELECT id,name FROM users WHERE role='staff' ORDER BY id");
$formCustomers = all($db, "SELECT id,name,company FROM customers WHERE deleted_at IS NULL ORDER BY name");

// Ba thẻ thống kê theo từ khóa, độc lập giai đoạn của danh sách.
$statCards = opportunity_metric_cards($db, $q);


// Trả JSON cho render.opportunities(), kèm dữ liệu lựa chọn trong form.
send_page($page, compact("statCards", "q", "staff", "stage", "deals", "formCustomers", "total", "perPage", "pages", "p", "offset"));
