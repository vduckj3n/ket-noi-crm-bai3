-- Tài khoản đăng nhập; mật khẩu lưu dạng băm, vai trò admin hoặc staff.
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Hồ sơ khách hàng; deleted_at giữ dấu xóa mềm để ẩn hồ sơ và dữ liệu liên quan.
CREATE TABLE IF NOT EXISTS customers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 company VARCHAR(190) DEFAULT '',
 email VARCHAR(190) DEFAULT '',
 phone VARCHAR(25) DEFAULT '',
 date_of_birth DATE DEFAULT NULL,
 address VARCHAR(255) DEFAULT '',
 customer_group VARCHAR(40) NOT NULL DEFAULT 'Mới',
 source VARCHAR(40) NOT NULL DEFAULT 'Website',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 deleted_at DATETIME DEFAULT NULL,
 INDEX idx_customers_group(customer_group), INDEX idx_customers_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Lịch sử chăm sóc gắn với khách hàng và tài khoản ghi nhận.
CREATE TABLE IF NOT EXISTS customer_activities (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 type VARCHAR(30) NOT NULL DEFAULT 'Ghi chú',
 content TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES customers(id), FOREIGN KEY(user_id) REFERENCES users(id),
 INDEX idx_activity_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Giao dịch; expected_close là dự kiến, closed_at là thời điểm đóng thật.
CREATE TABLE IF NOT EXISTS opportunities (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NOT NULL,
 assigned_to INT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL,
 value DECIMAL(15,2) NOT NULL DEFAULT 0,
 stage VARCHAR(40) NOT NULL DEFAULT 'Mới tiếp nhận',
 priority VARCHAR(20) NOT NULL DEFAULT 'Thường',
 expected_close DATE DEFAULT NULL,
 closed_at DATETIME DEFAULT NULL,
 description TEXT,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES customers(id), FOREIGN KEY(assigned_to) REFERENCES users(id),
 INDEX idx_opportunity_stage(stage), INDEX idx_opportunity_closed(closed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Lịch chăm sóc; remind_at là giờ nhắc, status lưu trạng thái công việc.
CREATE TABLE IF NOT EXISTS appointments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NOT NULL,
 assigned_to INT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL,
 type VARCHAR(30) NOT NULL DEFAULT 'Gọi điện',
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 remind_at DATETIME DEFAULT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'Chưa hoàn thành',
 notes TEXT,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES customers(id), FOREIGN KEY(assigned_to) REFERENCES users(id),
 INDEX idx_appointment_start(starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
