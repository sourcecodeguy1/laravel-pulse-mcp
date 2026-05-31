<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetTopUsersTool extends Tool
{
    public function getName(): string
    {
        return 'get_top_users';
    }

    public function getDescription(): string
    {
        return 'Returns the most active users recorded by Laravel Pulse, ranked by request count.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of users to return (default: 10).',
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
            ->where('type', 'user_request')
            ->where('timestamp', '>=', $since)
            ->get(['key'])
            ->groupBy('key')
            ->map(fn($group, $key) => [
                'user_id' => $key,
                'requests' => $group->count(),
            ])
            ->sortByDesc('requests')
            ->take($limit)
            ->values();

        return json_encode([
            'period'    => $period,
            'top_users' => $rows,
        ], JSON_PRETTY_PRINT);
    }

}
