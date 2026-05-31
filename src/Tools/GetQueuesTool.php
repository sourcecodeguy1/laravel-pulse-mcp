<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetQueuesTool extends Tool
{
    public function getName(): string
    {
        return 'get_queues';
    }

    public function getDescription(): string
    {
        return 'Returns queue throughput and job counts recorded by Laravel Pulse, grouped by queue name.';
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
            ],
            'required'   => new \stdClass(),
        ];
    }

    public function execute(array $arguments): string
    {
        $period = $arguments['period'] ?? '24_hours';
        $since  = $this->periodToTimestamp($period);

        $queued = DB::table('pulse_entries')
            ->where('type', 'queued')
            ->where('timestamp', '>=', $since)
            ->get(['key'])
            ->groupBy(fn($row) => json_decode($row->key, true)['queue'] ?? 'default')
            ->map(fn($group) => $group->count());

        $processed = DB::table('pulse_entries')
            ->where('type', 'queue:processed')
            ->where('timestamp', '>=', $since)
            ->get(['key'])
            ->groupBy(fn($row) => json_decode($row->key, true)['queue'] ?? 'default')
            ->map(fn($group) => $group->count());

        $failed = DB::table('pulse_entries')
            ->where('type', 'queue:failed')
            ->where('timestamp', '>=', $since)
            ->get(['key'])
            ->groupBy(fn($row) => json_decode($row->key, true)['queue'] ?? 'default')
            ->map(fn($group) => $group->count());

        $queues = collect($queued->keys()->merge($processed->keys())->merge($failed->keys())->unique())
            ->map(fn($queue) => [
                'queue'     => $queue,
                'queued'    => $queued->get($queue, 0),
                'processed' => $processed->get($queue, 0),
                'failed'    => $failed->get($queue, 0),
            ])
            ->values();

        return json_encode([
            'period' => $period,
            'queues' => $queues,
        ], JSON_PRETTY_PRINT);
    }

}
