<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;

/**
 * Status pengadukan manual nutrisi di tandon (hidroponik) / toren (cocopeat).
 *
 * Pompa dosing menyuntik AB mix pekat, lalu petugas mengaduknya manual. Selama
 * pengadukan belum dikonfirmasi dari web, ESP32 menahan irigasi otomatis dan
 * dosing berikutnya supaya larutan tidak mengendap di dasar dan TDS tidak
 * terbaca rendah (yang bisa memicu over-dosing).
 */
trait HasMixingState
{
    /**
     * Batas aman: kalau tombol "Pengadukan Selesai" lupa ditekan, alat kembali
     * berjalan otomatis setelah waktu ini agar tanaman tidak telantar.
     */
    public const MIXING_HOLD_MINUTES = 30;

    /**
     * Tandai bahwa nutrisi baru masuk dan menunggu pengadukan manual.
     */
    public function markMixingPending(): void
    {
        $this->forceFill(['mixing_pending_since' => now()])->save();
    }

    /**
     * Petugas menekan "Pengadukan Selesai" di web.
     */
    public function acknowledgeMixing(): void
    {
        $this->forceFill([
            'mixing_pending_since' => null,
            'mixing_acknowledged_at' => now(),
        ])->save();
    }

    public function mixingPending(): bool
    {
        return $this->mixing_pending_since !== null;
    }

    /**
     * Batas tunggu sudah lewat (tombol lupa ditekan), jadi penahanan diabaikan.
     */
    public function mixingHoldExpired(): bool
    {
        $since = $this->mixing_pending_since;

        if (! $since instanceof CarbonInterface) {
            return false;
        }

        return $since->lessThan(now()->subMinutes(self::MIXING_HOLD_MINUTES));
    }

    /**
     * Nilai yang dibaca perangkat: true = tahan aktuasi otomatis.
     */
    public function mixingRequired(): bool
    {
        return $this->mixingPending() && ! $this->mixingHoldExpired();
    }

    /**
     * Kapan penahanan berakhir dengan sendirinya.
     */
    public function mixingHoldUntil(): ?CarbonInterface
    {
        return $this->mixing_pending_since?->copy()->addMinutes(self::MIXING_HOLD_MINUTES);
    }

    /**
     * Ikut terkirim saat model di-serialize ke JSON (dipakai panel web).
     */
    public function getMixingRequiredAttribute(): bool
    {
        return $this->mixingRequired();
    }
}
