# Website bán tivi — TiviShop

Bài kiểm tra giữa kỳ môn Lập trình Web. PHP thuần + MySQL, không dùng framework.

---

## 1. Phạm vi đã làm

Theo đúng 3 yêu cầu của đề:

| Yêu cầu đề bài | Làm ở đâu |
|---|---|
| CSDL 3 bảng: sản phẩm, hóa đơn, chi tiết đơn hàng | `database/tivi_db.sql` |
| Giao diện trang home + trang giỏ hàng phục vụ bán hàng | `index.php`, `cart.php` |
| Chức năng thêm / sửa / xóa sản phẩm | `admin/san-pham.php`, `admin/san-pham-form.php` |

Báo cáo giữa kỳ ở `bao-cao/bao-cao-giua-ky.doc` (mở bằng Word). Bản `.md` là nguồn để sửa nội dung.

---

## 2. Cách triển khai (chạy trên máy)

### Bước 1 — Cài MAMP

Tải bản **miễn phí** tại <https://www.mamp.info>. Cài xong, MAMP nằm ở `/Applications/MAMP/`.

Yêu cầu: **PHP 8.0 trở lên** (code dùng `match` và `?:` của PHP 8), **MySQL 5.7+** (cần InnoDB
để có transaction). Bản MAMP hiện tại đi kèm PHP 8.3 và MySQL 8.0, dùng luôn được.

### Bước 2 — Đặt code vào thư mục web

```bash
cp -R websiteTivi /Applications/MAMP/htdocs/web-ban-tivi
```

| Hệ điều hành | Đường dẫn `htdocs` |
|---|---|
| macOS (MAMP) | `/Applications/MAMP/htdocs/` |
| Windows (XAMPP) | `C:\xampp\htdocs\` |
| Linux (LAMPP) | `/opt/lampp/htdocs/` |

### Bước 3 — Chạy

```bash
bash /Applications/MAMP/htdocs/web-ban-tivi/chay.sh
```

Script tự kiểm PHP, bật MySQL nếu chưa chạy, cảnh báo nếu chưa có cơ sở dữ liệu, bật phpMyAdmin,
rồi chạy web server. Bấm `Ctrl+C` để dừng.

> **Vì sao dùng `chay.sh` mà không bấm Start trong MAMP?** Trên máy phát triển, MAMP báo lỗi
> *"PHP versions failed to initialize"* và không khởi động được Apache, kể cả sau khi cài lại. Đã
> loại trừ: 5 phiên bản PHP đều chạy được, `php.ini` đầy đủ, 117 module Apache có mặt, `php-cgi`
> và các wrapper FastCGI đầy đủ, kiến trúc arm64 khớp máy, chữ ký hợp lệ. Lỗi nằm trong phần khởi
> tạo của chính ứng dụng MAMP.
>
> `chay.sh` bỏ qua Apache, dùng **web server tích hợp của PHP** (`php -S`) — tính năng chính thức
> từ PHP 5.4, chạy được toàn bộ mã của đề tài. phpMyAdmin cũng chạy qua server này nên không mất
> công cụ quản trị CSDL.
>
> Nếu MAMP trên máy bạn Start được bình thường thì cứ dùng MAMP, khi đó địa chỉ là
> `http://localhost:8888/web-ban-tivi/` và không cần `chay.sh`.

### Bước 4 — Import cơ sở dữ liệu

Mở phpMyAdmin tại <http://localhost:8001>, đăng nhập `root` / `root`, vào tab **Import**, chọn
`database/tivi_db.sql`, bấm **Import**.

Hoặc bằng dòng lệnh:

```bash
/Applications/MAMP/Library/bin/mysql80/bin/mysql -u root -proot \
    --socket=/Applications/MAMP/tmp/mysql/mysql.sock \
    < database/tivi_db.sql
```

File `.sql` tự `DROP DATABASE IF EXISTS` rồi tạo lại nên chạy lại nhiều lần được. Sau khi import
sẽ có: database `tivi_db`, 3 bảng, 8 sản phẩm mẫu và 1 hóa đơn mẫu.

### Bước 5 — Kiểm tra môi trường

Mở <http://localhost:8000/web-ban-tivi/kiem-tra.php>. Trang này kiểm 5 mục theo đúng thứ tự phụ
thuộc và in cách sửa cho mục nào chưa đạt: phiên bản PHP, driver `pdo_mysql`, kết nối MySQL,
database `tivi_db`, ba bảng và số dòng. **Mở trang này trước** để không phải đoán từ một trang trắng.

### Bước 6 — Truy cập website

| Trang | Địa chỉ |
|---|---|
| Trang chủ | <http://localhost:8000/web-ban-tivi/> |
| Giỏ hàng | <http://localhost:8000/web-ban-tivi/cart.php> |
| Quản lý sản phẩm | <http://localhost:8000/web-ban-tivi/admin/san-pham.php> |
| phpMyAdmin | <http://localhost:8001> |

### Cấu hình kết nối nếu cần

`config/db.php`:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'tivi_db';
const DB_USER = 'root';
const DB_PASS = 'root';   // MAMP: 'root'  |  XAMPP: ''
```

Đây là chỗ hay gây lỗi khi chuyển máy: **MAMP dùng mật khẩu `root`, XAMPP để rỗng**. Nếu báo
`Connection refused`, đổi `DB_HOST` thành `'localhost:8889'` (8889 là port MySQL của MAMP).

### Ảnh sản phẩm

8 ảnh trong `assets/img/tv001.svg` … `tv008.svg` là ảnh SVG vẽ minh họa (hình tivi + tên hãng +
kích thước + độ phân giải), không phải ảnh sản phẩm thật — tránh vướng bản quyền. Muốn thay bằng
ảnh thật: copy file vào `assets/img/` rồi sửa tên file trong **Quản lý sản phẩm → Sửa → Tên file
hình ảnh**. Không cần sửa code.

## 3. Cấu trúc thư mục

```
web-ban-tivi/
├── config/
│   └── db.php                  # Kết nối PDO, cấu hình host/user/pass
├── includes/
│   ├── functions.php           # Hàm dùng chung: giỏ hàng, định dạng tiền, chống XSS
│   ├── header.php              # Đầu trang (logo, menu, icon giỏ hàng)
│   └── footer.php              # Chân trang
├── index.php                   # TRANG CHỦ — danh sách + tìm kiếm + lọc + sắp xếp
├── cart.php                    # GIỎ HÀNG — xem/sửa/xóa + form đặt hàng
├── admin/
│   ├── san-pham.php            # Danh sách sản phẩm + xóa
│   └── san-pham-form.php       # Thêm / sửa (dùng chung 1 file)
├── assets/
│   ├── css/style.css           # Toàn bộ CSS, không framework
│   └── img/                    # Ảnh sản phẩm + no-image.svg
├── database/
│   └── tivi_db.sql             # Script tạo CSDL + dữ liệu mẫu
└── README.md
```

---

## 4. Luồng hoạt động

### Luồng mua hàng

```
Trang chủ (index.php)
    │  bấm "Thêm vào giỏ"  →  POST cart.php (hanh_dong=them)
    │                          kiểm tra sản phẩm tồn tại / đang bán / còn hàng
    │                          lưu vào $_SESSION['gio_hang'][id] = số lượng
    ↓
Giỏ hàng (cart.php)
    │  sửa số lượng   →  POST (hanh_dong=cap_nhat)
    │  xóa 1 dòng     →  POST (hanh_dong=xoa)
    ↓
Điền thông tin nhận hàng  →  POST (hanh_dong=dat_hang)
    │
    ├─ validate phía server: họ tên, SĐT 10 số bắt đầu bằng 0, địa chỉ, email
    ├─ chốt lại tồn kho (hàng có thể đã bán hết khi khách đang điền form)
    │
    └─ TRANSACTION:
         1. INSERT hoa_don            (sinh mã HD + ngày + số thứ tự)
         2. INSERT chi_tiet_don_hang  (mỗi sản phẩm 1 dòng, lưu đơn giá lúc mua)
         3. UPDATE san_pham trừ tồn kho, có điều kiện so_luong_ton >= số đặt
         → COMMIT: xóa sạch giỏ, hiện mã đơn
         → Lỗi bất kỳ bước nào: ROLLBACK, không để lại hóa đơn rỗng
```

### Luồng quản lý sản phẩm

```
admin/san-pham.php  ──"+ Thêm sản phẩm"──→  san-pham-form.php          (INSERT)
        │           ──"Sửa"──────────────→  san-pham-form.php?id=N     (UPDATE)
        └───────────  "Xóa"  ─── POST ───→  kiểm tra đã có trong đơn hàng chưa
                                             ├─ chưa  → DELETE
                                             └─ rồi   → ẩn (trang_thai = 0)
```

---

## 5. Vài quyết định thiết kế đáng nói trong báo cáo

**Tiền lưu bằng `BIGINT`, không dùng `FLOAT`/`DECIMAL`.** VND không có phần lẻ. Số thực làm tròn
sai khi cộng dồn nhiều dòng giỏ hàng, dẫn tới tổng tiền hiển thị lệch vài đồng so với tổng ghi
trong hóa đơn. Hàm `gia_sau_giam()` cũng dùng `intdiv()` để kết quả luôn nguyên.

**`chi_tiet_don_hang.don_gia` là ảnh chụp giá lúc mua.** Không JOIN lấy `san_pham.gia` khi in lại
đơn cũ: shop đổi giá hay chạy khuyến mại thì hóa đơn đã xuất phải giữ nguyên số tiền khách đã trả.

**Giỏ hàng trong session chỉ lưu `[id => số lượng]`, không lưu giá.** Giá luôn đọc lại từ CSDL, nên
khách không thể sửa giá bằng cách can thiệp cookie/session.

**Mọi truy vấn dùng prepared statement của PDO.** Giá trị người dùng gửi lên không bao giờ được ghép
vào câu SQL. Riêng `ORDER BY` không thể dùng placeholder nên `index.php` whitelist đúng 4 giá trị
sắp xếp cho phép bằng `match` — đây là chỗ dễ để lọt SQL Injection nhất.

**Mọi thứ in ra HTML đều qua `e()` (`htmlspecialchars`).** Không có nó, một sản phẩm tên
`<script>...</script>` do admin nhập vào sẽ chạy script đó trên máy mọi khách xem trang.

**Ghi đơn hàng bọc trong transaction.** Hóa đơn, các dòng chi tiết và việc trừ kho phải cùng thành
công hoặc cùng không có gì.

**Trừ kho bằng `UPDATE … WHERE so_luong_ton >= ?`** thay vì đọc rồi so sánh rồi ghi. Cách này khiến
tồn kho không bao giờ âm, kể cả khi hai người đặt cùng lúc.

**Sau mỗi POST đều redirect (POST-Redirect-GET).** Khách bấm F5 sau khi đặt hàng sẽ không gửi lại
form và không tạo hóa đơn trùng.

**Xóa sản phẩm chỉ nhận POST, không nhận GET.** Nếu để xóa bằng link GET thì mọi thứ tự động tải
URL — trình duyệt prefetch, bot quét trang — đều có thể xóa mất sản phẩm.

---

## 6. Điểm còn hạn chế / hướng phát triển

Đây là phạm vi bài giữa kỳ, chưa làm:

- **Chưa có đăng nhập admin.** Trang `admin/` hiện ai vào cũng được. Bài tập lớn cần thêm bảng
  `tai_khoan` + `password_hash()` + kiểm tra session ở đầu mỗi trang admin.
- **Chưa có trang chi tiết sản phẩm** riêng, chưa có quản lý đơn hàng và thống kê (thuộc bài tập lớn).
- **Chưa phân trang.** Danh sách hiện tải hết sản phẩm; vài trăm sản phẩm thì cần `LIMIT`/`OFFSET`.
- **Upload ảnh còn thủ công** — hiện gõ tên file. Nên thay bằng `<input type="file">` kèm kiểm tra
  đuôi file và MIME type.
- **Mã hóa đơn sinh bằng cách đếm số đơn trong ngày.** Nhiều người đặt cùng lúc có thể trùng số;
  hệ thống thật nên dùng bảng sequence.
- Chưa có thanh toán online, chưa gửi email xác nhận.
