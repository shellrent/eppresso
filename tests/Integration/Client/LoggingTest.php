<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Client\EppConnection;
use Eppresso\Client\Profile\RfcProfile;
use Eppresso\Client\RegistroItClient;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Log\Redactor;
use Eppresso\Response\ResponseMeta;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Session\InMemorySessionStore;
use Eppresso\Session\SessionState;
use Eppresso\Tests\Support\Log\ArrayLogger;
use Eppresso\Xml\XmlParser;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * PSR-3 records of the clients: levels, structured context and redaction.
 */
final class LoggingTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';
    private const string PASSWORD = 'p&ss<w>rd-7';

    private ArrayLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new ArrayLogger();
    }

    public function testEveryCommandIsLoggedWithStructuredContextAndNoSecrets(): void
    {
        $client = $this->client([self::login(), self::fixture('rfc/domain-info-response.xml')]);

        $client->domainInfo('example.com', authInfo: 'Domain-Auth-9');

        $exchanges = $this->logger->at(LogLevel::DEBUG);
        self::assertCount(2, $exchanges);
        $context = $exchanges[1]['context'];
        self::assertSame('EPP exchange', $exchanges[1]['message']);
        self::assertSame('rfc', $context['registry']);
        self::assertSame('https://epp.test.example', $context['endpoint']);
        self::assertSame('domain:info', $context['command']);
        self::assertSame('54322-XYZ', $context['svTRID']);
        self::assertIsString($context['clTRID']);
        self::assertSame(1000, $context['resultCode']);
        self::assertIsInt($context['durationMs']);
        self::assertSame(200, $context['httpStatus']);
        self::assertIsString($context['request']);
        self::assertStringContainsString('<domain:name', $context['request']);
        self::assertSame('login', $exchanges[0]['context']['command']);

        $dump = $this->logger->dump();
        foreach (['p&ss', 'p&amp;ss', 'Domain-Auth-9', '2fooBAR', 'JSESSIONID=S', 'url-secret'] as $secret) {
            self::assertStringNotContainsString($secret, $dump);
        }
    }

    public function testLoginAndLogoutAreInfoRecords(): void
    {
        $client = $this->client([self::login(), self::fixture('rfc/domain-check-response.xml'), self::eppResult(1500)]);

        $client->domainCheck(['example.com']);
        $client->logout();

        $info = $this->logger->at(LogLevel::INFO);
        self::assertSame(['EPP login', 'EPP logout'], array_column($info, 'message'));
        self::assertSame('no session', $info[0]['context']['trigger']);
        self::assertSame(1, $info[0]['context']['session']);
        self::assertSame(1000, $info[0]['context']['resultCode']);
        self::assertSame('logout', $info[1]['context']['command']);
        self::assertSame(1500, $info[1]['context']['resultCode']);
        self::assertSame('sv-1500', $info[1]['context']['svTRID']);
    }

    public function testNewLoginsSayWhy(): void
    {
        $store = new InMemorySessionStore();
        $store->save(SessionState::loggedIn(4, time() - 3600, new CookieJar()));
        $client = $this->client([
            self::login(),                                  // the stored session is idle
            self::fixture('rfc/domain-check-response.xml'),
            self::eppResult(2002, 4015),                       // the server ended the session
            self::login(),
            self::fixture('rfc/domain-check-response.xml'),
            self::fixture('rfc/logout-response.xml'),       // explicit: the open session is closed first
            self::login(),
        ], RegistroItClient::class, $store);

        $client->domainCheck(['esempio.it']);
        $client->domainCheck(['esempio.it']);
        $client->login();

        self::assertSame(
            [['session idle', 5], ['session not open', 6], ['EPP logout', 6], ['explicit', 7]],
            array_map(
                static fn (array $r): array => [$r['context']['trigger'] ?? $r['message'], $r['context']['session']],
                $this->logger->at(LogLevel::INFO),
            ),
        );
        self::assertSame('registro.it', $this->logger->at(LogLevel::INFO)[0]['context']['registry']);
    }

    public function testPasswordChangeIsLoggedWithoutPasswords(): void
    {
        $client = $this->client([self::login()]);

        $client->changePassword('New-pass-2026');

        $info = $this->logger->at(LogLevel::INFO);
        self::assertSame('EPP password changed', $info[0]['message']);
        self::assertSame('password change', $info[0]['context']['trigger']);
        $request = $this->logger->at(LogLevel::DEBUG)[0]['context']['request'];
        self::assertIsString($request);
        self::assertStringContainsString('<newPW>[redacted]</newPW>', $request);
        self::assertStringNotContainsString('New-pass-2026', $this->logger->dump());
    }

    public function testSessionClosedByTheServerIsAnInfoRecord(): void
    {
        $client = $this->client([self::login(), self::eppResult(2500)]);

        try {
            $client->domainCheck(['example.com']);
        } catch (\Eppresso\Exception\EppCommandException) {
        }

        self::assertSame('EPP session closed by the server', $this->logger->at(LogLevel::INFO)[1]['message']);
        self::assertSame(2500, $this->logger->at(LogLevel::INFO)[1]['context']['resultCode']);
    }

    public function testLoginWarningsAreWarningRecords(): void
    {
        $profile = new class extends RfcProfile {
            public function parseLoginResponse(XmlParser $parser): LoginResponse
            {
                return new readonly class (ResponseMeta::fromXmlParser($parser)) extends LoginResponse {
                    public function warnings(): array
                    {
                        return ['The password expires in 5 days'];
                    }
                };
            }
        };
        $connection = EppConnection::overHttp(
            profile:    $profile,
            baseUrl:    'https://epp.test.example',
            login:      'registrar',
            password:   self::PASSWORD,
            httpClient: self::http([self::login()]),
            logger:     $this->logger,
        );

        $connection->login();

        $warnings = $this->logger->at(LogLevel::WARNING);
        self::assertSame('The password expires in 5 days', $warnings[0]['message']);
        self::assertSame('login', $warnings[0]['context']['command']);
    }

    public function testTransportErrorsAreErrorRecords(): void
    {
        $refused = new ConnectException('Connection refused', new Request('POST', 'https://epp.test.example'));
        $client  = $this->client([$refused]);

        try {
            $client->hello();
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException) {
        }

        $error = $this->logger->at(LogLevel::ERROR)[0];
        self::assertSame('EPP request failed: Connection refused', $error['message']);
        self::assertSame('hello', $error['context']['command']);
        self::assertSame(ConnectException::class, $error['context']['exception']);
    }

    public function testHttpErrorsKeepARedactedBody(): void
    {
        $client = $this->client([new Response(500, [], '<html><pw>leaked</pw> Internal error</html>')]);

        try {
            $client->login();
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException) {
        }

        $error = $this->logger->at(LogLevel::ERROR)[0];
        self::assertSame('EPP server returned HTTP 500', $error['message']);
        self::assertSame(500, $error['context']['httpStatus']);
        self::assertIsString($error['context']['responseBody']);
        self::assertStringContainsString('Internal error', $error['context']['responseBody']);
        self::assertStringNotContainsString('leaked', $this->logger->dump());
    }

    public function testParseErrorsAreErrorRecords(): void
    {
        $client = $this->client([new Response(200, [], '<epp><response>')]);

        try {
            $client->login();
            self::fail('EppParseException expected.');
        } catch (EppParseException) {
        }

        $error = $this->logger->at(LogLevel::ERROR)[0];
        self::assertStringStartsWith('Failed to parse EPP XML response', $error['message']);
        self::assertSame('login', $error['context']['command']);
    }

    public function testPersonalDataIsMaskedOnRequest(): void
    {
        $client = $this->client(
            [self::login(), self::fixture('rfc/contact-info-response.xml')],
            redactor: new Redactor(maskPersonalData: true),
        );

        $client->contactInfo('sh8013');

        $dump = $this->logger->dump();
        foreach (['John Doe', 'jdoe@example.com', '+1.7035555555', '2fooBAR'] as $personal) {
            self::assertStringNotContainsString($personal, $dump);
        }
        self::assertStringContainsString('sh8013', $dump);
    }

    public function testAFailingLoggerDoesNotInterruptCommands(): void
    {
        $errorLog = (string) tempnam(sys_get_temp_dir(), 'eppresso-php-errors-');
        $previous = ini_set('error_log', $errorLog);
        $failing  = new ArrayLogger(failWith: new \RuntimeException('disk full'));

        try {
            $client = $this->client([self::login(), self::fixture('rfc/domain-check-response.xml')], logger: $failing);
            $response = $client->domainCheck(['example.com']);

            self::assertSame(1000, $response->resultCode);
            self::assertStringContainsString(
                'eppresso: the logger failed: RuntimeException: disk full',
                (string) file_get_contents($errorLog),
            );
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
            @unlink($errorLog);
        }
    }

    /**
     * @template T of EppClient|RegistroItClient
     * @param list<Response|\Throwable> $responses
     * @param class-string<T>           $clientClass
     * @return T
     */
    private function client(
        array $responses,
        string $clientClass = EppClient::class,
        ?InMemorySessionStore $store = null,
        ?Redactor $redactor = null,
        ?LoggerInterface $logger = null,
    ): EppClient|RegistroItClient {
        return new $clientClass(
            baseUrl:      'https://user:url-secret@epp.test.example',
            login:        'registrar',
            password:     self::PASSWORD,
            sessionStore: $store,
            httpClient:   self::http($responses),
            logger:       $logger ?? $this->logger,
            redactor:     $redactor,
        );
    }

    /**
     * @param list<Response|\Throwable> $responses
     */
    private static function http(array $responses): Client
    {
        return new Client(['handler' => HandlerStack::create(new MockHandler($responses)), 'http_errors' => false]);
    }

    private static function fixture(string $name): Response
    {
        return new Response(200, [], (string) file_get_contents(self::FIXTURES . $name));
    }

    private static function login(): Response
    {
        return self::eppResult(1000);
    }

    private static function eppResult(int $code, ?int $reasonCode = null): Response
    {
        $extValue = $reasonCode === null ? '' : '<extValue><value><extepp:reasonCode '
            . 'xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">' . $reasonCode
            . '</extepp:reasonCode></value><reason>reason</reason></extValue>';

        return new Response(200, ['Set-Cookie' => 'JSESSIONID=S' . random_int(100, 999) . '; Path=/'], sprintf(
            '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="%d"><msg>message</msg>%s</result>'
            . '<trID><clTRID>cl</clTRID><svTRID>sv-%d</svTRID></trID></response></epp>',
            $code,
            $extValue,
            $code,
        ));
    }
}
