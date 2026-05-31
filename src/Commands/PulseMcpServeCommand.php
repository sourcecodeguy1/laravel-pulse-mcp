<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Commands;

use Illuminate\Console\Command;
use Sourcecodeguy1\LaravelPulseMcp\Server\McpServer;

class PulseMcpServeCommand extends Command
{
    protected $signature   = 'pulse-mcp:serve';
    protected $description = 'Start the Laravel Pulse MCP server (stdio transport)';

    public function handle(): void
    {
        $server = new McpServer();

        foreach (config('laravel-pulse-mcp.tools', []) as $toolClass) {
            $server->registerTool(app($toolClass));
        }

        $server->run();
    }
}
