<?php

namespace JardisAdapter\Logger\Tests\Integration\Handler;

use Exception;
use InvalidArgumentException;
use JardisAdapter\Logger\Handler\LogFile;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

class LogFileTest extends TestCase
{
    private string $filePath;

    protected function setUp(): void
    {
        $this->filePath = sys_get_temp_dir() . '/file_' . uniqid() . '.log';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->filePath)) {
            unlink($this->filePath);
        }
    }

    /** @throws Exception */
    public function testWritesToStream(): void
    {
        $logger = new LogFile(LogLevel::INFO, $this->filePath);

        $file = fopen($this->filePath, 'a');
        if ($file) {
            $logger->setStream($file);

            $logger(LogLevel::INFO, 'Message', ['key' => 'value']);

            $this->assertStringContainsString(
                '"context": "", "level": "info", "message": "Message", "data": "{\"key\":\"value\"}"',
                file_get_contents($this->filePath)
            );
        }
    }

    public function testCreatesMissingDirectory(): void
    {
        $root = sys_get_temp_dir() . '/logs_' . uniqid();
        $file = $root . '/app/app.log';

        try {
            $logger = new LogFile(LogLevel::INFO, $file);
            $logger(LogLevel::INFO, 'Message');

            $this->assertStringContainsString('"message": "Message"', (string) file_get_contents($file));
        } finally {
            @unlink($file);
            @rmdir($root . '/app');
            @rmdir($root);
        }
    }

    /** @dataProvider unusableDirectories */
    public function testUnusableDirectoryThrows(string $file): void
    {
        $this->expectException(InvalidArgumentException::class);
        new LogFile(LogLevel::INFO, $file);
    }

    /** @return array<string, array{string}> */
    public static function unusableDirectories(): array
    {
        return [
            'parent is a file' => [__FILE__ . '/logs/app.log'],
            'no directory given' => ['app.log'],
        ];
    }
}
