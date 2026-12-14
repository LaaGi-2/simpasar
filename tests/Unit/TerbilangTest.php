<?php

namespace Tests\Unit;

use Modules\Billing\Support\Terbilang;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public function test_contoh_nominal(): void
    {
        $this->assertSame('Nol rupiah', Terbilang::rupiah(0));
        $this->assertSame('Sebelas rupiah', Terbilang::rupiah(11));
        $this->assertSame('Seratus dua puluh lima rupiah', Terbilang::rupiah(125));
        $this->assertSame('Seribu rupiah', Terbilang::rupiah(1000));
        $this->assertSame('Satu juta dua ratus lima puluh ribu rupiah', Terbilang::rupiah(1250000));
        $this->assertSame('Dua ribu lima ratus rupiah', Terbilang::rupiah(2500));
    }
}
