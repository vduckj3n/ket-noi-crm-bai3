<?php
function fill_december_report(PDO $db): array
{
    $staffIds = array_column(all($db, "SELECT id FROM users WHERE role='staff' ORDER BY id"), "id");
    if (!$staffIds) {
        throw new RuntimeException("Cần có nhân viên để phân công giao dịch mẫu.");
    }

    $customers = [
        ["Nguyễn Khánh Vân", "Thương mại Lam Giang", "Hà Nội", "1989-04-16", 1],
        ["Trần Gia Phúc", "Nội thất Mộc Nhiên", "TP. Hồ Chí Minh", "1986-07-23", 2],
        ["Lê Minh Châu", "Studio Bờ Nam", "Đà Nẵng", "1992-03-12", 3],
        ["Phạm Bảo An", "Dịch vụ Vạn Lộc", "Hải Phòng", "1988-10-06", 4],
        ["Đỗ Thanh Hà", "Giải pháp An Khê", "Hà Nội", "1991-12-09", 8],
        ["Vũ Nhật Quang", "Vận tải Sông Hồng", "Hải Phòng", "1987-05-21", 9],
        ["Bùi Thảo Vy", "Thực phẩm Vườn Xanh", "Đà Nẵng", "1993-01-17", 10],
        ["Hoàng Anh Khoa", "Công nghệ Tân Hải", "TP. Hồ Chí Minh", "1990-08-30", 11],
    ];
    $deals = [
        [0, "Website giới thiệu dịch vụ", 18000000, "Thành công", 1, 4],
        [1, "Danh mục sản phẩm trực tuyến", 24000000, "Thành công", 2, 7],
        [2, "Gói quản lý lịch hẹn", 15000000, "Thất bại", 3, 6],
        [3, "Bảo trì hệ thống", 16000000, "Đàm phán", 4, 18],
        [4, "Bộ công cụ chăm sóc khách hàng", 28000000, "Thành công", 8, 12],
        [5, "Quản lý yêu cầu vận chuyển", 22000000, "Đã gửi báo giá", 9, 22],
        [6, "Website giới thiệu thực phẩm", 20000000, "Thất bại", 10, 13],
        [7, "Tích hợp biểu mẫu liên hệ", 14000000, "Thành công", 11, 14],
        [0, "Đào tạo quản trị nội dung", 12000000, "Đang tư vấn", 10, 23],
        [2, "Hỗ trợ vận hành studio", 11000000, "Mới tiếp nhận", 12, 26],
        [5, "Báo cáo theo dõi đơn hàng", 26000000, "Đàm phán", 13, 29],
        [6, "Thiết lập danh mục hàng hóa", 17000000, "Đã gửi báo giá", 14, 30],
    ];

    $customerIds = [];
    $newCustomers = 0;
    $newDeals = 0;
    foreach ($customers as $index => [$name, $company, $address, $birthday, $day]) {
        $email = "crm.sample.dec2026." . ($index + 1) . "@example.com";
        $existing = one($db, "SELECT id,deleted_at FROM customers WHERE email=? ORDER BY id LIMIT 1", [$email]);
        if ($existing) {
            $customerIds[$index] = $existing["deleted_at"] === null ? $existing["id"] : null;
            continue;
        }

        $createdAt = sprintf("2026-12-%02d 09:00:00", $day);
        execute($db,
            "INSERT INTO customers(name,company,email,phone,date_of_birth,address,customer_group,source,created_at,updated_at)
             VALUES(?,?,?,?,?,?,?,?,?,?)",
            [$name, $company, $email, sprintf("09000012%02d", $index + 1), $birthday, $address,
                groups()[$index % 4], sources()[$index % 4], $createdAt, $createdAt]
        );
        $customerIds[$index] = (int) $db->lastInsertId();
        execute($db,
            "INSERT INTO customer_activities(customer_id,user_id,type,content,created_at) VALUES(?,?,?,?,?)",
            [$customerIds[$index], $staffIds[$index % count($staffIds)], "Ghi chú", "Hồ sơ mẫu cho báo cáo tháng 12/2026.", $createdAt]
        );
        $newCustomers++;
    }

    foreach ($deals as $index => [$customer, $title, $value, $stage, $createdDay, $closingDay]) {
        $customerId = $customerIds[$customer];
        $title = "Mẫu · " . $title;
        if ($customerId === null || one($db, "SELECT id FROM opportunities WHERE customer_id=? AND title=?",
                [$customerId, $title])) {
            continue;
        }
        $createdAt = sprintf("2026-12-%02d 10:00:00", $createdDay);
        $expectedClose = sprintf("2026-12-%02d", $closingDay);
        $closedAt = in_array($stage, ["Thành công", "Thất bại"], true) ? $expectedClose . " 11:00:00" : null;
        execute($db,
            "INSERT INTO opportunities(customer_id,assigned_to,title,value,stage,priority,expected_close,closed_at,description,created_at,updated_at)
             VALUES(?,?,?,?,?,?,?,?,?,?,?)",
            [$customerId, $staffIds[$index % count($staffIds)], $title, $value, $stage,
                $index % 3 === 0 ? "Cao" : "Thường", $expectedClose, $closedAt,
                "Giao dịch minh họa cho báo cáo tháng 12/2026.", $createdAt, $closedAt ?? $createdAt]
        );
        $newDeals++;
    }

    return [$newCustomers, $newDeals];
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
if ((int) scalar($db, "SELECT GET_LOCK(CONCAT(DATABASE(), ':december-report-2026'), 5)") !== 1) {
    throw new RuntimeException("Không lấy được khóa bổ sung dữ liệu mẫu.");
}

$db->beginTransaction();
try {
    $counts = fill_december_report($db);
    $db->commit();
    printf("customers_added=%d deals_added=%d\n", ...$counts);
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
} finally {
    scalar($db, "SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':december-report-2026'))");
}
