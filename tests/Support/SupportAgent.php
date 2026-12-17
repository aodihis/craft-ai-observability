<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Support;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

final class SupportAgent implements Agent, HasTools
{
    use Promptable;

    public function instructions(): string
    {
        return 'Help with orders.';
    }

    public function tools(): iterable
    {
        return [new LookupTool()];
    }
}
