<?php

declare(strict_types=1);

namespace JardisAdapter\Logger\Handler;

use InvalidArgumentException;

/**
 * Returns log entries to common file
 * Uses lazy file opening - file is only opened when first log is written
 */
class LogFile extends LogCommand
{
    private string $filePath;
    private bool $isOpened = false;

    /**
     * Constructor for initializing the logger with a specified log level and output file.
     *
     * @param string $logLevel The logging level, e.g., 'info', 'debug', etc.
     * @param string $file The file path where logs should be written. A missing directory is created.
     * @return void
     * @throws InvalidArgumentException If the path names no directory or the directory cannot be created.
     */
    public function __construct(string $logLevel, string $file)
    {
        $directory = dirname($file);
        if (
            $directory === '.'
            || (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory))
        ) {
            throw new InvalidArgumentException("Directory not found and could not be created: " . $directory);
        }

        $this->filePath = $file;

        parent::__construct($logLevel);
    }

    protected function log(array $logData): bool
    {
        // Lazy open: only open file when first log is written
        if (!$this->isOpened && !$this->stream()) {
            $this->openFile();
        }

        return parent::log($logData);
    }

    private function openFile(): void
    {
        $stream = @fopen($this->filePath, 'a');

        if ($stream === false) {
            throw new \RuntimeException("Failed to open log file: {$this->filePath}");
        }

        $this->setStream($stream, true); // We own this stream
        $this->isOpened = true;
    }
}
