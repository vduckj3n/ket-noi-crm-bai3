<?php
// Nhận thao tác và dữ liệu chung; trả về trang cần hiển thị sau khi lưu.
function handle_opportunity_action(PDO $db, string $action, int $id, array $currentUser): string
{
    $page = "opportunities.php";
    switch ($action) {
        // Đọc và kiểm tra dữ liệu form; có ID là sửa, không có ID là thêm.
        case "opportunity_save":
            $customerId = customer($db);
            $assignedTo = assignee($db);
            $title = field("title", 190, true);
            $rawValue = field("value");
            if (!is_numeric($rawValue) || (float) $rawValue < 0 || (float) $rawValue > 9999999999999) {
                throw new InvalidArgumentException("Giá trị giao dịch không hợp lệ.");
            }
            $stage = choice("stage", stages());
            $date = field("expected_close");
            if ($date && !valid_date($date)) {
                throw new InvalidArgumentException("Ngày chốt không hợp lệ.");
            }
            $existingOpportunity = $id
                ? one(
                    $db,
                    "SELECT o.* FROM opportunities o JOIN customers c ON c.id=o.customer_id WHERE o.id=? AND c.deleted_at IS NULL",
                    [$id]
                )
                : null;
            if ($id && !$existingOpportunity) {
                throw new InvalidArgumentException("Giao dịch không tồn tại.");
            }
            // Đã đóng thì giữ ngày đóng cũ hoặc lấy hiện tại; mở lại thì đặt NULL.
            $closedAt = in_array($stage, ["Thành công", "Thất bại"])
                ? $existingOpportunity["closed_at"] ?? date("Y-m-d H:i:s")
                : null;
            // Chuẩn bị tham số theo đúng thứ tự cột INSERT/UPDATE.
            $data = [
                $customerId,
                $assignedTo,
                $title,
                $rawValue,
                $stage,
                choice("priority", ["Thường", "Cao"]),
                $date ?: null,
                $closedAt,
                field("description", 4000)
            ];
            // Chọn UPDATE bản ghi có sẵn hoặc INSERT bản ghi mới.
            if ($id) {
                execute(
                    $db,
                    "UPDATE opportunities SET customer_id=?,assigned_to=?,title=?,value=?,stage=?,priority=?,expected_close=?,closed_at=?,description=? WHERE id=?",
                    array_merge($data, [$id])
                );
            } else {
                execute(
                    $db,
                    "INSERT INTO opportunities(customer_id,assigned_to,title,value,stage,priority,expected_close,closed_at,description) VALUES(?,?,?,?,?,?,?,?,?)",
                    $data
                );
            }
            flash("Đã lưu giao dịch.");
            break;
        // Chỉ admin được xóa thật giao dịch bằng DELETE, không đưa vào thùng rác.
        case "opportunity_delete":
            if ($currentUser["role"] !== "admin") {
                throw new InvalidArgumentException("Chỉ quản trị viên được xóa giao dịch.");
            }
            if (
                !one(
                    $db,
                    "SELECT o.id FROM opportunities o JOIN customers c ON c.id=o.customer_id WHERE o.id=? AND c.deleted_at IS NULL",
                    [$id]
                )
            ) {
                throw new InvalidArgumentException("Giao dịch không tồn tại.");
            }
            execute($db, "DELETE FROM opportunities WHERE id=?", [$id]);
            flash("Đã xóa giao dịch.");
            break;
    }

    // Trả URL về save.php để nơi gọi quyết định chuyển hướng hoặc trả JSON.
    return $page;
}
