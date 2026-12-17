<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Validator\Eurid;

use Eppresso\Command\Eurid\EuridKeygroupCreate;
use Eppresso\Command\Eurid\EuridKeygroupUpdate;
use Eppresso\Command\Eurid\EuridNsgroupCreate;
use Eppresso\Command\Eurid\EuridNsgroupUpdate;
use Eppresso\Model\SecDns\KeyData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * EURid name server and key group rules, Registration Guidelines Part 2 (June 2026), §7.3.2,
 * §7.5.2, §8.4.2 and §8.6.2.
 */
final class EuridGroupValidatorTest extends TestCase
{
    public function testValidGroupsAreAccepted(): void
    {
        new EuridNsgroupCreate('nsg-1.a', ['ns1.example.eu', 'ns.пример.eu']);
        new EuridNsgroupUpdate('old_group', []);
        new EuridKeygroupCreate('kg-1', [new KeyData(257, 3, 13, 'AwEAAQ==')]);
        new EuridKeygroupUpdate('kg-1');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{\Closure(): mixed, string}>
     */
    public static function invalidGroups(): iterable
    {
        yield 'upper case' => [static fn () => new EuridNsgroupCreate('NSG'), 'from a-z, 0-9'];
        yield 'underscore in a new group' => [static fn () => new EuridNsgroupCreate('nsg_1'), 'from a-z, 0-9'];
        yield 'only dots' => [static fn () => new EuridKeygroupCreate('...'), 'not only dots'];
        yield '51 characters' => [static fn () => new EuridNsgroupCreate(str_repeat('a', 51)), '1-50 characters'];
        yield 'accent in an update' => [static fn () => new EuridNsgroupUpdate('café', []), '"café"'];
        yield 'ten name servers' => [
            static fn () => new EuridNsgroupCreate('nsg', array_map(
                static fn (int $i): string => sprintf('ns%d.example.eu', $i),
                range(1, 10),
            )),
            'at most 9 name servers',
        ];
        yield 'short name server' => [static fn () => new EuridNsgroupCreate('nsg', ['a.b']), '4-255 characters'];
        yield 'duplicate name server' => [
            static fn () => new EuridNsgroupUpdate('nsg', ['ns1.example.eu', 'NS1.example.eu']),
            'listed twice (2308)',
        ];
        yield 'five keys' => [
            static fn () => new EuridKeygroupCreate('kg', array_map(
                static fn (int $i): KeyData => new KeyData(257, 3, 13, base64_encode('key' . $i)),
                range(1, 5),
            )),
            'key group create: at most 4 DNSSEC keys',
        ];
        yield 'key algorithm 12' => [
            static fn () => new EuridKeygroupUpdate('kg', [new KeyData(257, 3, 12, 'AwEAAQ==')]),
            'key group update: algorithm 12',
        ];
    }

    /**
     * @param \Closure(): mixed $build
     */
    #[DataProvider('invalidGroups')]
    public function testInvalidGroupsAreRejected(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }
}
