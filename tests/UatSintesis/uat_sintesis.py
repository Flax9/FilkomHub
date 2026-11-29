"""Simulasi UAT FilkomHub dengan DATA SINTESIS (bukan peserta nyata).

Dipakai atas izin dosen pengampu karena keterbatasan waktu Phase 2. Tugas dan kriteria mengikuti
dokumen Tahap 1 bagian F.6 (U1 s.d. U5). Waktu tugas dimodelkan dengan Keystroke-Level Model
(Card, Moran, Newell 1983): jumlah tunjuk-klik (P), ketikan (K), perpindahan tangan (H), dan jeda
berpikir (M) dihitung dari langkah nyata di antarmuka FilkomHub, lalu dikalikan faktor persona dan
variasi acak. Skor SUS dihitung dengan rumus Brooke (1996) dari 10 butir sintesis.

    py -I tests/UatSintesis/uat_sintesis.py      # menulis docs/uat-sintesis/hasil.md dan hasil.json

Hasil selalu sama karena memakai seed tetap (SEED). Ubah asumsi hanya di bagian KONSTANTA.
"""

import json
import math
import os
import random
import statistics

# ---------------- KONSTANTA ----------------
SEED = 20261130
LABEL = 'SIMULASI UAT DENGAN DATA SINTESIS, BUKAN PESERTA NYATA (atas izin dosen pengampu)'

# Waktu operator KLM dalam detik (nilai baku Card, Moran, Newell).
KLM = {'K': 0.28, 'P': 1.10, 'H': 0.40, 'M': 1.35}

# Persona dari Tahap 4: faktor kecepatan (1 = rata-rata), peluang salah langkah per tugas,
# dan kecenderungan kepuasan (pergeseran skor SUS butir).
PERSONA = {
    'mahasiswa_baru': {'faktor': 1.35, 'salah': 0.12, 'puas': -0.15},
    'mahasiswa': {'faktor': 1.00, 'salah': 0.06, 'puas': 0.10},
    'dosen': {'faktor': 1.25, 'salah': 0.08, 'puas': 0.00},
    'admin': {'faktor': 0.95, 'salah': 0.05, 'puas': 0.10},
}

# Langkah nyata per tugas (dihitung dari layar FilkomHub di main, 29 Nov 2026).
# P = tunjuk lalu klik, K = jumlah karakter diketik, H = perpindahan tangan mouse/keyboard,
# M = jeda berpikir (membaca, memutuskan). 'layar' = jumlah halaman yang dilalui.
TUGAS = {
    'U1': {
        'modul': 'POR', 'judul': 'Mengajukan tiket helpdesk terkait KRS', 'rujukan': 'POR-NF-11',
        'langkah': 'Bantuan, Ajukan tiket, pilih topik KRS, prodi, jenis layanan, ketik judul (±25 karakter) dan deskripsi (±80 karakter), Kirim',
        'P': 9, 'K': 105, 'H': 4, 'M': 7, 'layar': 3, 'batas_detik': 180,
        'peserta': ['mahasiswa_baru'] * 4 + ['mahasiswa'] * 6,
    },
    'U2': {
        'modul': 'FAC', 'judul': 'Membooking ruang untuk 20 orang esok hari pukul 13.00', 'rujukan': 'FAC-NF-09',
        'langkah': 'Ruang, isi tanggal besok, jam 13.00 dan 15.00, kapasitas 20, Pilih ruang ini, ketik nama kegiatan (±20 karakter), pilih jenis, ketik peserta, Booking sekarang',
        'P': 10, 'K': 30, 'H': 6, 'M': 6, 'layar': 3, 'batas_detik': 180,
        'peserta': ['mahasiswa_baru'] * 2 + ['mahasiswa'] * 5 + ['dosen'] * 3,
    },
    'U3': {
        'modul': 'POR', 'judul': 'Menemukan pengumuman Wajib dan membuka lampirannya', 'rujukan': 'POR-AC-01.2',
        'langkah': 'Beranda (pengumuman Wajib di urutan teratas), buka pengumuman, unduh lampiran',
        'P': 3, 'K': 0, 'H': 0, 'M': 3, 'layar': 2, 'batas_detik': 60,
        'peserta': ['mahasiswa_baru'] * 2 + ['mahasiswa'] * 3,
    },
    'U4': {
        'modul': 'ADV', 'judul': 'Menyebutkan syarat kelulusan yang belum terpenuhi dari dasbor', 'rujukan': 'Bagian A §9',
        'langkah': 'Dasbor studi, baca kartu sisa syarat kelulusan, sebutkan',
        'P': 1, 'K': 0, 'H': 0, 'M': 4, 'layar': 1, 'batas_detik': 60,
        'peserta': ['mahasiswa_baru'] * 2 + ['mahasiswa'] * 3,
    },
    'U5': {
        'modul': 'FAC', 'judul': 'Menyetujui satu booking dan menolak satu booking dengan alasan', 'rujukan': 'FAC-AC-04.3',
        'langkah': 'Persetujuan booking, pilih pengajuan, Setujui; pilih pengajuan lain, Tolak, ketik alasan (±30 karakter), Tolak booking',
        'P': 6, 'K': 30, 'H': 2, 'M': 5, 'layar': 1, 'batas_detik': 180,
        'peserta': ['admin'] * 3,
    },
}

# Butir SUS bernomor ganjil bernada positif, genap negatif (Brooke 1996).
SUS_BUTIR = 10


def waktu_klm(t):
    return t['P'] * KLM['P'] + t['K'] * KLM['K'] + t['H'] * KLM['H'] + t['M'] * KLM['M']


def sus_peserta(rng, persona, lancar):
    """10 jawaban 1..5 dari kepuasan laten; lancar = 1 bila tugas berhasil tanpa salah langkah."""
    laten = 3.9 + PERSONA[persona]['puas'] + (0.25 if lancar else -0.55) + rng.gauss(0, 0.35)
    jawaban = []
    for i in range(1, SUS_BUTIR + 1):
        nilai = laten + rng.gauss(0, 0.45)
        if i % 2 == 0:  # butir negatif: semakin puas semakin rendah
            nilai = 6 - nilai
        jawaban.append(int(min(5, max(1, round(nilai)))))
    skor = sum((j - 1) if i % 2 else (5 - j) for i, j in enumerate(jawaban, start=1)) * 2.5
    return jawaban, skor


def jalankan():
    rng = random.Random(SEED)
    hasil = {'label': LABEL, 'seed': SEED, 'klm': KLM, 'persona': PERSONA, 'tugas': {}}
    for kode, t in TUGAS.items():
        dasar = waktu_klm(t)
        baris = []
        for n, persona in enumerate(t['peserta'], start=1):
            p = PERSONA[persona]
            # variasi log-normal antar orang (sd 25%) di atas faktor persona
            detik = dasar * p['faktor'] * math.exp(rng.gauss(0, 0.25))
            salah = rng.random() < p['salah']
            if salah:  # salah langkah: kembali ke layar sebelumnya dan mengulang sebagian tugas
                detik += dasar * rng.uniform(0.4, 1.2) + 10
            berhasil = detik <= t['batas_detik'] and not (salah and rng.random() < 0.35)
            jawaban, skor = sus_peserta(rng, persona, berhasil and not salah)
            baris.append({
                'peserta': f'S-{kode}-{n:02d}', 'persona': persona, 'detik': round(detik, 1),
                'salah_langkah': salah, 'berhasil': berhasil, 'sus_jawaban': jawaban, 'sus': skor,
            })
        sukses = sum(b['berhasil'] for b in baris)
        hasil['tugas'][kode] = {
            **{k: t[k] for k in ('modul', 'judul', 'rujukan', 'langkah', 'layar', 'batas_detik')},
            'waktu_klm_dasar_detik': round(dasar, 1),
            'peserta': baris,
            'ringkasan': {
                'jumlah': len(baris), 'berhasil': sukses,
                'median_detik': round(statistics.median(b['detik'] for b in baris), 1),
                'maks_detik': max(b['detik'] for b in baris),
                'rata_sus': round(statistics.mean(b['sus'] for b in baris), 1),
            },
        }
    return hasil


def tulis_md(h, path):
    L = [f'# Hasil UAT sintesis FilkomHub', '', f'> **{LABEL}.**', '>',
         '> Bukan pengamatan terhadap pengguna sungguhan. Angka berasal dari model KLM dan persona Tahap 4',
         f'> dengan seed {h["seed"]}; dibuat ulang dengan `py -I tests/UatSintesis/uat_sintesis.py`.', '',
         '## Ringkasan', '',
         '| Tugas | Modul | Rujukan | Peserta sintesis | Berhasil | Median waktu | Waktu terlama | Batas | Rata-rata SUS | Kriteria |',
         '|---|---|---|---|---|---|---|---|---|---|']
    for kode, t in h['tugas'].items():
        r = t['ringkasan']
        if kode in ('U1', 'U2'):
            krit = f"≥ 9/10 berhasil dan SUS ≥ 70: **{'terpenuhi' if r['berhasil'] >= 9 and r['rata_sus'] >= 70 else 'tidak terpenuhi'}**"
        elif kode == 'U5':
            nol_salah = not any(b['salah_langkah'] for b in t['peserta'])
            krit = f"tanpa kesalahan aksi: **{'terpenuhi' if nol_salah and r['berhasil'] == r['jumlah'] else 'tidak terpenuhi'}**"
        else:
            krit = f"semua berhasil: **{'terpenuhi' if r['berhasil'] == r['jumlah'] else 'tidak terpenuhi'}**"
        L.append(f"| {kode} {t['judul']} | {t['modul']} | {t['rujukan']} | {r['jumlah']} | {r['berhasil']}/{r['jumlah']} | {r['median_detik']} s | {r['maks_detik']} s | {t['batas_detik']} s | {r['rata_sus']} | {krit} |")
    L += ['', '## Metode', '',
          '| Komponen | Isi |', '|---|---|',
          f"| Waktu operator KLM | P {KLM['P']} s, K {KLM['K']} s, H {KLM['H']} s, M {KLM['M']} s (Card, Moran, Newell 1983) |",
          '| Persona | ' + '; '.join(f"{k}: faktor {v['faktor']}, peluang salah {v['salah']}" for k, v in PERSONA.items()) + ' |',
          '| Variasi antar orang | Log-normal, simpangan 25% |',
          '| Salah langkah | Menambah 40–120% waktu dasar + 10 s; 35% di antaranya berakhir gagal |',
          '| SUS | 10 butir 1–5 dari kepuasan laten per persona dan kelancaran tugas; skor (Brooke 1996) |',
          '| Keterbatasan | KLM memodelkan pengguna yang sudah tahu langkahnya; waktu pengguna pertama kali bisa jauh lebih lama. Simulasi tidak menangkap kebingungan nyata, masalah keterbacaan, atau konteks penggunaan, dan skor SUS sintesis tidak mencerminkan pendapat pengguna. Harus diganti UAT dengan peserta nyata bila waktu memungkinkan |', '']
    for kode, t in h['tugas'].items():
        L += [f"## {kode}: {t['judul']}", '', f"Langkah yang dimodelkan: {t['langkah']}. Waktu KLM dasar {t['waktu_klm_dasar_detik']} s, {t['layar']} layar.", '',
              '| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |', '|---|---|---|---|---|---|']
        for b in t['peserta']:
            L.append(f"| {b['peserta']} | {b['persona']} | {b['detik']} s | {'ya' if b['salah_langkah'] else 'tidak'} | {'ya' if b['berhasil'] else 'tidak'} | {b['sus']} |")
        L.append('')
    open(path, 'w', encoding='utf-8', newline='\n').write('\n'.join(L))


if __name__ == '__main__':
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
    out = os.path.join(root, 'docs', 'uat-sintesis')
    os.makedirs(out, exist_ok=True)
    h = jalankan()
    with open(os.path.join(out, 'hasil.json'), 'w', encoding='utf-8', newline='') as f:
        json.dump(h, f, ensure_ascii=False, indent=1)
    tulis_md(h, os.path.join(out, 'hasil.md'))
    for kode, t in h['tugas'].items():
        r = t['ringkasan']
        print(kode, t['modul'], f"{r['berhasil']}/{r['jumlah']}", 'median', r['median_detik'], 's maks', r['maks_detik'], 's SUS', r['rata_sus'])
