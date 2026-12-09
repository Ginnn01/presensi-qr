<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\MataKuliah;
use App\Models\SesiAbsen;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapController extends Controller
{
    private const LABEL = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alfa' => 'Alfa'];
    private const SINGKAT = ['hadir' => 'H', 'izin' => 'I', 'sakit' => 'S', 'alfa' => 'A'];

    private const LABEL_ALASAN = [
        'token_kedaluwarsa' => 'QR kedaluwarsa (dari foto atau screenshot)',
        'hp_tidak_terdaftar' => 'Absen dari HP yang tidak terdaftar',
        'hp_milik_orang_lain' => 'HP terdaftar atas nama mahasiswa lain',
        'hp_dipakai_akun_lain' => 'HP sudah dipakai akun lain di sesi ini',
        'di_luar_radius' => 'Berada di luar radius kelas',
    ];

    // Rekap semua pertemuan dalam satu mata kuliah
    public function rekapMatkul(Request $request, MataKuliah $mataKuliah)
    {
        $this->pastikanPengampu($request, $mataKuliah);

        $sesi = $mataKuliah->sesiAbsen()
            ->orderBy('pertemuan')
            ->withCount([
                'kehadiran as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
                'kehadiran as izin_count' => fn ($q) => $q->where('status', 'izin'),
                'kehadiran as sakit_count' => fn ($q) => $q->where('status', 'sakit'),
                'kehadiran as alfa_count' => fn ($q) => $q->where('status', 'alfa'),
                'penolakan',
            ])
            ->get();

        return view('dosen.rekap-matkul', [
            'mataKuliah' => $mataKuliah,
            'sesi' => $sesi,
            'jumlahMhs' => User::where('peran', 'mahasiswa')->count(),
        ]);
    }

    // Rekap satu pertemuan
    public function rekapSesi(Request $request, SesiAbsen $sesi)
    {
        $this->pastikanPengampu($request, $sesi->mataKuliah);

        if ($sesi->status === 'dibuka') {
            return redirect()->route('dosen.sesi.tampil', $sesi);
        }

        $baris = $this->barisSesi($sesi);

        return view('dosen.rekap-sesi', [
            'sesi' => $sesi,
            'baris' => $baris,
            'jumlah' => collect(self::LABEL)->map(fn ($label, $kunci) => $baris->where('status', $kunci)->count()),
            'penolakan' => $sesi->penolakan()->with('mahasiswa:id,nama,nomor_induk')->latest('waktu')->get(),
            'labelAlasan' => self::LABEL_ALASAN,
        ]);
    }

    // Mengubah status Alfa menjadi Izin atau Sakit (dan sebaliknya)
    public function ubahStatus(Request $request, SesiAbsen $sesi)
    {
        $this->pastikanPengampu($request, $sesi->mataKuliah);

        if ($sesi->status !== 'ditutup') {
            return back()->with('galat', 'Status hanya bisa diubah setelah sesi ditutup.');
        }

        $data = $request->validate([
            'mahasiswa_id' => ['required', Rule::exists('users', 'id')->where('peran', 'mahasiswa')],
            'status' => ['required', Rule::in(['alfa', 'izin', 'sakit'])],
        ]);

        $lama = Kehadiran::where('sesi_id', $sesi->id)->where('mahasiswa_id', $data['mahasiswa_id'])->first();
        if ($lama && $lama->status === 'hadir') {
            return back()->with('galat', 'Mahasiswa yang hadir lewat scan QR tidak bisa diubah statusnya.');
        }

        Kehadiran::updateOrCreate(
            ['sesi_id' => $sesi->id, 'mahasiswa_id' => $data['mahasiswa_id']],
            ['status' => $data['status']]
        );

        $nama = User::find($data['mahasiswa_id'])->nama;

        return back()->with('status', 'Status ' . $nama . ' diubah menjadi ' . self::LABEL[$data['status']] . '.');
    }

    // Ekspor Excel satu pertemuan
    public function eksporSesi(Request $request, SesiAbsen $sesi)
    {
        $mk = $sesi->mataKuliah;
        $this->pastikanPengampu($request, $mk);

        $data = $this->barisSesi($sesi)->values()->map(fn ($b, $i) => [
            $i + 1,
            $b['mhs']->nomor_induk,
            $b['mhs']->nama,
            self::LABEL[$b['status']],
            $b['waktu'] ?? '-',
        ])->all();

        $info = [
            'Rekap Kehadiran ' . $mk->nama,
            'Kode: ' . $mk->kode . '   |   Pertemuan ke-' . $sesi->pertemuan,
            'Tanggal: ' . $sesi->dibuka_at->format('d/m/Y') . '   |   Ruang: ' . $mk->ruang,
            'Dosen: ' . $mk->dosen->nama,
        ];

        $namaFile = 'rekap-' . Str::slug($mk->kode) . '-pertemuan-' . $sesi->pertemuan . '.xlsx';

        return $this->unduhExcel($info, ['No', 'NIM', 'Nama', 'Status', 'Waktu scan'], $data,
            'Pertemuan ' . $sesi->pertemuan, $namaFile);
    }

    // Ekspor Excel semua pertemuan dalam satu mata kuliah
    public function eksporMatkul(Request $request, MataKuliah $mataKuliah)
    {
        $this->pastikanPengampu($request, $mataKuliah);

        $daftarSesi = $mataKuliah->sesiAbsen()->orderBy('pertemuan')->get();
        $kehadiran = Kehadiran::whereIn('sesi_id', $daftarSesi->pluck('id'))->get()->groupBy('mahasiswa_id');
        $mahasiswa = User::where('peran', 'mahasiswa')->orderBy('nomor_induk')->get();

        $header = array_merge(
            ['No', 'NIM', 'Nama'],
            $daftarSesi->map(fn ($s) => 'P' . $s->pertemuan)->all(),
            ['Jumlah hadir', 'Persentase']
        );

        $data = $mahasiswa->values()->map(function ($m, $i) use ($daftarSesi, $kehadiran) {
            $milik = $kehadiran->get($m->id, collect());
            $kode = $daftarSesi->map(function ($s) use ($milik) {
                $k = $milik->firstWhere('sesi_id', $s->id);
                if ($k) {
                    return self::SINGKAT[$k->status];
                }
                return $s->status === 'ditutup' ? 'A' : '-';
            });

            $hadir = $kode->filter(fn ($x) => $x === 'H')->count();
            $dihitung = $kode->filter(fn ($x) => $x !== '-')->count();

            return array_merge(
                [$i + 1, $m->nomor_induk, $m->nama],
                $kode->all(),
                [$hadir, $dihitung ? round($hadir / $dihitung * 100) . '%' : '-']
            );
        })->all();

        $info = [
            'Rekap Kehadiran ' . $mataKuliah->nama,
            'Kode: ' . $mataKuliah->kode . '   |   ' . $daftarSesi->count() . ' pertemuan',
            'Dosen: ' . $mataKuliah->dosen->nama,
            'Diunduh: ' . now()->format('d/m/Y H.i'),
        ];

        $namaFile = 'rekap-' . Str::slug($mataKuliah->kode) . '-semua-pertemuan.xlsx';

        return $this->unduhExcel($info, $header, $data, 'Rekap', $namaFile,
            'Keterangan: H = Hadir, I = Izin, S = Sakit, A = Alfa, - = sesi masih berlangsung. Syarat ikut ujian: kehadiran minimal 75%.');
    }

    // Data per mahasiswa untuk satu sesi
    private function barisSesi(SesiAbsen $sesi)
    {
        $kehadiran = $sesi->kehadiran()->get()->keyBy('mahasiswa_id');

        return User::where('peran', 'mahasiswa')
            ->orderBy('nomor_induk')
            ->get()
            ->map(fn ($m) => [
                'mhs' => $m,
                'status' => $kehadiran->get($m->id)?->status ?? 'alfa',
                'waktu' => $kehadiran->get($m->id)?->waktu_scan?->format('H.i.s'),
            ]);
    }

    // Membuat file Excel lalu mengirimkannya untuk diunduh
    private function unduhExcel(array $info, array $header, array $data, string $judulSheet, string $namaFile, ?string $catatan = null)
    {
        $excel = new Spreadsheet();
        $sheet = $excel->getActiveSheet();
        $sheet->setTitle(mb_substr($judulSheet, 0, 31));

        // Judul dan keterangan di bagian atas
        $baris = 1;
        foreach ($info as $teks) {
            $sheet->setCellValue('A' . $baris, $teks);
            $baris++;
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        // Tabel
        $barisHeader = $baris + 1;
        $sheet->fromArray($header, null, 'A' . $barisHeader);
        if ($data) {
            $sheet->fromArray($data, null, 'A' . ($barisHeader + 1));
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(count($header));
        $barisAkhir = $barisHeader + max(1, count($data));
        $rentangHeader = "A{$barisHeader}:{$kolomAkhir}{$barisHeader}";

        $sheet->getStyle($rentangHeader)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($rentangHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0E7A3E');
        $sheet->getStyle("A{$barisHeader}:{$kolomAkhir}{$barisAkhir}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // Lebar kolom
        $sheet->getColumnDimension('A')->setWidth(6);
        for ($i = 2; $i <= count($header); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        if ($catatan) {
            $sheet->setCellValue('A' . ($barisAkhir + 2), $catatan);
        }

        $sheet->freezePane('A' . ($barisHeader + 1));

        return response()->streamDownload(function () use ($excel) {
            (new Xlsx($excel))->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function pastikanPengampu(Request $request, MataKuliah $mataKuliah): void
    {
        abort_unless(
            (int) $mataKuliah->dosen_id === (int) $request->user()->id,
            403,
            'Anda bukan dosen pengampu mata kuliah ini.'
        );
    }
}