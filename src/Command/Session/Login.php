<?php

declare(strict_types=1);

namespace Eppresso\Command\Session;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP <login> command — authenticates the client with the EPP server.
 *
 * RFC 5730 §2.9.1.1, with the Login Security Extension of RFC 8807 when LoginData asks for it:
 * the passwords go in <loginSec:pw> and <loginSec:newPW>, and <pw> and <newPW> carry
 * "[LOGIN-SECURITY]".
 *
 * @extends AbstractCommand<LoginResponse>
 */
final class Login extends AbstractCommand
{
    public function __construct(public readonly LoginData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $login = $dom->createElement('login');
        $command->appendChild($login);

        $login->appendChild(XmlBuilder::textElement($dom, 'clID', $this->data->clID));
        $login->appendChild(XmlBuilder::textElement(
            $dom,
            'pw',
            $this->data->loginSec ? LoginData::LOGIN_SECURITY : $this->data->pw,
        ));

        if ($this->data->newPw !== null) {
            $login->appendChild(XmlBuilder::textElement(
                $dom,
                'newPW',
                $this->data->loginSec ? LoginData::LOGIN_SECURITY : $this->data->newPw,
            ));
        }

        $options = $dom->createElement('options');
        $options->appendChild(XmlBuilder::textElement($dom, 'version', $this->data->version));
        $options->appendChild(XmlBuilder::textElement($dom, 'lang', $this->data->lang));
        $login->appendChild($options);

        $svcs = $dom->createElement('svcs');
        foreach ($this->data->objURIs as $uri) {
            $svcs->appendChild(XmlBuilder::textElement($dom, 'objURI', $uri));
        }

        if ($this->data->extURIs !== []) {
            $svcExt = $dom->createElement('svcExtension');
            foreach ($this->data->extURIs as $uri) {
                $svcExt->appendChild(XmlBuilder::textElement($dom, 'extURI', $uri));
            }
            $svcs->appendChild($svcExt);
        }

        $login->appendChild($svcs);

        if ($this->data->hasLoginSecExtension()) {
            $command->appendChild($dom->createElement('extension'))->appendChild($this->loginSec($dom));
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * <loginSec:loginSec>: userAgent, pw and newPW, in the order of the schema.
     */
    private function loginSec(\DOMDocument $dom): \DOMElement
    {
        $ns       = RfcNamespaces::LOGIN_SEC;
        $loginSec = $dom->createElementNS($ns, 'loginSec:loginSec');

        $agent = $this->data->userAgent;
        if ($agent !== null) {
            $userAgent = $loginSec->appendChild($dom->createElementNS($ns, 'loginSec:userAgent'));
            foreach (['app' => $agent->app, 'tech' => $agent->tech, 'os' => $agent->os] as $name => $value) {
                if ($value !== null) {
                    $userAgent->appendChild(XmlBuilder::textElementNS($dom, $ns, 'loginSec:' . $name, $value));
                }
            }
        }

        if ($this->data->loginSec) {
            $loginSec->appendChild(XmlBuilder::textElementNS($dom, $ns, 'loginSec:pw', $this->data->pw));
            if ($this->data->newPw !== null) {
                $loginSec->appendChild(XmlBuilder::textElementNS($dom, $ns, 'loginSec:newPW', $this->data->newPw));
            }
        }

        return $loginSec;
    }

    public function parseResponse(XmlParser $parser): LoginResponse
    {
        return LoginResponse::fromXmlParser($parser);
    }
}
