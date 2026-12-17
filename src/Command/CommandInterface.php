<?php

declare(strict_types=1);

namespace Eppresso\Command;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\ResponseInterface;
use Eppresso\Xml\XmlParser;

/**
 * An EPP command: its XML and the typed response it produces.
 *
 * @template-covariant TResponse of ResponseInterface
 */
interface CommandInterface
{
    /**
     * Serializes the command to its EPP XML representation.
     */
    public function toXml(): string;

    /**
     * Returns the client transaction identifier for this command.
     * Each instance generates a unique clTRID on construction.
     */
    public function getClTRID(): string;

    /**
     * Whether the command may be sent again when its outcome is unknown (the connection failed
     * after sending): true only for commands that change nothing on the registry, such as check,
     * info, a transfer query and poll req.
     */
    public function isRetrySafe(): bool;

    /**
     * Builds the typed response of this command from the server answer.
     *
     * @return TResponse
     * @throws EppParseException If the response lacks a mandatory field.
     */
    public function parseResponse(XmlParser $parser): ResponseInterface;
}
