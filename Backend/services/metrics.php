<?php
// PHP chỉ truy vấn và chuẩn bị số liệu. charts.js vẽ đường cong từ series.
// Mỗi chỉ số chỉ có current, previous và series; nhãn/màu/icon nằm ở Frontend.
// series gồm 7 mốc cũ → mới; previous được truyền riêng để so sánh đúng kỳ.
// Gom ba giá trị của một chỉ số để các hàm dưới không lặp lại cấu trúc mảng.
function metric_card(array $series, $previous): array
{
    return ["current" => end($series), "previous" => $previous, "series" => $series];
}

// Đếm khách tồn tại tại mốc cutoff, kèm số khách hiện thuộc nhóm Thân thiết.
function metric_customer_snapshot(PDO $db, string $cutoff): array
{
    return one(
        $db,
        "SELECT COUNT(*) total, COALESCE(SUM(customer_group='Thân thiết'),0) loyal
            FROM customers
            WHERE created_at<? AND (deleted_at IS NULL OR deleted_at>=?)",
        [$cutoff, $cutoff]
    );
}
// Đếm hồ sơ tạo trong khoảng [from, until), chỉ lấy khách chưa xóa.
function metric_new_customers(PDO $db, string $from, string $until): int
{
    return (int) scalar(
        $db,
        "SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND created_at>=? AND created_at<?",
        [$from, $until]
    );
}
// Tính giao dịch mở tại mốc cutoff và tỷ lệ thắng của các giao dịch đã đóng.
function metric_opportunity_snapshot(PDO $db, string $cutoff, string $query = ""): array
{
    $where = ["o.created_at<?", "c.created_at<?", "(c.deleted_at IS NULL OR c.deleted_at>=?)"];
    $args = [$cutoff, $cutoff, $cutoff, $cutoff, $cutoff, $cutoff, $cutoff];
    if ($query !== "") {
        $where[] = "(o.title LIKE ? OR c.name LIKE ? OR c.company LIKE ?)";
        array_push($args, "%" . $query . "%", "%" . $query . "%", "%" . $query . "%");
    }
    $row = one(
        $db,
        "SELECT
        COALESCE(SUM(CASE WHEN o.closed_at IS NULL OR o.closed_at>=? THEN o.value ELSE 0 END),0) open_value,
        COALESCE(SUM(o.closed_at IS NULL OR o.closed_at>=?),0) open_count,
        COALESCE(SUM(o.stage='Thành công' AND o.closed_at<?),0) wins,
        COALESCE(SUM(o.stage IN ('Thành công','Thất bại') AND o.closed_at<?),0) closed
        FROM opportunities o JOIN customers c ON c.id=o.customer_id WHERE " . implode(" AND ", $where),
        $args
    );
    // Tỷ lệ thắng = số Thành công / số đã đóng; chưa có kết quả thì bằng 0.
    $row["rate"] = $row["closed"] ? ((float) $row["wins"] / $row["closed"]) * 100 : 0;
    return $row;
}
// Tính giá trị chốt, khách mới, tỷ lệ thắng và giá trị chốt trung bình trong kỳ.
function metric_report_period(PDO $db, string $from, string $until): array
{
    $row = one(
        $db,
        "SELECT COALESCE(SUM(CASE WHEN o.stage='Thành công' THEN o.value ELSE 0 END),0) value, COALESCE(SUM(o.stage='Thành công'),0) wins, COUNT(*) closed
            FROM opportunities o
            JOIN customers c ON c.id=o.customer_id
            WHERE c.deleted_at IS NULL AND o.stage IN ('Thành công','Thất bại') AND o.closed_at>=? AND o.closed_at<?",
        [$from, $until]
    );
    return [
        "value" => (float) $row["value"],
        "new" => metric_new_customers($db, $from, $until),
        "rate" => $row["closed"] ? ((float) $row["wins"] / $row["closed"]) * 100 : 0,
        "average" => $row["wins"] ? (float) $row["value"] / $row["wins"] : 0
    ];
}
// Đếm khách không trùng có lịch chưa hoàn thành bắt đầu trong ngày.
function metric_customers_due(PDO $db, string $day): int
{
    return (int) scalar(
        $db,
        "SELECT COUNT(DISTINCT a.customer_id)
         FROM appointments a JOIN customers c ON c.id=a.customer_id
         WHERE c.deleted_at IS NULL AND DATE(a.starts_at)=? AND a.status='Chưa hoàn thành'",
        [$day]
    );
}
// Tạo 7 mốc kết thúc tháng, lấy đủ kỳ cố định đang hiển thị kể cả lịch đã dời sang cuối tháng.
function metric_months(): array
{
    $dates = [];
    $anchor = reporting_month() . "-01";
    for ($i = 6; $i >= 0; $i--) {
        $start = date("Y-m-d", strtotime($anchor . " -" . $i . " months"));
        $dates[] = [
            "from" => $start,
            "until" => date("Y-m-d", strtotime($start . " +1 month"))
        ];
    }
    return $dates;
}
// Bốn thẻ Khách hàng: tổng, mới, Thân thiết và khách cần chăm sóc hôm nay.
function customer_metric_cards(PDO $db): array
{
    $series = ["total" => [], "new" => [], "loyal" => [], "due" => []];
    $previousSnapshot = metric_customer_snapshot($db, reporting_month() . "-01");
    foreach (metric_months() as $range) {
        $snapshot = metric_customer_snapshot($db, $range["until"]);
        $series["total"][] = (int) $snapshot["total"];
        $series["loyal"][] = (int) $snapshot["loyal"];
        $series["new"][] = metric_new_customers($db, $range["from"], $range["until"]);
    }
    for ($i = 6; $i >= 0; $i--) {
        $series["due"][] = metric_customers_due($db, date("Y-m-d", strtotime("-" . $i . " days")));
    }
    $newPrev = metric_new_customers(
        $db,
        date("Y-m-d", strtotime(reporting_month() . "-01 -1 month")),
        reporting_month() . "-01"
    );
    return [
        "total" => metric_card($series["total"], (int) $previousSnapshot["total"]),
        "new" => metric_card($series["new"], $newPrev),
        "loyal" => metric_card($series["loyal"], (int) $previousSnapshot["loyal"]),
        "due" => metric_card($series["due"], $series["due"][5])
    ];
}
// Ba thẻ Giao dịch tính theo từ khóa, độc lập giai đoạn của danh sách.
function opportunity_metric_cards(PDO $db, string $query = ""): array
{
    $series = ["open_value" => [], "open_count" => [], "rate" => []];
    foreach (metric_months() as $range) {
        $r = metric_opportunity_snapshot($db, $range["until"], $query);
        foreach ($series as $key => $_) {
            $series[$key][] = (float) $r[$key];
        }
    }
    $previous = metric_opportunity_snapshot($db, reporting_month() . "-01", $query);
    return [
        "open_value" => metric_card($series["open_value"], $previous["open_value"]),
        "open_count" => metric_card($series["open_count"], $previous["open_count"]),
        "rate" => metric_card($series["rate"], $previous["rate"])
    ];
}
// Bốn thẻ Báo cáo dùng 7 kỳ liên tiếp có độ dài bằng kỳ chọn.
function report_metric_cards(PDO $db, string $from, string $until): array
{
    $days = max(1, (int) (new DateTime($from))->diff(new DateTime($until))->days);
    $series = ["value" => [], "new" => [], "rate" => [], "average" => []];
    for ($i = 6; $i >= 0; $i--) {
        $start = date("Y-m-d", strtotime($from . " -" . $i * $days . " days"));
        $end = date("Y-m-d", strtotime($until . " -" . $i * $days . " days"));
        $r = metric_report_period($db, $start, $end);
        foreach ($series as $key => $_) {
            $series[$key][] = $r[$key];
        }
    }
    $cards = [];
    foreach ($series as $key => $values) {
        $cards[$key] = metric_card($values, $values[5]);
    }
    return $cards;
}
// Ba thẻ Tổng quan; giá trị chốt tháng dùng kỳ cố định do controller truyền vào.
function overview_metric_cards(PDO $db, string $month): array
{
    // Tổng quan chỉ cần hai chuỗi này, không tính cả nhóm thẻ rồi bỏ bớt.
    $totals = [];
    $openCounts = [];
    foreach (metric_months() as $range) {
        $customers = metric_customer_snapshot($db, $range["until"]);
        $opportunities = metric_opportunity_snapshot($db, $range["until"]);
        $totals[] = (int) $customers["total"];
        $openCounts[] = (float) $opportunities["open_count"];
    }
    $previousCustomers = metric_customer_snapshot($db, reporting_month() . "-01");
    $previousOpportunities = metric_opportunity_snapshot($db, reporting_month() . "-01");
    $customer = metric_card($totals, (int) $previousCustomers["total"]);
    $open = metric_card($openCounts, $previousOpportunities["open_count"]);
    $series = [];
    for ($i = 6; $i >= 0; $i--) {
        $start = date("Y-m-d", strtotime($month . "-01 -" . $i . " months"));
        $series[] = metric_report_period($db, $start, date("Y-m-d", strtotime($start . " +1 month")))[
            "value"
        ];
    }
    return [
        "total" => $customer,
        "open_count" => $open,
        "monthly_value" => metric_card($series, $series[5])
    ];
}
