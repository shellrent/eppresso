<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\AbstractEppClient;
use Eppresso\Client\RegistroItClient;
use Eppresso\Client\RegistroItDeletedClient;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Command\It\ItDomainTransfer;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Command\Session\Poll;
use Eppresso\Enum\PollOp;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Response\ResponseInterface;
use Eppresso\Session\FileSessionStore;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * epp-deleted.nic.it, Technical Guidelines v4.0 §3.1.3.
 */
final class ItDeletedServerTest extends TestCase
{
    private const string NORMAL  = 'https://epp.nic.it';
    private const string DELETED = 'https://epp-deleted.nic.it';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/eppresso-deleted-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/{,.}*', GLOB_BRACE) ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->directory);
    }

    private static function fixture(string $name): Response
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $name);
        self::assertIsString($xml);

        return new Response(200, [], $xml);
    }

    /**
     * @template T of AbstractEppClient
     * @param class-string<T>                                                $class
     * @param list<Response>                                                 $responses
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     * @return T
     */
    private function client(string $class, string $baseUrl, array $responses, array &$history = []): AbstractEppClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));

        return new $class(
            baseUrl:      $baseUrl,
            login:        'REGISTRAR-REG',
            password:     'secret123',
            sessionStore: FileSessionStore::forEndpoint($this->directory, $baseUrl, 'REGISTRAR-REG'),
            httpClient:   new Client(['handler' => $stack, 'http_errors' => false]),
        );
    }

    private static function domain(): ItDomainCreateData
    {
        return new ItDomainCreateData(new DomainCreateData(
            name:        'esempio.it',
            period:      new Period(1),
            nameservers: [new Nameserver('ns1.esempio.it', [new HostAddress('192.0.2.1')]), 'ns.example.net'],
            registrant:  'mr0001',
            authInfo:    '22fooBAR',
        ));
    }

    public function testDeletedDomainIsRegisteredWithoutTouchingTheEppNicItSession(): void
    {
        $normalHistory = [];
        $normal        = $this->client(RegistroItClient::class, self::NORMAL, [
            self::fixture('it/login-response.xml'),
            self::fixture('rfc/domain-check-response.xml'),
            self::fixture('rfc/domain-check-response.xml'),
        ], $normalHistory);
        $normal->domainCheck(['esempio.it']);
        $normalSession = $normal->getSessionState();

        $deletedHistory = [];
        $deleted        = $this->client(RegistroItDeletedClient::class, self::DELETED, [
            self::fixture('it/login-response.xml'),
            self::fixture('it/domain-create-response.xml'),
        ], $deletedHistory);
        $created = $deleted->domainCreate(self::domain());

        self::assertSame('esempio.it', $created->name);
        self::assertSame('epp-deleted.nic.it', $deletedHistory[1]['request']->getUri()->getHost());
        self::assertStringContainsString('<domain:create', (string) $deletedHistory[1]['request']->getBody());
        self::assertSame(1, $deleted->getSessionState()->generation);

        // The epp.nic.it session is unchanged and still used without a new login.
        self::assertEquals($normalSession, $normal->getSessionState());
        $normal->domainCheck(['esempio.it']);
        self::assertCount(3, $normalHistory, 'Login, check, check: no new login.');
        self::assertSame(1, $normal->getSessionState()->generation);
        self::assertCount(2, glob($this->directory . '/eppresso-session-*.json') ?: []);
    }

    /**
     * @return iterable<string, array{CommandInterface<ResponseInterface>}>
     */
    public static function rejectedCommands(): iterable
    {
        yield 'domain update' => [new ItDomainUpdate(ItDomainUpdateData::authInfo('esempio.it', 'NEW2BARfoo'))];
        yield 'domain delete' => [new DomainDelete('esempio.it')];
        yield 'domain transfer' => [new ItDomainTransfer(ItDomainTransferData::query('esempio.it'))];
        yield 'contact check' => [new ContactCheck(['mr0001'])];
        yield 'contact info' => [new ContactInfo('mr0001')];
        yield 'poll' => [new Poll(PollOp::Req)];
    }

    /**
     * @param CommandInterface<ResponseInterface> $command
     */
    #[DataProvider('rejectedCommands')]
    public function testCommandsNotAcceptedByTheServerAreRejectedBeforeSending(CommandInterface $command): void
    {
        $history = [];
        $client  = $this->client(RegistroItDeletedClient::class, self::DELETED, [], $history);

        try {
            $client->execute($command);
            self::fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('epp-deleted.nic.it', $e->getMessage());
            self::assertStringContainsString('4007', $e->getMessage());
        }

        self::assertSame([], $history);
    }

    public function testGenericDomainCheckAndInfoAreAccepted(): void
    {
        $client = $this->client(RegistroItDeletedClient::class, self::DELETED, [
            self::fixture('it/login-response.xml'),
            self::fixture('rfc/domain-check-response.xml'),
            self::fixture('it/domain-info-response.xml'),
        ]);

        self::assertSame(1000, $client->execute(new DomainCheck(['esempio.it']))->getResultCode());
        self::assertSame(1000, $client->execute(new DomainInfo('esempio.it'))->getResultCode());
    }

    public function testDeletedServerExposesOnlyItsOperations(): void
    {
        $methods = array_map(
            static fn (\ReflectionMethod $m) => $m->getName(),
            array_filter(
                (new \ReflectionClass(RegistroItDeletedClient::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
                static fn (\ReflectionMethod $m) => !$m->isConstructor()
                    && $m->getDeclaringClass()->getName() === RegistroItDeletedClient::class,
            ),
        );

        self::assertEqualsCanonicalizing(
            ['domainCheck', 'domainInfo', 'domainCreate', 'contactCreate', 'contactUpdate'],
            array_values($methods),
        );
    }
}
