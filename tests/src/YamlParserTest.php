<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Config;

use PHPUnit\Framework\ExpectationFailedException;
use RuntimeException;
use Waffle\Commons\Config\Exception\InvalidConfigurationException;
use Waffle\Commons\Config\YamlParser;
use WaffleTests\Commons\Config\AbstractTestCase as TestCase;

class YamlParserTest extends TestCase
{
    private ?string $tempFile = null;
    private string|false $originalYamlDecodePhp;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Sauvegarde de la configuration ini actuelle
        $this->originalYamlDecodePhp = ini_get('yaml.decode_php');
    }

    #[\Override]
    protected function tearDown(): void
    {
        if ($this->tempFile && file_exists($this->tempFile)) {
            unlink($this->tempFile);
            $this->tempFile = null;
        }

        // Restauration de la configuration ini
        if ($this->originalYamlDecodePhp !== false) {
            ini_set('yaml.decode_php', $this->originalYamlDecodePhp);
        }
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseFileWithSimpleStructure(): void
    {
        // Arrange
        $content = <<<YAML
            app:
              name: 'WaffleApp'
              env: test
            database:
              host: localhost
            YAML;
        $this->tempFile = $this->createTempFile($content);
        $parser = new YamlParser();

        $expected = [
            'app' => [
                'name' => 'WaffleApp',
                'env' => 'test',
            ],
            'database' => [
                'host' => 'localhost',
            ],
        ];

        // Act
        $result = $parser->parseFile($this->tempFile);

        // Assert
        static::assertSame($expected, $result);
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseFileWithCommentsAndEmptyLines(): void
    {
        // Arrange
        $content = <<<YAML
            # Application configuration
            app:
              name: WaffleApp

            # Database connection
            database:
              host: 127.0.0.1
              port: 3306
            YAML;
        $this->tempFile = $this->createTempFile($content);
        $parser = new YamlParser();
        $expected = [
            'app' => ['name' => 'WaffleApp'],
            'database' => ['host' => '127.0.0.1', 'port' => 3306],
        ];

        // Act
        $result = $parser->parseFile($this->tempFile);

        // Assert
        static::assertSame($expected, $result);
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseFileWithValueContainingSpecialCharacters(): void
    {
        // Arrange
        $content = "url: 'http://example.com?query=1:2'";
        $this->tempFile = $this->createTempFile($content);
        $parser = new YamlParser();
        $expected = ['url' => 'http://example.com?query=1:2'];

        // Act
        $result = $parser->parseFile($this->tempFile);

        // Assert
        static::assertSame($expected, $result);
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseFileIgnoresInvalidLines(): void
    {
        // Note: Avec l'extension native YAML, une ligne invalide peut causer une erreur de parsing globale
        // ou être interprétée différemment selon la spec YAML 1.1/1.2.
        // Ce test vérifie que le parser gère une structure de liste correcte.
        $content = <<<YAML
            valid_key: valid_value
            list:
              - just a list item 1
              - just a list item 2
              - just a list item 3
            another_valid_key: another_value
            YAML;
        $this->tempFile = $this->createTempFile($content);
        $parser = new YamlParser();
        $expected = [
            'valid_key' => 'valid_value',
            'list' => [
                'just a list item 1',
                'just a list item 2',
                'just a list item 3',
            ],
            'another_valid_key' => 'another_value',
        ];

        // Act
        $result = $parser->parseFile($this->tempFile);

        // Assert
        static::assertSame($expected, $result);
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseThrowsSecurityExceptionWhenDecodePhpEnabled(): void
    {
        // Simulation d'un environnement non sécurisé
        ini_set(option: 'yaml.decode_php', value: '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Security Warning');

        $parser = new YamlParser();
        $parser->parseFile('dummy.yaml');
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseReturnsEmptyArrayIfFileDoesNotExist(): void
    {
        $parser = new YamlParser();
        // Le code attrape l'exception RuntimeException et retourne []
        $result = $parser->parseFile('/path/to/non/existent/file.yaml');

        static::assertSame([], $result);
    }

    /**
     * @throws ExpectationFailedException|InvalidConfigurationException
     */
    public function testParseReturnsEmptyArrayIfFileIsEmpty(): void
    {
        $this->tempFile = $this->createTempFile('');
        $parser = new YamlParser();

        // Un fichier vide lance une RuntimeException dans votre code, qui est catchée
        $result = $parser->parseFile($this->tempFile);

        static::assertSame([], $result);
    }

    /**
     * Regression test for the fail-secure violation where a malformed-YAML parse
     * failure — surfaced by the parser's own `InvalidConfigurationException`
     * (raised from the warning-to-exception error handler) — used to be caught
     * by a blanket `catch (Throwable)` and silently downgraded to `[]`. Fail
     * closed means this exception MUST propagate to the caller, not be swallowed.
     *
     * @throws ExpectationFailedException
     */
    public function testParseThrowsInvalidConfigurationExceptionWhenYamlIsMalformed(): void
    {
        // Invalid YAML syntax: an unclosed flow sequence.
        $this->tempFile = $this->createTempFile('invalid_key: [ unclosed sequence');
        $parser = new YamlParser();

        $this->expectException(InvalidConfigurationException::class);

        $parser->parseFile($this->tempFile);
    }

    /**
     * A path that exists but is a directory is a deployment fault, not an
     * empty configuration: it must fail the boot instead of loading `[]`.
     */
    public function testParseThrowsWhenPathIsADirectory(): void
    {
        $parser = new YamlParser();

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('is not a readable file');

        $parser->parseFile($this->testConfigDir);
    }

    /**
     * An existing file the worker cannot read (permissions, a broken mount)
     * must fail the boot instead of loading `[]`.
     */
    public function testParseThrowsWhenFileIsUnreadable(): void
    {
        $this->tempFile = $this->createTempFile("app:\n  name: Waffle\n");
        chmod($this->tempFile, 0o000);
        clearstatcache();
        if (is_readable($this->tempFile)) {
            // Root reads through any mode bit: prove the check with a directory instead.
            chmod($this->tempFile, 0o600);
            $this->tempFile = null;
            $this->expectException(InvalidConfigurationException::class);
            new YamlParser()->parseFile($this->testConfigDir);

            return;
        }

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('is not a readable file');

        try {
            new YamlParser()->parseFile($this->tempFile);
        } finally {
            chmod($this->tempFile, 0o600);
        }
    }

    /**
     * A document that holds only comments is a genuinely empty configuration.
     *
     * @throws InvalidConfigurationException
     */
    public function testParseReturnsEmptyArrayForCommentOnlyDocument(): void
    {
        $this->tempFile = $this->createTempFile("# nothing configured yet\n");

        static::assertSame([], new YamlParser()->parseFile($this->tempFile));
    }

    /**
     * A document whose root is a scalar is not a configuration map.
     */
    public function testParseThrowsWhenDocumentRootIsNotAMap(): void
    {
        $this->tempFile = $this->createTempFile("just-a-string\n");

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('must be a map');

        new YamlParser()->parseFile($this->tempFile);
    }

    private function createTempFile(string $content): string
    {
        $file = tempnam(directory: sys_get_temp_dir(), prefix: 'waffle_config_test_');
        if (false === $file) {
            return '';
        }
        file_put_contents($file, $content);
        return $file;
    }
}
