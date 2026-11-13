<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

use Illuminate\Http\Client\ConnectionException;
use Throwable;

/**
 * Maps a transport failure to whether Fortis may have processed the request,
 * using the cURL errno. Guzzle 7 exposes it in the handler context; Guzzle 8 only
 * in the "cURL error N:" message. Anything not known to fail before sending,
 * including CURLE_OPERATION_TIMEDOUT (28), is treated as an unknown outcome.
 */
final class ConnectionFailure
{
    /**
     * libcurl errors raised before the request reaches the server; the same set
     * Guzzle 8 classifies as connection errors.
     */
    private const array NOT_SENT_ERRNOS = [
        5, // CURLE_COULDNT_RESOLVE_PROXY
        6, // CURLE_COULDNT_RESOLVE_HOST
        7, // CURLE_COULDNT_CONNECT
        35, // CURLE_SSL_CONNECT_ERROR
        51, // CURLE_PEER_FAILED_VERIFICATION before libcurl 7.62.0
        60, // CURLE_PEER_FAILED_VERIFICATION
        83, // CURLE_SSL_ISSUER_ERROR
        90, // CURLE_SSL_PINNEDPUBKEYNOTMATCH
        91, // CURLE_SSL_INVALIDCERTSTATUS
        96, // CURLE_QUIC_CONNECT_ERROR
        97, // CURLE_PROXY
        98, // CURLE_SSL_CLIENTCERT
        101, // CURLE_ECH_REQUIRED
    ];

    public static function outcome(ConnectionException $exception): RequestOutcome
    {
        if (in_array(self::errno($exception), self::NOT_SENT_ERRNOS, true)) {
            return RequestOutcome::NotProcessed;
        }

        return RequestOutcome::Unknown;
    }

    public static function errno(ConnectionException $exception): ?int
    {
        $previous = $exception->getPrevious();

        if ($previous instanceof Throwable && method_exists($previous, 'getHandlerContext')) {
            $context = $previous->getHandlerContext();

            if (is_array($context) && is_int($context['errno'] ?? null)) {
                return $context['errno'];
            }
        }

        if (preg_match('/\AcURL error (\d+):/', $exception->getMessage(), $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }
}
