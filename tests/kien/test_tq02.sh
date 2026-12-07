#!/usr/bin/env bash
set -u

url='http://127.0.0.1:8081/TheStars_QLKHMM/pages/bao-cao-tong-quan/index.php'
body=$(mktemp) || exit 1
trap 'rm -f "$body"' EXIT

kiem_tra() {
  local ten="$1" ma_mong_doi="$2" thong_bao="$3"
  local ma
  shift 3

  ma=$(curl --silent --show-error --max-time 15 \
    --output "$body" --write-out '%{http_code}' \
    --get "$url" "$@") || {
      echo "LỖI MÔI TRƯỜNG [$ten]: không kết nối được cổng 8081."
      return 1
    }

  if [[ "$ma" == "403" ]]; then
    echo "CHƯA CHẠY ĐƯỢC [$ten]: trang trả về 403. Kiểm tra chế độ BGĐ trên cổng 8081."
    return 1
  fi

  if [[ "$ma" != "$ma_mong_doi" ]]; then
    echo "FAIL [$ten]: mong đợi HTTP $ma_mong_doi, thực tế HTTP $ma."
    return 1
  fi

  if ! grep -Fq -- "$thong_bao" "$body"; then
    echo "FAIL [$ten]: HTTP $ma nhưng không tìm thấy thông báo '$thong_bao'."
    return 1
  fi

  echo "PASS [$ten]: HTTP $ma — $thong_bao"
}

loi=0

kiem_tra 'TQ02a - Ngày bắt đầu sau ngày kết thúc' \
  400 'Từ ngày phải trước hoặc bằng Đến ngày.' \
  --data-urlencode 'tu=2026-11-28' \
  --data-urlencode 'den=2026-11-01' || loi=1

kiem_tra 'TQ02b - Hàng hóa không tồn tại' \
  200 'Không có dữ liệu để hiển thị báo cáo.' \
  --data-urlencode 'tu=2026-11-01' \
  --data-urlencode 'den=2026-11-28' \
  --data-urlencode "hang=KIEN_TEST_KHONG_TON_TAI_$(date +%s)_$$" || loi=1

exit "$loi"
