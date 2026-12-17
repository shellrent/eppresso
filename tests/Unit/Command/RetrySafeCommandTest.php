<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactTransfer;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainTransferData;
use Eppresso\Command\Eurid\EuridDnsQualityInfo;
use Eppresso\Command\Eurid\EuridDnssecEligibilityInfo;
use Eppresso\Command\Eurid\EuridDomainInfo;
use Eppresso\Command\Eurid\EuridDomainTransfer;
use Eppresso\Command\Eurid\EuridKeygroupCheck;
use Eppresso\Command\Eurid\EuridKeygroupCreate;
use Eppresso\Command\Eurid\EuridKeygroupInfo;
use Eppresso\Command\Eurid\EuridNsgroupCheck;
use Eppresso\Command\Eurid\EuridNsgroupCreate;
use Eppresso\Command\Eurid\EuridNsgroupInfo;
use Eppresso\Command\Eurid\EuridRegistrarFinanceInfo;
use Eppresso\Command\Eurid\EuridRegistrarHitPointsInfo;
use Eppresso\Command\Eurid\EuridRegistrationLimitInfo;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Command\It\ItDomainTransfer;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Command\ItCom\ItComDomainInfo;
use Eppresso\Command\ItCom\ItComDomainTransfer;
use Eppresso\Command\Session\Poll;
use Eppresso\Enum\Eurid\EuridTransferCodeAction;
use Eppresso\Enum\PollOp;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\ResponseInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Only commands that change nothing on the registry may be sent again when their outcome is
 * unknown (ADR 0001).
 */
final class RetrySafeCommandTest extends TestCase
{
    /** Commands that override isRetrySafe(); every other command keeps the default (false). */
    private const array OVERRIDING = [
        ContactCheck::class,
        ContactInfo::class,
        ContactTransfer::class,
        DomainCheck::class,
        DomainInfo::class,
        DomainTransfer::class,
        EuridDnsQualityInfo::class,
        EuridDnssecEligibilityInfo::class,
        EuridDomainInfo::class,
        EuridDomainTransfer::class,
        EuridKeygroupCheck::class,
        EuridKeygroupInfo::class,
        EuridNsgroupCheck::class,
        EuridNsgroupInfo::class,
        EuridRegistrarFinanceInfo::class,
        EuridRegistrarHitPointsInfo::class,
        EuridRegistrationLimitInfo::class,
        HostCheck::class,
        HostInfo::class,
        ItDomainInfo::class,
        ItDomainTransfer::class,
        ItComDomainCheck::class,
        ItComDomainInfo::class,
        ItComDomainTransfer::class,
        Poll::class,
    ];

    /**
     * @return iterable<string, array{CommandInterface<ResponseInterface>, bool}>
     */
    public static function commands(): iterable
    {
        yield 'domain:check' => [new DomainCheck(['example.com']), true];
        yield 'domain:info' => [new DomainInfo('example.com'), true];
        yield 'contact:check' => [new ContactCheck(['c1']), true];
        yield 'contact:info' => [new ContactInfo('c1'), true];
        yield 'host:check' => [new HostCheck(['ns1.example.com']), true];
        yield 'host:info' => [new HostInfo('ns1.example.com'), true];
        yield '.it domain:info with Registrant' => [new ItDomainInfo('esempio.it', '22fooBAR', true), true];
        yield '.it transfer query' => [new ItDomainTransfer(ItDomainTransferData::query('esempio.it')), true];
        yield '.it transfer request' => [
            new ItDomainTransfer(ItDomainTransferData::request('esempio.it', '22fooBAR')),
            false,
        ];
        yield 'EURid domain:info' => [new EuridDomainInfo('example.eu'), true];
        yield 'EURid domain:info with a transfer code' => [new EuridDomainInfo('example.eu', 'XXXX-1234'), true];
        yield 'EURid transfer code request' => [
            new EuridDomainInfo('example.eu', transferCode: EuridTransferCodeAction::Request),
            false,
        ];
        yield 'EURid transfer code cancel' => [
            new EuridDomainInfo('example.eu', transferCode: EuridTransferCodeAction::Cancel),
            false,
        ];
        yield 'EURid transfer query' => [new EuridDomainTransfer(EuridDomainTransferData::query('example.eu')), true];
        yield 'EURid transfer request' => [
            new EuridDomainTransfer(EuridDomainTransferData::request('example.eu', 'XXXX-1234', 'c1', 'c2', ['c3'])),
            false,
        ];
        yield 'EURid registrar finance' => [new EuridRegistrarFinanceInfo(), true];
        yield 'EURid hit points' => [new EuridRegistrarHitPointsInfo(), true];
        yield 'EURid registration limit' => [new EuridRegistrationLimitInfo(), true];
        yield 'EURid dnsQuality' => [new EuridDnsQualityInfo('example.eu'), true];
        yield 'EURid DNSSEC eligibility' => [new EuridDnssecEligibilityInfo('example.eu'), true];
        yield 'EURid nsgroup check' => [new EuridNsgroupCheck(['nsg-1']), true];
        yield 'EURid nsgroup info' => [new EuridNsgroupInfo('nsg-1'), true];
        yield 'EURid nsgroup create' => [new EuridNsgroupCreate('nsg-1'), false];
        yield 'EURid keygroup check' => [new EuridKeygroupCheck(['kg-1']), true];
        yield 'EURid keygroup info' => [new EuridKeygroupInfo('kg-1'), true];
        yield 'EURid keygroup create' => [new EuridKeygroupCreate('kg-1'), false];
        yield '.it.com domain:check' => [new ItComDomainCheck(new ItComDomainCheckData(['example.it.com'])), true];
        yield 'poll req' => [new Poll(PollOp::Req), true];
        yield 'poll ack' => [new Poll(PollOp::Ack, '12345'), false];
        yield 'transfer query' => [new DomainTransfer(new DomainTransferData('example.com', TransferOp::Query)), true];
        yield 'transfer request' => [
            new DomainTransfer(new DomainTransferData('example.com', TransferOp::Request, authInfo: 'Abc-1234')),
            false,
        ];
        yield '.it.com transfer query' => [self::itComTransfer(TransferOp::Query), true];
        yield 'contact transfer query' => [new ContactTransfer('sh8013', TransferOp::Query), true];
        yield 'contact transfer request' => [new ContactTransfer('sh8013', TransferOp::Request, '2fooBAR'), false];
        yield '.it.com transfer approve' => [self::itComTransfer(TransferOp::Approve), false];
    }

    private static function itComTransfer(TransferOp $op): ItComDomainTransfer
    {
        return new ItComDomainTransfer(new ItComDomainTransferData(new DomainTransferData('a.it.com', $op)));
    }

    /**
     * @param CommandInterface<ResponseInterface> $command
     */
    #[DataProvider('commands')]
    public function testRetrySafety(CommandInterface $command, bool $retrySafe): void
    {
        self::assertSame($retrySafe, $command->isRetrySafe());
    }

    public function testEveryOtherCommandIsNotRetrySafe(): void
    {
        $root  = dirname(__DIR__, 3) . '/src/Command';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $class = 'Eppresso\\Command\\' . str_replace(
                ['/', '.php'],
                ['\\', ''],
                substr($file->getPathname(), strlen($root) + 1),
            );
            if (!class_exists($class) || !is_subclass_of($class, AbstractCommand::class)) {
                continue;
            }

            $declaredBy = (new \ReflectionMethod($class, 'isRetrySafe'))->getDeclaringClass()->getName();
            self::assertSame(
                in_array($class, self::OVERRIDING, true),
                $declaredBy === $class,
                "{$class}: only commands that change nothing may override isRetrySafe().",
            );
        }
    }
}
