<?php
/**
 * Kết nối CSDL bằng PDO.
 *
 * Dùng PDO + prepared statement thay vì mysqli nối chuỗi, để mọi truy vấn có
 * tham số đều tự động chống SQL Injection: giá trị người dùng gửi lên không bao
 * giờ được ghép vào câu SQL mà truyền riêng qua placeholder `?`.
 *
 * ---------------------------------------------------------------------
 * CHỈNH THEO MÔI TRƯỜNG CỦA BẠN
 * ---------------------------------------------------------------------
 * MAMP (mặc định)  : DB_HOST = 'localhost'  — PHP của MAMP đã trỏ sẵn socket
 *                    /Applications/MAMP/tmp/mysql/mysql.sock nên không cần port.
 *                    Nếu vẫn báo "Connection refused", đổi thành 'localhost:8889'
 *                    (8889 là port MySQL mặc định của MAMP, xem trong MAMP >
 *                    Preferences > Ports).
 * XAMPP            : DB_HOST = 'localhost', DB_PASS = ''
 * MySQL cài riêng  : DB_HOST = '127.0.0.1:3306', điền DB_PASS của bạn
 *
 * Mật khẩu root mặc định: MAMP dùng 'root', XAMPP để rỗng ''.
 */

const DB_HOST = 'localhost';
const DB_NAME = 'tivi_db';
const DB_USER = 'root';
const DB_PASS = 'root';   // MAMP: 'root'  |  XAMPP: ''

/**
 * Trả về một kết nối PDO duy nhất cho mỗi request (singleton).
 *
 * Không mở kết nối mới ở mỗi hàm: mỗi kết nối là một handshake tới MySQL, trang
 * chủ gọi 3-4 truy vấn thì sẽ thành 3-4 lần kết nối vô ích.
 *
 * @param bool $nem_loi true = ném PDOException ra ngoài (dùng cho kiem-tra.php),
 *                      false = in thông báo thân thiện rồi dừng (dùng cho trang thường).
 */
function db(bool $nem_loi = false): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            // Lỗi SQL ném exception thay vì trả false âm thầm -> không bao giờ
            // chạy tiếp trên dữ liệu sai.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // fetch() trả mảng chỉ có khoá chữ, khỏi lẫn khoá số.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Prepared statement THẬT ở phía MySQL, không phải emulate ở PHP.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if ($nem_loi) {
            throw $e;
        }

        // Không in $e->getMessage() ra trang cho khách: nó chứa host, user, tên
        // database. Ghi log để lập trình viên đọc.
        error_log('Ket noi CSDL that bai: ' . $e->getMessage());

        http_response_code(500);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
           . '<title>Lỗi kết nối CSDL</title></head><body '
           . 'style="font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 20px">'
           . '<h1 style="color:#d32f2f">Không kết nối được cơ sở dữ liệu</h1>'
           . '<p>Kiểm tra lần lượt 3 việc sau:</p><ol>'
           . '<li>MySQL đã <strong>Start</strong> chưa? (mở MAMP, xem đèn MySQL Server có xanh)</li>'
           . '<li>Đã import <code>database/tivi_db.sql</code> để có database <code>tivi_db</code> chưa?</li>'
           . '<li><code>config/db.php</code> đã đúng <code>DB_HOST</code> / <code>DB_USER</code> / '
           . '<code>DB_PASS</code> chưa? MAMP thường là <code>root</code> / <code>root</code>.</li>'
           . '</ol><p>Mở <a href="kiem-tra.php"><strong>kiem-tra.php</strong></a> để xem chẩn đoán chi tiết.</p>'
           . '</body></html>';
        exit;
    }

    return $pdo;
}
