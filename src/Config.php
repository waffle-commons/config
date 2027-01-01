<?php

declare(strict_types=1);

namespace Waffle\Commons\Config;

use IgorPhp\IgorBundle\Attribute\WorkerSafe;
use Waffle\Commons\Config\Exception\InvalidConfigurationException;
use Waffle\Commons\Contracts\Config\ConfigInterface;
use Waffle\Commons\Contracts\Enum\Failsafe;

final class Config implements ConfigInterface
{
    #[WorkerSafe(
        scope: 'boot-time',
        reason: 'populated exclusively from __construct() via loadFailsafeDefaults()/loadConfigurationFiles(); read-only for the worker lifetime, never written per request',
    )]
    private array $parameters = [];

    /**
     * @param array<string, string> $env Read-only env registry consulted when
     *        resolving `%env(VAR)%` placeholders. Inject the merged DotEnv +
     *        process environment from `AppKernelFactory`. Defaults to an empty
     *        map — `%env(...)%` placeholders then resolve to `null`.
     */
    public function __construct(
        string $configDir,
        string $environment,
        Failsafe $failsafe = Failsafe::DISABLED,
        private readonly array $env = [],
    ) {
        if ($failsafe === Failsafe::ENABLED) {
            $this->loadFailsafeDefaults();
            return;
        }

        $this->loadConfigurationFiles($configDir, $environment);
    }

    private function loadFailsafeDefaults(): void
    {
        // Provide minimal, safe defaults for the exception handler to work.
        $this->parameters = [
            'waffle' => [
                'security' => [
                    'level' => 1, // Lowest security level to avoid issues.
                ],
            ],
        ];
    }

    private function loadConfigurationFiles(string $configDir, string $environment): void
    {
        $parser = new YamlParser();
        $baseConfigFile = $configDir . '/app.yaml';
        $envConfigFile = $configDir . '/app_' . $environment . '.yaml';

        if (file_exists($baseConfigFile)) {
            $this->parameters = $parser->parseFile($baseConfigFile);
        }

        if (file_exists($envConfigFile)) {
            $envConfig = $parser->parseFile($envConfigFile);
            $this->parameters = array_replace_recursive($this->parameters, $envConfig);
        }

        $this->resolveEnvPlaceholders($this->parameters);
    }

    /**
     * @throws InvalidConfigurationException
     */
    #[\Override]
    public function getInt(string $key, ?int $default = null): ?int
    {
        $value = $this->get(key: $key);

        if (null === $value) {
            return $default;
        }

        if (!is_int($value)) {
            throw self::typeMismatch($key, 'int', $value);
        }

        return $value;
    }

    /**
     * @throws InvalidConfigurationException
     */
    #[\Override]
    public function getString(string $key, ?string $default = null): ?string
    {
        $value = $this->get(key: $key);

        if (null === $value) {
            return $default;
        }

        if (!is_string($value)) {
            throw self::typeMismatch($key, 'string', $value);
        }

        return $value;
    }

    /**
     * Returns the array at `$key`, whose first-level values are YAML values: a scalar, an array or null.
     *
     * @param array<array-key, string|int|float|bool|array|null>|null $default
     *
     * @return array<array-key, string|int|float|bool|array|null>|null
     *
     * @throws InvalidConfigurationException When the value at `$key` is not an array, or one of its values is
     *                                       not a YAML value (ext-yaml decodes a timestamp into an object when
     *                                       `yaml.decode_timestamp` is 2).
     */
    #[\Override]
    public function getArray(string $key, ?array $default = null): ?array
    {
        $value = $this->get(key: $key);

        if (null === $value) {
            return $default;
        }

        if (!is_array($value)) {
            throw self::typeMismatch($key, 'array', $value);
        }

        $items = [];
        foreach ($value as $index => $item) {
            if ($item !== null && !is_scalar($item) && !is_array($item)) {
                throw new InvalidConfigurationException(sprintf(
                    'Configuration key "%s" holds a %s at "%s"; an array holds only scalars, arrays and null.',
                    $key,
                    get_debug_type($item),
                    (string) $index,
                ));
            }

            $items[$index] = $item;
        }

        return $items;
    }

    /**
     * @throws InvalidConfigurationException
     */
    #[\Override]
    public function getBool(string $key, ?bool $default = null): ?bool
    {
        $value = $this->get(key: $key);

        if (null === $value) {
            return $default;
        }

        if (!is_bool($value)) {
            throw self::typeMismatch($key, 'boolean', $value);
        }

        return $value;
    }

    /**
     * Walks a dot-separated key through the loaded tree. A missing segment,
     * a segment that is not a map, or a value outside the YAML types yields
     * `null`, which the getters turn into their caller's default.
     */
    private function get(string $key): array|string|int|float|bool|null
    {
        $value = $this->parameters;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $next = $value[$segment];
            if (!is_array($next) && !is_string($next) && !is_int($next) && !is_float($next) && !is_bool($next)) {
                return null;
            }

            $value = $next;
        }

        return $value;
    }

    private static function typeMismatch(
        string $key,
        string $expected,
        array|string|int|float|bool $value,
    ): InvalidConfigurationException {
        return new InvalidConfigurationException(sprintf(
            'Configuration key "%s" expects type "%s", but got "%s".',
            $key,
            $expected,
            gettype($value),
        ));
    }

    private function resolveEnvPlaceholders(array &$config): void
    {
        foreach ($config as $key => $value) {
            if (is_array($value)) {
                $this->resolveEnvPlaceholders($value);
                // Write the recursively-resolved sub-tree back. Iterating by key
                // (not by reference) keeps each slot from being constrained to a
                // single type, so the string branch can replace it cleanly.
                $config[$key] = $value;

                continue;
            }

            $matches = [];
            if (is_string($value) && preg_match('/^%env\((.*)\)%$/', $value, $matches) === 1) {
                // Beta-1: env values come from the injected registry — no `getenv()`
                // / `$_ENV` reads at request time. Unknown placeholders resolve to null.
                $config[$key] = $this->env[$matches[1] ?? ''] ?? null;
            }
        }
    }
}
