<?php

namespace Tests\Unit;

use Modules\Billing\Support\QrSvg;
use PHPUnit\Framework\TestCase;

class QrSvgTest extends TestCase
{
    public function test_menghasilkan_svg(): void
    {
        $svg = QrSvg::svg('00020101021226570011ID.CO.QRIS');
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', QrSvg::dataUri('abc'));
    }
}
