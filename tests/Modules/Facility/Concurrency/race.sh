#!/bin/sh
# Uji konkurensi sungguhan Modul Facility (FAC-AC-02.4, FAC-NF-07, KD-01, KD-03).
# Jalankan dari host:  docker compose exec -T app sh tests/Modules/Facility/Concurrency/race.sh [N] [selisih_hari]
# PERHATIAN: menambah pengguna dan booking uji ke database development (jalankan migrate:fresh --seed sesudahnya
# bila ingin bersih).
set -eu
cd "$(dirname "$0")"
N="${1:-20}"
OFF="${2:-3}" # hari dari sekarang; ganti bila diulang agar slot belum terpakai
D3=$(php -r 'echo date("Y-m-d", strtotime("+".$argv[1]." day"));' "$OFF")
D4=$(php -r 'echo date("Y-m-d", strtotime("+".($argv[1]+1)." day"));' "$OFF")
OUT=$(mktemp -d)

SETUP=$(php race-setup.php "$N" "$D4")
ids() { echo "$SETUP" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo implode(" ", $j[$argv[1]]);' "$1"; }
STUDENTS=$(ids students); ADMINS=$(ids admins); PENDING=$(ids pending)

run_parallel() { # $1 = nama skenario, $2 = berkas berisi satu perintah race.php per baris
    name=$1
    start=$(php -r 'printf("%.3f", microtime(true) + 4);')
    i=0
    while read -r cmd; do
        i=$((i + 1))
        # shellcheck disable=SC2086
        php race.php $(echo "$cmd" | sed "s/@START/$start/") > "$OUT/$name.$i" 2>&1 &
    done < "$2"
    wait
}

# A. N pemesan berbeda, ruang tanpa persetujuan (F2.3), slot sama: hanya satu yang boleh Disetujui.
for s in $STUDENTS; do echo "submit $s @START F2.3 $D3 19:00 20:00"; done > "$OUT/cmd-A"
run_parallel A "$OUT/cmd-A"
# B. Dua admin menyetujui dua pengajuan bentrok di A2.5 bersamaan: hanya satu yang boleh Disetujui (KD-03).
set -- $ADMINS; A1=$1; A2=$2; set -- $PENDING; P1=$1; P2=$2
printf 'approve %s @START %s
approve %s @START %s
' "$A1" "$P1" "$A2" "$P2" > "$OUT/cmd-B"
run_parallel B "$OUT/cmd-B"

echo "== A: $N pengajuan bersamaan F2.3 $D3 19.00-20.00"
cat "$OUT"/A.[0-9]* | php -r '$ok=0;$st=[];$err=[];foreach(file("php://stdin") as $l){$j=json_decode($l,true); if(!$j){$err["(keluaran tidak valid)"]=($err["(keluaran tidak valid)"]??0)+1;continue;} if($j["ok"]){$ok++;$st[$j["status"]]=($st[$j["status"]]??0)+1;}else{$e=explode(":",$j["error"])[0];$err[$e]=($err[$e]??0)+1;}} echo "berhasil=$ok ".json_encode($st,JSON_UNESCAPED_UNICODE)." ditolak=".json_encode($err).PHP_EOL;'
echo "== B: 2 persetujuan bersamaan A2.5 $D4 10.00-12.00"
cat "$OUT"/B.[0-9]*
echo "== Database"
php -r '
require "../../../../vendor/autoload.php"; $app = require "../../../../bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$a = DB::select("select b.status, count(*) n from facility.bookings b join facility.rooms r on r.id=b.room_id where r.code=? and b.starts_at::date=? and b.title=? group by b.status", ["F2.3", $argv[1], "Uji konkurensi"]);
$b = DB::select("select b.status, count(*) n from facility.bookings b join facility.rooms r on r.id=b.room_id where r.code=? and b.starts_at::date=? and b.title like ? group by b.status", ["A2.5", $argv[2], "Uji konkurensi persetujuan%"]);
$ov = DB::selectOne("select count(*) n from facility.bookings x join facility.bookings y on x.room_id=y.room_id and x.id<y.id and tsrange(x.starts_at,x.ends_at) && tsrange(y.starts_at,y.ends_at) where x.status=? and y.status=?", ["Disetujui","Disetujui"]);
echo "F2.3 per status: ".json_encode($a, JSON_UNESCAPED_UNICODE).PHP_EOL;
echo "A2.5 per status: ".json_encode($b, JSON_UNESCAPED_UNICODE).PHP_EOL;
echo "Pasangan booking Disetujui yang bertumpuk di seluruh database: ".$ov->n.PHP_EOL;
' "$D3" "$D4"
rm -rf "$OUT"
