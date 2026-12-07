#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/../.."
php_bin="${KIEN_PHP:-/c/WAMP_SERVER3.4.0_X64/bin/php/php8.3.28/php.exe}"
export KIEN_TEST_USER="${KIEN_TEST_USER:-root}"
if [[ ! -v KIEN_TEST_PASS ]]; then
  read -rsp "Mật khẩu MySQL local cho $KIEN_TEST_USER (Enter nếu trống): " KIEN_TEST_PASS
  echo
fi
export KIEN_TEST_PASS
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
mkdir -p "$tmp/class/common" "$tmp/components"
cp -R components/layout "$tmp/components/"
cp class/common/menuconfig.php "$tmp/class/common/"
for page in lap-phieu-kiem-ke bao-cao-ton-kho theo-doi-ket-qua-kiem-ke bao-cao-tong-quan; do
  mkdir -p "$tmp/pages/$page"
  cp "pages/$page/index.php" "$tmp/pages/$page/"
done
cp pages/lap-phieu-kiem-ke/bootstrap.php "$tmp/pages/lap-phieu-kiem-ke/"
for file in class/tranTrungKien/{lapPhieuKiemKe/{clsLapPhieuKiemKe,tinhToan},pheDuyetPhieuKiemKe/clsPheDuyetPhieuKiemKe,theoDoiKetQuaKiemKe/clsTheoDoiKetQuaKiemKe,baoCaoTonKho/clsBaoCaoTonKho,baoCaoTongQuan/clsBaoCaoTongQuan}.php; do
  mkdir -p "$tmp/$(dirname "$file")"
  cp "$file" "$tmp/$file"
done
cp tests/kien/fixture/connection.php "$tmp/class/tranTrungKien/lapPhieuKiemKe/db.php"
"$php_bin" tests/kien/suite.php "$tmp"
