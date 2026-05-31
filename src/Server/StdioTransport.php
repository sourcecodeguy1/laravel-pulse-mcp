<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Server;

class StdioTransport
{
    public function receive(): ?array
    {
        $line = fgets(STDIN);

        if ($line === false) {
            return null;
        }

        $decoded = json_decode(trim($line), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function send(array $message): void
    {
        fwrite(STDOUT, json_encode($message) . "\n");
    }
}
