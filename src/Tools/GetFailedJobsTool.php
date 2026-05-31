<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetFailedJobsTool extends Tool
{
    public function getName(): string
    {
        return 'get_failed_jobs';
    }

    public function getDescription(): string
    {
        return 'Returns failed jobs recorded by Laravel Pulse, including job class and exception message.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Number of failed jobs to return (default: 10).',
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
            ->where('type', 'failed_job')
            ->where('timestamp', '>=', $since)
            ->orderByDesc('timestamp')
            ->limit($limit)
            ->get(['timestamp', 'key'])
            ->map(function ($row) {
                $data = json_decode($row->key, true) ?? [];
                return [
                    'job'       => $data['job'] ?? $row->key,
                    'queue'     => $data['queue'] ?? 'unknown',
                    'failed_at' => date('Y-m-d H:i:s', $row->timestamp),
                ];
            });

        return json_encode([
            'period'      => $period,
            'failed_jobs' => $rows,
        ], JSON_PRETTY_PRINT);
    }

}
