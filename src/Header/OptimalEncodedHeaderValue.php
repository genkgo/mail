<?php
declare(strict_types=1);

namespace Genkgo\Mail\Header;

use Genkgo\Mail\Stream\OptimalTransferEncodedPhraseStream;
use Genkgo\Mail\Stream\OptimalTransferEncodedTextStream;

final class OptimalEncodedHeaderValue
{
    public const FOLDING = "\r\n ";

    /**
     * @var string
     */
    private $encoded;

    /**
     * @var string
     */
    private $encoding = '7bit';

    /**
     * @param string $value
     * @param bool $phrase
     */
    public function __construct(string $value, bool $phrase = false)
    {
        if ($phrase === true) {
            $encoded = new OptimalTransferEncodedPhraseStream($value, 68, self::FOLDING);
        } else {
            $encoded = new OptimalTransferEncodedTextStream($value, 68, self::FOLDING);
        }

        /** @var string $encoding */
        $encoding = $encoded->getMetadata(['transfer-encoding'])['transfer-encoding'];
        $this->encoding = $encoding;

        switch ($this->encoding) {
            case '7bit':
            case '8bit':
                $this->encoded = (string) $encoded;
                break;
            case 'base64':
                $this->encoded = $this->encodeBase64($value);
                break;
            case 'quoted-printable':
                $this->encoded = \str_replace(
                    '=' . self::FOLDING,
                    '?=' . self::FOLDING . '=?UTF-8?Q?',
                    \sprintf(
                        '=?%s?Q?%s?=',
                        'UTF-8',
                        \preg_replace(
                            ['/\?/', '/_/', '/&/', '/(?<!^) /m'],
                            ['=3F', '=5F', '=26', '_'],
                            (string) $encoded
                        )
                    )
                );
                break;
            default:
                throw new \UnexpectedValueException('Unknown encoding ' . $this->encoding);
        }
    }

    private function encodeBase64(string $value): string
    {
        // RFC 2047 allows 75 characters per word. After the 12-character
        // wrapper, 60 Base64 characters fit, representing 45 input bytes.
        $words = [];
        $length = \strlen($value);
        for ($offset = 0; $offset < $length; $offset += $bytes) {
            $bytes = 45;
            // Move up to three UTF-8 continuation bytes to the next word.
            while ($bytes > 42 && isset($value[$offset + $bytes]) && (\ord($value[$offset + $bytes]) & 0xC0) === 0x80) {
                --$bytes;
            }
            $words[] = '=?UTF-8?B?' . \base64_encode(\substr($value, $offset, $bytes)) . '?=';
        }

        return \implode(self::FOLDING, $words);
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->encoded;
    }

    /**
     * @return string
     */
    public function getEncoding(): string
    {
        return $this->encoding;
    }

    /**
     * @param string $value
     * @return OptimalEncodedHeaderValue
     */
    public static function forPhrase(string $value): self
    {
        return new self($value, true);
    }
}
