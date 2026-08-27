# BÁO CÁO BÀI KIỂM TRA GIỮA KỲ

## MÔN: LẬP TRÌNH WEB

### Đề tài: Xây dựng website bán tivi

---

**Sinh viên thực hiện:** _(điền họ tên)_

**Mã sinh viên:** _(điền MSSV)_

**Lớp:** _(điền lớp)_

**Giảng viên hướng dẫn:** _(điền tên giảng viên)_

**Công nghệ sử dụng:** PHP 8.3 (thuần, không framework) + MySQL 8.0

**Ngày hoàn thành:** _(điền ngày)_

---

<div style="page-break-after: always;"></div>

## MỤC LỤC

1. Giới thiệu đề tài
2. Phân tích yêu cầu
3. Thiết kế cơ sở dữ liệu
4. Thiết kế kiến trúc và cấu trúc thư mục
5. Luồng hoạt động của website
6. Cách triển khai project
7. Kết quả chạy chương trình
8. Phân tích các đoạn code chính
9. Kiểm thử
10. Hạn chế và hướng phát triển
11. Kết luận
12. Tài liệu tham khảo
13. Link code

---

<div style="page-break-after: always;"></div>

## 1. GIỚI THIỆU ĐỀ TÀI

### 1.1. Bối cảnh

Thương mại điện tử tại Việt Nam tăng trưởng nhanh, và mặt hàng điện máy — trong đó tivi là sản phẩm chủ lực — được mua sắm trực tuyến ngày càng nhiều. Người mua tivi thường so sánh nhiều yếu tố trước khi quyết định: thương hiệu, kích thước màn hình, độ phân giải, giá và mức khuyến mại. Một website bán tivi vì vậy cần trình bày rõ các thông số này và cho phép người dùng lọc, so sánh nhanh.

Về phía cửa hàng, nhu cầu tối thiểu là quản lý được danh mục sản phẩm (thêm mẫu mới, cập nhật giá, ngừng bán mẫu cũ) và ghi nhận được đơn hàng khách đặt để xử lý.

### 1.2. Mục tiêu

Bài kiểm tra giữa kỳ đặt ra ba mục tiêu cụ thể:

1. Xây dựng cơ sở dữ liệu gồm ba bảng: sản phẩm, hóa đơn và chi tiết đơn hàng.
2. Xây dựng giao diện cho trang chủ (home) và trang giỏ hàng, phục vụ nhu cầu bán hàng.
3. Xây dựng chức năng thêm, sửa, xóa sản phẩm.

Ngoài ba mục tiêu bắt buộc, đề tài đặt thêm mục tiêu về chất lượng: mọi truy vấn phải chống được SQL Injection, mọi dữ liệu in ra HTML phải chống được XSS, và việc ghi đơn hàng phải đảm bảo tính toàn vẹn dữ liệu.

### 1.3. Phạm vi

**Trong phạm vi:**

- Phía khách hàng: xem danh sách tivi, tìm kiếm theo tên/mã, lọc theo thương hiệu, sắp xếp theo giá và tên, thêm sản phẩm vào giỏ, sửa số lượng, xóa khỏi giỏ, điền thông tin và đặt hàng.
- Phía quản trị: xem danh sách sản phẩm, tìm kiếm, thêm sản phẩm mới, sửa sản phẩm, xóa sản phẩm.
- Cơ sở dữ liệu: ba bảng có quan hệ khóa ngoại, kèm dữ liệu mẫu.

**Ngoài phạm vi (thuộc bài tập lớn):**

- Đăng nhập/phân quyền cho trang quản trị.
- Trang chi tiết sản phẩm riêng.
- Quản lý đơn hàng và thống kê doanh thu.
- Thanh toán trực tuyến, gửi email xác nhận.

### 1.4. Lựa chọn công nghệ

| Thành phần | Lựa chọn | Lý do |
|---|---|---|
| Ngôn ngữ phía server | PHP 8.3 | Môn học yêu cầu; cú pháp `match` và toán tử `?:` của PHP 8 giúp code ngắn và rõ |
| Cơ sở dữ liệu | MySQL 8.0 | Phổ biến, đi kèm MAMP, hỗ trợ đầy đủ transaction với InnoDB |
| Thư viện truy cập CSDL | PDO | Prepared statement thật ở phía MySQL, chống SQL Injection tự nhiên |
| Giao diện | HTML5 + CSS3 thuần | Không dùng Bootstrap để thể hiện được kỹ năng CSS; giảm phụ thuộc bên ngoài |
| Máy chủ web | PHP built-in server | Xem mục 6 — MAMP Apache không khởi tạo được trên máy phát triển |

Đề tài **không dùng framework** (Laravel, CodeIgniter…) vì mục tiêu môn học là hiểu cơ chế nền: session, truy vấn tham số hóa, transaction, chu trình request–response.

---

<div style="page-break-after: always;"></div>

## 2. PHÂN TÍCH YÊU CẦU

### 2.1. Tác nhân

| Tác nhân | Mô tả |
|---|---|
| Khách hàng | Người truy cập website để xem và đặt mua tivi. Không cần đăng ký tài khoản. |
| Quản trị viên | Người của cửa hàng, quản lý danh mục sản phẩm. |

### 2.2. Chức năng phía khách hàng

| Mã | Chức năng | Mô tả | File xử lý |
|---|---|---|---|
| KH-01 | Xem danh sách sản phẩm | Hiển thị các tivi đang bán dạng lưới, kèm ảnh, thương hiệu, kích thước, độ phân giải, giá gốc, giá sau giảm, tồn kho | `index.php` |
| KH-02 | Tìm kiếm | Tìm theo tên sản phẩm hoặc mã sản phẩm | `index.php` |
| KH-03 | Lọc theo thương hiệu | Danh sách thương hiệu lấy động từ CSDL | `index.php` |
| KH-04 | Sắp xếp | Mới nhất, giá tăng, giá giảm, tên A→Z | `index.php` |
| KH-05 | Thêm vào giỏ | Kiểm tra sản phẩm tồn tại, đang bán, còn hàng trước khi thêm | `cart.php` |
| KH-06 | Xem giỏ hàng | Bảng sản phẩm, đơn giá, số lượng, thành tiền, tổng cộng | `cart.php` |
| KH-07 | Sửa số lượng | Sửa nhiều dòng cùng lúc; số lượng 0 tự xóa dòng | `cart.php` |
| KH-08 | Xóa khỏi giỏ | Xóa một dòng | `cart.php` |
| KH-09 | Đặt hàng | Điền họ tên, điện thoại, email, địa chỉ, ghi chú; ghi hóa đơn và trừ tồn kho | `cart.php` |

### 2.3. Chức năng phía quản trị

| Mã | Chức năng | Mô tả | File xử lý |
|---|---|---|---|
| QT-01 | Xem danh sách sản phẩm | Gồm cả sản phẩm đã ẩn, kèm trạng thái | `admin/san-pham.php` |
| QT-02 | Tìm kiếm sản phẩm | Theo tên, mã hoặc thương hiệu | `admin/san-pham.php` |
| QT-03 | Thêm sản phẩm | 10 trường dữ liệu, kiểm tra hợp lệ phía server | `admin/san-pham-form.php` |
| QT-04 | Sửa sản phẩm | Dùng chung form với thêm | `admin/san-pham-form.php` |
| QT-05 | Xóa sản phẩm | Xóa cứng nếu chưa bán; ẩn nếu đã có trong đơn hàng | `admin/san-pham.php` |

### 2.4. Yêu cầu phi chức năng

| Mã | Yêu cầu | Cách đáp ứng |
|---|---|---|
| PCN-01 | Chống SQL Injection | Toàn bộ truy vấn dùng PDO prepared statement với placeholder `?`. `ORDER BY` không dùng được placeholder nên whitelist bằng `match` |
| PCN-02 | Chống XSS | Mọi giá trị in ra HTML đi qua hàm `e()` bọc `htmlspecialchars()` |
| PCN-03 | Toàn vẹn dữ liệu khi đặt hàng | Bọc trong transaction; lỗi bất kỳ bước nào thì rollback toàn bộ |
| PCN-04 | Tồn kho không âm | Điều kiện `so_luong_ton >= ?` đặt ngay trong câu `UPDATE` |
| PCN-05 | Không tạo đơn trùng khi F5 | Áp dụng mẫu POST-Redirect-GET |
| PCN-06 | Tiền không sai số | Lưu tiền bằng `BIGINT` đơn vị đồng, tính giảm giá bằng `intdiv()` |
| PCN-07 | Không lộ thông tin hệ thống khi lỗi | Thông báo lỗi CSDL chỉ ghi vào log, người dùng thấy thông báo chung |
| PCN-08 | Giao diện dùng được trên điện thoại | CSS có media query cho màn hình dưới 720px |

### 2.5. Ràng buộc nghiệp vụ

1. Giá lưu theo đơn vị **đồng**, là số nguyên không âm.
2. Giảm giá là phần trăm, giá trị từ 0 đến 100.
3. Mã sản phẩm là **duy nhất** trong toàn hệ thống.
4. Chỉ sản phẩm có `trang_thai = 1` và `so_luong_ton > 0` mới được thêm vào giỏ.
5. Số điện thoại phải gồm đúng 10 số và bắt đầu bằng `0`.
6. Đơn giá ghi trong chi tiết đơn hàng là giá **tại thời điểm đặt**, không thay đổi khi cửa hàng đổi giá sau này.

---

<div style="page-break-after: always;"></div>

## 3. THIẾT KẾ CƠ SỞ DỮ LIỆU

### 3.1. Mô hình quan hệ

Cơ sở dữ liệu `tivi_db` gồm ba bảng theo đúng yêu cầu đề bài:

```
┌─────────────────────┐
│      san_pham       │
│─────────────────────│
│ id            (PK)  │
│ ma_sp         (UQ)  │
│ ten_sp              │
│ thuong_hieu         │
│ kich_thuoc          │
│ do_phan_giai        │
│ gia                 │
│ giam_gia            │
│ so_luong_ton        │
│ hinh_anh            │
│ mo_ta               │
│ trang_thai          │
│ ngay_tao            │
└──────────┬──────────┘
           │ 1
           │
           │ N
┌──────────┴────────────────┐          ┌─────────────────────┐
│    chi_tiet_don_hang      │  N    1  │      hoa_don        │
│───────────────────────────│──────────│─────────────────────│
│ id                  (PK)  │          │ id            (PK)  │
│ hoa_don_id     (FK)───────┼─────────▶│ ma_hd         (UQ)  │
│ san_pham_id    (FK)       │          │ ho_ten              │
│ so_luong                  │          │ dien_thoai          │
│ don_gia                   │          │ email               │
│ thanh_tien                │          │ dia_chi             │
└───────────────────────────┘          │ ghi_chu             │
                                       │ tong_tien           │
                                       │ trang_thai          │
                                       │ ngay_dat            │
                                       └─────────────────────┘
```

Quan hệ:

- Một **hóa đơn** có nhiều **chi tiết đơn hàng** (1–N). Xóa hóa đơn thì các dòng chi tiết bị xóa theo (`ON DELETE CASCADE`).
- Một **sản phẩm** xuất hiện trong nhiều **chi tiết đơn hàng** (1–N). Không cho xóa sản phẩm đang được tham chiếu (khóa ngoại mặc định `RESTRICT`).

### 3.2. Bảng `san_pham`

Lưu danh mục tivi của cửa hàng.

| Cột | Kiểu | Null | Khóa | Ý nghĩa |
|---|---|---|---|---|
| `id` | `int` | Không | PK, tự tăng | Khóa chính nội bộ |
| `ma_sp` | `varchar(20)` | Không | UNIQUE | Mã sản phẩm hiển thị cho khách, vd `TV001` |
| `ten_sp` | `varchar(200)` | Không | | Tên đầy đủ |
| `thuong_hieu` | `varchar(50)` | Không | INDEX | Samsung, LG, Sony, TCL, Casper… |
| `kich_thuoc` | `int unsigned` | Không | | Đường chéo màn hình, đơn vị inch |
| `do_phan_giai` | `varchar(20)` | Không | | HD / Full HD / 4K / 8K |
| `gia` | `bigint unsigned` | Không | | Giá niêm yết, đơn vị **đồng** |
| `giam_gia` | `tinyint unsigned` | Không | | Phần trăm giảm, 0–100 |
| `so_luong_ton` | `int unsigned` | Không | | Số lượng còn trong kho |
| `hinh_anh` | `varchar(255)` | Có | | Tên file trong `assets/img/` |
| `mo_ta` | `text` | Có | | Mô tả chi tiết |
| `trang_thai` | `tinyint` | Không | INDEX | 1 = đang bán, 0 = đã ẩn |
| `ngay_tao` | `datetime` | Không | | Mặc định thời điểm thêm |

### 3.3. Bảng `hoa_don`

Mỗi lần khách bấm "Đặt hàng" sinh đúng một dòng.

| Cột | Kiểu | Null | Khóa | Ý nghĩa |
|---|---|---|---|---|
| `id` | `int` | Không | PK, tự tăng | Khóa chính |
| `ma_hd` | `varchar(20)` | Không | UNIQUE | Mã đơn tra cứu, vd `HD20260827001` |
| `ho_ten` | `varchar(100)` | Không | | Tên người nhận |
| `dien_thoai` | `varchar(20)` | Không | | 10 số, bắt đầu bằng 0 |
| `email` | `varchar(100)` | Có | | Không bắt buộc |
| `dia_chi` | `varchar(255)` | Không | | Địa chỉ nhận hàng |
| `ghi_chu` | `text` | Có | | Thời gian giao, hướng dẫn tìm địa chỉ… |
| `tong_tien` | `bigint unsigned` | Không | | Tổng đã chốt tại thời điểm đặt |
| `trang_thai` | `enum` | Không | | `CHO_XU_LY` / `DA_XAC_NHAN` / `DA_GIAO` / `DA_HUY` |
| `ngay_dat` | `datetime` | Không | INDEX | Mặc định thời điểm đặt |

Dùng `ENUM` cho `trang_thai` thay vì `varchar` để CSDL tự chặn giá trị sai chính tả, và thay vì `tinyint` để đọc dữ liệu thô vẫn hiểu được nghĩa.

### 3.4. Bảng `chi_tiet_don_hang`

Các dòng sản phẩm thuộc một hóa đơn.

| Cột | Kiểu | Null | Khóa | Ý nghĩa |
|---|---|---|---|---|
| `id` | `int` | Không | PK, tự tăng | Khóa chính |
| `hoa_don_id` | `int` | Không | FK → `hoa_don.id` | Thuộc hóa đơn nào |
| `san_pham_id` | `int` | Không | FK → `san_pham.id` | Sản phẩm nào |
| `so_luong` | `int unsigned` | Không | | Số lượng đặt |
| `don_gia` | `bigint unsigned` | Không | | Giá một cái **tại thời điểm đặt** |
| `thanh_tien` | `bigint unsigned` | Không | | `so_luong × don_gia` |

### 3.5. Ba quyết định thiết kế cần giải thích

#### a) Tiền lưu bằng `BIGINT`, không dùng `FLOAT` hay `DECIMAL`

Tiền Việt Nam không có phần lẻ, nên đơn vị nhỏ nhất là **đồng** và luôn biểu diễn được bằng số nguyên. Nếu dùng `FLOAT`, phép cộng dồn nhiều dòng giỏ hàng sẽ sai số — hiện tượng kinh điển `0.1 + 0.2 ≠ 0.3` trong số thực dấu phẩy động — dẫn tới tổng hiển thị trên trang lệch vài đồng so với tổng ghi trong hóa đơn.

`DECIMAL` thì đúng về toán học nhưng không cần thiết: nó tồn tại để lưu phần thập phân, mà VND không có. `BIGINT` đủ chứa tới hơn 9 tỷ tỷ đồng, thừa sức cho mọi giá tivi.

Hệ quả trong code: hàm tính giảm giá dùng `intdiv()` chứ không dùng phép chia thường, để kết quả luôn là số nguyên đồng.

#### b) `don_gia` là ảnh chụp giá lúc mua

Trường `don_gia` trong `chi_tiet_don_hang` **không** tham chiếu tới `san_pham.gia`. Khi in lại một hóa đơn cũ, hệ thống đọc `don_gia` đã lưu chứ không JOIN sang bảng sản phẩm.

Lý do: cửa hàng đổi giá hoặc chạy khuyến mại là việc thường xuyên. Nếu hóa đơn tham chiếu giá hiện tại, một đơn đã thanh toán tháng trước sẽ tự đổi số tiền khi giá thay đổi — sai về kế toán và không giải thích được với khách.

Trường `thanh_tien` cũng lưu sẵn thay vì nhân lại mỗi lần đọc, để báo cáo doanh thu chỉ cần `SUM(thanh_tien)`.

#### c) Xóa sản phẩm đã bán thì ẩn, không xóa cứng

Khóa ngoại `chi_tiet_don_hang.san_pham_id` mặc định là `RESTRICT`, nên MySQL sẽ chặn việc xóa sản phẩm đang được tham chiếu. Nhưng kể cả bỏ khóa ngoại đi thì cũng không nên xóa: hóa đơn cũ sẽ mất tên sản phẩm, không còn tra cứu được khách đã mua gì.

Vì vậy chức năng xóa kiểm tra trước: sản phẩm chưa có trong đơn nào thì `DELETE` thật; đã có trong đơn thì chuyển `trang_thai = 0` để ẩn khỏi trang bán, giữ nguyên lịch sử.

### 3.6. Dữ liệu mẫu

File `database/tivi_db.sql` tạo sẵn:

- **8 sản phẩm** thuộc 5 thương hiệu (Samsung, LG, Sony, TCL, Casper), kích thước từ 32" đến 75", độ phân giải HD đến 8K, giá từ 3.690.000 đ đến 89.900.000 đ, trong đó 6 sản phẩm có giảm giá và 2 sản phẩm không giảm.
- **1 hóa đơn mẫu** gồm 3 dòng chi tiết, để trang quản lý có dữ liệu xem ngay sau khi import.

Script bắt đầu bằng `DROP DATABASE IF EXISTS` nên chạy lại nhiều lần được, phù hợp khi cần dựng lại môi trường sạch.

---

<div style="page-break-after: always;"></div>

## 4. THIẾT KẾ KIẾN TRÚC VÀ CẤU TRÚC THƯ MỤC

### 4.1. Kiến trúc tổng thể

Website theo mô hình **request–response** truyền thống của PHP: mỗi lần người dùng bấm, trình duyệt gửi một request, PHP xử lý và trả về HTML hoàn chỉnh. Không dùng AJAX, không có API riêng.

```
┌────────────┐   HTTP request    ┌──────────────────────┐   SQL (PDO)   ┌──────────┐
│ Trình duyệt│ ────────────────▶ │  PHP: .php + include │ ────────────▶ │  MySQL   │
│            │ ◀──────────────── │  (xử lý + render)    │ ◀──────────── │ tivi_db  │
└────────────┘   HTML trả về     └──────────────────────┘   kết quả     └──────────┘
       │                                    │
       │  giỏ hàng lưu ở                    │ đọc/ghi
       └────────────────────────────────────┘
                    $_SESSION (file trên đĩa)
```

Điểm đáng nói về kiến trúc: **giỏ hàng không có bảng trong cơ sở dữ liệu**. Nó nằm trong `$_SESSION` cho tới khi khách bấm "Đặt hàng"; lúc đó mới ghi thành `hoa_don` và `chi_tiet_don_hang`. Lựa chọn này phù hợp với website không yêu cầu đăng nhập: khách chưa có danh tính nên không có gì để gắn giỏ hàng vào trong CSDL.

### 4.2. Cấu trúc thư mục

```
web-ban-tivi/
├── config/
│   └── db.php                     82 dòng   Kết nối PDO, cấu hình host/user/pass
├── includes/
│   ├── functions.php             242 dòng   Hàm dùng chung: session, giỏ hàng, tiền, chống XSS
│   ├── header.php                 45 dòng   Đầu trang: logo, menu, icon giỏ hàng
│   └── footer.php                 11 dòng   Chân trang
├── index.php                     141 dòng   TRANG CHỦ
├── cart.php                      287 dòng   GIỎ HÀNG + đặt hàng
├── admin/
│   ├── san-pham.php              135 dòng   Danh sách + xóa
│   └── san-pham-form.php         234 dòng   Thêm / sửa (dùng chung một file)
├── assets/
│   ├── css/style.css             258 dòng   Toàn bộ CSS, không framework
│   └── img/                                 8 ảnh sản phẩm + no-image.svg
├── database/
│   └── tivi_db.sql               118 dòng   Script tạo CSDL + dữ liệu mẫu
├── kiem-tra.php                  172 dòng   Trang chẩn đoán môi trường
├── chay.sh                       107 dòng   Script khởi động (xem mục 6)
└── README.md                                Hướng dẫn triển khai

Tổng: khoảng 1.832 dòng, trong đó 1.349 dòng PHP.
```

### 4.3. Nguyên tắc tổ chức code

**Tách phần dùng chung ra `includes/`.** Đầu trang và chân trang giống nhau ở mọi trang nên đặt riêng; sửa menu một lần là mọi trang đổi theo. Các hàm tiện ích tập trung ở `functions.php` để không lặp lại logic tính tiền hay xử lý giỏ hàng.

**Tách cấu hình ra `config/db.php`.** Thông tin kết nối CSDL nằm một chỗ, đổi máy chỉ sửa một file.

**Một file xử lý cả GET và POST.** Ví dụ `cart.php` nhận bốn hành động POST (`them`, `cap_nhat`, `xoa`, `dat_hang`) rồi luôn chuyển trang, sau đó phần dưới file mới render HTML. Cách này giữ logic của một chức năng ở cùng một chỗ, dễ đọc hơn là tách thành nhiều file xử lý nhỏ.

**Gộp thêm và sửa vào một file.** `admin/san-pham-form.php` phân biệt bằng việc URL có tham số `id` hay không: không có là thêm, có là sửa. Hai việc này dùng chung toàn bộ phần kiểm tra dữ liệu và toàn bộ layout form; tách hai file sẽ phải sửa hai chỗ mỗi lần thêm một trường.

---

<div style="page-break-after: always;"></div>

## 5. LUỒNG HOẠT ĐỘNG CỦA WEBSITE

### 5.1. Luồng mua hàng

```
Trang chủ (index.php)
    │
    │ bấm "Thêm vào giỏ" → POST cart.php (hanh_dong=them)
    │     ├─ kiểm tra sản phẩm tồn tại và đang bán
    │     ├─ kiểm tra còn hàng
    │     └─ ghi $_SESSION['gio_hang'][id] += 1
    │
    │ ← quay lại trang chủ, badge giỏ tăng, hiện thông báo
    │   (ở lại trang chủ để khách chọn tiếp, không nhảy sang giỏ)
    ↓
Khách bấm "Giỏ hàng" khi muốn thanh toán
    ↓
Giỏ hàng (cart.php)
    │
    │ sửa số lượng → POST (hanh_dong=cap_nhat); số lượng 0 tự xóa dòng
    │ xóa một dòng → POST (hanh_dong=xoa)
    ↓
Điền thông tin nhận hàng → POST (hanh_dong=dat_hang)
    │
    ├─ kiểm tra phía server: họ tên, SĐT 10 số bắt đầu bằng 0, địa chỉ, email
    ├─ chốt lại tồn kho (hàng có thể đã bán hết trong lúc khách điền form)
    │
    └─ TRANSACTION
         1. INSERT hoa_don            — sinh mã HD + ngày + số thứ tự trong ngày
         2. INSERT chi_tiet_don_hang  — mỗi sản phẩm một dòng, lưu đơn giá lúc mua
         3. UPDATE san_pham           — trừ tồn kho, kèm điều kiện so_luong_ton >= số đặt
         │
         ├─ COMMIT  → xóa sạch giỏ, hiện khung "Cảm ơn bạn đã đặt hàng" kèm mã đơn
         └─ Lỗi bất kỳ bước nào → ROLLBACK, không để lại hóa đơn rỗng
```

### 5.2. Luồng quản lý sản phẩm

```
admin/san-pham.php  ──"+ Thêm sản phẩm"──▶ san-pham-form.php            (INSERT)
        │
        │           ──"Sửa"──────────────▶ san-pham-form.php?id=N       (UPDATE)
        │
        └───────────  "Xóa"  ─── POST ───▶ đếm số dòng trong chi_tiet_don_hang
                                             ├─ = 0  → DELETE (xóa cứng)
                                             └─ > 0  → UPDATE trang_thai = 0 (ẩn)
```

### 5.3. Cơ chế giỏ hàng bằng session

Giỏ hàng lưu trong `$_SESSION['gio_hang']` dưới dạng mảng đơn giản:

```php
$_SESSION['gio_hang'] = [
    1 => 2,   // sản phẩm id 1, số lượng 2
    5 => 1,   // sản phẩm id 5, số lượng 1
];
```

**Chỉ lưu id và số lượng, không lưu giá.** Giá luôn đọc lại từ cơ sở dữ liệu mỗi lần hiển thị và mỗi lần đặt hàng. Nếu lưu giá vào session, người dùng có thể can thiệp cookie hoặc dữ liệu session để tự đặt giá — một lỗ hổng nghiêm trọng trong website bán hàng.

Đổi lại, mỗi lần hiển thị giỏ phải truy vấn CSDL. Hàm `chi_tiet_gio_hang()` dùng **một** câu `IN (...)` cho cả giỏ thay vì truy vấn từng sản phẩm trong vòng lặp, nên số truy vấn không tăng theo số dòng giỏ hàng.

### 5.4. Mẫu POST-Redirect-GET

Sau mỗi hành động POST, code luôn gọi `chuyen_trang()` — hàm này gửi `header('Location: …')` rồi `exit`. Nhờ đó trình duyệt chuyển sang một request GET mới.

Không có bước này, khách bấm F5 sau khi đặt hàng sẽ gửi lại form POST và tạo thêm một hóa đơn trùng. Đây là lỗi rất phổ biến ở các website bán hàng làm bằng PHP thuần.

Thông báo cho người dùng được truyền qua session (mẫu **flash message**): ghi vào `$_SESSION['flash']` trước khi chuyển trang, trang kế tiếp đọc ra rồi xóa ngay để nó chỉ hiện đúng một lần.

---

<div style="page-break-after: always;"></div>

## 6. CÁCH TRIỂN KHAI PROJECT

### 6.1. Yêu cầu môi trường

| Thành phần | Phiên bản dùng thực tế |
|---|---|
| Hệ điều hành | macOS 26 (Apple Silicon, arm64) |
| PHP | 8.3.30 (CLI) |
| MySQL | 8.0.44 |
| Bộ cài | MAMP (bản miễn phí) |
| Trình soạn thảo | Visual Studio Code |

Yêu cầu tối thiểu: **PHP 8.0 trở lên** (code dùng `match` và `?:` của PHP 8) và **MySQL 5.7 trở lên** (cần InnoDB để có transaction).

### 6.2. Các bước triển khai

**Bước 1 — Cài MAMP**

Tải tại <https://www.mamp.info>, bản miễn phí. Cài xong, MAMP nằm ở `/Applications/MAMP/`.

**Bước 2 — Đặt code vào thư mục web**

Copy thư mục `web-ban-tivi` vào `htdocs`:

```bash
cp -R web-ban-tivi /Applications/MAMP/htdocs/
```

| Hệ điều hành | Đường dẫn `htdocs` |
|---|---|
| macOS (MAMP) | `/Applications/MAMP/htdocs/` |
| Windows (XAMPP) | `C:\xampp\htdocs\` |
| Linux (LAMPP) | `/opt/lampp/htdocs/` |

**Bước 3 — Chạy script khởi động**

```bash
bash /Applications/MAMP/htdocs/web-ban-tivi/chay.sh
```

Script `chay.sh` tự động: kiểm tra PHP, khởi động MySQL nếu chưa chạy, cảnh báo nếu chưa có cơ sở dữ liệu, bật phpMyAdmin, rồi chạy web server. Bấm `Ctrl+C` để dừng.

**Bước 4 — Import cơ sở dữ liệu**

Mở phpMyAdmin ở <http://localhost:8001>, đăng nhập `root` / `root`, vào tab **Import**, chọn file `database/tivi_db.sql`, bấm **Import**.

Hoặc bằng dòng lệnh:

```bash
/Applications/MAMP/Library/bin/mysql80/bin/mysql -u root -proot \
    --socket=/Applications/MAMP/tmp/mysql/mysql.sock \
    < database/tivi_db.sql
```

**Bước 5 — Kiểm tra môi trường**

Mở <http://localhost:8000/web-ban-tivi/kiem-tra.php>. Trang này kiểm 5 mục theo đúng thứ tự phụ thuộc và in cách sửa cho mục nào chưa đạt:

1. Phiên bản PHP
2. Driver `pdo_mysql` đã bật
3. Kết nối MySQL
4. Database `tivi_db` tồn tại
5. Ba bảng và số dòng

**Bước 6 — Truy cập website**

| Trang | Địa chỉ |
|---|---|
| Trang chủ | <http://localhost:8000/web-ban-tivi/> |
| Giỏ hàng | <http://localhost:8000/web-ban-tivi/cart.php> |
| Quản lý sản phẩm | <http://localhost:8000/web-ban-tivi/admin/san-pham.php> |
| phpMyAdmin | <http://localhost:8001> |

### 6.3. Cấu hình kết nối cơ sở dữ liệu

File `config/db.php`:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'tivi_db';
const DB_USER = 'root';
const DB_PASS = 'root';   // MAMP: 'root'  |  XAMPP: ''
```

Đây là điểm khác nhau hay gây lỗi khi chuyển máy: **MAMP dùng mật khẩu `root`, XAMPP để rỗng**. Nếu báo "Connection refused", đổi `DB_HOST` thành `'localhost:8889'` (8889 là port MySQL mặc định của MAMP).

### 6.4. Ghi chú về việc không dùng Apache của MAMP

Trên máy phát triển, MAMP báo lỗi **"PHP versions failed to initialize"** và không khởi động được Apache, kể cả sau khi cài lại. Đã kiểm tra và loại trừ: các binary PHP đều chạy được (5 phiên bản từ 7.3 đến 8.5), `php.ini` đầy đủ, 117 module Apache có mặt, `php-cgi` và các wrapper FastCGI đầy đủ, kiến trúc arm64 khớp máy, chữ ký hợp lệ. Nguyên nhân nằm trong phần khởi tạo của chính ứng dụng MAMP.

Giải pháp: dùng **web server tích hợp của PHP** (`php -S`) thay cho Apache. Đây là tính năng chính thức có từ PHP 5.4, chạy được toàn bộ mã PHP của đề tài. phpMyAdmin cũng chạy qua server này trên cổng 8001 nên không mất công cụ quản trị CSDL.

Điểm hạn chế cần biết: server tích hợp của PHP xử lý **một request tại một thời điểm** và không có cấu hình bảo mật như Apache, nên chỉ dùng cho môi trường phát triển. Khi triển khai thật vẫn cần Apache hoặc Nginx.

---

<div style="page-break-after: always;"></div>

## 7. KẾT QUẢ CHẠY CHƯƠNG TRÌNH

> **Hướng dẫn chèn ảnh:** với mỗi mục dưới đây, chụp màn hình theo mô tả rồi chèn vào chỗ `[CHÈN ẢNH]`. Giữ nguyên phần chú thích để người đọc biết ảnh thể hiện điều gì.

### 7.1. Trang kiểm tra môi trường

[CHÈN ẢNH 7.1 — mở `kiem-tra.php`, chụp khi cả 5 mục đều hiện dấu ✓ ĐẠT]

*Hình 7.1: Trang chẩn đoán môi trường. Cả 5 mục đạt: PHP 8.3.30, driver `pdo_mysql` đã bật, kết nối MySQL thành công, database `tivi_db` tồn tại, ba bảng có dữ liệu.*

### 7.2. Trang chủ

[CHÈN ẢNH 7.2 — chụp toàn trang chủ, thấy đủ lưới 8 sản phẩm]

*Hình 7.2: Trang chủ hiển thị 8 tivi dạng lưới. Mỗi thẻ có ảnh, thương hiệu, kích thước, độ phân giải, giá sau giảm (màu đỏ), giá gốc gạch ngang, nhãn phần trăm giảm ở góc, tồn kho và nút "Thêm vào giỏ".*

### 7.3. Tìm kiếm và lọc

[CHÈN ẢNH 7.3 — nhập từ khóa vào ô tìm kiếm hoặc chọn một thương hiệu, chụp kết quả]

*Hình 7.3: Kết quả lọc theo thương hiệu. Dòng "Tìm thấy N sản phẩm" cập nhật theo điều kiện, và có nút "Xóa lọc" để trở về danh sách đầy đủ.*

### 7.4. Thêm vào giỏ hàng

[CHÈN ẢNH 7.4 — bấm "Thêm vào giỏ" ở trang chủ, chụp ngay sau đó]

*Hình 7.4: Sau khi thêm, website giữ khách ở trang chủ để chọn tiếp. Số trên icon giỏ hàng tăng lên và hiện thông báo xanh "Đã thêm … vào giỏ hàng".*

### 7.5. Trang giỏ hàng

[CHÈN ẢNH 7.5 — bấm "Giỏ hàng", chụp trang có từ 2 sản phẩm trở lên]

*Hình 7.5: Bảng giỏ hàng gồm ảnh, tên, mã, đơn giá (kèm giá gốc gạch ngang nếu có giảm), ô sửa số lượng, thành tiền từng dòng và tổng cộng. Nút × để xóa dòng, nút "Cập nhật giỏ hàng" để lưu số lượng mới.*

### 7.6. Form thông tin nhận hàng

[CHÈN ẢNH 7.6 — cuộn xuống phần dưới trang giỏ hàng]

*Hình 7.6: Form nhận hàng với các trường bắt buộc được đánh dấu dấu sao đỏ. Ô "Tổng thanh toán" hiển thị lại số tiền trước khi khách bấm "Đặt hàng".*

### 7.7. Kiểm tra dữ liệu nhập sai

[CHÈN ẢNH 7.7 — nhập số điện thoại sai định dạng, ví dụ `123`, rồi bấm Đặt hàng]

*Hình 7.7: Thông báo lỗi đỏ "Số điện thoại phải gồm 10 số và bắt đầu bằng 0." Đơn hàng không được tạo. Việc kiểm tra thực hiện ở phía server nên người dùng không thể bỏ qua bằng cách sửa HTML.*

### 7.8. Đặt hàng thành công

[CHÈN ẢNH 7.8 — điền đúng thông tin rồi bấm "Đặt hàng"]

*Hình 7.8: Khung xanh "Cảm ơn bạn đã đặt hàng" kèm mã đơn dạng `HD20260827001`. Giỏ hàng đã được xóa sạch.*

### 7.9. Dữ liệu đơn hàng trong cơ sở dữ liệu

[CHÈN ẢNH 7.9 — mở phpMyAdmin, xem bảng `hoa_don` và `chi_tiet_don_hang`]

*Hình 7.9: Đơn hàng vừa đặt đã được ghi vào bảng `hoa_don`, và các dòng sản phẩm tương ứng trong `chi_tiet_don_hang` với `don_gia` là giá tại thời điểm đặt.*

### 7.10. Tồn kho đã bị trừ

[CHÈN ẢNH 7.10 — xem cột `so_luong_ton` của sản phẩm vừa mua, so với trước khi đặt]

*Hình 7.10: Tồn kho giảm đúng số lượng đã đặt, thực hiện trong cùng transaction với việc ghi hóa đơn.*

### 7.11. Trang quản lý sản phẩm

[CHÈN ẢNH 7.11 — mở `admin/san-pham.php`]

*Hình 7.11: Danh sách sản phẩm phía quản trị, gồm cả sản phẩm đã ẩn. Mỗi dòng có nhãn trạng thái "Đang bán" hoặc "Đã ẩn" và hai nút Sửa, Xóa.*

### 7.12. Form thêm sản phẩm

[CHÈN ẢNH 7.12 — bấm "+ Thêm sản phẩm"]

*Hình 7.12: Form thêm sản phẩm với 10 trường. Trường "Giá niêm yết" cho phép gõ dấu chấm phân cách nghìn, hệ thống tự bỏ dấu chấm khi lưu.*

### 7.13. Chặn trùng mã sản phẩm

[CHÈN ẢNH 7.13 — nhập mã đã tồn tại, ví dụ `TV001`, rồi bấm Thêm]

*Hình 7.13: Thông báo lỗi ngay dưới ô mã: `Mã "TV001" đã được dùng cho sản phẩm khác.` Dữ liệu người dùng vừa nhập được giữ lại để không phải điền lại từ đầu.*

### 7.14. Sửa sản phẩm

[CHÈN ẢNH 7.14 — bấm "Sửa" ở một sản phẩm, chụp form đã điền sẵn dữ liệu cũ]

*Hình 7.14: Form sửa dùng chung với form thêm, phân biệt bằng tham số `id` trên URL. Các trường được điền sẵn giá trị hiện tại.*

### 7.15. Xóa sản phẩm đã có trong đơn hàng

[CHÈN ẢNH 7.15 — bấm "Xóa" ở sản phẩm đã từng được đặt]

*Hình 7.15: Hệ thống không xóa cứng mà chuyển sang ẩn, kèm thông báo giải thích: sản phẩm đã có trong N đơn hàng nên được ẩn khỏi trang bán để giữ nguyên lịch sử đơn hàng.*

### 7.16. Giao diện trên điện thoại

[CHÈN ẢNH 7.16 — thu nhỏ cửa sổ trình duyệt dưới 720px, hoặc dùng chế độ Responsive của DevTools]

*Hình 7.16: Giao diện tự điều chỉnh trên màn hình nhỏ: menu xuống dòng riêng, lưới sản phẩm giảm số cột, bảng giỏ hàng cho phép cuộn ngang.*

---

<div style="page-break-after: always;"></div>

## 8. PHÂN TÍCH CÁC ĐOẠN CODE CHÍNH

Phần này trình bày ba đoạn code trọng tâm của đề tài, kèm giải thích lý do viết như vậy.

### 8.1. Đoạn 1 — Ghi đơn hàng trong transaction

**Vị trí:** `cart.php`, nhánh xử lý `hanh_dong === 'dat_hang'`.

```php
$pdo = db();
try {
    // Transaction: hóa đơn, các dòng chi tiết và việc trừ kho phải cùng
    // thành công hoặc cùng không có gì.
    $pdo->beginTransaction();

    $ma_hd = sinh_ma_hoa_don();

    $stmt = $pdo->prepare(
        'INSERT INTO hoa_don (ma_hd, ho_ten, dien_thoai, email, dia_chi, ghi_chu, tong_tien)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$ma_hd, $ho_ten, $dien_thoai, $email ?: null,
                    $dia_chi, $ghi_chu ?: null, $gio['tong_tien']]);
    $hoa_don_id = (int) $pdo->lastInsertId();

    $stmt_ct = $pdo->prepare(
        'INSERT INTO chi_tiet_don_hang (hoa_don_id, san_pham_id, so_luong, don_gia, thanh_tien)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt_kho = $pdo->prepare(
        'UPDATE san_pham SET so_luong_ton = so_luong_ton - ? WHERE id = ? AND so_luong_ton >= ?'
    );

    foreach ($gio['dong'] as $dong) {
        // don_gia lưu giá TẠI THỜI ĐIỂM ĐẶT, không phải tham chiếu tới san_pham.gia
        $stmt_ct->execute([
            $hoa_don_id, (int) $dong['id'], $dong['so_luong'],
            $dong['don_gia'], $dong['thanh_tien'],
        ]);

        // Điều kiện `so_luong_ton >= ?` ngay trong UPDATE khiến tồn kho
        // không bao giờ âm, kể cả khi hai người đặt cùng lúc.
        $stmt_kho->execute([$dong['so_luong'], (int) $dong['id'], $dong['so_luong']]);
        if ($stmt_kho->rowCount() === 0) {
            throw new RuntimeException('Sản phẩm "' . $dong['ten_sp'] . '" vừa hết hàng.');
        }
    }

    $pdo->commit();
    xoa_sach_gio();
    chuyen_trang('cart.php?ma_hd=' . urlencode($ma_hd),
        'Đặt hàng thành công! Mã đơn của bạn là ' . $ma_hd . '.');

} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('Dat hang that bai: ' . $e->getMessage());
    chuyen_trang('cart.php', 'Đặt hàng không thành công: ' . $e->getMessage(), 'error');
}
```

**Giải thích**

Đoạn này là phần quan trọng nhất của toàn bộ đề tài vì nó ghi dữ liệu vào cả ba bảng cùng lúc. Bốn điểm thiết kế:

**Thứ nhất, bọc trong transaction.** Việc đặt hàng gồm ba thao tác ghi: thêm hóa đơn, thêm các dòng chi tiết, trừ tồn kho. Nếu không có transaction và lỗi xảy ra ở thao tác thứ hai, cơ sở dữ liệu sẽ còn lại một hóa đơn không có dòng sản phẩm nào — một đơn hàng rỗng mà không ai xử lý được, và tổng tiền không khớp chi tiết. `beginTransaction()` cùng `commit()`/`rollBack()` bảo đảm cả ba thao tác **cùng thành công hoặc cùng không xảy ra**.

**Thứ hai, `prepare()` ngoài vòng lặp, `execute()` trong vòlặp.** Câu lệnh SQL chỉ được biên dịch một lần ở phía MySQL, sau đó mỗi dòng giỏ hàng chỉ truyền tham số. Nếu gọi `prepare()` trong vòng lặp, giỏ có 5 sản phẩm sẽ biên dịch 5 lần cùng một câu lệnh.

**Thứ ba, trừ tồn kho bằng điều kiện trong chính câu `UPDATE`.** Cách viết thông thường là đọc tồn kho, so sánh trong PHP, rồi ghi lại — nhưng giữa lúc đọc và lúc ghi, một khách khác có thể đã mua hết hàng. Đặt `WHERE … AND so_luong_ton >= ?` khiến MySQL tự kiểm tra ngay tại thời điểm ghi. Nếu không đủ hàng, câu lệnh không cập nhật dòng nào, `rowCount()` trả về 0, và code ném lỗi để rollback. Nhờ vậy tồn kho **không bao giờ âm**, kể cả khi hai người đặt cùng lúc.

**Thứ tư, `don_gia` lưu giá lúc mua.** Như đã phân tích ở mục 3.5, hóa đơn phải giữ nguyên số tiền khách đã trả dù cửa hàng đổi giá về sau.

Về xử lý lỗi: `catch (Throwable $e)` bắt cả `Exception` và `Error`, đảm bảo `rollBack()` luôn chạy. Chi tiết lỗi ghi vào log server bằng `error_log()`.

### 8.2. Đoạn 2 — Đọc chi tiết giỏ hàng từ session và cơ sở dữ liệu

**Vị trí:** `includes/functions.php`, hàm `chi_tiet_gio_hang()`.

```php
function chi_tiet_gio_hang(): array
{
    $gio = gio_hang();
    if (!$gio) {
        return ['dong' => [], 'tong_tien' => 0];
    }

    $ids = array_map('intval', array_keys($gio));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT id, ma_sp, ten_sp, thuong_hieu, kich_thuoc, gia, giam_gia, so_luong_ton, hinh_anh
            FROM san_pham
            WHERE id IN ($placeholders)";
    $stmt = db()->prepare($sql);
    $stmt->execute($ids);

    $dong = [];
    $tong_tien = 0;
    foreach ($stmt->fetchAll() as $sp) {
        $so_luong   = (int) $gio[$sp['id']];
        $don_gia    = gia_sau_giam((int) $sp['gia'], (int) $sp['giam_gia']);
        $thanh_tien = $don_gia * $so_luong;

        $sp['so_luong']   = $so_luong;
        $sp['don_gia']    = $don_gia;
        $sp['thanh_tien'] = $thanh_tien;
        $dong[] = $sp;

        $tong_tien += $thanh_tien;
    }

    return ['dong' => $dong, 'tong_tien' => $tong_tien];
}
```

Kèm hàm tính giá sau giảm:

```php
function gia_sau_giam(int $gia, int $giam_gia): int
{
    if ($giam_gia <= 0) {
        return $gia;
    }
    if ($giam_gia >= 100) {
        return 0;
    }
    return intdiv($gia * (100 - $giam_gia), 100);
}
```

**Giải thích**

**Session chỉ lưu id và số lượng, giá đọc lại từ CSDL.** Đây là quyết định bảo mật quan trọng nhất của giỏ hàng. Nếu lưu giá trong session, người dùng có thể can thiệp để tự đặt giá — ví dụ mua tivi 90 triệu với giá 1 đồng. Bằng cách chỉ lưu `[id => số lượng]`, dữ liệu duy nhất người dùng kiểm soát được là *mua cái gì, mấy cái*, còn *giá bao nhiêu* luôn do server quyết định.

**Một truy vấn cho cả giỏ, không truy vấn trong vòng lặp.** Cách viết dễ nghĩ tới là lặp qua từng id rồi `SELECT` từng sản phẩm — giỏ 5 món thành 5 truy vấn. Ở đây tạo động chuỗi placeholder `?,?,?` theo số lượng id rồi dùng `IN (...)`, nên luôn chỉ **một** truy vấn. Đây chính là vấn đề "N+1 query" thường gặp.

**Placeholder tạo động vẫn an toàn.** Chuỗi `$placeholders` chỉ gồm dấu `?` và dấu phẩy — số lượng dấu `?` phụ thuộc vào *số phần tử* của giỏ, còn *giá trị* thì luôn truyền qua `execute($ids)`. Ngoài ra `array_map('intval', …)` đã ép mọi khóa thành số nguyên. Không có đường nào để dữ liệu người dùng lọt vào câu SQL.

**`intdiv()` thay vì phép chia thường.** `$gia * (100 - $giam_gia) / 100` cho ra số thực; cộng dồn nhiều dòng sẽ lệch vài đồng so với tổng in trên hóa đơn. `intdiv()` trả về số nguyên, đảm bảo mọi con số trong hệ thống đều là số đồng chính xác.

**Hai trường hợp biên được xử lý riêng:** giảm giá bằng 0 thì trả nguyên giá (tránh phép tính không cần thiết), giảm từ 100% trở lên thì trả 0 (tránh giá âm nếu dữ liệu nhập sai).

### 8.3. Đoạn 3 — Dựng câu truy vấn động cho tìm kiếm, lọc và sắp xếp

**Vị trí:** `index.php`, phần đầu file.

```php
$tu_khoa     = trim($_GET['q'] ?? '');
$thuong_hieu = trim($_GET['brand'] ?? '');
$sap_xep     = $_GET['sort'] ?? '';

// --- Dựng câu WHERE động ------------------------------------------------
$dieu_kien = ['trang_thai = 1'];
$tham_so   = [];

if ($tu_khoa !== '') {
    $dieu_kien[] = '(ten_sp LIKE ? OR ma_sp LIKE ?)';
    $tham_so[]   = '%' . $tu_khoa . '%';
    $tham_so[]   = '%' . $tu_khoa . '%';
}

if ($thuong_hieu !== '') {
    $dieu_kien[] = 'thuong_hieu = ?';
    $tham_so[]   = $thuong_hieu;
}

// Chỉ nhận đúng 3 giá trị sắp xếp cho phép. Không bao giờ nhét $_GET['sort']
// thẳng vào ORDER BY: ORDER BY không thể dùng placeholder, nên ghép chuỗi ở đây
// là một lỗ SQL Injection.
$order_by = match ($sap_xep) {
    'gia_tang'  => 'gia ASC',
    'gia_giam'  => 'gia DESC',
    'ten'       => 'ten_sp ASC',
    default     => 'id DESC',
};

$sql = 'SELECT id, ma_sp, ten_sp, thuong_hieu, kich_thuoc, do_phan_giai,
               gia, giam_gia, so_luong_ton, hinh_anh, mo_ta
        FROM san_pham
        WHERE ' . implode(' AND ', $dieu_kien) . '
        ORDER BY ' . $order_by;

$stmt = db()->prepare($sql);
$stmt->execute($tham_so);
$danh_sach = $stmt->fetchAll();
```

**Giải thích**

**Lọc bằng SQL, không lọc bằng PHP.** Cách làm sai thường thấy là `SELECT * FROM san_pham` lấy hết về rồi dùng vòng lặp PHP để bỏ những dòng không khớp. Cách đó tải toàn bộ bảng vào bộ nhớ và không dùng được index; với vài nghìn sản phẩm là chậm rõ rệt. Ở đây mọi điều kiện được ghép vào **một** câu SQL, để MySQL dùng index `idx_thuong_hieu` và `idx_trang_thai`.

**Điều kiện và tham số dựng song song.** Mảng `$dieu_kien` chứa các mảnh SQL có placeholder, mảng `$tham_so` chứa giá trị theo đúng thứ tự. Khi ghép lại bằng `implode(' AND ', …)`, số lượng dấu `?` luôn khớp số phần tử của `$tham_so`. Cấu trúc này cho phép thêm điều kiện mới (ví dụ lọc theo khoảng giá) mà không phải viết lại câu SQL.

**`ORDER BY` phải whitelist.** Đây là điểm cần nhấn mạnh: chuẩn SQL **không cho** dùng placeholder cho tên cột trong `ORDER BY`. Nghĩa là giá trị sắp xếp buộc phải ghép trực tiếp vào chuỗi SQL — và đó chính là lỗ SQL Injection. Nếu viết `'ORDER BY ' . $_GET['sort']`, kẻ tấn công gửi `sort=id; DROP TABLE san_pham` là có thể phá cơ sở dữ liệu.

Giải pháp là `match`: chỉ **bốn** chuỗi SQL cố định do lập trình viên viết sẵn được phép xuất hiện, mọi giá trị khác rơi vào `default`. Dữ liệu người dùng không bao giờ trở thành SQL, nó chỉ được dùng để *chọn* một trong bốn chuỗi đã có.

**`$tu_khoa` an toàn dù nối chuỗi `%`.** Dấu `%` được nối vào *giá trị tham số*, không nối vào câu SQL. PDO vẫn truyền nó như một chuỗi dữ liệu bình thường.

### 8.4. Bảng tổng hợp các kỹ thuật bảo mật đã áp dụng

| Nguy cơ | Cách phòng | Vị trí trong code |
|---|---|---|
| SQL Injection qua giá trị | PDO prepared statement, placeholder `?` | Toàn bộ truy vấn |
| SQL Injection qua `ORDER BY` | Whitelist bằng `match` | `index.php` |
| XSS | `htmlspecialchars()` trong hàm `e()` | Mọi chỗ in ra HTML |
| Người dùng tự đặt giá | Session chỉ lưu id + số lượng, giá đọc từ CSDL | `functions.php` |
| Người dùng sửa id trong form | Kiểm tra sản phẩm tồn tại, đang bán, còn hàng | `cart.php` |
| Bỏ qua validate của trình duyệt | Kiểm tra lại toàn bộ ở phía server | `cart.php`, `san-pham-form.php` |
| Tạo đơn trùng khi F5 | POST-Redirect-GET | `chuyen_trang()` |
| Tồn kho âm khi mua đồng thời | Điều kiện `so_luong_ton >= ?` trong `UPDATE` | `cart.php` |
| Xóa dữ liệu bằng link GET | Chức năng xóa chỉ nhận POST | `admin/san-pham.php` |
| Lộ thông tin hệ thống khi lỗi | Chi tiết lỗi chỉ ghi log, người dùng thấy thông báo chung | `config/db.php` |

---

<div style="page-break-after: always;"></div>

## 9. KIỂM THỬ

### 9.1. Phương pháp

Kiểm thử thủ công theo từng chức năng, kết hợp kiểm tra trực tiếp trong cơ sở dữ liệu sau mỗi thao tác ghi. Mỗi trường hợp đều kiểm cả **luồng đúng** và **luồng sai** (dữ liệu không hợp lệ, vi phạm ràng buộc).

### 9.2. Kết quả kiểm thử

| TT | Trường hợp kiểm thử | Kết quả mong đợi | Kết quả thực tế | Đạt |
|---|---|---|---|---|
| 1 | Mở trang chủ | Hiện 8 sản phẩm, không lỗi PHP | Đúng, 8 sản phẩm, 6 nhãn giảm giá | ✓ |
| 2 | Tìm kiếm theo tên | Chỉ hiện sản phẩm khớp | Đúng, số đếm cập nhật | ✓ |
| 3 | Lọc theo thương hiệu | Chỉ hiện sản phẩm của hãng đã chọn | Đúng | ✓ |
| 4 | Sắp xếp theo giá tăng | Danh sách theo giá từ thấp đến cao | Đúng | ✓ |
| 5 | Thêm sản phẩm vào giỏ | Badge tăng, quay lại trang chủ, hiện thông báo | Đúng, badge = 1 | ✓ |
| 6 | Thêm 2 sản phẩm khác nhau | Giỏ có 2 dòng, tổng đúng | Đúng, tổng 49.056.000 đ | ✓ |
| 7 | Tính giá sau giảm | TV001 giá 13.990.000 giảm 10% → 12.591.000 | Đúng | ✓ |
| 8 | Sửa số lượng trong giỏ | Thành tiền và tổng cập nhật | Đúng | ✓ |
| 9 | Sửa số lượng về 0 | Dòng bị xóa khỏi giỏ | Đúng | ✓ |
| 10 | Xóa một dòng khỏi giỏ | Dòng mất, tổng giảm tương ứng | Đúng | ✓ |
| 11 | Đặt hàng với SĐT `123` | Bị chặn, không tạo hóa đơn | Đúng, hiện thông báo lỗi, số hóa đơn không tăng | ✓ |
| 12 | Đặt hàng bỏ trống họ tên | Bị chặn | Đúng | ✓ |
| 13 | Đặt hàng với email sai định dạng | Bị chặn | Đúng | ✓ |
| 14 | Đặt hàng đúng thông tin | Sinh mã đơn, ghi 2 bảng, trừ kho, xóa giỏ | Đúng, mã `HD20260827002` | ✓ |
| 15 | Kiểm `chi_tiet_don_hang` sau đặt | Mỗi sản phẩm một dòng, `don_gia` là giá sau giảm | Đúng, TV001 lưu 12.591.000 | ✓ |
| 16 | Kiểm tồn kho sau đặt | Giảm đúng số lượng | Đúng, TV001 từ 12 → 11, TV005 từ 30 → 29 | ✓ |
| 17 | F5 sau khi đặt hàng | Không tạo đơn trùng | Đúng, nhờ POST-Redirect-GET | ✓ |
| 18 | Mở trang quản lý sản phẩm | Hiện 8 sản phẩm với nút Sửa, Xóa | Đúng | ✓ |
| 19 | Thêm sản phẩm mới | Lưu vào CSDL | Đúng | ✓ |
| 20 | Nhập giá `5.500.000` | Lưu thành `5500000` | Đúng, dấu chấm được bỏ | ✓ |
| 21 | Thêm sản phẩm trùng mã | Bị chặn, chỉ còn 1 dòng trong CSDL | Đúng, hiện lỗi dưới ô mã | ✓ |
| 22 | Sửa sản phẩm | Cập nhật đúng các trường đã đổi | Đúng | ✓ |
| 23 | Xóa sản phẩm chưa có trong đơn | Xóa cứng khỏi CSDL | Đúng, còn 0 dòng | ✓ |
| 24 | Xóa sản phẩm đã có trong đơn | Chuyển sang ẩn, giữ lịch sử đơn hàng | Đúng, `trang_thai = 0`, chi tiết đơn còn nguyên | ✓ |
| 25 | Kiểm tra cú pháp toàn bộ file PHP | Không lỗi cú pháp | Đúng, 9/9 file `No syntax errors` | ✓ |

**Tổng kết: 25/25 trường hợp đạt.**

### 9.3. Kiểm tra cú pháp bằng công cụ

Toàn bộ file PHP được kiểm bằng `php -l` (lint):

```bash
for f in $(find . -name "*.php"); do php -l "$f"; done
```

Kết quả: 9/9 file trả về `No syntax errors detected`.

### 9.4. Lỗi phát hiện trong quá trình phát triển và cách xử lý

| Lỗi | Nguyên nhân | Cách sửa |
|---|---|---|
| Giỏ hàng tự trống sau một lúc | Session lưu chung thư mục với phpMyAdmin, `gc_maxlifetime` mặc định 24 phút nên bị dọn rác | Đặt `session_save_path()` riêng cho project, tăng `gc_maxlifetime` lên 3 giờ, đổi `session.name` thành `TIVISHOP_SID` |
| Thêm vào giỏ xong nhảy sang trang có form nhận hàng, gây hiểu nhầm là đã đặt hàng | Thiết kế luồng chưa hợp lý | Sau khi thêm thì ở lại trang chủ, chỉ tăng badge và hiện thông báo |
| Ảnh sản phẩm không hiện | CSDL trỏ tới file `.jpg` chưa tồn tại | Tạo 8 ảnh SVG minh họa, cập nhật cả CSDL và file `.sql` |

---

<div style="page-break-after: always;"></div>

## 10. HẠN CHẾ VÀ HƯỚNG PHÁT TRIỂN

### 10.1. Hạn chế hiện tại

**Chưa có đăng nhập cho trang quản trị.** Đây là hạn chế lớn nhất. Thư mục `admin/` hiện ai biết địa chỉ cũng vào được và thêm, sửa, xóa sản phẩm. Đề bài giữa kỳ không yêu cầu chức năng đăng nhập, nhưng một website thật không thể thiếu.

**Chưa có trang chi tiết sản phẩm.** Mô tả sản phẩm đã lưu trong CSDL (`san_pham.mo_ta`) nhưng chưa có trang riêng để hiển thị đầy đủ.

**Chưa phân trang.** Trang chủ tải toàn bộ sản phẩm đang bán. Với 8 sản phẩm thì không sao, nhưng vài trăm sản phẩm sẽ chậm và trang quá dài.

**Upload ảnh còn thủ công.** Hiện phải copy file ảnh vào `assets/img/` rồi gõ tên file vào form. Chưa có chức năng chọn file từ máy.

**Mã hóa đơn sinh bằng cách đếm số đơn trong ngày.** Với một người dùng thì đúng, nhưng nhiều người đặt cùng lúc có thể sinh trùng số.

**Chưa quản lý đơn hàng.** Đơn hàng được ghi vào CSDL nhưng chưa có giao diện để cửa hàng xem và đổi trạng thái (`CHO_XU_LY` → `DA_XAC_NHAN` → `DA_GIAO`). Cột `trang_thai` đã thiết kế sẵn cho việc này.

**Chưa có thống kê.** Chưa có báo cáo doanh thu, sản phẩm bán chạy.

**Chưa thanh toán trực tuyến, chưa gửi email xác nhận.**

### 10.2. Hướng phát triển

**Ưu tiên cao (cần cho bài tập lớn):**

1. **Đăng nhập quản trị** — thêm bảng `tai_khoan`, dùng `password_hash()` và `password_verify()` của PHP, kiểm tra session ở đầu mỗi trang trong `admin/`.
2. **Quản lý đơn hàng** — danh sách đơn, xem chi tiết, đổi trạng thái.
3. **Thống kê** — doanh thu theo ngày/tháng, sản phẩm bán chạy. Dữ liệu đã có sẵn nhờ `chi_tiet_don_hang.thanh_tien`.
4. **Trang chi tiết sản phẩm** — hiển thị `mo_ta`, ảnh lớn, sản phẩm liên quan.

**Ưu tiên trung bình:**

5. **Phân trang** bằng `LIMIT`/`OFFSET`.
6. **Upload ảnh** bằng `<input type="file">`, kiểm tra đuôi file và MIME type để không cho upload file thực thi.
7. **Sinh mã hóa đơn an toàn** bằng bảng sequence hoặc dùng chính `AUTO_INCREMENT`.

**Ưu tiên thấp:**

8. Tài khoản khách hàng, lịch sử mua hàng.
9. Thanh toán trực tuyến (VNPay, MoMo).
10. Gửi email xác nhận đơn hàng.
11. Đánh giá và bình luận sản phẩm.

---

<div style="page-break-after: always;"></div>

## 11. KẾT LUẬN

Đề tài đã hoàn thành **đủ ba yêu cầu** của bài kiểm tra giữa kỳ:

1. **Cơ sở dữ liệu ba bảng** — `san_pham`, `hoa_don`, `chi_tiet_don_hang`, có quan hệ khóa ngoại đầy đủ và dữ liệu mẫu.
2. **Giao diện trang chủ và giỏ hàng** — trang chủ có tìm kiếm, lọc, sắp xếp; giỏ hàng có sửa số lượng, xóa dòng và đặt hàng hoàn chỉnh ghi vào cơ sở dữ liệu.
3. **Chức năng thêm, sửa, xóa sản phẩm** — kèm kiểm tra dữ liệu phía server, chặn trùng mã và bảo vệ lịch sử đơn hàng khi xóa.

Tổng khối lượng: khoảng **1.832 dòng**, trong đó **1.349 dòng PHP**, 258 dòng CSS và 118 dòng SQL. Toàn bộ 9 file PHP không có lỗi cú pháp, và 25/25 trường hợp kiểm thử đều đạt.

Về mặt kỹ thuật, đề tài không chỉ dừng ở việc "chạy được" mà chú ý tới các vấn đề thực tế của một website bán hàng: chống SQL Injection và XSS một cách hệ thống, dùng transaction để bảo đảm toàn vẹn dữ liệu khi ghi đơn, chống tồn kho âm khi có nhiều người mua đồng thời, chống tạo đơn trùng khi người dùng bấm F5, và không cho người dùng can thiệp giá qua session.

Quá trình thực hiện cũng gặp và xử lý được những vấn đề không lường trước, đáng ghi nhận nhất là lỗi giỏ hàng tự trống do session bị bộ dọn rác của PHP xóa — một lỗi khó đoán vì nó chỉ xuất hiện sau một khoảng thời gian, và chỉ tìm ra khi kiểm tra trực tiếp các file session trên đĩa.

Kiến thức thu được: cách tổ chức một ứng dụng PHP nhiều trang, cơ chế session và vòng đời request–response, truy vấn tham số hóa với PDO, transaction trong MySQL, và cách thiết kế cơ sở dữ liệu sao cho dữ liệu lịch sử không bị thay đổi khi dữ liệu hiện tại thay đổi.

---

## 12. TÀI LIỆU THAM KHẢO

1. PHP Documentation — *PDO (PHP Data Objects)*. <https://www.php.net/manual/en/book.pdo.php>
2. PHP Documentation — *Session Handling*. <https://www.php.net/manual/en/book.session.php>
3. PHP Documentation — *Built-in web server*. <https://www.php.net/manual/en/features.commandline.webserver.php>
4. MySQL 8.0 Reference Manual — *InnoDB and the ACID Model*. <https://dev.mysql.com/doc/refman/8.0/en/mysql-acid.html>
5. MySQL 8.0 Reference Manual — *Numeric Data Types*. <https://dev.mysql.com/doc/refman/8.0/en/numeric-types.html>
6. OWASP — *SQL Injection Prevention Cheat Sheet*. <https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html>
7. OWASP — *Cross Site Scripting Prevention Cheat Sheet*. <https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html>
8. MDN Web Docs — *CSS Grid Layout*. <https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_grid_layout>
9. MAMP Documentation. <https://documentation.mamp.info/>

---

## 13. LINK CODE

**Mã nguồn:** _(điền link GitHub sau khi đẩy code lên)_

Cấu trúc repository giống mục 4.2. File `README.md` trong repository chứa hướng dẫn triển khai chi tiết.

**Cách chạy nhanh:**

```bash
git clone <link-repository>
cp -R web-ban-tivi /Applications/MAMP/htdocs/
bash /Applications/MAMP/htdocs/web-ban-tivi/chay.sh
# Import database/tivi_db.sql qua phpMyAdmin tại http://localhost:8001
# Mở http://localhost:8000/web-ban-tivi/
```

---

*Hết báo cáo.*
