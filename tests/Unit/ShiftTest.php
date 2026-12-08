<?php

namespace Tests\Unit;

use App\Support\Shift;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ShiftTest extends TestCase
{
    #[Test]
    public function mengembalikan_shift_pagi_saat_jam_tujuh_sampai_sebelum_empat_belas_enam_belas(): void
    {
        $info = Shift::info(Carbon::create(2026, 12, 8, 9, 30));

        $this->assertSame('Shift Pagi', $info['nama']);
        $this->assertSame('Shift Pagi (07:00 - 16:00)', $info['label']);
        $this->assertTrue($info['aktif']);
        $this->assertFalse($info['selesaiShift']);
        $this->assertSame('Shift Sore (16:00 - 22:00)', $info['berikutnya']);
    }

    #[Test]
    public function mengembalikan_shift_sore_saat_jam_enam_belas_sampai_sebelum_dua_dua(): void
    {
        $info = Shift::info(Carbon::create(2026, 12, 8, 18, 0));

        $this->assertSame('Shift Sore', $info['nama']);
        $this->assertSame('Shift Sore (16:00 - 22:00)', $info['label']);
        $this->assertTrue($info['aktif']);
        $this->assertFalse($info['selesaiShift']);
        $this->assertSame('Shift Pagi besok (07:00 - 16:00)', $info['berikutnya']);
    }

    #[Test]
    public function mengembalikan_shift_selesai_di_luar_jam_operasional(): void
    {
        $pagiButa = Shift::info(Carbon::create(2026, 12, 8, 6, 59));
        $malam = Shift::info(Carbon::create(2026, 12, 8, 22, 0));

        $this->assertSame('Shift Selesai', $pagiButa['nama']);
        $this->assertFalse($pagiButa['aktif']);
        $this->assertTrue($pagiButa['selesaiShift']);
        $this->assertSame('Shift Pagi (07:00 - 16:00)', $pagiButa['berikutnya']);

        $this->assertSame('Shift Selesai', $malam['nama']);
        $this->assertFalse($malam['aktif']);
        $this->assertTrue($malam['selesaiShift']);
        $this->assertSame('Shift Pagi besok (07:00 - 16:00)', $malam['berikutnya']);
    }
}
