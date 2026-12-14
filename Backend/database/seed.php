<?php
// Tạo dữ liệu cho lần cài đặt mới; không chạy hàm này để sửa dữ liệu đang dùng.
function seed_database(PDO $db): void
{
    $historyDate = strtotime("2026-11-07 12:00:00");
    // Tạo tài khoản mẫu, băm mật khẩu trước khi lưu vào bảng users.
    $names = ["Minh Anh", "Lê Hoàng", "Phương Thảo", "Đức Duy", "Đức Kiên"];
    $staffIds = [];
    foreach ($names as $i => $name) {
        execute($db, "INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)", [
            $name,
            ["admin@ketnoi.vn", "hoang@ketnoi.vn", "thao@ketnoi.vn", "duy@ketnoi.vn", "kien@ketnoi.vn"][$i],
            password_hash($i === 4 ? "12345678" : "Admin@123", PASSWORD_DEFAULT),
            $i === 4 ? "admin" : "staff"
        ]);
        if ($i !== 4) {
            $staffIds[] = (int) $db->lastInsertId();
        }
    }
    // Danh sách khách hàng mẫu ban đầu và thông tin liên hệ.
    $clients = [
        ["Nguyễn Hoàng Nam", "Công ty TNHH Nam Phát", "nam.nguyen@namphat.vn", "0901234567"],
        ["Trần Ngọc Anh", "Công ty An Nhiên", "ngocanh@annhien.vn", "0987654321"],
        ["Lê Minh Quân", "Công ty CP Thiên Long", "quan.le@thienlong.vn", "0912345678"],
        ["Phạm Thu Hà", "Công ty Hà Phát", "hathu@haphat.vn", "0934567890"],
        ["Võ Gia Huy", "Công ty Viễn Đông", "huy.vo@viendong.vn", "0909876543"],
        ["Đặng Mai Linh", "Công ty Mai Linh Group", "linh.dang@mailinh.vn", "0965432198"],
        ["Bùi Thanh Tùng", "Công ty Sao Việt", "tung@saoviet.vn", "0918882222"],
        ["Đỗ Khánh Vy", "Studio Khánh Vy", "vy@khanhvy.vn", "0932224444"],
        ["Hoàng Bảo Ngọc", "Công ty Bảo Ngọc", "ngoc@baongoc.vn", "0942225555"],
        ["Trương Đức Anh", "Công ty Đông Á", "anh@donga.vn", "0972226666"],
        ["Ngô Phương Lan", "Cửa hàng Phương Lan", "lan@phuonglan.vn", "0982227777"],
        ["Đinh Hải Đăng", "Công ty Hải Đăng", "dang@haidang.vn", "0902228888"]
    ];
    $group = ["Thân thiết", "Tiềm năng", "Tiềm năng", "Tiềm năng", "Mới", "Thân thiết"];
    $customerIds = [];
    foreach ($clients as $i => $c) {
        execute(
            $db,
            "INSERT INTO customers(name,company,email,phone,address,customer_group,source,created_at) VALUES(?,?,?,?,?,?,?,?)",
            array_merge($c, [
                "TP. Hồ Chí Minh",
                $group[$i % 6],
                sources()[$i % 4],
                date("Y-m-d H:i:s", strtotime("-" . $i * 8 . " days", $historyDate))
            ])
        );
        $customerIds[] = (int) $db->lastInsertId();
    }
    // Tạo các giao dịch đang xử lý, giao luân phiên cho nhân viên mẫu.
    $titles = [
        "Website giới thiệu doanh nghiệp",
        "Gói dịch vụ CRM nội bộ",
        "Tư vấn chuyển đổi số",
        "Nâng cấp hệ thống ERP",
        "Thiết kế ứng dụng mobile",
        "Dịch vụ lưu trữ Cloud",
        "Hệ thống quản lý nhân sự",
        "Website thương mại điện tử",
        "Gói bảo trì hệ thống",
        "Hệ thống quản lý kho",
        "Tư vấn chiến lược CNTT",
        "Giải pháp marketing tự động"
    ];
    foreach ($titles as $i => $title) {
        execute(
            $db,
            "INSERT INTO opportunities(customer_id,assigned_to,title,value,stage,priority,expected_close,description) VALUES(?,?,?,?,?,?,?,?)",
            [
                $customerIds[$i],
                $staffIds[$i % count($staffIds)],
                $title,
                10000000 + ($i % 5) * 5000000,
                stages()[$i % 4],
                $i % 3 === 0 ? "Cao" : "Thường",
                date("Y-m-d", strtotime("+" . ($i + 2) . " days", $historyDate)),
                "Trao đổi nhu cầu và đề xuất giải pháp phù hợp."
            ]
        );
    }
    // Thêm giao dịch đã đóng ở các ngày khác nhau để có số liệu báo cáo.
    for ($i = 0; $i < 12; $i++) {
        execute(
            $db,
            "INSERT INTO opportunities(customer_id,assigned_to,title,value,stage,expected_close,closed_at,created_at) VALUES(?,?,?,?,?,?,?,?)",
            [
                $customerIds[$i],
                $staffIds[$i % count($staffIds)],
                "Hợp đồng dịch vụ " . ($i + 1),
                12000000 + ($i % 4) * 6000000,
                $i === 3 || $i === 7 ? "Thất bại" : "Thành công",
                date("Y-m-d", strtotime("-" . $i * 13 . " days", $historyDate)),
                date("Y-m-d 10:00:00", strtotime("-" . $i * 13 . " days", $historyDate)),
                date("Y-m-d 09:00:00", strtotime("-" . ($i * 13 + 10) . " days", $historyDate))
            ]
        );
    }
    $monday = strtotime("monday this week", $historyDate);
    // Giờ bắt đầu và thời lượng (phút) của 14 lịch minh họa.
    $calendarPlan = [
        ["09:00:00", 30],
        ["10:00:00", 60],
        ["09:30:00", 60],
        ["11:00:00", 60],
        ["09:30:00", 30],
        ["10:00:00", 60],
        ["09:00:00", 60],
        ["14:00:00", 60],
        ["16:00:00", 60],
        ["13:30:00", 60],
        ["15:00:00", 60],
        ["14:00:00", 60],
        ["15:30:00", 60],
        ["13:00:00", 60]
    ];
    for ($i = 0; $i < 14; $i++) {
        $day = date("Y-m-d", strtotime("+" . $i % 7 . " days", $monday));
        [$hour, $duration] = $calendarPlan[$i];
        execute(
            $db,
            "INSERT INTO appointments(customer_id,assigned_to,title,type,starts_at,ends_at,remind_at,notes) VALUES(?,?,?,?,?,?,?,?)",
            [
                $customerIds[$i % count($customerIds)],
                $staffIds[$i % count($staffIds)],
                ($i % 3 === 0 ? "Gọi lại " : ($i % 3 === 1 ? "Tư vấn " : "Gửi báo giá ")) .
                $clients[$i % 12][0],
                ["Gọi điện", "Cuộc họp", "Nhắc việc"][$i % 3],
                "$day $hour",
                date("Y-m-d H:i:s", strtotime("$day $hour +$duration minutes")),
                date("Y-m-d H:i:s", strtotime("$day $hour -15 minutes")),
                "Trao đổi nhu cầu và thống nhất bước tiếp theo."
            ]
        );
    }
    // Thêm hoạt động chăm sóc mẫu kèm tác giả và thời điểm ghi.
    foreach ([1, 2, 3, 4, 6] as $i) {
        execute(
            $db,
            "INSERT INTO customer_activities(customer_id,user_id,type,content,created_at) VALUES(?,?,?,?,?)",
            [
                $customerIds[$i - 1],
                $staffIds[$i % count($staffIds)],
                $i % 2 ? "Gọi điện" : "Ghi chú",
                $i % 2 ? "Đã trao đổi nhu cầu và hẹn gửi báo giá." : "Quan tâm gói dịch vụ doanh nghiệp.",
                date("Y-m-d H:i:s", strtotime("-" . $i * 20 . " minutes", $historyDate))
            ]
        );
    }
    // Bổ sung dữ liệu nhiều tháng cho biểu đồ và các tình huống lịch, thùng rác.
    require_once __DIR__ . "/sample-seed.php";
    seed_extra_samples($db, $historyDate);
    // Ngày sinh minh họa cho các hồ sơ cài mới.
    execute(
        $db,
        "UPDATE customers SET date_of_birth=DATE_ADD(MAKEDATE(1975+MOD(id,25),1), INTERVAL MOD(id*37,365) DAY), updated_at=updated_at WHERE date_of_birth IS NULL"
    );
    require_once __DIR__ . "/fill-december-2026.php";
    require_once __DIR__ . "/fill-december-report-2026.php";
    fill_december_report($db);
    fill_december_calendar($db);
}
