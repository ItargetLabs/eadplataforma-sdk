<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Exception;

/**
 * Falha de rede (timeout, DNS, TLS…): a API não chegou a responder.
 */
final class TransportException extends EadPlataformaException
{
}
