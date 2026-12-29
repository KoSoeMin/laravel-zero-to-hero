<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrustedProxyConfigurationTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidTrustedProxyValues(): array
    {
        return [
            'invalid address' => ['not-an-ip', 'Invalid trusted proxy address [not-an-ip].'],
            'IPv4 prefix too large' => ['10.0.0.1/33', 'Invalid trusted proxy CIDR [10.0.0.1/33].'],
            'IPv6 prefix too large' => ['2001:db8::/129', 'Invalid trusted proxy CIDR [2001:db8::/129].'],
            'non-numeric prefix' => ['10.0.0.1/abc', 'Invalid trusted proxy CIDR [10.0.0.1/abc].'],
            'missing prefix' => ['10.0.0.1/', 'Invalid trusted proxy CIDR [10.0.0.1/].'],
        ];
    }

    public function test_blank_trusted_proxy_configuration_does_not_trust_any_proxies(): void
    {
        $this->assertSame([], $this->loadTrustedProxyConfiguration(null)['proxies']);
        $this->assertSame([], $this->loadTrustedProxyConfiguration('')['proxies']);
        $this->assertSame([], $this->loadTrustedProxyConfiguration(' , , ')['proxies']);
    }

    public function test_blank_trusted_proxy_configuration_ignores_forwarded_headers(): void
    {
        config([
            'trustedproxy.proxies' => $this->loadTrustedProxyConfiguration('')['proxies'],
        ]);

        $request = Request::create('/dashboard', 'GET', server: [
            'REMOTE_ADDR' => '203.0.113.10',
        ]);
        $request->headers->set('X-Forwarded-For', '198.51.100.20');
        $request->headers->set('X-Forwarded-Proto', 'https');

        $forwardedIp = null;
        $forwardedSecure = null;

        (new TrustProxies)->handle(
            $request,
            function (Request $request) use (&$forwardedIp, &$forwardedSecure) {
                $forwardedIp = $request->ip();
                $forwardedSecure = $request->isSecure();

                return response()->noContent();
            },
        );

        $this->assertSame('203.0.113.10', $forwardedIp);
        $this->assertFalse($forwardedSecure);
    }

    public function test_ip_addresses_and_cidr_ranges_are_trimmed_deduplicated_and_preserved(): void
    {
        $config = $this->loadTrustedProxyConfiguration(' 10.0.0.1, 10.0.0.0/8, 2001:db8::1 , 2001:db8::/32, 10.0.0.1 ');

        $this->assertSame([
            '10.0.0.1',
            '10.0.0.0/8',
            '2001:db8::1',
            '2001:db8::/32',
        ], $config['proxies']);
    }

    #[DataProvider('invalidTrustedProxyValues')]
    public function test_invalid_trusted_proxy_entries_are_rejected(string $value, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->loadTrustedProxyConfiguration($value);
    }

    /**
     * @return array{proxies: list<string>}
     */
    private function loadTrustedProxyConfiguration(?string $value): array
    {
        $originalValue = getenv('TRUSTED_PROXIES');

        try {
            if ($value === null) {
                putenv('TRUSTED_PROXIES');
            } else {
                putenv("TRUSTED_PROXIES={$value}");
            }

            return require config_path('trustedproxy.php');
        } finally {
            if ($originalValue === false) {
                putenv('TRUSTED_PROXIES');
            } else {
                putenv("TRUSTED_PROXIES={$originalValue}");
            }
        }
    }
}
