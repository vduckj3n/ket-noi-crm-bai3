<?php
require APP_ROOT . "/Backend/bootstrap.php";
require_once APP_ROOT . "/Backend/services/metrics.php";
require_once APP_ROOT . "/Backend/services/customers.php";
$page = "customers";
// Đọc tìm kiếm, nhóm khách hàng và trang hiện tại từ URL.
$q = trim(query_param("q", ""));
$group = query_param("group", "");
if (!in_array($group, groups(), true)) {
    $group = "";
}
$p = max(1, (int) query_param("p", "1"));
$perPage = 6;
// Đếm kết quả và tính phân trang trước khi đọc danh sách.
$total = count_customers($db, $q, $group);
$pages = max(1, (int) ceil($total / $perPage));
$p = min($p, $pages);
$offset = ($p - 1) * $perPage;

$customers = get_customers($db, $q, $group, $perPage, $offset);

$statCards = customer_metric_cards($db);


send_page(
    $page,
    compact(
        "q",
        "group",
        "statCards",
        "customers",
        "total",
        "offset",
        "perPage",
        "p",
        "pages"
    )
);
