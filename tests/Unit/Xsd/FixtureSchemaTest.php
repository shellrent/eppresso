<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xsd;

use Eppresso\Tests\Support\Xsd\AssertsEppXml;
use Eppresso\Tests\Support\Xsd\EppSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every XML fixture must be valid against the schemas of its registry.
 */
final class FixtureSchemaTest extends TestCase
{
    use AssertsEppXml;

    private const array SCHEMA_BY_DIRECTORY = [
        'rfc'    => EppSchema::Rfc,
        'it'     => EppSchema::RegistroIt,
        'eurid'  => EppSchema::Eurid,
        'it-com' => EppSchema::Rfc,
    ];


    /**
     * Official examples that reproduce how a registry server actually answers, even where it
     * deviates from the RFC schemas. The client must parse them, so they are kept verbatim
     * and excluded from validation.
     */
    private const array REGISTRY_DEVIATIONS = [
        'eurid/error-syntax-response.xml'           => 'extValue without value',
        'it-com/domain-check-fee-response.xml'      => 'empty svTRID',
        'it-com/domain-create-fee-response.xml'     => 'empty svTRID',
        'it-com/domain-create-sunrise-response.xml' => 'empty svTRID',
        'it-com/domain-info-secdns-response.xml'    =>
            'empty svTRID, numeric roid, contact IDs longer than 16 characters',
        'it-com/login-loginsec-response.xml'        => 'empty svTRID',
        'it-com/domain-check-fee-unavailable-response.xml' => 'empty svTRID',
        'it-com/domain-check-launch-claims-response.xml'   => 'empty svTRID',
        'it-com/domain-create-launch-sunrise-response.xml' => 'empty svTRID',
        'it-com/domain-create-launch-sunrise-request.xml'  => 'registrant ID longer than 16 characters',
        'it-com/poll-req-transfer-response.xml'            => 'empty svTRID, trnData without acID and acDate',
        'it-com/contact-check-request.xml'                 => 'contact ID longer than 16 characters',
        'it-com/contact-check-available-response.xml'      => 'empty svTRID, contact ID longer than 16 characters',
        'it-com/contact-check-unavailable-response.xml'    => 'empty svTRID, contact ID longer than 16 characters',
        'it-com/contact-info-request.xml'                  => 'contact ID longer than 16 characters',
        'it-com/contact-info-response.xml'                 =>
            'empty svTRID, contact ID longer than 16 characters, no roid, clID, crID and crDate',
        'it-com/contact-create-response.xml'               => 'empty svTRID, contact ID longer than 16 characters',
        'it-com/contact-update-response.xml'               => 'empty svTRID',
        'it-com/host-check-available-response.xml'         => 'empty svTRID',
        'it-com/host-check-unavailable-response.xml'       => 'empty svTRID',
        'it-com/host-create-response.xml'                  => 'empty svTRID',
        'it-com/host-delete-response.xml'                  => 'empty svTRID',
        'it-com/host-info-response.xml'                    => 'empty svTRID, numeric roid',
        'it-com/host-update-response.xml'                  => 'empty svTRID',
        'it-com/domain-create-launch-claims-request.xml'   => 'registrant ID longer than 16 characters',
    ];

    /**
     * @return iterable<string, array{string, EppSchema}>
     */
    public static function fixtures(): iterable
    {
        foreach (self::allFixtures() as $name => $case) {
            if (!array_key_exists($name, self::REGISTRY_DEVIATIONS)) {
                yield $name => $case;
            }
        }
    }

    /**
     * @return iterable<string, array{string, EppSchema, string}>
     */
    public static function registryDeviationFixtures(): iterable
    {
        foreach (self::allFixtures() as $name => [$path, $schema]) {
            if (array_key_exists($name, self::REGISTRY_DEVIATIONS)) {
                yield $name => [$path, $schema, self::REGISTRY_DEVIATIONS[$name]];
            }
        }
    }


    #[DataProvider('fixtures')]
    public function testFixtureIsValidAgainstRegistrySchemas(string $path, EppSchema $schema): void
    {
        $xml = file_get_contents($path);
        self::assertIsString($xml);

        self::assertValidEppXml($xml, $schema);
    }


    /**
     * Fails when a registry fixes the deviation, so that the exclusion is removed.
     */
    #[DataProvider('registryDeviationFixtures')]
    public function testRegistryDeviationFixtureIsStillInvalid(string $path, EppSchema $schema, string $deviation): void
    {
        $xml = file_get_contents($path);
        self::assertIsString($xml);

        self::assertNotSame(
            [],
            self::eppSchemaErrors($xml, $schema),
            'No longer deviates (' . $deviation . '): validate it.',
        );
    }

    public function testEveryFixtureDirectoryHasASchema(): void
    {
        $directories = array_map('basename', glob(dirname(__DIR__, 2) . '/fixtures/xml/*', GLOB_ONLYDIR) ?: []);

        self::assertEqualsCanonicalizing(array_keys(self::SCHEMA_BY_DIRECTORY), $directories);
    }

    /**
     * @return array<string, array{string, EppSchema}>
     */
    private static function allFixtures(): array
    {
        $root     = dirname(__DIR__, 2) . '/fixtures/xml';
        $fixtures = [];

        foreach (self::SCHEMA_BY_DIRECTORY as $directory => $schema) {
            foreach (glob($root . '/' . $directory . '/*.xml') ?: [] as $path) {
                $fixtures[$directory . '/' . basename($path)] = [$path, $schema];
            }
        }

        return $fixtures;
    }
}
