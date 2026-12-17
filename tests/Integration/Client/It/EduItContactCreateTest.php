<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * The edu.it rules are applied when the contact data is built, before any request.
 */
final class EduItContactCreateTest extends TestCase
{
    private static function contact(ItRegistrantData $registrant): ItContactCreateData
    {
        return new ItContactCreateData(
            base: new ContactCreateData(
                id:         'ITC-EDU-001',
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Istituto Comprensivo Esempio',
                        org:  'Istituto Comprensivo Esempio',
                        addr: new Address(['Via Roma 1'], 'Roma', 'RM', '00100', 'IT'),
                    ),
                ],
                email:      'scuola@esempio.edu.it',
                voice:      new Phone('+39.0612345678'),
            ),
            consentForPublishing: true,
            registrant:           $registrant,
        );
    }

    /**
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     */
    private static function client(string $responseXml, array &$history): RegistroItClient
    {
        $login = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/login-response.xml');
        self::assertIsString($login);

        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], $login),
            new Response(200, [], $responseXml),
        ]));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:    'https://epp.nic.it',
            login:      'REGISTRAR-REG',
            password:   'secret123',
            httpClient: new Client(['handler' => $stack, 'http_errors' => false]),
        );
    }

    public function testEduItRegistrantOfTheAddendumIsSentWithItsSchoolCode(): void
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/contact-create-response.xml');
        self::assertIsString($xml);

        $history = [];
        $client  = self::client($xml, $history);

        $client->contactCreate(self::contact(
            new ItRegistrantData('IT', EntityType::PublicOrganization, '80231570583', 'RMIC8BK005'),
        ));

        self::assertCount(2, $history);
        self::assertStringContainsString(
            '<extcon:schoolCode>RMIC8BK005</extcon:schoolCode>',
            (string) $history[1]['request']->getBody(),
        );
    }

    public function testNonCompliantEduItRegistrantFailsWhenTheDataIsBuilt(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('edu.it Registrant: the regCode must be the numeric tax code');

        self::contact(new ItRegistrantData('IT', EntityType::PublicOrganization, 'RSSMRA64C14G702Q', 'RMIC8BK005'));
    }

    public function testEntityTypeOneWithSchoolCodeFails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('8100');

        self::contact(
            new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, '80231570583', 'RMIC8BK005'),
        );
    }
}
