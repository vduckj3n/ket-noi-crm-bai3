<?php
// Lưu form lịch chăm sóc: ID rỗng để tạo, có ID để sửa, gồm cả đổi trạng thái.
function handle_appointment_save(PDO $db, int $id): string
{
    $customerId = customer($db);
    $assignedTo = assignee($db);
    $startsAt = field("starts_at");
    $endsAt = field("ends_at");
    if (
        !valid_date($startsAt, "Y-m-d\TH:i") ||
        !valid_date($endsAt, "Y-m-d\TH:i") ||
        $startsAt >= $endsAt
    ) {
        throw new InvalidArgumentException("Giờ kết thúc phải sau giờ bắt đầu.");
    }
    // Đổi datetime-local từ dạng có T sang ngày giờ MySQL với giây :00.
    $startsAt = str_replace("T", " ", $startsAt) . ":00";
    $endsAt = str_replace("T", " ", $endsAt) . ":00";
    // Chỉ nhận nhắc trước 0/15/30/60 phút; giá trị khác dùng 15 phút.
    $reminderMinutes = (int) ($_POST["reminder"] ?? 15);
    if (!in_array($reminderMinutes, [0, 15, 30, 60])) {
        $reminderMinutes = 15;
    }
    if (
        $id &&
        !one(
            $db,
            "SELECT a.id FROM appointments a JOIN customers c ON c.id=a.customer_id WHERE a.id=? AND c.deleted_at IS NULL",
            [$id]
        )
    ) {
        throw new InvalidArgumentException("Lịch hẹn không tồn tại.");
    }
    // Chuẩn bị tham số theo đúng thứ tự cột INSERT/UPDATE.
    $data = [
        $customerId,
        $assignedTo,
        field("title", 190, true),
        choice("type", ["Gọi điện", "Cuộc họp", "Nhắc việc"]),
        $startsAt,
        $endsAt,
        date("Y-m-d H:i:s", strtotime($startsAt) - $reminderMinutes * 60),
        choice("status", ["Chưa hoàn thành", "Hoàn thành", "Đã hủy"]),
        field("notes", 4000)
    ];
    // Chọn UPDATE bản ghi có sẵn hoặc INSERT bản ghi mới.
    if ($id) {
        execute(
            $db,
            "UPDATE appointments SET customer_id=?,assigned_to=?,title=?,type=?,starts_at=?,ends_at=?,remind_at=?,status=?,notes=? WHERE id=?",
            array_merge($data, [$id])
        );
    } else {
        execute(
            $db,
            "INSERT INTO appointments(customer_id,assigned_to,title,type,starts_at,ends_at,remind_at,status,notes) VALUES(?,?,?,?,?,?,?,?,?)",
            $data
        );
    }
    $page = "calendar.php?date=" . substr($startsAt, 0, 10);
    flash("Đã lưu lịch chăm sóc.");
    return $page;
}
