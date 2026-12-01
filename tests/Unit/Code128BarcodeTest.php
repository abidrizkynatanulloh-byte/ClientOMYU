<?php

namespace Tests\Unit;

use App\Support\Code128Barcode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class Code128BarcodeTest extends TestCase
{
    #[Test]
    public function menghasilkan_svg_barcode_1d_code_128_yang_valid(): void
    {
        $svg = Code128Barcode::svg('OMYU-ORD-20261201-ABCD', 2, 92, true);

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('fill="#ffffff"', $svg);
        $this->assertStringContainsString('fill="#000000"', $svg);
        $this->assertStringContainsString('OMYU-ORD-20261201-ABCD', $svg);
        $this->assertStringContainsString('role="img"', $svg);
    }

    #[Test]
    public function menghitung_kode_simbol_dan_checksum_code_128_dengan_benar(): void
    {
        $codes = Code128Barcode::encodeCodes('OMYU-ORD-20261201-ABCD');

        // Start B = 104, Stop = 106
        $this->assertSame(104, $codes[0]);
        $this->assertSame(106, $codes[count($codes) - 1]);

        $expectedChecksum = $this->hitungChecksum(array_slice($codes, 0, -2));
        $this->assertSame($expectedChecksum, $codes[count($codes) - 2]);
    }

    #[Test]
    public function mengoptimalkan_deretan_angka_panjang_menggunakan_code_c(): void
    {
        $codes = Code128Barcode::encodeCodes('2000000000001');

        // Start C = 105, lalu 6 pasang angka ("20", "00", ...), switch B = 100, "1" = 17, checksum, stop = 106
        $this->assertSame(105, $codes[0]);
        $this->assertSame(20, $codes[1]);
        $this->assertSame(100, $codes[7]);
        $this->assertSame(17, $codes[8]);
        $this->assertSame(106, $codes[count($codes) - 1]);

        $expectedChecksum = $this->hitungChecksum(array_slice($codes, 0, -2));
        $this->assertSame($expectedChecksum, $codes[count($codes) - 2]);
    }

    #[Test]
    public function mengembalikan_string_kosong_untuk_input_kosong_dan_mengamankan_karakter_khusus(): void
    {
        $this->assertSame('', Code128Barcode::svg('   '));
        $this->assertSame([], Code128Barcode::encodeCodes(''));

        $svg = Code128Barcode::svg('A<B>&"C');
        $this->assertStringContainsString('A&lt;B&gt;&amp;&quot;C', $svg);
        $this->assertStringNotContainsString('<B>', $svg);
    }

    /**
     * @param  list<int>  $payloadWithStart
     */
    private function hitungChecksum(array $payloadWithStart): int
    {
        $sum = $payloadWithStart[0];

        for ($i = 1, $len = count($payloadWithStart); $i < $len; $i++) {
            $sum += $i * $payloadWithStart[$i];
        }

        return $sum % 103;
    }
}
