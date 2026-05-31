<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetSlowRequestsTool extends Tool
{
    public function getName(): string
    {
        return 'get_slow_requests';
    }

    public function getDescription(): string
    {
        return 'Returns the slowest HTTP requests recorded by Laravel Pulse, with route, method, and duration.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of slow requests to return (default: 10).',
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
            ->where('type', 'slow_request')
            ->where('timestamp', '>=', $since)
            ->orderByDesc('value')
            ->limit($limit)
            ->get(['timestamp', 'key', 'value'])
            ->map(function ($row) {
                $data = json_decode($row->key, true) ?? [];
                return [
                    'method'     => $data['method'] ?? 'GET',
                    'uri'        => $data['uri'] ?? $row->key,
                    'duration'   => $row->value . 'ms',
                    'recorded'   => date('Y-m-d H:i:s', $row->timestamp),
                ];
            });

        return json_encode([
            'period'        => $period,
            'slow_requests' => $rows,
        ], JSON_PRETTY_PRINT);
    }

}
