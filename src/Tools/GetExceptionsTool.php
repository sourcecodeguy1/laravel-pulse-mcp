<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetExceptionsTool extends Tool
{
    public function getName(): string
    {
        return 'get_exceptions';
    }

    public function getDescription(): string
    {
        return 'Returns the most frequent exceptions recorded by Laravel Pulse, with occurrence count and last seen timestamp.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of exception types to return (default: 10).',
                ],
                'period' => [
                    'type'        => 'string',
                    'description' => 'Time period: "1_hour", "6_hours", "24_hours", "7_days" (default: "24_hours").',
                ],
            ],
            'required'   => new \stdClass(),
        ];
    }

    public function execute(array $arguments): string
    {
        $limit  = (int) ($arguments['limit'] ?? 10);
        $period = $arguments['period'] ?? '24_hours';
        $since  = $this->periodToTimestamp($period);

        $rows = DB::table('pulse_entries')
            ->where('type', 'exception')
            ->where('timestamp', '>=', $since)
            ->get(['timestamp', 'key'])
            ->groupBy('key')
            ->map(fn($group) => [
                'exception' => $this->extractClass($group->first()->key),
                'count'     => $group->count(),
                'last_seen' => date('Y-m-d H:i:s', $group->max('timestamp')),
            ])
            ->sortByDesc('count')
            ->take($limit)
            ->values();

        return json_encode([
            'period'     => $period,
            'exceptions' => $rows,
        ], JSON_PRETTY_PRINT);
    }

    protected function extractClass(string $key): string
    {
        $decoded = json_decode($key, true);
        return $decoded['class'] ?? $key;
    }
}
