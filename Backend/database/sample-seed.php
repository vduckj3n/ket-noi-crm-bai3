<?php
// Bổ sung dữ liệu minh họa cho 7 tháng, đủ nhóm/trạng thái và lịch của từng nhân viên.
// Hàm chỉ INSERT; không sửa/xóa hồ sơ có sẵn.
function seed_extra_samples(PDO $db, int $historyDate): array
{
    // Lấy nhân viên có sẵn để liên kết dữ liệu mẫu; cần ít nhất một staff.
    $staff = array_column(all($db, "SELECT id FROM users WHERE role='staff' ORDER BY id"), "id");
    if (!$staff) {
        throw new RuntimeException("Cần ít nhất một nhân viên trước khi thêm dữ liệu mẫu.");
    }
    $created = ["customers" => [], "opportunities" => [], "appointments" => [], "customer_activities" => []];
    $people = [
        "Nguyễn Minh Tuấn",
        "Phạm Quốc Bảo",
        "Trần Thảo Nguyên",
        "Lê Khánh An",
        "Đỗ Đức Thành",
        "Lý Ngọc Linh",
        "Tạ Minh Châu",
        "Hoàng Phương Nhi",
        "Đặng Hữu Phúc",
        "Ngô Bảo Trâm",
        "Bùi Hồng Nhung",
        "Ngô Minh Tâm",
        "Tạ Quỳnh Chi",
        "Nguyễn Hà Anh",
        "Lê Quốc Hưng",
        "Hoàng Anh Dũng",
        "Đặng Minh Khôi",
        "Ngô Hải Yến",
        "Dương Quang Huy",
        "Bùi Tuấn Kiệt",
        "Trần Khánh Linh",
        "Phạm Thanh Thủy",
        "Vũ Ngọc Diệp",
        "Lý Thanh Tâm",
        "Dương Gia Bảo",
        "Lý Đức Minh",
        "Trần Thanh Huyền",
        "Phạm Ngọc Mai",
        "Vũ Thị Hạnh",
        "Bùi Thu Trang",
        "Đỗ Ngọc Hân",
        "Vũ Minh Khang",
        "Nguyễn Bảo Long",
        "Lê Hoài Nam",
        "Hoàng Gia Phúc",
        "Đặng Quốc Việt",
        "Đỗ Anh Khoa",
        "Dương Thảo My",
        "Tạ Bảo Ngọc"
    ];
    $companies = [
        "Công ty Sao Mai",
        "Nội thất Mộc An",
        "Công ty Minh Châu",
        "Thương mại Hoàng Gia",
        "Studio Ánh Dương",
        "Công ty Bách Việt",
        "Giải pháp Nam Việt",
        "Công ty Đại Thành",
        "Cửa hàng An Phúc",
        "Công ty Trường Sơn",
        "Công ty Vạn Xuân",
        "Công ty Hưng Thịnh",
        "Công ty Thiên Phúc"
    ];
    $monthCounts = [3, 5, 4, 6, 5, 7, 9];
    $openCounts = [1, 2, 1, 3, 2, 3, 4];
    $allCustomers = [];
    $anchor = date("Y-m-01", $historyDate);
    $now = $historyDate;
    $index = 0;
    // Phân bổ khách và giao dịch trong 7 tháng; dùng email mẫu để nhận diện khách đã có.
    for ($monthIndex = 0; $monthIndex < 7; $monthIndex++) {
        $month = date("Y-m-01", strtotime($anchor . " -" . (6 - $monthIndex) . " months"));
        $safeDays = $monthIndex === 6 ? max(1, (int) date("j", $now) - 1) : (int) date("t", strtotime($month));
        $monthly = [];
        for ($itemIndex = 0; $itemIndex < $monthCounts[$monthIndex]; $itemIndex++, $index++) {
            $email = "crm.sample." . date("Ym", strtotime($month)) . "." . $itemIndex . "@example.com";
            $existing = one($db, "SELECT id,name FROM customers WHERE email=?", [$email]);
            $name = $people[$index];
            $company = $companies[$index % count($companies)];
            $assignedTo = $staff[$index % count($staff)];
            $day = 1 + (($itemIndex * 3) % $safeDays);
            $createdAt = date(
                "Y-m-d H:i:s",
                min($now - 60, strtotime($month . " +" . ($day - 1) . " days +9 hours"))
            );
            if ($existing) {
                $customerId = $existing["id"];
                $name = $existing["name"];
            } else {
                execute(
                    $db,
                    "INSERT INTO customers(name,company,email,phone,address,customer_group,source,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?)",
                    [
                        $name,
                        $company,
                        $email,
                        "09" . str_pad((string) (24000000 + $index), 8, "0", STR_PAD_LEFT),
                        ["Hà Nội", "TP. Hồ Chí Minh", "Đà Nẵng", "Hải Phòng"][$index % 4],
                        groups()[$index % 4],
                        sources()[$index % 4],
                        $createdAt,
                        $createdAt
                    ]
                );
                $customerId = (int) $db->lastInsertId();
                $created["customers"][] = $customerId;
                foreach (
                    [
                        ["Ghi chú", "Khách hàng quan tâm giải pháp phù hợp với quy mô doanh nghiệp."],
                        ["Gọi điện", "Đã trao đổi nhu cầu, thống nhất gửi đề xuất và liên hệ lại."]
                    ]
                    as [$type, $content]
                ) {
                    $activityAt = date(
                        "Y-m-d H:i:s",
                        min(
                            $now - 30,
                            strtotime($createdAt . " +" . ($type === "Ghi chú" ? 1 : 2) . " hours")
                        )
                    );
                    execute(
                        $db,
                        "INSERT INTO customer_activities(customer_id,user_id,type,content,created_at) VALUES(?,?,?,?,?)",
                        [$customerId, $assignedTo, $type, $content, $activityAt]
                    );
                    $created["customer_activities"][] = (int) $db->lastInsertId();
                }
            }
            $monthly[] = [
                "id" => $customerId,
                "name" => $name,
                "staff_id" => $assignedTo,
                "created_at" => $createdAt
            ];
            $allCustomers[] = ["id" => $customerId, "name" => $name, "staff_id" => $assignedTo];
        }
        // Hai giao dịch thành công và một thất bại mỗi tháng, cùng các giao dịch đang xử lý.
        $dealCount = 3 + $openCounts[$monthIndex];
        for ($itemIndex = 0; $itemIndex < $dealCount; $itemIndex++) {
            $customer = $monthly[$itemIndex % count($monthly)];
            $title =
                [
                    "Website doanh nghiệp",
                    "Giải pháp quản lý khách hàng",
                    "Gói bảo trì hệ thống",
                    "Tư vấn chuyển đổi số",
                    "Ứng dụng quản lý nội bộ",
                    "Dịch vụ hạ tầng số",
                    "Hệ thống quản lý bán hàng"
                ][$itemIndex % 7] .
                " · " .
                date("m/Y", strtotime($month));
            if (
                one($db, "SELECT id FROM opportunities WHERE customer_id=? AND title=?", [
                    $customer["id"],
                    $title
                ])
            ) {
                continue;
            }
            $stage =
                $itemIndex < 2
                    ? "Thành công"
                    : ($itemIndex === 2
                        ? "Thất bại"
                        : stages()[($monthIndex + $itemIndex) % 4]);
            // Giá trị mỗi giao dịch mẫu nằm trong khoảng 10–30 triệu đồng.
            $value = (10 + (($monthIndex * 3 + $itemIndex * 4) % 21)) * 1000000;
            $createdAt = date(
                "Y-m-d H:i:s",
                max(
                    strtotime($customer["created_at"]),
                    min($now - 1800, strtotime($month . " +2 days +9 hours"))
                )
            );
            $closeAt =
                $itemIndex < 3
                    ? date(
                        "Y-m-d H:i:s",
                        min(
                            $now - 10,
                            max(
                                strtotime($createdAt) + 1,
                                strtotime($createdAt . " +" . (3 + $itemIndex * 2) . " days")
                            )
                        )
                    )
                    : null;
            $expected = $closeAt
                ? substr($closeAt, 0, 10)
                : date("Y-m-d", strtotime("+" . (3 + $itemIndex) . " days", $now));
            execute(
                $db,
                "INSERT INTO opportunities(customer_id,assigned_to,title,value,stage,priority,expected_close,closed_at,description,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $customer["id"],
                    $customer["staff_id"],
                    $title,
                    $value,
                    $stage,
                    $itemIndex % 3 === 0 ? "Cao" : "Thường",
                    $expected,
                    $closeAt,
                    "Tư vấn giải pháp, lập đề xuất và theo dõi phản hồi của khách hàng.",
                    $createdAt,
                    $closeAt ?? $createdAt
                ]
            );
            $created["opportunities"][] = (int) $db->lastInsertId();
        }
    }
    // Các lịch gần đây và sắp tới có giờ xen kẽ, mỗi nhân viên đều có việc hôm nay.
    $dayCounts = [2, 3, 1, 4, 2, 5, 5, 3, 2, 4, 1, 3, 2, 4];
    $times = ["08:30", "09:30", "10:30", "13:00", "14:30", "15:30"];
    $sequence = 0;
    foreach ($dayCounts as $dayIndex => $count) {
        $offset = $dayIndex - 6;
        $day = date("Y-m-d", strtotime(($offset >= 0 ? "+" : "") . $offset . " days", $now));
        for ($itemIndex = 0; $itemIndex < $count; $itemIndex++, $sequence++) {
            $customer = $allCustomers[($sequence * 3 + $itemIndex) % count($allCustomers)];
            $assignedTo = $staff[$itemIndex % count($staff)];
            $type = ["Gọi điện", "Cuộc họp", "Nhắc việc"][($dayIndex + $itemIndex) % 3];
            $start = $day . " " . $times[($itemIndex + $dayIndex) % count($times)] . ":00";
            $duration = $itemIndex % 3 === 0 ? 30 : 60;
            $end = date("Y-m-d H:i:s", strtotime($start . " +" . $duration . " minutes"));
            $title =
                ($type === "Gọi điện"
                    ? "Chăm sóc "
                    : ($type === "Cuộc họp"
                        ? "Tư vấn giải pháp · "
                        : "Theo dõi báo giá · ")) . $customer["name"];
            if (
                one($db, "SELECT id FROM appointments WHERE customer_id=? AND title=? AND starts_at=?", [
                    $customer["id"],
                    $title,
                    $start
                ])
            ) {
                continue;
            }
            $status =
                $offset < 0
                    ? ($itemIndex % 3 === 0
                        ? "Chưa hoàn thành"
                        : ($itemIndex % 3 === 1
                            ? "Hoàn thành"
                            : "Đã hủy"))
                    : ($offset === 0 && $itemIndex === 4
                        ? "Hoàn thành"
                        : "Chưa hoàn thành");
            execute(
                $db,
                "INSERT INTO appointments(customer_id,assigned_to,title,type,starts_at,ends_at,remind_at,status,notes,created_at) VALUES(?,?,?,?,?,?,?,?,?,?)",
                [
                    $customer["id"],
                    $assignedTo,
                    $title,
                    $type,
                    $start,
                    $end,
                    date("Y-m-d H:i:s", strtotime($start . " -30 minutes")),
                    $status,
                    [
                        "Trao đổi nhu cầu và cập nhật hồ sơ khách hàng.",
                        "Giới thiệu giải pháp, chuẩn bị tài liệu và gửi báo giá.",
                        "Theo dõi phản hồi và thống nhất bước triển khai tiếp theo."
                    ][$itemIndex % 3],
                    date("Y-m-d H:i:s", min($now - 600, strtotime($start . " -2 days")))
                ]
            );
            $created["appointments"][] = (int) $db->lastInsertId();
        }
    }
    // Hai hồ sơ đã xóa mềm để minh họa dữ liệu được ẩn khỏi các trang nghiệp vụ.
    for ($index = 0; $index < 2; $index++) {
        $email = "crm.sample.trash." . $index . "@example.com";
        if (one($db, "SELECT id FROM customers WHERE email=?", [$email])) {
            continue;
        }
        execute(
            $db,
            "INSERT INTO customers(name,company,email,phone,address,customer_group,source,created_at,deleted_at) VALUES(?,?,?,?,?,?,?,?,?)",
            [
                $index === 0 ? "Trần Minh Hòa" : "Nguyễn Thùy Dung",
                $index === 0 ? "Công ty Phú An" : "Cửa hàng Ngọc Việt",
                $email,
                "09100000" . str_pad((string) $index, 2, "0", STR_PAD_LEFT),
                "Hà Nội",
                "Mới",
                "Giới thiệu",
                date("Y-m-d H:i:s", strtotime("-45 days", $now)),
                date("Y-m-d H:i:s", strtotime("-2 days", $now))
            ]
        );
        $created["customers"][] = (int) $db->lastInsertId();
    }
    $created["customer_activities"] = array_merge(
        $created["customer_activities"],
        seed_missing_customer_notes($db)
    );
    return $created;
}

// Thêm một ghi chú mẫu cho mỗi khách chưa có hoạt động chăm sóc.
function seed_missing_customer_notes(PDO $db): array
{
    $ids = [];
    $author = (int) scalar($db, "SELECT id FROM users ORDER BY id LIMIT 1");
    $rows = all(
        $db,
        "SELECT c.id,c.deleted_at FROM customers c WHERE NOT EXISTS (SELECT 1 FROM customer_activities a WHERE a.customer_id=c.id)"
    );
    foreach ($rows as $customer) {
        $content = $customer["deleted_at"]
            ? "Lưu hồ sơ để theo dõi khi khách hàng có nhu cầu trở lại."
            : "Hồ sơ đã được tiếp nhận, cần xác nhận nhu cầu trong lần liên hệ tiếp theo.";
        execute($db, "INSERT INTO customer_activities(customer_id,user_id,type,content) VALUES(?,?,?,?)", [
            $customer["id"],
            $author,
            "Ghi chú",
            $content
        ]);
        $ids[] = (int) $db->lastInsertId();
    }
    return $ids;
}
