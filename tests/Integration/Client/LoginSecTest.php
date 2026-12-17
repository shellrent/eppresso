<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Enum\LoginSecEventType;
use Eppresso\Exception\EppCommandException;
use Eppresso\Tests\Support\Log\ArrayLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LogLevel;

/**
 * The Login Security Extension (RFC 8807) on the generic client, with the examples of
 * RFC 8807 §4.1.
 */
final class LoginSecTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/rfc/';
    private const string PASSWORD = 'a password longer than sixteen characters';

    private ArrayLogger $logger;

    /** @var array<int, array{request: RequestInterface, response: mixed}> */
    private array $history = [];

    protected function setUp(): void
    {
        $this->logger = new ArrayLogger();
    }

    public function testEveryEventOfTheLoginIsAvailable(): void
    {
        $client = $this->client([self::fixture('login-loginsec-events-response.xml')]);

        $events = $client->login()->loginSecEvents;

        self::assertSame(
            ['password', 'certificate', 'cipher', 'tlsProtocol', 'stat', 'custom'],
            array_column($events, 'type'),
        );
        self::assertSame(LoginSecEventType::Stat, $events[4]->type());
        self::assertSame('failedLogins', $events[4]->name);
        self::assertSame('100', $events[4]->value);
        self::assertSame('P1D', $events[4]->duration);
        self::assertSame('Excessive invalid daily logins', $events[4]->message);
        self::assertSame('TLS_RSA_WITH_AES_128_CBC_SHA', $events[2]->value);
        self::assertNull($events[1]->message);
        self::assertSame('2020-04-02T22:00:00+00:00', $events[1]->exDate?->format(\DATE_ATOM));
        self::assertSame('myCustomEvent', $events[5]->name);
        self::assertCount(6, $this->logger->at(LogLevel::WARNING));
        self::assertSame([], $this->logger->at(LogLevel::ERROR));
    }

    public function testTheEventsOfARefusedLoginAreLoggedAsErrors(): void
    {
        $client = $this->client([self::fixture('login-loginsec-failed-response.xml')]);

        try {
            $client->login();
            self::fail('EppCommandException expected.');
        } catch (EppCommandException $e) {
            self::assertSame(2200, $e->resultCode);
        }

        $errors = array_column($this->logger->at(LogLevel::ERROR), 'message');
        self::assertSame(
            'loginSec password error (expires 2020-03-24T22:00:00+00:00): Password has expired',
            $errors[0],
        );
        self::assertSame('loginSec newPW error: New password does not meet complexity requirements', $errors[1]);
        self::assertCount(3, $errors, 'The two events, then the error of the login.');
    }

    public function testThePasswordsTravelOnlyInTheExtension(): void
    {
        $client = $this->client([
            self::fixture('login-loginsec-warning-response.xml'),
            self::fixture('logout-response.xml'), // an explicit login closes the open session first
            self::fixture('login-loginsec-warning-response.xml'),
        ]);

        $client->login();
        $client->changePassword('a new password that is still long');

        $login  = (string) $this->history[0]['request']->getBody();
        $change = (string) $this->history[2]['request']->getBody();
        self::assertStringContainsString('<pw>[LOGIN-SECURITY]</pw><options>', $login);
        self::assertStringContainsString('<loginSec:pw>' . self::PASSWORD . '</loginSec:pw>', $login);
        self::assertStringContainsString('<pw>[LOGIN-SECURITY]</pw><newPW>[LOGIN-SECURITY]</newPW>', $change);
        self::assertStringContainsString(
            '<loginSec:newPW>a new password that is still long</loginSec:newPW>',
            $change,
        );
    }

    public function testThePasswordsNeverReachTheLog(): void
    {
        $client = $this->client([self::fixture('login-loginsec-warning-response.xml')]);

        $client->changePassword('a new password that is still long');

        $log = json_encode($this->logger->records, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('loginSec:newPW', $log);
        self::assertStringNotContainsString(self::PASSWORD, $log);
        self::assertStringNotContainsString('a new password that is still long', $log);
    }

    public function testANewPasswordShorterThanSixCharactersIsRejectedBeforeSending(): void
    {
        $client = $this->client([]);

        try {
            $client->changePassword('short');
            self::fail('InvalidArgumentException expected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('at least 6 characters long, 5 given', $e->getMessage());
        }

        self::assertSame([], $this->history);
    }

    /**
     * @param list<Response> $responses
     */
    private function client(array $responses): EppClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new EppClient(
            baseUrl:    'https://epp.test.example',
            login:      'ClientX',
            password:   self::PASSWORD,
            httpClient: new Client(['handler' => $stack]),
            logger:     $this->logger,
            loginSec:   true,
        );
    }

    private static function fixture(string $name): Response
    {
        return new Response(200, [], (string) file_get_contents(self::FIXTURES . $name));
    }
}
