<?php

declare(strict_types=1);

namespace aodihis\craftaiobservability;

use CraftCms\Cms\Plugin\PluginSettings;

/** Where traces go and what they contain. */
class Settings extends PluginSettings
{
    public ?string $platform = null;

    public ?string $baseUrl = null;

    public ?string $publicKey = null;

    public ?string $secretKey = null;

    public bool $captureContent = false;

    public ?string $queue = 'ai-observability';

    /** Langfuse when unset, null when the value isn't a supported platform. */
    public function platform(): ?Platform
    {
        return Platform::tryFrom($this->platform ?? Platform::Langfuse->value);
    }

    public function hasValidUrl(): bool
    {
        $url = parse_url($this->baseUrl ?? '');

        return in_array($url['scheme'] ?? null, ['http', 'https'], strict: true) && ($url['host'] ?? '') !== '';
    }

    public function isConfigured(): bool
    {
        return (
            $this->platform() !== null
            && $this->hasValidUrl()
            && ($this->publicKey ?? '') !== ''
            && ($this->secretKey ?? '') !== ''
        );
    }
}
