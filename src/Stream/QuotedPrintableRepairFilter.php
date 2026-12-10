<?php

declare(strict_types=1);

namespace Genkgo\Mail\Stream;

final class QuotedPrintableRepairFilter extends \php_user_filter
{
    public const string REPAIR_FILTER = 'genkgo-mail.quoted-printable-repair';

    private static bool $registered = false;

    private string $buffer = '';

    private string $carry = '';

    /** @var resource */
    public $stream = null;

    public function filter(
        $in,
        $out,
        &$consumed,
        bool $closing
    ): int {
        while ($bucket = \stream_bucket_make_writeable($in)) {
            $this->buffer .= $bucket->data;
            $consumed += $bucket->datalen;
        }

        while (($position = \strpos($this->buffer, "\r\n")) !== false) {
            $line = \substr($this->buffer, 0, $position);
            $this->buffer = \substr($this->buffer, $position + 2);

            $bucket = \stream_bucket_new($this->stream, $this->repairLine($line) . "\r\n");
            \stream_bucket_append($out, $bucket);
        }

        if ($closing && $this->buffer !== '') {
            $line = (string)\preg_replace('/^(\s*)/', '$1' . $this->carry, $this->buffer, 1);
            $bucket = \stream_bucket_new($this->stream, $line);

            \stream_bucket_append($out, $bucket);
            $this->buffer = '';
            $this->carry = '';
        }

        return PSFS_PASS_ON;
    }

    private function repairLine(string $line): string
    {
        $line = (string)\preg_replace('/^(\s*)/', '$1' . $this->carry, $line, 1);
        $this->carry = '';

        if (!\str_ends_with($line, '=')) {
            return $line;
        }

        if (!\preg_match('/((?:=[0-9A-F]{2})+)=$/', $line, $matches, PREG_OFFSET_CAPTURE)) {
            return $line;
        }

        $sequence = $matches[1][0];
        $offset = $matches[1][1];

        $bytes = \str_split($sequence, 3);
        $firstByte = \hexdec(\substr($bytes[0], 1, 2));

        $expectedLength = match (true) {
            $firstByte >= 0xC2 && $firstByte <= 0xDF => 2,
            $firstByte >= 0xE0 && $firstByte <= 0xEF => 3,
            $firstByte >= 0xF0 && $firstByte <= 0xF4 => 4,
            default => 0,
        };

        if ($expectedLength === 0 || \count($bytes) >= $expectedLength) {
            return $line;
        }

        $this->carry = $sequence;

        return \substr($line, 0, $offset) . '=';
    }

    public static function registerFilter(): void
    {
        if (!self::$registered) {
            \stream_filter_register(self::REPAIR_FILTER, self::class);
            self::$registered = true;
        }
    }
}
