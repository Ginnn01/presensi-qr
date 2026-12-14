<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\MataKuliah;
use App\Models\Penolakan;
use App\Models\SesiAbsen;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DosenController extends Controller
{
    private const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const PILIHAN_RADIUS = [10, 15, 20];

    // Lokasi dosen harus terbaca dengan ketepatan maksimal 20 meter
    private const AKURASI_MAKS_METER = 20;

    private const LABEL_ALASAN = [
        'token_kedaluwarsa' => 'QR kedaluwarsa (dari foto atau screenshot)',
        'hp_tidak_terdaftar' => 'Absen dari HP yang tidak terdaftar',
        'hp_milik_orang_lain' => 'HP terdaftar atas nama mahasiswa lain',
        'hp_dipakai_akun_lain' => 'HP sudah dipakai akun lain di sesi ini',
        'di_luar_radius' => 'Berada di luar radius kelas',
    ];

    // Dashboard dosen: ringkasan angka, jadwal mengajar, dan sesi terakhir
    public function beranda(Request $request)
    {
        $dosen = $request->user();

        $mataKuliah = $dosen->mataKuliahDiampu()
            ->with('sesiAbsen')
            ->orderBy('jam_mulai')
            ->get();

        $idMatkul = $mataKuliah->pluck('id');
        $idSesi = $mataKuliah->flatMap->sesiAbsen->pluck('id');

        // Sesi yang sedang berjalan, beserta jumlah mahasiswa yang sudah hadir
        $sesiAktif = $this->sesiAktifDosen($request);
        $sesiAktif?->load('mataKuliah')
            ->loadCount(['kehadiran as jumlah_hadir' => fn ($q) => $q->where('status', 'hadir')]);

        $jumlahMahasiswa = User::where('peran', 'mahasiswa')->count();

        // Jumlah data kehadiran dan jumlah "hadir" per mata kuliah (hanya sesi yang sudah ditutup)
        $statistik = Kehadiran::query()
            ->join('sesi_absen', 'sesi_absen.id', '=', 'kehadiran.sesi_id')
            ->whereIn('sesi_absen.mata_kuliah_id', $idMatkul)
            ->where('sesi_absen.status', 'ditutup')
            ->groupBy('sesi_absen.mata_kuliah_id')
            ->selectRaw("sesi_absen.mata_kuliah_id, COUNT(*) AS total, SUM(CASE WHEN kehadiran.status = 'hadir' THEN 1 ELSE 0 END) AS hadir")
            ->get()
            ->keyBy('mata_kuliah_id');

        // Persentase hadir tiap mata kuliah (null jika belum ada sesi yang ditutup)
        $persenMatkul = $mataKuliah->mapWithKeys(function ($mk) use ($statistik) {
            $data = $statistik->get($mk->id);

            return [$mk->id => $this->persen($data->hadir ?? 0, $data->total ?? 0)];
        });

        // Angka untuk kartu ringkasan
        $ringkasan = [
            'matkul' => $mataKuliah->count(),
            'sesi' => $idSesi->count(),
            'rataRata' => $this->persen($statistik->sum('hadir'), $statistik->sum('total')),
            'ditolak' => Penolakan::whereIn('sesi_id', $idSesi)->count(),
        ];

        // Empat sesi terakhir yang sudah ditutup
        $sesiTerakhir = SesiAbsen::with('mataKuliah:id,nama')
            ->whereIn('mata_kuliah_id', $idMatkul)
            ->where('status', 'ditutup')
            ->withCount([
                'kehadiran as jumlah_total',
                'kehadiran as jumlah_hadir' => fn ($q) => $q->where('status', 'hadir'),
                'kehadiran as jumlah_izin' => fn ($q) => $q->where('status', 'izin'),
                'kehadiran as jumlah_sakit' => fn ($q) => $q->where('status', 'sakit'),
                'kehadiran as jumlah_alfa' => fn ($q) => $q->where('status', 'alfa'),
            ])
            ->latest('dibuka_at')
            ->take(4)
            ->get()
            ->each(function ($sesi) {
                $sesi->persen_hadir = $this->persen($sesi->jumlah_hadir, $sesi->jumlah_total);
                $sesi->tanggal_pendek = $sesi->dibuka_at->day . ' '
                    . mb_substr(self::NAMA_BULAN[$sesi->dibuka_at->month - 1], 0, 3);
            });

        $sekarang = now();
        $namaHari = self::NAMA_HARI[$sekarang->dayOfWeek];
        $tanggal = $namaHari . ', ' . $sekarang->day . ' ' . self::NAMA_BULAN[$sekarang->month - 1] . ' ' . $sekarang->year;

        $salam = match (true) {
            $sekarang->hour < 11 => 'Selamat pagi',
            $sekarang->hour < 15 => 'Selamat siang',
            $sekarang->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('dosen.beranda', compact(
            'dosen', 'mataKuliah', 'sesiAktif', 'namaHari', 'tanggal', 'salam',
            'ringkasan', 'persenMatkul', 'sesiTerakhir', 'jumlahMahasiswa'
        ));
    }

    // Halaman buka sesi
    public function formBukaSesi(Request $request, MataKuliah $mataKuliah)
    {
        $this->pastikanPengampu($request, $mataKuliah);

        if ($aktif = $this->sesiAktifDosen($request)) {
            return redirect()->route('dosen.sesi.tampil', $aktif)
                ->with('status', 'Masih ada sesi absen yang berjalan. Tutup sesi ini sebelum membuka sesi baru.');
        }

        $sudahDipakai = $mataKuliah->sesiAbsen()->pluck('pertemuan')->all();
        $pertemuanBerikutnya = collect(range(1, 16))->first(fn ($i) => ! in_array($i, $sudahDipakai));

        if (! $pertemuanBerikutnya) {
            return redirect()->route('dosen.beranda')
                ->with('status', 'Semua 16 pertemuan ' . $mataKuliah->nama . ' sudah dilaksanakan.');
        }

        return view('dosen.buka-sesi', [
            'mataKuliah' => $mataKuliah,
            'sudahDipakai' => $sudahDipakai,
            'pertemuanBerikutnya' => $pertemuanBerikutnya,
            'pilihanRadius' => self::PILIHAN_RADIUS,
            'akurasiMaks' => self::AKURASI_MAKS_METER,
        ]);
    }

    // Menyimpan sesi baru
    public function bukaSesi(Request $request, MataKuliah $mataKuliah)
    {
        $this->pastikanPengampu($request, $mataKuliah);

        if ($aktif = $this->sesiAktifDosen($request)) {
            return redirect()->route('dosen.sesi.tampil', $aktif)
                ->with('status', 'Masih ada sesi absen yang berjalan. Tutup sesi ini sebelum membuka sesi baru.');
        }

        $data = $request->validate([
            'pertemuan' => [
                'required', 'integer', 'between:1,16',
                Rule::unique('sesi_absen', 'pertemuan')->where('mata_kuliah_id', $mataKuliah->id),
            ],
            'radius_meter' => ['required', 'integer', Rule::in(self::PILIHAN_RADIUS)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'akurasi_meter' => ['required', 'numeric', 'min:0', 'max:' . self::AKURASI_MAKS_METER],
        ], [
            'pertemuan.unique' => 'Pertemuan ini sudah pernah dilaksanakan.',
            'latitude.required' => 'Lokasi belum terbaca. Izinkan akses lokasi, lalu coba lagi.',
            'longitude.required' => 'Lokasi belum terbaca. Izinkan akses lokasi, lalu coba lagi.',
            'akurasi_meter.required' => 'Lokasi belum terbaca. Izinkan akses lokasi, lalu coba lagi.',
            'akurasi_meter.max' => 'Lokasi kurang tepat (lebih dari ±' . self::AKURASI_MAKS_METER . ' meter). Buka sesi dari HP agar lokasi kelas terbaca dengan tepat.',
        ]);

        $sesi = $mataKuliah->sesiAbsen()->create([
            'pertemuan' => $data['pertemuan'],
            'token' => SesiAbsen::buatToken(),
            'berlaku_sampai' => now()->addSeconds(SesiAbsen::MASA_TOKEN_DETIK),
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'akurasi_meter' => (int) round($data['akurasi_meter']),
            'radius_meter' => $data['radius_meter'],
            'status' => 'dibuka',
            'dibuka_at' => now(),
        ]);

        return redirect()->route('dosen.sesi.tampil', $sesi);
    }

    // Layar QR yang ditampilkan di proyektor
    public function tampilSesi(Request $request, SesiAbsen $sesi)
    {
        $this->pastikanPengampu($request, $sesi->mataKuliah);

        if ($sesi->status === 'ditutup') {
            return redirect()->route('dosen.rekap.sesi', $sesi);
        }

        return view('dosen.sesi', ['sesi' => $sesi]);
    }

    // Data terbaru layar QR: QR, sisa waktu, daftar hadir, daftar ditolak
    public function dataSesi(Request $request, SesiAbsen $sesi)
    {
        $this->pastikanPengampu($request, $sesi->mataKuliah);

        $sesi->segarkanToken();

        $svg = (string) QrCode::format('svg')
            ->size(320)
            ->margin(1)
            ->errorCorrection('M')
            ->generate('PRESENSIQR|' . $sesi->id . '|' . $sesi->token);
        $svg = preg_replace('/<\?xml.*?\?>/', '', $svg);

        $hadir = $sesi->kehadiran()
            ->where('status', 'hadir')
            ->with('mahasiswa:id,nama,nomor_induk')
            ->latest('waktu_scan')
            ->get()
            ->map(fn ($k) => [
                'nama' => $k->mahasiswa->nama,
                'nim' => $k->mahasiswa->nomor_induk,
                'waktu' => $k->waktu_scan?->format('H.i.s'),
            ]);

        $ditolak = $sesi->penolakan()
            ->with('mahasiswa:id,nama,nomor_induk')
            ->latest('waktu')
            ->get()
            ->map(fn ($p) => [
                'nama' => $p->mahasiswa->nama,
                'alasan' => self::LABEL_ALASAN[$p->alasan] ?? $p->alasan,
                'waktu' => $p->waktu->format('H.i.s'),
            ]);

        return response()->json([
            'status' => $sesi->status,
            'kode' => $sesi->kodeTampil(),
            'sisa_ms' => max(0, (int) now()->diffInMilliseconds($sesi->berlaku_sampai, false)),
            'masa_ms' => SesiAbsen::MASA_TOKEN_DETIK * 1000,
            'qr' => $svg,
            'hadir' => $hadir,
            'ditolak' => $ditolak,
        ]);
    }

    // Menutup sesi absen, lalu menandai mahasiswa yang tidak absen sebagai Alfa
    public function tutupSesi(Request $request, SesiAbsen $sesi)
    {
        $this->pastikanPengampu($request, $sesi->mataKuliah);

        if ($sesi->status === 'dibuka') {
            $sesi->update(['status' => 'ditutup', 'ditutup_at' => now()]);
            $this->tandaiAlfa($sesi);
        }

        $jumlahHadir = $sesi->kehadiran()->where('status', 'hadir')->count();

        return redirect()->route('dosen.rekap.sesi', $sesi)->with(
            'status',
            "Sesi pertemuan {$sesi->pertemuan} ditutup. {$jumlahHadir} mahasiswa hadir, dan yang tidak absen otomatis tercatat Alfa."
        );
    }

    // Mahasiswa yang belum punya data di sesi ini dicatat Alfa
    private function tandaiAlfa(SesiAbsen $sesi): void
    {
        $sudahTercatat = $sesi->kehadiran()->pluck('mahasiswa_id');
        $sekarang = now();

        $baris = User::where('peran', 'mahasiswa')
            ->whereNotIn('id', $sudahTercatat)
            ->pluck('id')
            ->map(fn ($id) => [
                'sesi_id' => $sesi->id,
                'mahasiswa_id' => $id,
                'status' => 'alfa',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])
            ->all();

        if ($baris) {
            Kehadiran::insert($baris);
        }
    }

    // Hanya dosen pengampu yang boleh mengatur mata kuliahnya
    private function pastikanPengampu(Request $request, MataKuliah $mataKuliah): void
    {
        abort_unless(
            (int) $mataKuliah->dosen_id === (int) $request->user()->id,
            403,
            'Anda bukan dosen pengampu mata kuliah ini.'
        );
    }

    // Sesi yang sedang dibuka oleh dosen ini (paling banyak satu)
    private function sesiAktifDosen(Request $request): ?SesiAbsen
    {
        return SesiAbsen::where('status', 'dibuka')
            ->whereHas('mataKuliah', fn ($q) => $q->where('dosen_id', $request->user()->id))
            ->first();
    }

    // Menghitung persen bulat; null jika belum ada data
    private function persen($bagian, $total): ?int
    {
        return (float) $total > 0 ? (int) round((float) $bagian / (float) $total * 100) : null;
    }
}