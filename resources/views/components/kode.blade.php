{{-- Pengenal yang diketik/dibaca orang: kode ruang, NIM/NIP, nomor tiket/booking. Bukan untuk tanggal atau angka biasa. --}}
<span {{ $attributes->merge(['class' => 'kode']) }}>{{ $slot }}</span>
