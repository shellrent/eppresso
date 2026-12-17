<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

/**
 * An element of a command <extension>, added to a generic command with withExtension() or by a
 * registry profile (e.g. the Verisign namestoreExt).
 */
interface RequestExtension
{
    /**
     * The namespace of the extension, to tell whether a command already has one of its kind.
     */
    public function namespace(): string;

    /**
     * Appends the extension element to <extension>.
     */
    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void;
}
