<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

/**
 * Implementation of ExtensibleCommand: toXml() calls appendRequestExtensions() before <clTRID>.
 */
trait HasRequestExtensions
{
    /** @var list<RequestExtension> */
    private array $requestExtensions = [];

    public function withExtension(RequestExtension ...$extensions): static
    {
        $copy = clone $this;
        foreach ($extensions as $extension) {
            $copy->requestExtensions[] = $extension;
        }

        return $copy;
    }

    /**
     * @return list<RequestExtension>
     */
    public function extensions(): array
    {
        return $this->requestExtensions;
    }

    public function hasExtension(string $namespace): bool
    {
        foreach ($this->requestExtensions as $extension) {
            if ($extension->namespace() === $namespace) {
                return true;
            }
        }

        return false;
    }

    /**
     * Appends the extensions to the <extension> of $command, created when missing.
     */
    private function appendRequestExtensions(\DOMDocument $dom, \DOMElement $command): void
    {
        if ($this->requestExtensions === []) {
            return;
        }

        $extension = null;
        foreach ($command->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->localName === 'extension') {
                $extension = $child;
            }
        }
        $extension ??= $command->appendChild($dom->createElement('extension'));

        foreach ($this->requestExtensions as $requestExtension) {
            $requestExtension->appendTo($dom, $extension);
        }
    }
}
