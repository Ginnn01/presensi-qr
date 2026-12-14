<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\MataKuliah;
use App\Models\Penolakan;
use App\Models\SesiAbsen;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MahasiswaController extends Controller
{
    // Lokasi HP mahasiswa harus terbaca dengan ketepatan maksimal 20 meter
    private const AKURASI_MAKS_METER = 20;

    private const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    // Beranda mahasiswa
    public function beranda(Request $request)
    {
        $mhs = $request->user();

        $sesiAktif = SesiAbsen::with('mataKuliah')
            ->where('status', 'dibuka')
            ->latest('dibuka_at')
            ->get();

        $sudahHadir = Kehadiran::where('mahasiswa_id', $mhs->id)
            ->whereIn('sesi_id', $sesiAktif->pluck('id'))
            ->pluck('sesi_id')
            ->all();

        $rekap = $this->rekapKehadiran($mhs);
        $ringkasan = $this->ringkasan($rekap);

        return view('mahasiswa.beranda', compact('mhs', 'sesiAktif', 'sudahHadir', 'rekap', 'ringkasan'));
    }

    // Halaman scan QR
    public function scan(Request $request)
    {
        return view('mahasiswa.scan', [
            'mhs' => $request->user(),
            'akurasiMaks' => self::AKURASI_MAKS_METER,
        ]);
    }

    // Riwayat kehadiran, dikelompokkan per tanggal (bisa disaring per mata kuliah)
    public function riwayat(Request $request)
    {
        $rekap = $this->rekapKehadiran($request->user());

        $mkDipilih = $request->integer('mk') ?: null;
        $terpilih = $mkDipilih
            ? $rekap->filter(fn ($r) => (int) $r['mk']->id === $mkDipilih)
            : $rekap;

        $ringkasan = $this->ringkasan($terpilih);

        $kelompok = $terpilih
            ->flatMap(fn ($r) => $r['pertemuan']->map(fn ($p) => $p + ['nama_mk' => $r['mk']->nama]))
            ->sortByDesc('dibuka_at')
            ->groupBy(fn ($p) => $this->tanggalPanjang($p['dibuka_at']));

        return view('mahasiswa.riwayat', compact('rekap', 'mkDipilih', 'ringkasan', 'kelompok'));
    }

    // Memproses hasil scan: pemeriksaan token, HP, dan lokasi
    public function prosesScan(Request $request)
    {
        $data = $request->validate([
            'isi_qr' => ['required', 'string', 'max:200'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
            'id_hp' => ['nullable', 'string', 'max:100'],
            'nama_hp' => ['nullable', 'string', 'max:100'],
        ]);

        $mhs = $request->user();

        // Memastikan QR milik Presensi QR
        $bagian = explode('|', $data['isi_qr']);
        if (count($bagian) !== 3 || $bagian[0] !== 'PRESENSIQR' || ! ctype_digit($bagian[1])) {
            return $this->hasil('info', 'QR tidak dikenali',
                'QR ini bukan QR presensi. Arahkan kamera ke QR yang tampil di layar dosen.');
        }
        [, $sesiId, $token] = $bagian;

        $sesi = SesiAbsen::with('mataKuliah')->find($sesiId);
        if (! $sesi || $sesi->status !== 'dibuka') {
            return $this->hasil('info', 'Sesi absen sudah ditutup',
                'Sesi absen untuk QR ini sudah ditutup oleh dosen.');
        }
        $infoSesi = $sesi->mataKuliah->nama . ', pertemuan ' . $sesi->pertemuan;

        // Sudah tercatat hadir? Tidak perlu diproses lagi
        if (Kehadiran::where('sesi_id', $sesi->id)->where('mahasiswa_id', $mhs->id)->exists()) {
            return $this->hasil('info', 'Kamu sudah tercatat hadir',
                'Kehadiranmu di ' . $infoSesi . ' sudah tersimpan. Tidak perlu scan lagi.');
        }

        // ===== Pengaman 1: QR berganti setiap 15 detik =====
        if (! $sesi->tokenBerlaku($token)) {
            return $this->tolak($sesi, $mhs, 'token_kedaluwarsa', 'QR sudah kedaluwarsa',
                'QR ini hanya berlaku 15 detik. Scan langsung QR yang sedang tampil di layar dosen, bukan dari foto atau screenshot.');
        }

        // ===== Pengaman 2: satu akun, satu HP =====
        $idHp = $data['id_hp'] ?? null;
        if (! $idHp) {
            return $this->hasil('info', 'HP tidak bisa dikenali',
                'Browser ini tidak mengizinkan penyimpanan data. Jangan gunakan mode penyamaran (incognito), lalu coba lagi.');
        }

        // HP ini sudah dipakai absen oleh akun lain di sesi yang sama
        $dipakai = Kehadiran::with('mahasiswa:id,nama')
            ->where('sesi_id', $sesi->id)
            ->where('id_hp', $idHp)
            ->first();
        if ($dipakai) {
            return $this->tolak($sesi, $mhs, 'hp_dipakai_akun_lain', 'HP sudah dipakai akun lain',
                'HP ini sudah dipakai absen oleh ' . $dipakai->mahasiswa->nama . ' di sesi ini. Satu HP hanya bisa dipakai untuk satu akun per sesi.');
        }

        $daftarkanHp = false;
        if ($mhs->id_hp === null) {
            // Belum punya HP terdaftar: HP ini tidak boleh milik akun lain
            $pemilik = User::where('id_hp', $idHp)->where('id', '!=', $mhs->id)->first();
            if ($pemilik) {
                return $this->tolak($sesi, $mhs, 'hp_milik_orang_lain', 'HP terdaftar atas nama orang lain',
                    'HP ini sudah terdaftar atas nama ' . $pemilik->nama . '. Satu HP hanya bisa dipakai oleh satu akun.');
            }
            $daftarkanHp = true;
        } elseif (! hash_equals($mhs->id_hp, $idHp)) {
            return $this->tolak($sesi, $mhs, 'hp_tidak_terdaftar', 'Perangkat tidak dikenali',
                'Akunmu terdaftar di ' . ($mhs->nama_hp ?: 'HP lain') . '. Absen hanya bisa dari HP tersebut. Hubungi admin jika kamu ganti HP.');
        }

        // ===== Pengaman 3: harus berada di dalam kelas =====
        if (! isset($data['latitude'], $data['longitude'], $data['akurasi'])) {
            return $this->hasil('info', 'Lokasi belum terbaca',
                'Nyalakan GPS dan izinkan akses lokasi, lalu scan lagi.');
        }

        $akurasi = (int) round($data['akurasi']);
        if ($akurasi > self::AKURASI_MAKS_METER) {
            return $this->hasil('info', 'Lokasi HP kurang tepat',
                'Ketepatan lokasimu sekitar ±' . $akurasi . ' meter (maksimal ±' . self::AKURASI_MAKS_METER . ' meter). Tunggu beberapa detik sampai lokasi lebih tepat, lalu scan lagi.');
        }

        $jarak = $this->jarakMeter(
            (float) $sesi->latitude, (float) $sesi->longitude,
            (float) $data['latitude'], (float) $data['longitude']
        );

        if ($jarak > $sesi->radius_meter) {
            return $this->tolak($sesi, $mhs, 'di_luar_radius', 'Kamu berada di luar area kelas',
                'Posisimu sekitar ' . round($jarak) . ' meter dari dosen. Absen hanya diterima dalam radius ' . $sesi->radius_meter . ' meter.');
        }

        // ===== Semua lolos: simpan kehadiran =====
        $namaHp = $data['nama_hp'] ?: 'HP terdaftar';

        try {
            DB::transaction(function () use ($mhs, $sesi, $data, $idHp, $namaHp, $daftarkanHp) {
                if ($daftarkanHp) {
                    $mhs->update(['id_hp' => $idHp, 'nama_hp' => $namaHp]);
                }

                Kehadiran::create([
                    'sesi_id' => $sesi->id,
                    'mahasiswa_id' => $mhs->id,
                    'status' => 'hadir',
                    'waktu_scan' => now(),
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'id_hp' => $idHp,
                ]);
            });
        } catch (QueryException $e) {
            return $this->hasil('info', 'Absen tidak bisa disimpan',
                'Akun atau HP ini sudah tercatat di sesi ini. Muat ulang halaman, lalu periksa riwayatmu.');
        }

        $rincian = [
            'Waktu' => now()->format('H.i.s'),
            'Jarak dari dosen' => round($jarak) . ' meter',
            'HP' => $daftarkanHp ? $namaHp : ($mhs->nama_hp ?: $namaHp),
        ];
        if ($daftarkanHp) {
            $rincian['Catatan'] = 'HP ini sekarang terdaftar sebagai HP akunmu.';
        }

        return $this->hasil('berhasil', 'Kehadiran tercatat', $infoSesi . '.', $rincian);
    }

    // Mencatat penolakan lalu mengirim pesan ke HP mahasiswa
    private function tolak(SesiAbsen $sesi, User $mhs, string $alasan, string $judul, string $pesan)
    {
        Penolakan::create([
            'sesi_id' => $sesi->id,
            'mahasiswa_id' => $mhs->id,
            'alasan' => $alasan,
            'waktu' => now(),
        ]);

        return $this->hasil('ditolak', $judul, $pesan);
    }

    private function hasil(string $jenis, string $judul, string $pesan, array $rincian = [])
    {
        return response()->json([
            'jenis' => $jenis,      // berhasil, ditolak, atau info
            'judul' => $judul,
            'pesan' => $pesan,
            'rincian' => (object) $rincian,
        ]);
    }

    // Rumus Haversine: jarak dua titik koordinat di permukaan bumi (meter)
    private function jarakMeter(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    // Rekap kehadiran mahasiswa per mata kuliah
    private function rekapKehadiran(User $mhs)
    {
        $kehadiran = Kehadiran::where('mahasiswa_id', $mhs->id)->get()->keyBy('sesi_id');

        return MataKuliah::with(['sesiAbsen' => fn ($q) => $q->orderBy('pertemuan')])
            ->orderBy('nama')
            ->get()
            ->map(function ($mk) use ($kehadiran) {
                $pertemuan = $mk->sesiAbsen->map(function ($s) use ($kehadiran) {
                    $k = $kehadiran->get($s->id);

                    return [
                        'ke' => $s->pertemuan,
                        'tanggal' => $s->dibuka_at->format('d/m/Y'),
                        'dibuka_at' => $s->dibuka_at,
                        'status' => $k ? ucfirst($k->status) : ($s->status === 'dibuka' ? 'Berlangsung' : 'Alfa'),
                        'waktu' => $k?->waktu_scan?->format('H.i'),
                    ];
                });

                $dihitung = $pertemuan->filter(fn ($p) => $p['status'] !== 'Berlangsung');
                $hadir = $pertemuan->where('status', 'Hadir')->count();
                $total = $dihitung->count();

                return [
                    'mk' => $mk,
                    'pertemuan' => $pertemuan,
                    'hadir' => $hadir,
                    'total' => $total,
                    'persen' => $total ? (int) round($hadir / $total * 100) : null,
                ];
            });
    }

    // Jumlah Hadir, Izin, Sakit, Alfa, dan persentase total (sesi yang berlangsung tidak dihitung)
    private function ringkasan($rekap): array
    {
        $status = $rekap
            ->flatMap(fn ($r) => $r['pertemuan']->pluck('status'))
            ->reject(fn ($s) => $s === 'Berlangsung');

        $hitung = $status->countBy();
        $total = $status->count();
        $hadir = $hitung->get('Hadir', 0);

        return [
            'total' => $total,
            'hadir' => $hadir,
            'izin' => $hitung->get('Izin', 0),
            'sakit' => $hitung->get('Sakit', 0),
            'alfa' => $hitung->get('Alfa', 0),
            'persen' => $total ? (int) round($hadir / $total * 100) : null,
        ];
    }

    // Contoh hasil: "Senin, 7 Desember 2026"
    private function tanggalPanjang($waktu): string
    {
        return self::NAMA_HARI[$waktu->dayOfWeek] . ', ' . $waktu->day . ' '
            . self::NAMA_BULAN[$waktu->month - 1] . ' ' . $waktu->year;
    }
}