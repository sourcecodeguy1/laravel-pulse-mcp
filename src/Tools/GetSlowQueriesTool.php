<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetSlowQueriesTool extends Tool
{
    public function getName(): string
    {
        return 'get_slow_queries';
    }

    public function getDescription(): string
    {
        return 'Returns the slowest database queries recorded by Laravel Pulse, with duration and occurrence count.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of slow queries to return (default: 10).',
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
            ->where('type', 'slow_query')
            ->where('timestamp', '>=', $since)
            ->orderByDesc('value')
            ->limit($limit)
            ->get(['timestamp', 'key', 'value'])
            ->map(fn($row) => [
                'sql'       => $this->extractSql($row->key),
                'duration'  => $row->value . 'ms',
                'recorded'  => date('Y-m-d H:i:s', $row->timestamp),
            ]);

        return json_encode([
            'period'      => $period,
            'slow_queries' => $rows,
        ], JSON_PRETTY_PRINT);
    }

    protected function extractSql(string $key): string
    {
        $decoded = json_decode($key, true);
        return $decoded['sql'] ?? $key;
    }
}
