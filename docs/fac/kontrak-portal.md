# Kontrak tautan Facility untuk Portal (FAC-F-20, POR-F-38)

Untuk pemilik modul Portal (POR). Dokumen ini menjelaskan cara helpdesk Portal mengarahkan pengguna ke formulir Facility tanpa membuat tiket ganda.

## Kebutuhan

| Sumber | Isi |
|---|---|
| FAC-F-20 | Facility menyediakan tautan langsung ke formulir booking dan formulir laporan kerusakan yang dapat dipanggil Portal, dengan ruang atau kategori terisi otomatis bila tersedia |
| POR-F-38 | Di helpdesk, memilih kategori peminjaman ruang/gedung atau kerusakan fasilitas mengarahkan ke formulir Facility tanpa tiket ganda |
| FAC-AC-02.7 | Formulir Facility terbuka (setelah login bila perlu) dengan kategori atau ruang terisi, dan tidak ada tiket helpdesk yang dibuat |

## Kontrak

Antarmuka: `App\Core\Contracts\FacilityLinks` (diimplementasikan Facility, sudah terdaftar di container).

| Metode | Hasil | Contoh |
|---|---|---|
| `bookingForm(?string $roomCode = null, ?string $source = null): string` | URL formulir booking dengan ruang terisi. Tanpa kode ruang, atau bila kode tidak dikenal: URL pencarian ruang (langkah 1 booking) | `/facility/booking/baru?ruang=F2.3&asal=helpdesk` |
| `damageReportForm(?string $roomCode = null, ?string $source = null): string` | URL formulir laporan kerusakan dengan ruang terisi bila dikenal | `/facility/kerusakan?ruang=F2.3&asal=helpdesk` |
| `FacilityLinks::SOURCE_HELPDESK` | Nilai `$source` untuk helpdesk; formulir Facility menampilkan banner "Diarahkan dari helpdesk" | `'helpdesk'` |

Contoh pemakaian di Portal (tidak memakai route atau kelas Facility secara langsung):

```php
use App\Core\Contracts\FacilityLinks;

public function redirectFromHelpdesk(string $category, ?string $roomCode, FacilityLinks $links)
{
    return redirect()->away(match ($category) {
        'ruang' => $links->bookingForm($roomCode, FacilityLinks::SOURCE_HELPDESK),
        'kerusakan' => $links->damageReportForm($roomCode, FacilityLinks::SOURCE_HELPDESK),
    });
}
```

## Perilaku yang dijamin Facility

- Pengguna yang belum masuk diarahkan ke halaman masuk, lalu kembali ke formulir dengan parameter yang sama setelah login.
- Kode ruang tidak membedakan huruf besar dan kecil (`f2.3` sama dengan `F2.3`). Kode yang tidak dikenal diabaikan, jadi pengguna tetap sampai ke formulir.
- Peran yang tidak berhak (misalnya admin portal untuk booking, atau pimpinan untuk laporan kerusakan) mendapat 403 dan percobaannya tercatat di audit Facility.
- Facility tidak membuat tiket helpdesk. Portal cukup tidak membuat tiket untuk dua kategori ini.

## Pekerjaan di sisi Portal (catatan T-09)

1. Pada kategori helpdesk "Peminjaman ruang atau gedung" dan "Kerusakan fasilitas", panggil `FacilityLinks` dan arahkan pengguna, tanpa menyimpan tiket.
2. Bila helpdesk mengetahui ruangnya (mis. dari isian pengguna), teruskan kode ruang.
3. Tambahkan tes di modul Portal yang memastikan tidak ada baris baru di `portal.tickets` untuk dua kategori itu.
