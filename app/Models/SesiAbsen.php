<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SesiAbsen extends Model
{
    // Lama berlaku satu QR
    public const MASA_TOKEN_DETIK = 15;

    // Toleransi keterlambatan jaringan setelah QR berganti
    public const TOLERANSI_DETIK = 3;

    protected $table = 'sesi_absen';

    protected $fillable = [
        'mata_kuliah_id',
        'pertemuan',
        'token',
        'berlaku_sampai',
        'latitude',
        'longitude',
        'akurasi_meter',
        'radius_meter',
        'status',
        'dibuka_at',
        'ditutup_at',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'datetime',
            'dibuka_at' => 'datetime',
            'ditutup_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function kehadiran()
    {
        return $this->hasMany(Kehadiran::class, 'sesi_id');
    }

    public function penolakan()
    {
        return $this->hasMany(Penolakan::class, 'sesi_id');
    }

    // Membuat token acak baru
    public static function buatToken(): string
    {
        return Str::random(32);
    }

    // Mengganti token jika masa berlakunya sudah habis
    public function segarkanToken(): void
    {
        if ($this->status === 'dibuka' && now()->greaterThanOrEqualTo($this->berlaku_sampai)) {
            // Token lama disimpan sebentar untuk toleransi jaringan
            Cache::put($this->kunciTokenLama(), $this->token, now()->addSeconds(self::TOLERANSI_DETIK));

            $this->update([
                'token' => self::buatToken(),
                'berlaku_sampai' => now()->addSeconds(self::MASA_TOKEN_DETIK),
            ]);
        }
    }

    // Kode pendek yang ditampilkan di bawah QR
    public function kodeTampil(): string
    {
        return strtoupper(substr($this->token, 0, 6));
    }

    // Pengaman pertama: token harus sesuai dan belum kedaluwarsa
    public function tokenBerlaku(string $token): bool
    {
        if ($this->status !== 'dibuka') {
            return false;
        }

        $batas = $this->berlaku_sampai->copy()->addSeconds(self::TOLERANSI_DETIK);

        if (hash_equals($this->token, $token) && now()->lessThanOrEqualTo($batas)) {
            return true;
        }

        $tokenLama = Cache::get($this->kunciTokenLama());

        return is_string($tokenLama) && hash_equals($tokenLama, $token);
    }

    private function kunciTokenLama(): string
    {
        return 'presensiqr:sesi:' . $this->id . ':token_lama';
    }
}