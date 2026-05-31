<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetCacheStatsTool extends Tool
{
    public function getName(): string
    {
        return 'get_cache_stats';
    }

    public function getDescription(): string
    {
        return 'Returns cache hit/miss ratio and top cache keys recorded by Laravel Pulse.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'period' => [
                    'type'        => 'string',
                    'description' => 'Time period: "1_hour", "6_hours", "24_hours", "7_days" (default: "24_hours").',
                ],
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of top cache keys to return (default: 10).',
                ],
            ],
            'required'   => new \stdClass(),
        ];
    }

    public function execute(array $arguments): string
    {
        $period = $arguments['period'] ?? '24_hours';
        $limit  = (int) ($arguments['limit'] ?? 10);
        $since  = $this->periodToTimestamp($period);

        $hits = DB::table('pulse_entries')
            ->where('type', 'cache_hit')
            ->where('timestamp', '>=', $since)
            ->count();

        $misses = DB::table('pulse_entries')
            ->where('type', 'cache_miss')
            ->where('timestamp', '>=', $since)
            ->count();

        $total    = $hits + $misses;
        $hitRatio = $total > 0 ? round(($hits / $total) * 100, 1) : 0;

        $topKeys = DB::table('pulse_entries')
            ->whereIn('type', ['cache_hit', 'cache_miss'])
            ->where('timestamp', '>=', $since)
            ->get(['type', 'key'])
            ->groupBy('key')
            ->map(fn($group, $key) => [
                'key'    => $key,
                'hits'   => $group->where('type', 'cache_hit')->count(),
                'misses' => $group->where('type', 'cache_miss')->count(),
            ])
            ->sortByDesc('hits')
            ->take($limit)
            ->values();

        return json_encode([
            'period'    => $period,
            'summary'   => [
                'hits'      => $hits,
                'misses'    => $misses,
                'hit_ratio' => $hitRatio . '%',
            ],
            'top_keys'  => $topKeys,
        ], JSON_PRETTY_PRINT);
    }

}
