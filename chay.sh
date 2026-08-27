#!/bin/bash
#
# Chạy website bán tivi KHÔNG cần MAMP GUI.
#
# MAMP.app trên máy này báo "PHP versions failed to initialize" nên không dùng
# được Apache của nó. Script này dùng trực tiếp 3 thành phần MAMP đã cài sẵn:
#   - MySQL     : /Applications/MAMP/bin/startMysql.sh
#   - PHP 8.3   : /Applications/MAMP/bin/php/php8.3.30/bin/php
#   - phpMyAdmin: /Applications/MAMP/bin/phpMyAdmin
#
# PHP có web server tích hợp (php -S) nên không cần Apache.
#
# CÁCH DÙNG: mở Terminal, kéo file này vào rồi Enter. Hoặc:
#     bash /Applications/MAMP/htdocs/web-ban-tivi/chay.sh
#
# ĐỂ DỪNG: bấm Ctrl+C trong cửa sổ Terminal này.
#          MySQL vẫn chạy tiếp; muốn tắt hẳn thì chạy:
#          /Applications/MAMP/bin/stopMysql.sh

set -u

MAMP=/Applications/MAMP
PHP="$MAMP/bin/php/php8.3.30/bin/php"
SOCKET="$MAMP/tmp/mysql/mysql.sock"
DOCROOT="$MAMP/htdocs"
PORT_WEB=8000
PORT_PMA=8001

echo "=============================================="
echo " Website ban tivi - khoi dong"
echo "=============================================="

# --- 1. Kiểm tra PHP ---------------------------------------------------
if [ ! -x "$PHP" ]; then
    echo "LOI: khong thay PHP tai $PHP"
    echo "     Kiem tra lai: ls /Applications/MAMP/bin/php/"
    exit 1
fi
echo "[1/4] PHP : $("$PHP" -v | head -1)"

# --- 2. MySQL ----------------------------------------------------------
if [ -S "$SOCKET" ]; then
    echo "[2/4] MySQL: dang chay san"
else
    echo "[2/4] MySQL: dang khoi dong..."
    # nohup + & để MySQL sống tiếp sau khi script này kết thúc
    nohup "$MAMP/bin/startMysql.sh" > /tmp/mamp-mysql-start.log 2>&1 &
    for i in $(seq 1 30); do
        [ -S "$SOCKET" ] && break
        sleep 1
    done
    if [ -S "$SOCKET" ]; then
        echo "        -> da len (port 8889)"
    else
        echo "        -> KHONG len sau 30 giay. Xem log: /tmp/mamp-mysql-start.log"
        exit 1
    fi
fi

# --- 3. Kiểm tra CSDL --------------------------------------------------
MYSQL="$MAMP/Library/bin/mysql57/bin/mysql"
[ -x "$MYSQL" ] || MYSQL=$(ls "$MAMP"/Library/bin/mysql*/bin/mysql 2>/dev/null | head -1)

if [ -n "${MYSQL:-}" ] && [ -x "$MYSQL" ]; then
    SO_SP=$("$MYSQL" -u root -proot --socket="$SOCKET" -N -B \
            -e "SELECT COUNT(*) FROM tivi_db.san_pham;" 2>/dev/null || echo "")
    if [ -n "$SO_SP" ]; then
        echo "[3/4] CSDL : tivi_db co $SO_SP san pham"
    else
        echo "[3/4] CSDL : CHUA co database tivi_db"
        echo "        Import bang lenh:"
        echo "        $MYSQL -u root -proot --socket=$SOCKET < $DOCROOT/web-ban-tivi/database/tivi_db.sql"
        echo "        Hoac mo phpMyAdmin o duoi roi dung tab Import."
    fi
else
    echo "[3/4] CSDL : khong tim thay mysql client de kiem tra (bo qua)"
fi

# --- 4. phpMyAdmin (chạy nền) -----------------------------------------
#
# KHONG tro docroot vao $MAMP/bin/phpMyAdmin. Thu muc do KHONG phai phpMyAdmin
# that, no chi la bo dieu phoi: index.php doc PHP_VERSION_ID roi
# `header('Location: /phpMyAdmin5/')` (hoac /phpMyAdmin6/ neu PHP >= 8.4).
# Voi `php -S -t .../phpMyAdmin`, duong dan /phpMyAdmin5/ khong ton tai ben trong
# docroot nen request lai roi vao index.php -> redirect lai -> ERR_TOO_MANY_REDIRECTS.
# Vi vay phai tro thang vao ban phpMyAdmin khop phien ban PHP dang dung.
PMA_DIR=""
PHP_VER_ID=$("$PHP" -r 'echo PHP_VERSION_ID;' 2>/dev/null || echo 0)
if [ "$PHP_VER_ID" -ge 80400 ] && [ -d "$MAMP/bin/phpMyAdmin6" ]; then
    PMA_DIR="$MAMP/bin/phpMyAdmin6"
elif [ -d "$MAMP/bin/phpMyAdmin5" ]; then
    PMA_DIR="$MAMP/bin/phpMyAdmin5"
elif [ -d "$MAMP/bin/phpMyAdmin" ]; then
    PMA_DIR="$MAMP/bin/phpMyAdmin"   # ban cu, khong co bo dieu phoi
fi

if [ -n "$PMA_DIR" ]; then
    if ! lsof -i ":$PORT_PMA" > /dev/null 2>&1; then
        nohup "$PHP" -S "localhost:$PORT_PMA" -t "$PMA_DIR" \
              > /tmp/pma-server.log 2>&1 &
        sleep 1
    fi
    echo "[4/4] phpMyAdmin: http://localhost:$PORT_PMA  (user root / mat khau root)"
    echo "        dung ban: ${PMA_DIR##*/}"
else
    echo "[4/4] phpMyAdmin: khong tim thay trong $MAMP/bin"
fi

echo
echo "=============================================="
echo " Website     : http://localhost:$PORT_WEB"
echo " Kiem tra    : http://localhost:$PORT_WEB/web-ban-tivi/kiem-tra.php"
echo " Trang chu   : http://localhost:$PORT_WEB/web-ban-tivi/"
echo " Gio hang    : http://localhost:$PORT_WEB/web-ban-tivi/cart.php"
echo " Quan ly SP  : http://localhost:$PORT_WEB/web-ban-tivi/admin/san-pham.php"
echo " phpMyAdmin  : http://localhost:$PORT_PMA"
echo
echo " Bam Ctrl+C de dung web server."
echo "=============================================="
echo

# Docroot đặt ở htdocs (không phải web-ban-tivi) để URL giống MAMP thật:
# http://localhost:8000/web-ban-tivi/... — nhờ vậy ảnh chụp báo cáo và đường
# dẫn trong README khớp nhau, chỉ khác số port.
exec "$PHP" -S "localhost:$PORT_WEB" -t "$DOCROOT"
