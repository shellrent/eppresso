<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Represents the <contact:disclose> element from a contact info response (RFC 5733).
 *
 * The `flag` attribute determines whether the listed fields are disclosed (true)
 * or suppressed (false) as an exception to the server's data-collection policy.
 * Each boolean property indicates whether that field is mentioned in the element.
 */
readonly class Disclose
{
    public function __construct(
        public bool $flag,
        public bool $nameInt = false,
        public bool $nameLoc = false,
        public bool $orgInt = false,
        public bool $orgLoc = false,
        public bool $addrInt = false,
        public bool $addrLoc = false,
        public bool $voice = false,
        public bool $fax = false,
        public bool $email = false,
    ) {
    }

    /**
     * Serializes this disclose block to a <contact:disclose> DOMElement.
     *
     * The flag attribute is "1" if disclosed fields should be published, "0" if suppressed.
     * Only fields with their corresponding bool set to true are included as child elements.
     *
     * @param string $namespace The contact namespace URI (e.g. RfcNamespaces::CONTACT).
     */
    public function toXmlElement(\DOMDocument $doc, string $namespace): \DOMElement
    {
        $el = $doc->createElementNS($namespace, 'contact:disclose');
        $el->setAttribute('flag', $this->flag ? '1' : '0');

        if ($this->nameInt) {
            $child = $doc->createElementNS($namespace, 'contact:name');
            $child->setAttribute('type', 'int');
            $el->appendChild($child);
        }

        if ($this->nameLoc) {
            $child = $doc->createElementNS($namespace, 'contact:name');
            $child->setAttribute('type', 'loc');
            $el->appendChild($child);
        }

        if ($this->orgInt) {
            $child = $doc->createElementNS($namespace, 'contact:org');
            $child->setAttribute('type', 'int');
            $el->appendChild($child);
        }

        if ($this->orgLoc) {
            $child = $doc->createElementNS($namespace, 'contact:org');
            $child->setAttribute('type', 'loc');
            $el->appendChild($child);
        }

        if ($this->addrInt) {
            $child = $doc->createElementNS($namespace, 'contact:addr');
            $child->setAttribute('type', 'int');
            $el->appendChild($child);
        }

        if ($this->addrLoc) {
            $child = $doc->createElementNS($namespace, 'contact:addr');
            $child->setAttribute('type', 'loc');
            $el->appendChild($child);
        }

        if ($this->voice) {
            $el->appendChild($doc->createElementNS($namespace, 'contact:voice'));
        }

        if ($this->fax) {
            $el->appendChild($doc->createElementNS($namespace, 'contact:fax'));
        }

        if ($this->email) {
            $el->appendChild($doc->createElementNS($namespace, 'contact:email'));
        }

        return $el;
    }
}
