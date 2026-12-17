<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Unit;

use aodihis\craftaiobservability\Platform;
use aodihis\craftaiobservability\Settings;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    #[TestWith([null, Platform::Langfuse])]
    #[TestWith(['lens', Platform::Lens])]
    #[TestWith(['sentry', null])]
    public function testSendsOnlyToASupportedPlatform(?string $value, ?Platform $platform): void
    {
        $settings = new Settings([
            'platform' => $value,
            'baseUrl' => 'https://traces.test',
            'publicKey' => 'pk-test',
            'secretKey' => 'sk-test',
        ]);

        self::assertSame($platform, $settings->platform());
        self::assertSame($platform !== null, $settings->isConfigured());
    }
}
