<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\Tracing;

use aodihis\craftaiobservability\Platform;
use aodihis\craftaiobservability\Settings;
use Illuminate\Contracts\Bus\Dispatcher;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Common\Export\TransportInterface;
use OpenTelemetry\SDK\Trace\SpanExporterInterface;

/** Builds the OTLP exporter for Langfuse-compatible endpoints. */
class SpanExporterFactory
{
    /** The exporter the recorder uses: it queues the traces instead of sending them. */
    public function create(Settings $settings, Dispatcher $bus): SpanExporterInterface
    {
        return new SpanExporter(new QueueTransport($bus, $settings->queue));
    }

    /** JSON, because Langfuse answers in JSON and protobuf clients log that as a failure. */
    public function transport(Settings $settings): TransportInterface
    {
        $headers = [
            'Authorization' => 'Basic ' . base64_encode("{$settings->publicKey}:{$settings->secretKey}"),
        ];

        if ($settings->platform() === Platform::Langfuse) {
            $headers['x-langfuse-ingestion-version'] = '4';
        }

        return new OtlpHttpTransportFactory()->create(
            endpoint: rtrim((string) $settings->baseUrl, characters: '/') . '/api/public/otel/v1/traces',
            contentType: 'application/json',
            headers: $headers,
            timeout: 5.0,
            maxRetries: 1,
        );
    }
}
