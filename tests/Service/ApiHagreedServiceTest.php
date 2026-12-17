<?php

namespace Alteis\HagreedBundle\Tests\Service;

use Alteis\HagreedBundle\Service\ApiHagreedService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ApiHagreedServiceTest extends TestCase
{
    public function testExportConsentsSendsExpectedRequest(): void
    {
        $capturedMethod = null;
        $capturedUrl = null;
        $capturedOptions = [];

        $httpClient = new MockHttpClient(function (string $method, string $url, array $options) use (&$capturedMethod, &$capturedUrl, &$capturedOptions): MockResponse {
            $capturedMethod = $method;
            $capturedUrl = $url;
            $capturedOptions = $options;

            return new MockResponse(json_encode([
                'status' => 'OK',
                'response' => ['consents' => []],
            ], JSON_THROW_ON_ERROR));
        });

        $service = new ApiHagreedService($httpClient, 'my-token');
        $result = $service->exportConsents('user@example.com');

        $this->assertSame('POST', $capturedMethod);
        $this->assertSame(ApiHagreedService::URL, $capturedUrl);
        $this->assertSame('token=my-token&output=user%40example.com', $capturedOptions['body'] ?? null);
        $this->assertSame('OK', $result['status']);
    }

    public function testExportConsentsThrowsWhenTokenIsNull(): void
    {
        $service = new ApiHagreedService(new MockHttpClient(), null);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Hagreed token is not configured.');

        $service->exportConsents('user@example.com');
    }
}
