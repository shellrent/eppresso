<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\AbstractEppClient;
use Eppresso\Client\EppClient;
use Eppresso\Client\EuridClient;
use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Model\Address;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Log\FileLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LogLevel;

/**
 * Complete error details, login response and password change.
 */
final class ErrorDetailsAndLoginTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    private string $errorLog = '';

    protected function tearDown(): void
    {
        if ($this->errorLog !== '') {
            @unlink($this->errorLog);
        }
    }

    public function testEveryExtValueOfAnEuridSyntaxErrorIsKept(): void
    {
        $history = [];
        $client  = $this->client(EuridClient::class, [self::fixture('eurid/error-syntax-response.xml')], $history);

        try {
            $client->contactDelete('');
            self::fail('EppCommandException expected.');
        } catch (EppCommandException $e) {
            self::assertSame(2001, $e->resultCode);
            self::assertCount(1, $e->results);
            self::assertCount(2, $e->results[0]->values);
            self::assertSame('<undef/>', $e->results[0]->values[0]->value);
            self::assertNull($e->results[0]->values[1]->value, 'EURid sends an extValue without value.');
            self::assertSame(
                [
                    'line:6 column:34 cvc-minLength-valid: Value ‘’ with length = ‘0’ is not facet-valid with '
                    . 'respect to minLength ‘3’ for type‘clIDType’.',
                    'line:6 column:34 cvc-type.3.1.3: The value ‘’ of element ‘contact:id’ is not valid',
                ],
                $e->getReasons(),
            );
            self::assertStringContainsString('cvc-minLength-valid', $e->getMessage());
            self::assertStringContainsString('cvc-type.3.1.3', $e->getMessage());
            self::assertNull($e->clTRID);
            self::assertSame('e7afa31ee-adff-43be-64b1-53e20a0484c9', $e->svTRID);
        }
    }

    public function testEveryResultOfAResponseIsKept(): void
    {
        $history = [];
        $fixture = self::fixture('rfc/epp-error-multiple-results-response.xml');
        $client  = $this->client(EppClient::class, [$fixture], $history);

        try {
            $client->domainInfo('example.com');
            self::fail('EppCommandException expected.');
        } catch (EppCommandException $e) {
            self::assertSame(2004, $e->resultCode, 'The first result stays the main one.');
            self::assertSame([2004, 2005], array_map(static fn ($result) => $result->code, $e->results));
            self::assertSame('Parameter value syntax error', $e->results[1]->msg);
            self::assertStringContainsString('<obj:elem1>2525</obj:elem1>', (string) $e->results[0]->values[0]->value);
            self::assertNull($e->results[0]->values[0]->reason);
            self::assertStringContainsString('abc.ex(ample', (string) $e->results[1]->values[1]->value);
            self::assertSame(['Invalid character found.'], $e->getReasons());
            self::assertSame('[2004] Parameter value range error — Invalid character found.', $e->getMessage());
        }
    }

    public function testRegistroItWrongValueIsExposedAndLogged(): void
    {
        $this->errorLog = (string) tempnam(sys_get_temp_dir(), 'eppresso-errors-');
        $history        = [];
        $client         = $this->client(
            RegistroItClient::class,
            [self::fixture('it/contact-create-error-response.xml')],
            $history,
            errorLog: $this->errorLog,
        );

        try {
            $client->contactCreate(self::itContact());
            self::fail('ItReasonCodeException expected.');
        } catch (ItReasonCodeException $e) {
            self::assertSame(2004, $e->resultCode);
            self::assertSame(8027, $e->reasonCode);
            self::assertNotNull($e->wrongValue);
            self::assertSame('regCode', $e->wrongValue->element);
            self::assertSame('http://www.nic.it/ITNIC-EPP/extcon-1.0', $e->wrongValue->namespace);
            self::assertSame('LFFMRA64M22H999P', $e->wrongValue->value);
            self::assertSame('[2004] Parameter value range error — Registrant: invalid reg code', $e->getMessage());
        }

        $log = (string) file_get_contents($this->errorLog);
        self::assertStringContainsString('"reasonCode":8027', $log);
        self::assertStringContainsString('"reasons":["Registrant: invalid reg code"]', $log);
        self::assertStringContainsString(
            '"wrongValue":"regCode {http://www.nic.it/ITNIC-EPP/extcon-1.0} = LFFMRA64M22H999P"',
            $log,
        );
    }

    public function testWrongPasswordValueIsRedactedInTheLog(): void
    {
        $this->errorLog = (string) tempnam(sys_get_temp_dir(), 'eppresso-errors-');
        $xml            = str_replace(
            ['<extepp:element>regCode</extepp:element>', 'LFFMRA64M22H999P'],
            ['<extepp:element>newPW</extepp:element>', 'secret-NEW-pw'],
            (string) file_get_contents(self::FIXTURES . 'it/contact-create-error-response.xml'),
        );
        $history = [];
        $client  = $this->client(
            RegistroItClient::class,
            [new Response(200, [], $xml)],
            $history,
            errorLog: $this->errorLog,
        );

        try {
            $client->contactCreate(self::itContact());
            self::fail('ItReasonCodeException expected.');
        } catch (ItReasonCodeException) {
        }

        $log = (string) file_get_contents($this->errorLog);
        self::assertStringContainsString(
            '"wrongValue":"newPW {http://www.nic.it/ITNIC-EPP/extcon-1.0} = [redacted]"',
            $log,
        );
        self::assertStringNotContainsString('secret-NEW-pw', $log);
    }

    public function testLoginReturnsTheLoginResponse(): void
    {
        $history = [];
        $login   = self::fixture('rfc/login-response-success.xml');
        $client  = $this->client(EppClient::class, [], $history, firstResponse: $login);

        self::assertNull($client->getLastLoginResponse());

        $response = $client->login();

        self::assertInstanceOf(LoginResponse::class, $response);
        self::assertSame(1000, $response->resultCode);
        self::assertSame($response, $client->getLastLoginResponse());
    }

    public function testAutomaticLoginResponseIsAvailable(): void
    {
        $history = [];
        $client  = $this->client(EppClient::class, [self::fixture('rfc/domain-check-response.xml')], $history);

        $client->domainCheck(['example.com']);

        self::assertSame('login-sv', $client->getLastLoginResponse()?->svTRID);
    }

    public function testChangePasswordSendsNewPwAndUsesTheNewPasswordAfterwards(): void
    {
        $history = [];
        $client  = $this->client(RegistroItClient::class, [
            self::fixture('rfc/domain-check-response.xml'),
            self::eppResult(2002, 4015), // the session ends
            self::login(),
            self::fixture('rfc/domain-check-response.xml'),
        ], $history);

        $response = $client->changePassword('New-pass-2026');
        $client->domainCheck(['esempio.it']);
        $client->domainCheck(['esempio.it']);

        self::assertInstanceOf(LoginResponse::class, $response);
        $change  = (string) $history[0]['request']->getBody();
        $relogin = (string) $history[3]['request']->getBody();
        self::assertStringContainsString('<pw>secret123</pw><newPW>New-pass-2026</newPW>', $change);
        self::assertStringContainsString('<pw>New-pass-2026</pw>', $relogin);
        self::assertStringNotContainsString('newPW', $relogin);
    }

    public function testRejectedNewPasswordKeepsTheCurrentOne(): void
    {
        $history = [];
        $client  = $this->client(
            RegistroItClient::class,
            [self::login(), self::fixture('rfc/domain-check-response.xml')],
            $history,
            firstResponse: self::eppResult(2200, 6008),
        );

        try {
            $client->changePassword('New-pass-2026');
            self::fail('ItReasonCodeException expected.');
        } catch (ItReasonCodeException $e) {
            self::assertSame(6008, $e->reasonCode);
        }

        $client->domainCheck(['esempio.it']);

        self::assertStringContainsString('<pw>secret123</pw><options>', (string) $history[1]['request']->getBody());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidNewPasswords(): iterable
    {
        yield 'shorter than 8 characters (Registro.it)' => ['Short-1', '8 to 16 characters long, 7 given'];
        yield 'longer than 16 characters' => [str_repeat('a', 17), '8 to 16 characters long, 17 given'];
        yield 'same as the current one' => ['secret123', 'differ from the current one'];
        yield 'with a tab' => ["new\tpassword", 'must not contain tabs'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidNewPasswords')]
    public function testInvalidNewPasswordIsRejectedBeforeSending(string $newPassword, string $message): void
    {
        $history = [];
        $client  = $this->client(RegistroItClient::class, [], $history);

        try {
            $client->changePassword($newPassword);
            self::fail('InvalidArgumentException expected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString($message, $e->getMessage());
        }

        self::assertSame([], $history);
    }

    public function testRfcAllowsNewPasswordsOfSixCharacters(): void
    {
        $history = [];
        $client  = $this->client(EppClient::class, [], $history);

        self::assertSame(1000, $client->changePassword('Abc-12')->resultCode);
    }

    /**
     * @template T of AbstractEppClient
     * @param class-string<T>                                               $clientClass
     * @param list<Response>                                                $responses After the login.
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     * @return T
     */
    private function client(
        string $clientClass,
        array $responses,
        array &$history,
        ?string $errorLog = null,
        ?Response $firstResponse = null,
    ): AbstractEppClient {
        $stack = HandlerStack::create(new MockHandler([$firstResponse ?? self::login(), ...$responses]));
        $stack->push(Middleware::history($history));

        return new $clientClass(
            baseUrl:     'https://epp.test.example',
            login:       'registrar',
            password:    'secret123',
            httpClient:  new Client(['handler' => $stack]),
            logger:      $errorLog !== null ? new FileLogger($errorLog, LogLevel::ERROR) : null,
        );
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

        return new Response(200, ['Set-Cookie' => 'JSESSIONID=S' . random_int(1, 999) . '; Path=/'], sprintf(
            '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="%d"><msg>message</msg>%s</result>'
            . '<trID><clTRID>cl</clTRID><svTRID>login-sv</svTRID></trID></response></epp>',
            $code,
            $extValue,
        ));
    }

    private static function itContact(): ItContactCreateData
    {
        return new ItContactCreateData(
            new ContactCreateData(
                id:         'mr0001',
                postalInfo: [new PostalInfo(
                    PostalInfoType::Loc,
                    'Mario Rossi',
                    null,
                    new Address(['Via Moruzzi 1'], 'Pisa', 'PI', '56124', 'IT'),
                )],
                email:      'mario.rossi@esempio.it',
                voice:      new Phone('+39.050315'),
            ),
            true,
            new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'LFFMRA64M22H999P'),
        );
    }
}
