<?php

declare(strict_types=1);

return [
    /*
     * Accepted values: "sandbox", "production".
     */
    'environment' => env('FORTIS_ENVIRONMENT', 'sandbox'),

    /*
     * API credentials. Keep them in the environment, never in code.
     */
    'user_id' => env('FORTIS_USER_ID'),
    'api_key' => env('FORTIS_USER_API_KEY'),
    'developer_id' => env('FORTIS_DEVELOPER_ID'),

    'location_id' => env('FORTIS_LOCATION_ID'),
    'product_transaction_id' => env('FORTIS_PRODUCT_TRANSACTION_ID'),
    'terminal_product_transaction_id' => env('FORTIS_TERMINAL_PRODUCT_TRANSACTION_ID'),

    /*
     * Request and connect timeouts in seconds.
     */
    'timeout' => env('FORTIS_HTTP_TIMEOUT', 30),
    'connect_timeout' => env('FORTIS_HTTP_CONNECT_TIMEOUT', 10),

    'retry' => [
        'attempts' => env('FORTIS_HTTP_RETRY_ATTEMPTS', 3),

        /*
         * Delay between attempts in milliseconds. With exponential backoff the
         * delay is multiplied by the attempt number, capped at max_delay.
         */
        'delay' => env('FORTIS_HTTP_RETRY_DELAY', 1000),
        'exponential_backoff' => env('FORTIS_HTTP_RETRY_EXPONENTIAL', false),
        'max_delay' => env('FORTIS_HTTP_RETRY_MAX_DELAY', 10000),

        'on_connection_error' => env('FORTIS_HTTP_RETRY_CONNECTION', true),

        /*
         * Only these HTTP statuses are retried. A comma separated string or an array.
         */
        'on_status_codes' => env('FORTIS_HTTP_RETRY_STATUS_CODES', '429,502,503,504'),

        /*
         * Writes (refund, capture, client token) are never retried blindly.
         * "safe": resend only when Fortis provably did not process the request
         * (429, connection refused before sending), or when the operation can
         * detect a replay: refunds carry your transaction_api_id and captures are
         * single-shot, so a replay is resolved by looking the result up.
         * "off": send every write once.
         * Reads (GET) follow the settings above.
         */
        'writes' => env('FORTIS_HTTP_RETRY_WRITES', 'safe'),
    ],

    /*
     * Logs request method, path, status and duration. Never headers or bodies.
     */
    'debug' => env('FORTIS_DEBUG', false),
];
