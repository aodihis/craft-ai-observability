<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class LookupTool implements Tool
{
    public function name(): string
    {
        return 'lookup';
    }

    public function description(): string
    {
        return 'Looks up an order.';
    }

    public function handle(Request $request): string
    {
        return 'Order ' . $request['id'] . ' shipped.';
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required()];
    }
}
