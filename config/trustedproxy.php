<?php

/*
|--------------------------------------------------------------------------
| Trusted Proxies
|--------------------------------------------------------------------------
|
| TRUSTED_PROXIES accepts a comma-separated list of IP addresses and CIDR
| ranges for reverse proxies or load balancers. Leave it blank when the
| application is not behind a trusted proxy; blank trusts no proxies.
|
*/

$parseTrustedProxy = static function (string $proxy): string {
    [$address, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);

    if (filter_var($address, FILTER_VALIDATE_IP) === false) {
        throw new InvalidArgumentException("Invalid trusted proxy address [{$proxy}].");
    }

    if ($prefix !== null) {
        $maximumPrefix = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false ? 32 : 128;

        if (! ctype_digit($prefix) || (int) $prefix > $maximumPrefix) {
            throw new InvalidArgumentException("Invalid trusted proxy CIDR [{$proxy}].");
        }
    }

    return $proxy;
};

$trustedProxies = array_values(array_filter(
    array_map(trim(...), explode(',', (string) env('TRUSTED_PROXIES', ''))),
    static fn (string $proxy): bool => $proxy !== '',
));

if ($trustedProxies !== []) {
    $trustedProxies = array_values(array_unique(array_map($parseTrustedProxy, $trustedProxies)));
}

return [
    'proxies' => $trustedProxies,
];
