<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Config;

use PHPUnit\Framework\Attributes\CoversClass;
use Waffle\Commons\Config\Config;
use Waffle\Commons\Config\Exception\InvalidConfigurationException;
use WaffleTests\Commons\Config\AbstractTestCase as TestCase;

/**
 * getArray() returns YAML values at its first level, the contract's
 * array<array-key, string|int|float|bool|array|null> (BC ledger D-048).
 */
#[CoversClass(Config::class)]
final class ConfigArrayValuesTest extends TestCase
{
    public function testReturnsAnArrayOfYamlValues(): void
    {
        file_put_contents($this->testConfigDir . '/app_values.yaml', <<<YAML
            values:
              name: waffle
              port: 8080
              ratio: 0.5
              enabled: true
              nothing: ~
              list: [a, b]
            YAML);

        $config = new Config($this->testConfigDir, 'values');

        static::assertSame(
            [
                'name' => 'waffle',
                'port' => 8080,
                'ratio' => 0.5,
                'enabled' => true,
                'nothing' => null,
                'list' => ['a', 'b'],
            ],
            $config->getArray('values'),
        );
    }

    public function testRefusesAValueOutsideTheYamlTypes(): void
    {
        file_put_contents($this->testConfigDir . '/app_stamp.yaml', <<<YAML
            values:
              when: 2001-12-14
            YAML);

        $previous = ini_set('yaml.decode_timestamp', '2');
        try {
            $config = new Config($this->testConfigDir, 'stamp');

            $this->expectException(InvalidConfigurationException::class);
            $this->expectExceptionMessage('Configuration key "values" holds a DateTime at "when"');
            $config->getArray('values');
        } finally {
            ini_set('yaml.decode_timestamp', $previous === false ? '0' : $previous);
        }
    }
}
