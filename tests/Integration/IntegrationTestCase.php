<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\Tracing\SpanExporterFactory;
use ArrayObject;
use CraftCms\Cms\Plugin\Testing\PluginTestCase;
use Illuminate\Contracts\Config\Repository;
use Laravel\Ai\AiServiceProvider;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanExporterInterface;
use Override;

abstract class IntegrationTestCase extends PluginTestCase
{
    protected ArrayObject $exported;

    /** @var array<string, mixed> */
    protected array $pluginConfig = [
        'baseUrl' => 'https://lens.test',
        'publicKey' => 'pk-test',
        'secretKey' => 'sk-test',
        'captureContent' => true,
    ];

    #[Override]
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $config = $app->make(Repository::class);
        $config->set('craft.ai-observability', $this->pluginConfig);
        $config->set('ai.providers.test', [
            'driver' => 'openai-compatible',
            'key' => 'test-key',
            'url' => 'https://ai.test/v1',
            'models' => ['text' => ['default' => 'gpt-test']],
        ]);

        $this->exported = new ArrayObject();
        $exporter = new InMemoryExporter($this->exported);

        $app->instance(SpanExporterFactory::class, $this->exporterFactory($exporter));
    }

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AiServiceProvider::class];
    }

    protected function exporterFactory(SpanExporterInterface $exporter): SpanExporterFactory
    {
        $factory = $this->createStub(SpanExporterFactory::class);
        $factory->method('create')->willReturn($exporter);

        return $factory;
    }
}
