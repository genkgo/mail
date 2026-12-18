<?php
declare(strict_types=1);

namespace Genkgo\TestMail\Unit\Header;

use Genkgo\Mail\Header\HeaderValue;
use Genkgo\Mail\Header\HeaderValueParameter;
use Genkgo\TestMail\AbstractTestCase;

final class HeaderValueParameterTest extends AbstractTestCase
{
    /**
     * @test
     */
    public function it_allows_special_characters(): void
    {
        $parameter = new HeaderValueParameter('test', 'ë');
        $this->assertEquals('test*=UTF-8\'\'%C3%AB', (string)$parameter);
    }

    /**
     * @test
     */
    public function it_allows_new_lines(): void
    {
        $parameter = new HeaderValueParameter('test', "\n");
        $this->assertEquals('test*=UTF-8\'\'%0A', (string)$parameter);
    }

    /**
     * @test
     */
    public function it_encodes_with_t_specials(): void
    {
        $parameter = new HeaderValueParameter('test', 'something(else)');
        $this->assertEquals('test="something(else)"', (string)$parameter);
    }

    /**
     * @test
     */
    public function it_can_parse_a_string(): void
    {
        $parameter = HeaderValueParameter::fromString('charset="utf-8"');

        $this->assertEquals((string)$parameter, 'charset=utf-8');
        $this->assertEquals('charset', $parameter->getName());
        $this->assertEquals('utf-8', $parameter->getValue());
    }

    /**
     * @test
     */
    public function it_can_parse_an_unquoted_string(): void
    {
        $parameter = HeaderValueParameter::fromString('charset=utf-8');

        $this->assertEquals((string)$parameter, 'charset=utf-8');
        $this->assertEquals($parameter->getName(), 'charset');
        $this->assertEquals($parameter->getValue(), 'utf-8');
    }

    /**
     * @test
     */
    public function it_does_not_parse_invalid_values(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        HeaderValueParameter::fromString('charset,utf-8');
    }

    /**
     * @test
     */
    public function it_parses_boundaries_with_equals_sign(): void
    {
        $parameter = HeaderValueParameter::fromString('boundary="=_eefbb4065a799f07713527ce1cd9db07"');
        $this->assertEquals('boundary', $parameter->getName());
        $this->assertEquals('=_eefbb4065a799f07713527ce1cd9db07', $parameter->getValue());
    }

    /**
     * @test
     */
    public function it_escapes_quotes_and_backslashes_in_quoted_values(): void
    {
        $parameter = new HeaderValueParameter('filename', 'a "b" \\ c.txt');
        $this->assertEquals('filename="a \\"b\\" \\\\ c.txt"', (string)$parameter);
    }

    /**
     * @test
     */
    public function it_unescapes_quoted_pairs_when_parsing(): void
    {
        $parameter = HeaderValueParameter::fromString('filename="a \\"b\\" \\\\ c.txt"');
        $this->assertEquals('a "b" \\ c.txt', $parameter->getValue());
    }

    /**
     * @test
     */
    public function it_parses_what_it_produces_for_quotes_and_backslashes(): void
    {
        $value = 'a "b" \\ c.txt';
        $headerValue = HeaderValue::fromString('attachment; ' . new HeaderValueParameter('filename', $value));
        $this->assertEquals($value, $headerValue->getParameter('filename')->getValue());
    }
}
