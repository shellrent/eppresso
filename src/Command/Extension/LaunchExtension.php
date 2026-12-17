<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchCheck;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * The launch extension of RFC 8334 for a domain check, create, info, update or delete.
 */
final readonly class LaunchExtension implements RequestExtension
{
    /**
     * Use the named constructors.
     *
     * @param 'check'|'create'|'info'|'update'|'delete' $command
     */
    private function __construct(
        public string $command,
        public LaunchCheck|LaunchCreate|LaunchInfo|LaunchApplication $data,
    ) {
    }

    public static function check(LaunchCheck $check): self
    {
        return new self('check', $check);
    }

    public static function create(LaunchCreate $create): self
    {
        return new self('create', $create);
    }

    public static function info(LaunchInfo $info): self
    {
        return new self('info', $info);
    }

    public static function update(LaunchApplication $application): self
    {
        return new self('update', $application);
    }

    public static function delete(LaunchApplication $application): self
    {
        return new self('delete', $application);
    }

    public function namespace(): string
    {
        return RfcNamespaces::LAUNCH;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        $data = $this->data;
        match (true) {
            $data instanceof LaunchCheck       => LaunchXml::appendCheck($dom, $extension, $data),
            $data instanceof LaunchCreate      => LaunchXml::appendCreate($dom, $extension, $data),
            $data instanceof LaunchInfo        => LaunchXml::appendInfo($dom, $extension, $data),
            $this->command === 'update'        => LaunchXml::appendApplication($dom, $extension, 'update', $data),
            default                            => LaunchXml::appendApplication($dom, $extension, 'delete', $data),
        };
    }
}
