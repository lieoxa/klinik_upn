<?php

namespace Tests\Unit;

use App\Services\RekamMedisService;
use PHPUnit\Framework\TestCase;

class RekamMedisServiceTest extends TestCase
{
    public function test_menghitung_imt(): void
    {
        $service = new RekamMedisService;

        $this->assertSame(20.8, $service->hitungImt(60.0, 170.0));
        $this->assertNull($service->hitungImt(null, 170.0));
        $this->assertNull($service->hitungImt(60.0, null));
    }
}
