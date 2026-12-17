<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability;

/** Vendors that can receive traces. */
enum Platform: string
{
    case Langfuse = 'langfuse';
    case Lens = 'lens';
}
