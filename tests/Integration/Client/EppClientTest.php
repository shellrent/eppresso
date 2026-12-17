<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\AbstractCommand;
use Eppresso\Command\CommandInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Session\FileSessionStore;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Tests\Support\Response\ResultOnlyResponse;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;
use Eppresso\Log\FileLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

final class EppClientTest extends TestCase
{
    private const string LOGIN_SUCCESS_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="1000">
              <msg lang="en">Command completed successfully</msg>
            </result>
            <trID>
              <clTRID>login-001</clTRID>
              <svTRID>srv-login-001</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    private const string COMMAND_SUCCESS_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="1000">
              <msg lang="en">Command completed successfully</msg>
            </result>
            <trID>
              <clTRID>cmd-001</clTRID>
              <svTRID>srv-cmd-001</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    private const string COMMAND_ERROR_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="2303">
              <msg lang="en">Object does not exist</msg>
              <extValue>
                <value/>
                <reason lang="en">Domain not found</reason>
              </extValue>
            </result>
            <trID>
              <clTRID>cmd-002</clTRID>
              <svTRID>srv-cmd-002</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    private function buildClient(
        MockHandler $mock,
        ?string $sessionStatePath = null,
        ?LoggerInterface $logger = null,
        string $password = 'secret123',
    ): EppClient {
        $stack = HandlerStack::create($mock);
        $guzzle = new Client([
            'handler'     => $stack,
            'http_errors' => false,
        ]);

        return new EppClient(
            baseUrl: 'https://epp.test.example',
            login: 'test-registrar',
            password: $password,
            sessionTimeout: 3600,
            httpClient: $guzzle,
            sessionStore: $sessionStatePath !== null ? new FileSessionStore($sessionStatePath) : null,
            logger: $logger,
        );
    }

    public function testExecuteSuccessReturnsParser(): void
    {
        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], self::COMMAND_SUCCESS_XML),
        ]);

        $client = $this->buildClient($mock);
        $command = $this->makeStubCommand();

        $response = $client->execute($command);

        self::assertInstanceOf(ResultOnlyResponse::class, $response);
        self::assertSame(1000, $response->resultCode);
        self::assertSame('cmd-001', $response->clTRID);
        self::assertSame('srv-cmd-001', $response->svTRID);
    }

    public function testExecuteThrowsEppCommandExceptionOnError(): void
    {
        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], self::COMMAND_ERROR_XML),
        ]);

        $client = $this->buildClient($mock);
        $command = $this->makeStubCommand();

        $this->expectException(EppCommandException::class);
        $this->expectExceptionCode(2303);

        $client->execute($command);
    }

    public function testExceptionContainsResultDetails(): void
    {
        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], self::COMMAND_ERROR_XML),
        ]);

        $client = $this->buildClient($mock);
        $command = $this->makeStubCommand();

        try {
            $client->execute($command);
            self::fail('Expected EppCommandException was not thrown.');
        } catch (EppCommandException $e) {
            self::assertSame(2303, $e->resultCode);
            self::assertSame('Object does not exist', $e->resultMsg);
            self::assertSame('Domain not found', $e->reason);
        }
    }

    public function testSessionNotReloggedIfStillValid(): void
    {
        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),   // first login
            new Response(200, [], self::COMMAND_SUCCESS_XML), // first command
            new Response(200, [], self::COMMAND_SUCCESS_XML), // second command (no re-login)
        ]);

        $client = $this->buildClient($mock);
        $command = $this->makeStubCommand();

        $client->execute($command);
        $client->execute($command);

        // Login + two commands consume exactly the three queued responses;
        // a re-login would have needed a fourth one.
        self::assertCount(0, $mock);
    }

    public function testSessionStatePreventsReloginAcrossClientInstances(): void
    {
        $statePath = tempnam(sys_get_temp_dir(), 'eppresso-session-state-');
        self::assertIsString($statePath);

        try {
            $firstMock = new MockHandler([
                new Response(200, [], self::LOGIN_SUCCESS_XML),
                new Response(200, [], self::COMMAND_SUCCESS_XML),
            ]);
            $firstClient = $this->buildClient($firstMock, $statePath);
            $firstClient->execute($this->makeStubCommand());

            $secondMock = new MockHandler([
                new Response(200, [], self::COMMAND_SUCCESS_XML),
            ]);
            $secondClient = $this->buildClient($secondMock, $statePath);
            $secondClient->execute($this->makeStubCommand());

            self::assertTrue($secondClient->getSessionState()->loggedIn);
        } finally {
            @unlink($statePath);
            @unlink($statePath . '.lock');
        }
    }

    public function testDebugOutputLogsRedactedHttpExchange(): void
    {
        $debugPath = tempnam(sys_get_temp_dir(), 'eppresso-debug-');
        self::assertIsString($debugPath);

        try {
            $mock = new MockHandler([
                new Response(200, ['Set-Cookie' => 'EPPSESSION=very-secret-cookie'], self::LOGIN_SUCCESS_XML),
            ]);

            $client = $this->buildClient($mock, logger: new FileLogger($debugPath));
            $client->login();

            $debugLog = file_get_contents($debugPath);
            self::assertIsString($debugLog);
            self::assertStringContainsString('--- request ---', $debugLog);
            self::assertStringContainsString('--- response ---', $debugLog);
            self::assertStringContainsString('"httpStatus":200', $debugLog);
            self::assertStringContainsString('<pw>[redacted]</pw>', $debugLog);
            self::assertStringContainsString('"Set-Cookie":"[redacted]"', $debugLog);
            self::assertStringNotContainsString('secret123', $debugLog);
            self::assertStringNotContainsString('very-secret-cookie', $debugLog);
        } finally {
            @unlink($debugPath);
        }
    }

    public function testDebugOutputRedactsEscapedPasswords(): void
    {
        $debugPath = tempnam(sys_get_temp_dir(), 'eppresso-debug-');
        self::assertIsString($debugPath);

        try {
            $mock = new MockHandler([
                new Response(200, [], self::LOGIN_SUCCESS_XML),
                new Response(200, [], self::COMMAND_SUCCESS_XML),
            ]);

            $client = $this->buildClient($mock, logger: new FileLogger($debugPath), password: 'p&ss<w>"rd\'');
            $client->execute($this->makePasswordCommand('a&b<c>"d\'e'));

            $debugLog = file_get_contents($debugPath);
            self::assertIsString($debugLog);
            self::assertStringContainsString('<pw>[redacted]</pw>', $debugLog);
            self::assertMatchesRegularExpression('~<domain:pw\b[^>]*>\[redacted\]</domain:pw>~', $debugLog);
            // An empty element is not an opening tag: what follows it stays readable.
            self::assertMatchesRegularExpression('~<contact:pw\b[^>]*/><note>visible &amp; kept</note>~', $debugLog);

            foreach (['p&amp;ss', 'ss&lt;w', 'rd&apos;', 'a&amp;b', 'b&lt;c', '&quot;d'] as $fragment) {
                self::assertStringNotContainsString($fragment, $debugLog);
            }
        } finally {
            @unlink($debugPath);
        }
    }

    public function testDebugOutputHandlesNumericResponseHeaderNames(): void
    {
        $debugPath = tempnam(sys_get_temp_dir(), 'eppresso-debug-');
        self::assertIsString($debugPath);

        try {
            // PHP stores the header name "123" as an int array key.
            $mock = new MockHandler([
                new Response(200, ['123' => 'numeric-name'], self::LOGIN_SUCCESS_XML),
            ]);

            $client = $this->buildClient($mock, logger: new FileLogger($debugPath));
            $client->login();

            $debugLog = file_get_contents($debugPath);
            self::assertIsString($debugLog);
            self::assertStringContainsString('"123":"numeric-name"', $debugLog);
        } finally {
            @unlink($debugPath);
        }
    }

    public function testErrorOutputLogsGenericEppErrorDetails(): void
    {
        $errorPath = tempnam(sys_get_temp_dir(), 'eppresso-error-');
        self::assertIsString($errorPath);

        try {
            $mock = new MockHandler([
                new Response(200, [], self::LOGIN_SUCCESS_XML),
                new Response(200, [], self::COMMAND_ERROR_XML),
            ]);

            $client = $this->buildClient($mock, logger: new FileLogger($errorPath, LogLevel::ERROR));

            try {
                $client->execute($this->makeStubCommand());
                self::fail('Expected EppCommandException was not thrown.');
            } catch (EppCommandException) {
                $errorLog = file_get_contents($errorPath);
                self::assertIsString($errorLog);
                self::assertStringContainsString(
                    'ERROR EPP command failed: [2303] Object does not exist — Domain not found',
                    $errorLog,
                );
                self::assertStringContainsString('"resultCode":2303', $errorLog);
                self::assertStringContainsString('"resultMsg":"Object does not exist"', $errorLog);
                self::assertStringContainsString('"reasons":["Domain not found"]', $errorLog);
                self::assertMatchesRegularExpression('~"command":"info","clTRID":"[\w-]+"~', $errorLog);
                self::assertStringContainsString('"svTRID":"srv-cmd-002"', $errorLog);
                self::assertStringNotContainsString('DEBUG', $errorLog);
            }
        } finally {
            @unlink($errorPath);
        }
    }

    /**
     * Creates a minimal stub command for testing.
     *
     * @return CommandInterface<ResultOnlyResponse>
     */
    private function makeStubCommand(): CommandInterface
    {
        return new /** @extends AbstractCommand<ResultOnlyResponse> */ class extends AbstractCommand {
            public function toXml(): string
            {
                $builder = new XmlBuilder();
                $dom = $builder->getDocument();
                $command = $builder->getCommandElement();
                $command->appendChild($dom->createElement('info'));
                $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));
                return $builder->toXml();
            }

            public function parseResponse(XmlParser $parser): ResultOnlyResponse
            {
                return ResultOnlyResponse::fromXmlParser($parser);
            }
        };
    }

    /**
     * Creates a command whose request contains an empty <contact:pw/>, some text, and a password.
     *
     * @return CommandInterface<ResultOnlyResponse>
     */
    private function makePasswordCommand(string $password): CommandInterface
    {
        return new /** @extends AbstractCommand<ResultOnlyResponse> */ class ($password) extends AbstractCommand {
            public function __construct(private readonly string $password)
            {
                parent::__construct();
            }

            public function toXml(): string
            {
                $builder = new XmlBuilder();
                $dom     = $builder->getDocument();
                $info    = $dom->createElement('info');
                $info->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:pw'));
                $info->appendChild(XmlBuilder::textElement($dom, 'note', 'visible & kept'));
                $info->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->password),
                );
                $builder->getCommandElement()->appendChild($info);
                $builder->getCommandElement()->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

                return $builder->toXml();
            }

            public function parseResponse(XmlParser $parser): ResultOnlyResponse
            {
                return ResultOnlyResponse::fromXmlParser($parser);
            }
        };
    }
}
