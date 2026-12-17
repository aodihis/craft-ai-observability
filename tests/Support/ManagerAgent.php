<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability\tests\Support;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

/** Delegates to a sub-agent. */
final class ManagerAgent implements Agent, HasTools
{
    use Promptable;

    public function instructions(): string
    {
        return 'Delegate to support.';
    }

    public function tools(): iterable
    {
        return [new SupportAgent()];
    }
}
