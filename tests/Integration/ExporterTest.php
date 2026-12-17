<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Integration;

use aodihis\craftaiobservability\Settings;
use aodihis\craftaiobservability\Tracing\SpanExporterFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Sends a span through the real exporter to a local HTTP server. */
final class ExporterTest extends TestCase
{
    #[TestWith(['langfuse', '4'])]
    #[TestWith(['lens', null])]
    public function testPostsOtlpJsonWithBasicAuth(string $platform, ?string $ingestionVersion): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, remote: false);
        fclose($socket);

        $log = tempnam(sys_get_temp_dir(), prefix: 'otlp');

        $server = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/../Support/collector.php'],
            [1 => ['file', "{$log}.out", 'w'], 2 => ['file', "{$log}.err", 'w']],
            $pipes,
            env_vars: [...getenv(), 'COLLECTOR_LOG' => $log],
        );

        try {
            $this->waitFor("{$log}.err");

            $settings = new Settings([
                'platform' => $platform,
                'baseUrl' => "http://{$address}/",
                'publicKey' => 'pk-test',
                'secretKey' => 'sk-test',
            ]);

            $provider =
                new TracerProvider(new SimpleSpanProcessor(new SpanExporter(new SpanExporterFactory()->transport(
                    $settings,
                ))));

            $provider->getTracer('test')->spanBuilder('chat gpt-test')->startSpan()->end();
            $provider->shutdown();

            $request = json_decode((string) file_get_contents($log), associative: true);
        } finally {
            proc_terminate($server);
            proc_close($server);
            array_map(unlink(...), [$log, "{$log}.out", "{$log}.err"]);
        }

        self::assertSame('/api/public/otel/v1/traces', $request['path']);
        self::assertSame('Basic ' . base64_encode('pk-test:sk-test'), $request['headers']['Authorization']);
        self::assertSame('application/json', $request['headers']['Content-Type']);
        self::assertSame($ingestionVersion, $request['headers']['x-langfuse-ingestion-version'] ?? null);
        self::assertSame(
            'chat gpt-test',
            json_decode($request['body'], associative: true)['resourceSpans'][0]['scopeSpans'][0]['spans'][0]['name'],
        );
    }

    /** `php -S` announces itself on stderr once it listens. */
    private function waitFor(string $serverLog): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            if (str_contains((string) file_get_contents($serverLog), 'started')) {
                return;
            }

            usleep(50_000);
        }

        self::fail('The local collector did not start.');
    }
}
