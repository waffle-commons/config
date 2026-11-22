<?php

declare(strict_types=1);

namespace Waffle\Commons\Config;

use Waffle\Commons\Config\Exception\InvalidConfigurationException;
use Waffle\Commons\Contracts\Parser\YamlParserInterface;

/**
 * Loads a configuration file through ext-yaml's `yaml_parse_file()`, with
 * `yaml.decode_php` refused, and fails closed on anything but a readable map.
 */
final class YamlParser implements YamlParserInterface
{
    /**
     * Parses a YAML file and returns its content as a PHP array.
     *
     * A missing file and an empty document (no content, or comments only)
     * yield `[]`: there is nothing to load. Every other failure is fatal and
     * surfaces as `InvalidConfigurationException`, never as `[]`:
     * - a path that exists but is not a readable regular file (permissions,
     *   a directory, a broken mount): booting on defaults would hide the fault;
     * - malformed YAML (raised from the warning-to-exception error handler
     *   below) or a document whose root is not a map.
     *
     * @throws InvalidConfigurationException on an unreadable file, malformed YAML or a non-map document.
     */
    #[\Override]
    public function parseFile(string $path): array
    {
        if (ini_get('yaml.decode_php') === '1') {
            throw new \RuntimeException('Security Warning: "yaml.decode_php" is enabled in php.ini. '
            . 'Please set it to 0 to prevent object injection attacks.');
        }

        if (!file_exists($path)) {
            return [];
        }

        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidConfigurationException(sprintf(
                'Configuration path "%s" exists but is not a readable file.',
                $path,
            ));
        }

        set_error_handler(static function (int $severity, string $message): never {
            throw new InvalidConfigurationException($message, $severity);
        });

        try {
            $config = yaml_parse_file(filename: $path);
        } finally {
            restore_error_handler();
        }

        if (null === $config) {
            return [];
        }

        if (!is_array($config)) {
            throw new InvalidConfigurationException(sprintf(
                'Configuration file "%s" must be a map at its root, got "%s".',
                $path,
                gettype($config),
            ));
        }

        return $config;
    }
}
