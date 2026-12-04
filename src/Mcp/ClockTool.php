<?php

namespace App\Mcp;

use Mcp\Capability\Attribute\McpTool;
use Symfony\Component\Clock\ClockInterface;

final readonly class ClockTool
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    #[McpTool(name: 'current_time', description: 'Returns the current date and time (ISO 8601).')]
    public function __invoke(string $timezone = 'UTC'): string
    {
        return $this->clock->withTimeZone($timezone)->now()->format(\DATE_ATOM);
    }
}
