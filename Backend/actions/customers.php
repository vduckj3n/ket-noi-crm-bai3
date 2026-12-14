<?php
// Nhận thao tác và dữ liệu chung; trả về trang cần hiển thị sau khi lưu.
function handle_customer_action(PDO $db, string $action, int $id, array $currentUser): string
{
    $page = "customers.php";
    switch ($action) {
        // Thêm/sửa khách: kiểm tra thông tin trước khi chọn INSERT hoặc UPDATE.
        case "customer_save":
            $name = field("name", 120, true);
            $email = field("email");
            $phone = field("phone", 25);
            $dateOfBirth = field("date_of_birth", 10);
            if (
                $dateOfBirth !== "" &&
                (!valid_date($dateOfBirth) || $dateOfBirth < "1000-01-01" || $dateOfBirth > date("Y-m-d"))
            ) {
                throw new InvalidArgumentException("Ngày sinh không hợp lệ hoặc nằm trong tương lai.");
            }
            if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Email không đúng định dạng.");
            }
            if ($phone && !preg_match('/^[0-9+().\s-]{7,25}$/', $phone)) {
                throw new InvalidArgumentException("Số điện thoại chưa hợp lệ.");
            }
            // Sắp giá trị đúng thứ tự các dấu ? trong câu SQL.
            $data = [
                $name,
                field("company"),
                $email,
                $phone,
                $dateOfBirth !== "" ? $dateOfBirth : null,
                field("address", 255),
                choice("customer_group", groups()),
                choice("source", sources())
            ];
            // Có ID thì sửa khách chưa xóa; không có ID thì tạo bản ghi mới.
            if ($id) {
                if (!one($db, "SELECT id FROM customers WHERE id=? AND deleted_at IS NULL", [$id])) {
                    throw new InvalidArgumentException("Khách hàng không tồn tại.");
                }
                execute(
                    $db,
                    "UPDATE customers SET name=?,company=?,email=?,phone=?,date_of_birth=?,address=?,customer_group=?,source=? WHERE id=?",
                    array_merge($data, [$id])
                );
            } else {
                execute(
                    $db,
                    "INSERT INTO customers(name,company,email,phone,date_of_birth,address,customer_group,source) VALUES(?,?,?,?,?,?,?,?)",
                    $data
                );
                $id = (int) $db->lastInsertId();
            }
            flash("Đã lưu thông tin khách hàng.");
            break;
        // Chỉ admin được xóa mềm từng khách hàng.
        case "customer_delete":
            if ($currentUser["role"] !== "admin") {
                throw new InvalidArgumentException("Chỉ quản trị viên được xóa khách hàng.");
            }
            if (!one($db, "SELECT id FROM customers WHERE id=? AND deleted_at IS NULL", [$id])) {
                throw new InvalidArgumentException("Khách hàng không tồn tại hoặc đã bị xóa.");
            }
            execute($db, "UPDATE customers SET deleted_at=NOW() WHERE id=?", [$id]);
            flash("Đã xóa khách hàng.");
            break;
    }
    return $page;
}
