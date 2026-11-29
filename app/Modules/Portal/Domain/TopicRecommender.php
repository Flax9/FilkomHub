<?php

namespace App\Modules\Portal\Domain;

/**
 * Rekomendasi kategori tiket berbasis teks bebas tanpa akses basis data.
 * Mengembalikan maksimal 2 kategori aktif (selain 'lainnya') beserta skor dan alasan.
 */
final class TopicRecommender
{
    private const STOPWORDS = [
        'apa', 'apakah', 'bagaimana', 'bisa', 'cara', 'dan', 'dari', 'dengan',
        'di', 'harus', 'ini', 'itu', 'jika', 'ke', 'kapan', 'mana', 'mau',
        'saya', 'sudah', 'tidak', 'untuk', 'yang', 'ya', 'kalau', 'bila',
        'mohon', 'tolong', 'ada', 'atau', 'pada', 'saat', 'oleh',
    ];

    /** @var array<string, list<string>> */
    private const SLUG_KEYWORDS = [
        'ukt' => ['ukt', 'spp', 'biaya', 'kuliah', 'pembayaran', 'tagihan', 'keringanan', 'pembebasan', 'keuangan', 'bantuan'],
        'krs' => ['krs', 'rencana', 'studi', 'registrasi', 'kelas', 'kuota', 'mata', 'batal', 'tambah'],
        'surat' => ['surat', 'aktif', 'legalisir', 'keterangan', 'pengantar', 'daring', 'ttd'],
        'akademik-skripsi-tesis' => ['skripsi', 'tesis', 'proposal', 'sidang', 'sempro', 'semhas', 'pembimbing', 'bimbingan', 'tugas', 'akhir'],
        'transkrip' => ['transkrip', 'skl', 'lulus', 'ijazah', 'ipk', 'khs', 'nilai'],
        'akademik-pkl' => ['pkl', 'praktik', 'kerja', 'lapangan'],
        'akademik-kkn-mmd' => ['kkn', 'mmd', 'mengabdi'],
        'akademik-ujian' => ['ujian', 'uts', 'uas', 'susulan', 'jadwal', 'kartu'],
        'akademik-yudisium' => ['yudisium', 'kelulusan'],
        'akademik-semester-antara' => ['semester', 'antara', 'pendek', 'praktikum'],
        'akademik-pbm' => ['pbm', 'perkuliahan', 'absen', 'presensi', 'dosen', 'jadwal'],
        'akademik' => ['akademik', 'cuti', 'terminal', 'khs', 'nilai', 'siam'],
        'beasiswa' => ['beasiswa', 'kip', 'prestasi', 'bantuan', 'dana'],
        'kemahasiswaan-skm' => ['skm', 'poin', 'kegiatan', 'sertifikat', 'organisasi'],
        'kemahasiswaan-wisuda' => ['wisuda', 'toga', 'pendaftaran', 'alumni'],
        'kemahasiswaan' => ['kemahasiswaan', 'lomba', 'ormawa', 'bem'],
        'sosialisasi-ortu-maba' => ['ortu', 'orang', 'tua', 'maba', 'mahasiswa', 'baru', 'sosialisasi'],
        'sso' => ['sso', 'password', 'sandi', 'akun', 'login', 'reset', 'email', 'ub'],
        'psik-apps-brone' => ['brone', 'lms', 'elearning', 'filkom', 'apps', 'gapura', 'siam'],
        'psik-jaringan' => ['wifi', 'internet', 'jaringan', 'server', 'vpn', 'eduroam', 'koneksi'],
        'psik' => ['psik', 'sistem', 'informasi', 'aplikasi', 'error', 'bug'],
        'alatlab' => ['lab', 'laboratorium', 'alat', 'pinjam', 'praktikum', 'komputer'],
        'upkap' => ['upkap', 'mbkm', 'merdeka', 'konversi', 'magang'],
        'upkap-magang-industri' => ['magang', 'industri', 'mbkm', 'msib', 'mitra'],
        'upkap-kampus-mengajar' => ['kampus', 'mengajar', 'sekolah'],
        'upkap-program-bangkit' => ['bangkit', 'google', 'capstone'],
        'cek-plagiasi' => ['plagiasi', 'turnitin', 'similarity', 'cek', 'plagiat'],
        'ruang-baca' => ['ruang', 'baca', 'buku', 'perpustakaan', 'pustaka', 'skripsi'],
        'jurnal-filkom' => ['jurnal', 'publikasi', 'artikel', 'paper', 'ojs'],
        'perlengkapan' => ['bmn', 'aset', 'perlengkapan', 'sarana', 'prasarana', 'barang', 'pinjam'],
        'ruang' => ['ruang', 'ruangan', 'gedung', 'aula', 'pinjam', 'booking'],
        'kerusakan' => ['rusak', 'kerusakan', 'ac', 'lampu', 'proyektor', 'toilet', 'bocor', 'kursi'],
        'departemen' => ['departemen', 'prodi', 'kaprodi', 'sekprodi', 'informatika', 'sistem'],
    ];

    /**
     * @param  list<array{id: int, slug: string, name: string, group_name?: ?string, is_active?: bool}>  $categories
     * @return list<array{id: int, slug: string, name: string, group_name: ?string, score: int, reason: string}>
     */
    public function recommend(string $text, array $categories, int $limit = 2): array
    {
        $tokens = $this->tokenize($text);
        if ($tokens === []) {
            return [];
        }

        $recommendations = [];

        foreach ($categories as $category) {
            if (($category['is_active'] ?? true) === false) {
                continue;
            }

            $slug = (string) ($category['slug'] ?? '');
            if ($slug === '' || $slug === 'lainnya') {
                continue;
            }

            $name = (string) ($category['name'] ?? '');
            $groupName = isset($category['group_name']) ? (string) $category['group_name'] : null;

            $nameTokens = $this->tokenize($name.' '.str_replace('-', ' ', $slug));
            $groupTokens = $groupName !== null ? $this->tokenize($groupName) : [];
            $domainTokens = self::SLUG_KEYWORDS[$slug] ?? [];

            $score = 0;
            $matchedTerms = [];

            foreach ($tokens as $token) {
                if ($this->matchesPool($token, $domainTokens)) {
                    $score += 3;
                    $matchedTerms[] = $token;
                } elseif ($this->matchesPool($token, $nameTokens)) {
                    $score += 2;
                    $matchedTerms[] = $token;
                } elseif ($this->matchesPool($token, $groupTokens)) {
                    $score += 1;
                    $matchedTerms[] = $token;
                }
            }

            if ($score > 0) {
                $uniqueMatched = array_values(array_unique($matchedTerms));
                $recommendations[] = [
                    'id' => (int) $category['id'],
                    'slug' => $slug,
                    'name' => $name,
                    'group_name' => $groupName,
                    'score' => $score,
                    'reason' => 'Cocok dengan kata kunci: '.implode(', ', array_slice($uniqueMatched, 0, 3)),
                ];
            }
        }

        usort($recommendations, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($recommendations, 0, max(1, $limit));
    }

    /** @return list<string> */
    private function tokenize(string $text): array
    {
        $normalized = mb_strtolower($text);
        $normalized = str_replace(['rencana studi', 'e-learning'], ['krs', 'elearning'], $normalized);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            fn (string $word) => mb_strlen($word) >= 2 && ! in_array($word, self::STOPWORDS, true),
        )));
    }

    /** @param list<string> $pool */
    private function matchesPool(string $token, array $pool): bool
    {
        foreach ($pool as $candidate) {
            if ($candidate === $token) {
                return true;
            }

            if (mb_strlen($token) >= 4 && mb_strlen($candidate) >= 4 && (str_starts_with($candidate, $token) || str_starts_with($token, $candidate))) {
                return true;
            }
        }

        return false;
    }
}
