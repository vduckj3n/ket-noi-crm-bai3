<?php
// Kiểm tra các trường biểu mẫu trước khi ghi CSDL.
// Đọc chuỗi POST, bỏ khoảng trắng và kiểm tra bắt buộc/độ dài.
function field(string $key, int $max = 190, bool $required = false): string
{
    $value = $_POST[$key] ?? "";
    if (!is_string($value)) {
        throw new InvalidArgumentException("Trường dữ liệu không hợp lệ: " . $key);
    }
    $value = trim($value);
    if ($required && $value === "") {
        throw new InvalidArgumentException("Vui lòng điền đầy đủ thông tin bắt buộc.");
    }
    if (mb_strlen($value) > $max) {
        throw new InvalidArgumentException("Nội dung quá dài: " . $key);
    }
    return $value;
}
// Chỉ chấp nhận giá trị nằm trong danh sách lựa chọn cho phép.
function choice(string $key, array $values): string
{
    $value = field($key);
    if (!in_array($value, $values, true)) {
        throw new InvalidArgumentException("Lựa chọn không hợp lệ.");
    }
    return $value;
}
// Kiểm tra người nhận việc tồn tại và có vai trò staff.
function assignee(PDO $db): int
{
    $id = (int) field("assigned_to", 20);
    if (!one($db, "SELECT id FROM users WHERE id=? AND role='staff'", [$id])) {
        throw new InvalidArgumentException("Chỉ được giao cho tài khoản nhân viên (staff).");
    }
    return $id;
}
// Kiểm tra ID khách hàng còn hoạt động trước khi tạo lịch hoặc giao dịch.
function customer(PDO $db): int
{
    $id = (int) field("customer_id", 20);
    if (!one($db, "SELECT id FROM customers WHERE id=? AND deleted_at IS NULL", [$id])) {
        throw new InvalidArgumentException("Vui lòng chọn khách hàng đang hoạt động.");
    }
    return $id;
}
// Đọc rồi định dạng lại ngày để loại các ngày sai hoặc bị tự chuyển đổi.
function valid_date(string $date, string $format = "Y-m-d"): bool
{
    $parsedDate = DateTime::createFromFormat("!" . $format, $date);
    return $parsedDate && $parsedDate->format($format) === $date;
}
