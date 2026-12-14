<?php
function fill_december_calendar(PDO $db): array
{
    $monthStart = new DateTimeImmutable("2026-12-01");
    $monthEnd = $monthStart->modify("+1 month");
    $sampleToday = new DateTimeImmutable("2026-12-14");
    $dailySlots = [[9, 0], [10, 0], [11, 0], [14, 0], [15, 0], [16, 0]];
    $plans = [
        ["Gọi điện", "Hỏi thăm sau tư vấn", "Sắp xếp cuộc gọi để cập nhật nhu cầu và xác nhận bước tiếp theo.", 30],
        ["Cuộc họp", "Tư vấn phương án", "Chuẩn bị tài liệu và trao đổi về phương án phù hợp với nhu cầu hiện tại.", 60],
        ["Nhắc việc", "Theo dõi báo giá", "Rà soát báo giá và chuẩn bị giải đáp các câu hỏi của khách hàng.", 30],
        ["Gọi điện", "Khảo sát mức độ hài lòng", "Xin phản hồi về dịch vụ và ghi nhận các vấn đề cần hỗ trợ.", 30],
    ];

    $customers = all($db, "SELECT id, name, created_at FROM customers WHERE deleted_at IS NULL ORDER BY id");
    $staff = all($db, "SELECT id FROM users WHERE role='staff' ORDER BY id");
    if (!$customers || !$staff) {
        throw new RuntimeException("Cần có khách hàng đang hoạt động và nhân viên để tạo lịch.");
    }

    $appointmentsAdded = 0;
    for ($day = $monthStart; $day < $monthEnd; $day = $day->modify("+1 day")) {
        $date = $day->format("Y-m-d");
        $nextDate = $day->modify("+1 day")->format("Y-m-d");
        $dailyCount = (int) scalar($db,
            "SELECT COUNT(*) FROM appointments a JOIN customers c ON c.id=a.customer_id
             WHERE c.deleted_at IS NULL AND a.starts_at < ? AND a.ends_at > ?",
            [$nextDate, $date]
        );
        if ($dailyCount >= count($dailySlots)) {
            continue;
        }

        $eligible = array_values(array_filter($customers, static function (array $customer) use ($date): bool {
            return substr($customer["created_at"], 0, 10) <= $date;
        }));
        if (!$eligible) {
            continue;
        }

        foreach ($dailySlots as $slot => [$hour, $minute]) {
            if ($dailyCount >= count($dailySlots)) {
                break;
            }
            $start = $day->setTime($hour, $minute);
            $sequence = ((int) $day->format("j") - 1) * count($dailySlots) + $slot;
            $customer = $eligible[$sequence % count($eligible)];
            $assignee = $staff[$sequence % count($staff)];
            [$type, $title, $notes, $duration] = $plans[($sequence + (int) $day->format("j")) % count($plans)];
            $startsAt = $start->format("Y-m-d H:i:s");
            $endsAt = $start->modify("+$duration minutes")->format("Y-m-d H:i:s");
            if (one($db, "SELECT a.id FROM appointments a JOIN customers c ON c.id=a.customer_id
                         WHERE c.deleted_at IS NULL AND a.starts_at < ? AND a.ends_at > ? LIMIT 1",
                    [$endsAt, $startsAt])) {
                continue;
            }
            execute($db,
                "INSERT INTO appointments(customer_id,assigned_to,title,type,starts_at,ends_at,remind_at,status,notes)
                 VALUES(?,?,?,?,?,?,?,?,?)",
                [
                    $customer["id"],
                    $assignee["id"],
                    $title . " · " . $customer["name"],
                    $type,
                    $startsAt,
                    $endsAt,
                    $start->modify("-15 minutes")->format("Y-m-d H:i:s"),
                    $day < $sampleToday ? "Hoàn thành" : "Chưa hoàn thành",
                    "Lịch mẫu. " . $notes,
                ]
            );
            $dailyCount++;
            $appointmentsAdded++;
        }
    }

    $descriptionUpdate = $db->prepare(
        "UPDATE opportunities o JOIN customers c ON c.id=o.customer_id
         SET o.description=CASE o.stage WHEN 'Thành công' THEN ? WHEN 'Thất bại' THEN ? ELSE ? END,
             o.updated_at=o.updated_at
         WHERE c.deleted_at IS NULL AND (o.description IS NULL OR TRIM(o.description)='')"
    );
    $descriptionUpdate->execute([
        "Theo dõi tiến độ bàn giao và nhu cầu hỗ trợ sau khi chốt giao dịch.",
        "Lưu giao dịch để tham khảo khi khách hàng có nhu cầu trong tương lai.",
        "Xác nhận nhu cầu khách hàng và thống nhất bước tiếp theo.",
    ]);

    $noteUpdate = $db->prepare(
        "UPDATE appointments a JOIN customers c ON c.id=a.customer_id
         SET a.notes=?
         WHERE c.deleted_at IS NULL AND (a.notes IS NULL OR TRIM(a.notes)='')"
    );
    $noteUpdate->execute(["Rà soát thông tin khách hàng, ghi nhận phản hồi và xác định bước chăm sóc tiếp theo."]);

    return [$appointmentsAdded, $descriptionUpdate->rowCount(), $noteUpdate->rowCount()];
}

// Setup calls the function inside its own transaction; direct runs use a CLI transaction.
if (realpath($_SERVER["SCRIPT_FILENAME"] ?? "") !== __FILE__) {
    return;
}
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit();
}

date_default_timezone_set("Asia/Ho_Chi_Minh");
require __DIR__ . "/../connect.php";
require __DIR__ . "/../helpers.php";
$db = connect_database(require __DIR__ . "/../config.php");
if ((int) scalar($db, "SELECT GET_LOCK(CONCAT(DATABASE(), ':december-2026'), 5)") !== 1) {
    throw new RuntimeException("Không lấy được khóa bổ sung dữ liệu mẫu.");
}

$db->beginTransaction();
try {
    $counts = fill_december_calendar($db);
    $db->commit();
    printf("appointments_added=%d descriptions_filled=%d notes_filled=%d\n", ...$counts);
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
} finally {
    scalar($db, "SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':december-2026'))");
}
