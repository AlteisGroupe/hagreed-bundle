<?php

namespace Alteis\HagreedBundle\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiHagreedService implements ApiHagreedInterface
{
    public const URL = 'https://api.hagreed.com/api/export-consents';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly ?string $token,
    ) {}

    public function exportConsents(string $email): array
    {
        if ($this->token === null || $this->token === '') {
            throw new \LogicException('Hagreed token is not configured.');
        }

        $response = $this->client->request('POST', self::URL, [
            'body' => [
                'token' => $this->token,
                'output' => $email,
            ]
        ]);

        return $response->toArray();
    }
}