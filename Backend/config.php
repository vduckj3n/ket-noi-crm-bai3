<?php
// Thay thông tin kết nối tại đây nếu MySQL của bạn dùng tài khoản khác.
// Cấu hình MySQL; ưu tiên biến môi trường, sau đó dùng giá trị mặc định.
return [
    "host" => getenv("CRM_DB_HOST") ?: "127.0.0.1",
    "port" => getenv("CRM_DB_PORT") ?: "3306",
    "database" => getenv("CRM_DB_NAME") ?: "ketnoi_crm_bai3",
    "username" => getenv("CRM_DB_USER") ?: "root",
    "password" => getenv("CRM_DB_PASS") ?: "",
];
