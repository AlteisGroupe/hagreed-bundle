<?php

namespace Alteis\HagreedBundle\Tests\Command;

use Alteis\HagreedBundle\Command\ExportConsentsCommand;
use Alteis\HagreedBundle\Service\ApiHagreedInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class ExportConsentsCommandTest extends TestCase
{
    public function testCommandRendersConsentsTableOnSuccess(): void
    {
        $api = new class implements ApiHagreedInterface {
            public function exportConsents(string $email): array
            {
                return [
                    'status' => 'OK',
                    'response' => [
                        'consents' => [
                            [
                                'consent_id' => 'c-1',
                                'token' => 'tok-1',
                                'date_created_utc' => '2026-01-01 00:00:00',
                                'date_last_updated_utc' => '2026-01-01 00:00:00',
                                'timezone' => 'UTC',
                                'form_id' => 'contact',
                                'finality_slug' => 'marketing',
                                'hash_ip' => 'abc123',
                                'referer' => 'https://example.com',
                                'license_token' => 'lic-1',
                                'type' => 'opt-in',
                            ],
                        ],
                    ],
                ];
            }
        };

        $tester = new CommandTester(new ExportConsentsCommand($api));
        $exitCode = $tester->execute(['mail' => 'user@example.com']);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $display = $tester->getDisplay();
        $this->assertStringContainsString('Consents', $display);
        $this->assertStringContainsString('c-1', $display);
        $this->assertStringContainsString('marketing', $display);
    }

    public function testCommandReturnsFailureOnApiError(): void
    {
        $api = new class implements ApiHagreedInterface {
            public function exportConsents(string $email): array
            {
                return ['status' => 'KO'];
            }
        };

        $tester = new CommandTester(new ExportConsentsCommand($api));
        $exitCode = $tester->execute(['mail' => 'user@example.com']);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('problem with the API', $tester->getDisplay());
    }
}
