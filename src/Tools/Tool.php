<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

abstract class Tool
{
    abstract public function getName(): string;

    abstract public function getDescription(): string;

    abstract public function getInputSchema(): array;

    abstract public function execute(array $arguments): string;

    protected function emptyRequired(): array
    {
        return [];
    }

    protected function periodToTimestamp(string $period): int
    {
        return match ($period) {
            '1_hour'  => now()->subHour()->timestamp,
            '6_hours' => now()->subHours(6)->timestamp,
            '7_days'  => now()->subDays(7)->timestamp,
            default   => now()->subDay()->timestamp,
        };
    }
}
