<?php
// Đọc dữ liệu khách hàng; từ khóa, nhóm và phân trang do controller truyền vào.
function count_customers(PDO $db, string $q = "", string $group = ""): int
{
    $keyword = "%" . $q . "%";
    $params = [$q, $keyword, $keyword, $keyword, $keyword, $group, $group];

    $sql = "
        SELECT COUNT(*)
        FROM customers c
        WHERE c.deleted_at IS NULL
          AND (? = '' OR (
              c.name LIKE ?
              OR c.phone LIKE ?
              OR c.email LIKE ?
              OR c.company LIKE ?
          ))
          AND (? = '' OR c.customer_group = ?)
    ";

    $statement = $db->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn();
}

// Lấy danh sách cùng chi tiêu từ các giao dịch Thành công.
function get_customers(
    PDO $db,
    string $q = "",
    string $group = "",
    int $limit = 6,
    int $offset = 0
): array
{
    $limit = max(1, $limit);
    $offset = max(0, $offset);
    $keyword = "%" . $q . "%";
    $params = [$q, $keyword, $keyword, $keyword, $keyword, $group, $group];

    $sql = "
        SELECT c.*,
               COALESCE((
                   SELECT SUM(o.value)
                   FROM opportunities o
                   WHERE o.customer_id = c.id AND o.stage = 'Thành công'
               ), 0) AS spending
        FROM customers c
        WHERE c.deleted_at IS NULL
          AND (? = '' OR (
              c.name LIKE ?
              OR c.phone LIKE ?
              OR c.email LIKE ?
              OR c.company LIKE ?
          ))
          AND (? = '' OR c.customer_group = ?)
        ORDER BY c.id ASC
        LIMIT $limit OFFSET $offset
    ";

    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}
