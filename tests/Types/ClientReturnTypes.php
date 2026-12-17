<?php

/**
 * Static checks of the typed API: PHPStan verifies these assertType() calls when it
 * analyses tests/; the file is never executed.
 */

declare(strict_types=1);

namespace Eppresso\Tests\Types;

use Eppresso\Client\EppClient;
use Eppresso\Client\EuridClient;
use Eppresso\Client\ItComClient;
use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Command\ItCom\ItComDomainRestore;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Enum\PollOp;

use function PHPStan\Testing\assertType;

function clientReturnTypes(
    EppClient $epp,
    RegistroItClient $it,
    EuridClient $eurid,
    ItComClient $itCom,
    ItDomainCreateData $itDomain,
    ItComDomainRestoreData $restore,
): void {
    assertType('Eppresso\Response\Domain\DomainCheckResponse', $epp->domainCheck(['example.com']));
    assertType('Eppresso\Response\Domain\DomainCheckResponse', $epp->execute(new DomainCheck(['example.com'])));
    assertType('Eppresso\Response\Domain\DomainInfoResponse', $epp->execute(new DomainInfo('example.com')));
    assertType('Eppresso\Response\Contact\ContactInfoResponse', $epp->execute(new ContactInfo('sh8013')));
    assertType('Eppresso\Response\Session\PollResponse', $epp->poll(PollOp::Req));
    assertType('Eppresso\Xml\XmlParser', $epp->executeRaw(new DomainCheck(['example.com'])));

    assertType('Eppresso\Response\Domain\DomainCheckResponse', $it->domainCheck(['esempio.it']));
    assertType('Eppresso\Response\It\ItDomainInfoResponse', $it->domainInfo('esempio.it'));
    assertType('Eppresso\Response\It\ItDomainCreateResponse', $it->domainCreate($itDomain));
    assertType('Eppresso\Response\It\ItDomainCreateResponse', $it->execute(new ItDomainCreate($itDomain)));
    assertType('Eppresso\Response\It\ItDomainInfoResponse', $it->execute(new ItDomainInfo('esempio.it')));
    assertType('Eppresso\Response\It\ItPollResponse', $it->poll());
    assertType('Eppresso\Model\It\Poll\ItPollMessage|null', $it->poll()->message);
    assertType('int', $it->processPollQueue(static function (\Eppresso\Response\It\ItPollResponse $r): void {
    }));

    assertType('Eppresso\Response\Eurid\EuridDomainInfoResponse', $eurid->domainInfo('example.eu'));
    assertType('Eppresso\Response\Eurid\EuridPollResponse', $eurid->pollEurid());

    assertType('Eppresso\Response\ItCom\ItComDomainRestoreResponse', $itCom->domainRestore($restore));
    assertType('Eppresso\Response\ItCom\ItComDomainRestoreResponse', $itCom->execute(new ItComDomainRestore($restore)));
}
