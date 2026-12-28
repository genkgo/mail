<?php
declare(strict_types=1);

namespace Genkgo\TestMail\Unit\Header;

use Genkgo\TestMail\AbstractTestCase;
use Genkgo\Mail\Header\Subject;
use Genkgo\Mail\Header\HeaderLine;

final class SubjectTest extends AbstractTestCase
{
    /**
     * @test
     * @dataProvider provideValues
     */
    public function it_produces_correct_values($subject, $constructed, $headerName, $headerValue): void
    {
        if ($constructed) {
            $header = new Subject($subject);
            $this->assertEquals($headerName, (string)$header->getName());
            $this->assertEquals($headerValue, (string)$header->getValue());
        } else {
            $this->expectException(\InvalidArgumentException::class);
            new Subject($subject);
        }
    }

    /**
     * @test
     */
    public function it_can_be_constructed_with_a_multi_byte_name_leading_to_new_line_in_single_byte(): void
    {
        $subject = new Subject('Миха');
        $this->assertEquals('=?UTF-8?B?0JzQuNGF0LA=?=', (string)$subject->getValue());
    }

    /**
     * @test
     */
    public function it_folds_long_subjects_between_complete_base64_words(): void
    {
        $subject = new Subject('あいうえおかきくけこさしすせそたちつてと');
        $this->assertSame(
            "Subject:\r\n =?UTF-8?B?44GC44GE44GG44GI44GK44GL44GN44GP44GR44GT44GV44GX44GZ44Gb44Gd?=\r\n =?UTF-8?B?44Gf44Gh44Gk44Gm44Go?=",
            (string)new HeaderLine($subject)
        );
    }

    /**
     * @test
     */
    public function it_keeps_multibyte_characters_intact_when_folding_base64_words(): void
    {
        $subject = new Subject(\str_repeat('🌍', 12));
        $this->assertSame(
            '=?UTF-8?B?' . \base64_encode(\str_repeat('🌍', 11)) . "?=\r\n =?UTF-8?B?" . \base64_encode('🌍') . '?=',
            (string)$subject->getValue()
        );
    }

    /**
     * @test
     */
    public function it_does_not_add_a_space_in_subject(): void
    {
        $subject = new Subject('AAAAAAAAAAA - Aaaaaa aaa aaaaaaa: “Aaaa Aaaaaaaaa aaaaa aaaa aaaaaa aaaaaaaaa”');
        $this->assertEquals(
            "=?UTF-8?Q?AAAAAAAAAAA_-_Aaaaaa_aaa_aaaaaaa:_=E2=80=9CAaaa_Aaaaaaaaa_aaaaa_aaa?=\r\n =?UTF-8?Q?a_aaaaaa_aaaaaaaaa=E2=80=9D?=",
            (string)$subject->getValue()
        );
    }

    /**
     * @test
     */
    public function it_encodes_a_question_mark_and_spaces_as_underscore_with_quoted_printable_encoding(): void
    {
        $subject = new Subject(
            'Aaaaaaaaaaaaaaaaaa én aa aaaa aaaa aaa aaaaaa (aaa)aaaa? Aaaa aaaa aaaaaa!'
        );

        $this->assertEquals(
            "=?UTF-8?Q?Aaaaaaaaaaaaaaaaaa_=C3=A9n_aa_aaaa_aaaa_aaa_aaaaaa_(aaa)aaaa=3F_Aaaa_?=\r\n =?UTF-8?Q?aaaa_aaaaaa!?=",
            (string)$subject->getValue()
        );
    }

    /**
     * @test
     */
    public function it_encodes_underscores_with_quoted_printable_encoding(): void
    {
        $subject = new Subject(
            'Aaaaaaaaaaaaaaaaaa én _ aa aaaa aaaa aaa aaaaaa (aaa)aaaa? Aaaa aaaa aaaaaa!'
        );

        $this->assertEquals(
            "=?UTF-8?Q?Aaaaaaaaaaaaaaaaaa_=C3=A9n_=5F_aa_aaaa_aaaa_aaa_aaaaaa_(aaa)aaaa=3F_Aaa?=\r\n =?UTF-8?Q?a_aaaa_aaaaaa!?=",
            (string)$subject->getValue()
        );
    }

    /**
     * @test
     */
    public function it_encodes_ampersand_with_quoted_printable_encoding(): void
    {
        $subject = new Subject(
            'Aaaaaaaaaaa 20 aaaaa Aaaaaaaaaaa ‘Aaaaaaaaaaaaaa Aaaaaaaa & Aaaaaaaaa’'
        );

        $this->assertEquals(
            "=?UTF-8?Q?Aaaaaaaaaaa_20_aaaaa_Aaaaaaaaaaa_=E2=80=98Aaaaaaaaaaaaaa_Aaaaaaaa_=26?=\r\n =?UTF-8?Q?_Aaaaaaaaa=E2=80=99?=",
            (string)$subject->getValue()
        );
    }

    /**
     * @test
     */
    public function it_encodes_subject_with_special_char_at_the_end_quoted_printable_encoding_correctly(): void
    {
        $subject = new Subject(
            '[TEST] Loru ipsumx consectetur amet sit vel | Duis et non sed coördinator | Consectetur sed ut maecenas'
        );

        $this->assertEquals(
            "=?UTF-8?Q?[TEST]_Loru_ipsumx_consectetur_amet_sit_vel_|_Duis_et_non_sed_co?=\r\n =?UTF-8?Q?=C3=B6rdinator_|_Consectetur_sed_ut_maecenas?=",
            (string)$subject->getValue()
        );
    }

    /**
     * @return array
     */
    public function provideValues(): array
    {
        return [
            ['Value', true, 'Subject', 'Value'],
            ["x \n y", false, '', ''],
            ["x \r\n y", false, '', ''],
            ["x \r y", false, '', ''],
        ];
    }
}
