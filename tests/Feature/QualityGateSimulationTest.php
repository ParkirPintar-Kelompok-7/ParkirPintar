
<?php

namespace Tests\Feature;

use Tests\TestCase;

class QualityGateSimulationTest extends TestCase
{
    public function test_quality_gate_sengaja_gagal(): void
    {
        // Simulasi kegagalan untuk membuktikan
        // Jenkins menghentikan pipeline pada stage Test.
        $this->assertSame(
            1,
            2,
            'Simulasi QA: assertion sengaja dibuat gagal'
        );
    }
}
