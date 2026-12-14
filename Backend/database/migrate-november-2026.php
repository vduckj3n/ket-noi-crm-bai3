<?php
// Chạy một lần qua CLI sau khi sao lưu; không nhận request web hoặc chạy từ setup.
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit();
}
date_default_timezone_set("Asia/Ho_Chi_Minh");
require __DIR__ . "/../connect.php";
require __DIR__ . "/../helpers.php";
$db = connect_database(require __DIR__ . "/../config.php");

// Chỉ đổi ngày nghiệp vụ tháng 10/2026. Không đổi ngày sinh hoặc nội dung hồ sơ.
function move_to_november(?string $value): ?string
{
    if ($value === null || substr($value, 0, 7) !== "2026-10") {
        return $value;
    }
    $day = min((int) substr($value, 8, 2), 30);
    return sprintf("2026-11-%02d", $day) . substr($value, 10);
}

$columns = [
    "users" => ["created_at"],
    "customers" => ["created_at", "updated_at", "deleted_at"],
    "customer_activities" => ["created_at"],
    "opportunities" => ["created_at", "updated_at", "expected_close", "closed_at"],
    "appointments" => ["created_at", "starts_at", "ends_at", "remind_at"]
];
$report = ["changed_rows" => [], "changed_dates" => [], "counts" => []];
$db->beginTransaction();
try {
    foreach ($columns as $table => $dateColumns) {
        $before = all($db, "SELECT * FROM `$table` ORDER BY id FOR UPDATE");
        $report["counts"][$table] = count($before);
        $report["changed_rows"][$table] = 0;
        $report["changed_dates"][$table] = 0;
        foreach ($before as $row) {
            $expected = $row;
            foreach ($dateColumns as $column) {
                $expected[$column] = move_to_november($row[$column]);
            }
            // Dời cả thời gian kết thúc/nhắc theo giờ bắt đầu để giữ nguyên thời lượng.
            if ($table === "appointments" && $expected["starts_at"] !== $row["starts_at"]) {
                $shift = strtotime($expected["starts_at"]) - strtotime($row["starts_at"]);
                foreach (["ends_at", "remind_at"] as $column) {
                    if ($row[$column] !== null) {
                        $expected[$column] = date("Y-m-d H:i:s", strtotime($row[$column]) + $shift);
                    }
                }
            }
            if ($expected === $row) {
                continue;
            }
            $assignments = [];
            $params = [];
            foreach ($dateColumns as $column) {
                // Gán cả updated_at để MySQL không tự đổi thành thời gian chạy migration.
                $assignments[] = "`$column`=?";
                $params[] = $expected[$column];
                if ($expected[$column] !== $row[$column]) {
                    $report["changed_dates"][$table]++;
                }
            }
            $params[] = $row["id"];
            execute($db, "UPDATE `$table` SET " . implode(",", $assignments) . " WHERE id=?", $params);
            if (one($db, "SELECT * FROM `$table` WHERE id=?", [$row["id"]]) !== $expected) {
                throw new RuntimeException("Dữ liệu sau chuyển không khớp: " . $table);
            }
            $report["changed_rows"][$table]++;
        }
        foreach ($dateColumns as $column) {
            $remaining = scalar($db, "SELECT COUNT(*) FROM `$table` WHERE `$column`>=? AND `$column`<?", ["2026-10-01", "2026-11-01"]);
            if ($remaining) {
                throw new RuntimeException("Còn ngày tháng 10: " . $table . "." . $column);
            }
        }
    }
    $db->commit();
    $report["remaining_october_dates"] = 0;
    $report["non_date_fields_unchanged"] = true;
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
