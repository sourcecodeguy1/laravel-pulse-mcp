<?php

namespace Sourcecodeguy1\LaravelPulseMcp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sourcecodeguy1\LaravelPulseMcp\Tools\GetCacheStatsTool;

class GetCacheStatsToolTest extends TestCase
{
    private GetCacheStatsTool $tool;

    protected function setUp(): void
    {
        $this->tool = new GetCacheStatsTool();
    }

    public function test_name_is_correct(): void
    {
        $this->assertSame('get_cache_stats', $this->tool->getName());
    }

    public function test_description_is_not_empty(): void
    {
        $this->assertNotEmpty($this->tool->getDescription());
    }

    public function test_input_schema_has_object_type(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertSame('object', $schema['type']);
    }

    public function test_input_schema_properties_is_object_not_array(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertInstanceOf(\stdClass::class, $schema['required']);
    }

    public function test_period_property_is_defined(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertArrayHasKey('period', $schema['properties']);
    }

    public function test_limit_property_is_defined(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertArrayHasKey('limit', $schema['properties']);
    }
}
