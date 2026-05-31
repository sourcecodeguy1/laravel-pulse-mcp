<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tools;

use Illuminate\Support\Facades\DB;

class GetServerStatsTool extends Tool
{
    public function getName(): string
    {
        return 'get_server_stats';
    }

    public function getDescription(): string
    {
        return 'Returns the latest server stats from Laravel Pulse: CPU usage, memory usage, and storage.';
    }

    public function getInputSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => new \stdClass(),
            'required'   => new \stdClass(),
        ];
    }

    public function execute(array $arguments): string
    {
        $stats = DB::table('pulse_values')
            ->where('type', 'system')
            ->orderByDesc('timestamp')
            ->first();

        if (!$stats) {
            return json_encode(['error' => 'No server stats available. Ensure the Pulse system recorder is enabled.']);
        }

        $data = json_decode($stats->value, true) ?? [];

        return json_encode([
            'recorded_at' => date('Y-m-d H:i:s', $stats->timestamp),
            'cpu'         => ($data['cpu'] ?? null) !== null ? $data['cpu'] . '%' : 'N/A',
            'memory_used' => ($data['memory_used'] ?? null) !== null ? $data['memory_used'] . 'MB' : 'N/A',
            'memory_total'=> ($data['memory_total'] ?? null) !== null ? $data['memory_total'] . 'MB' : 'N/A',
            'storage'     => $data['storage'] ?? [],
        ], JSON_PRETTY_PRINT);
    }
}
