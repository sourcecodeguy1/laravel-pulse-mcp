<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sourcecodeguy1\LaravelPulseMcp\Tools\GetExceptionsTool;
use Sourcecodeguy1\LaravelPulseMcp\Tools\GetSlowQueriesTool;
use Sourcecodeguy1\LaravelPulseMcp\Tools\Tool;

class ToolHelpersTest extends TestCase
{
    // --- periodToTimestamp ---

    public function test_period_1_hour_returns_timestamp_approximately_1_hour_ago(): void
    {
        $tool      = $this->makeTool();
        $expected  = time() - 3600;
        $actual    = $this->callPeriod($tool, '1_hour');

        $this->assertEqualsWithDelta($expected, $actual, 2);
    }

    public function test_period_6_hours_returns_timestamp_approximately_6_hours_ago(): void
    {
        $tool     = $this->makeTool();
        $expected = time() - (6 * 3600);
        $actual   = $this->callPeriod($tool, '6_hours');

        $this->assertEqualsWithDelta($expected, $actual, 2);
    }

    public function test_period_7_days_returns_timestamp_approximately_7_days_ago(): void
    {
        $tool     = $this->makeTool();
        $expected = time() - (7 * 86400);
        $actual   = $this->callPeriod($tool, '7_days');

        $this->assertEqualsWithDelta($expected, $actual, 2);
    }

    public function test_period_24_hours_is_default_for_unknown_value(): void
    {
        $tool     = $this->makeTool();
        $expected = time() - 86400;
        $actual   = $this->callPeriod($tool, 'unknown_period');

        $this->assertEqualsWithDelta($expected, $actual, 2);
    }

    public function test_period_24_hours_explicit(): void
    {
        $tool     = $this->makeTool();
        $expected = time() - 86400;
        $actual   = $this->callPeriod($tool, '24_hours');

        $this->assertEqualsWithDelta($expected, $actual, 2);
    }

    // --- extractSql ---

    public function test_extract_sql_parses_json_encoded_key(): void
    {
        $tool   = new GetSlowQueriesTool();
        $key    = json_encode(['sql' => 'select * from users where id = ?']);
        $result = $this->callProtected($tool, 'extractSql', [$key]);

        $this->assertSame('select * from users where id = ?', $result);
    }

    public function test_extract_sql_falls_back_to_raw_key_when_not_json(): void
    {
        $tool   = new GetSlowQueriesTool();
        $result = $this->callProtected($tool, 'extractSql', ['raw sql string']);

        $this->assertSame('raw sql string', $result);
    }

    public function test_extract_sql_falls_back_when_sql_key_missing(): void
    {
        $tool   = new GetSlowQueriesTool();
        $key    = json_encode(['other' => 'value']);
        $result = $this->callProtected($tool, 'extractSql', [$key]);

        $this->assertSame($key, $result);
    }

    // --- extractClass ---

    public function test_extract_class_parses_json_encoded_key(): void
    {
        $tool   = new GetExceptionsTool();
        $key    = json_encode(['class' => 'Illuminate\\Database\\QueryException']);
        $result = $this->callProtected($tool, 'extractClass', [$key]);

        $this->assertSame('Illuminate\\Database\\QueryException', $result);
    }

    public function test_extract_class_falls_back_to_raw_key_when_not_json(): void
    {
        $tool   = new GetExceptionsTool();
        $result = $this->callProtected($tool, 'extractClass', ['SomeException']);

        $this->assertSame('SomeException', $result);
    }

    public function test_extract_class_falls_back_when_class_key_missing(): void
    {
        $tool   = new GetExceptionsTool();
        $key    = json_encode(['other' => 'value']);
        $result = $this->callProtected($tool, 'extractClass', [$key]);

        $this->assertSame($key, $result);
    }

    // --- helpers ---

    private function callPeriod(Tool $tool, string $period): int
    {
        return $this->callProtected($tool, 'periodToTimestamp', [$period]);
    }

    private function callProtected(object $obj, string $method, array $args = []): mixed
    {
        $ref = new \ReflectionMethod($obj, $method);
        $ref->setAccessible(true);
        return $ref->invokeArgs($obj, $args);
    }

    private function makeTool(): Tool
    {
        return new class extends Tool {
            public function getName(): string        { return 'test'; }
            public function getDescription(): string { return 'test'; }
            public function getInputSchema(): array  { return ['type' => 'object', 'properties' => new \stdClass()]; }
            public function execute(array $arguments): string { return '[]'; }
        };
    }
}
