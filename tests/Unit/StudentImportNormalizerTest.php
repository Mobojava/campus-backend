<?php

namespace Tests\Unit;

use App\Services\StudentImport\ImportValueNormalizer;
use Tests\TestCase;

class StudentImportNormalizerTest extends TestCase
{
    public function test_national_id_is_normalized_padded_and_validated(): void
    {
        $valid = ImportValueNormalizer::nationalId(' ۱۲۳ ۴۵۶ ۷۸۹۱ ');

        $this->assertSame('1234567891', $valid['value']);
        $this->assertFalse($valid['corrected']);
        $this->assertNull($valid['reason']);

        $padded = ImportValueNormalizer::nationalId('123456789');

        $this->assertSame('0123456789', $padded['value']);
        $this->assertTrue($padded['corrected']);
        $this->assertNull($padded['reason']);

        $invalid = ImportValueNormalizer::nationalId('1234567890');

        $this->assertNull($invalid['value']);
        $this->assertSame('کد ملی معتبر نیست.', $invalid['reason']);

        $nonNumeric = ImportValueNormalizer::nationalId('۱۲۳۴۵۶۷۸۹a');

        $this->assertNull($nonNumeric['value']);
        $this->assertSame('کد ملی باید فقط شامل رقم باشد.', $nonNumeric['reason']);
    }

    public function test_student_number_handles_numbers_scientific_notation_and_text(): void
    {
        $this->assertSame('40123457', ImportValueNormalizer::studentNumber(40123457.0)['value']);
        $this->assertSame('40123457', ImportValueNormalizer::studentNumber('4.0123457E+07')['value']);
        $this->assertSame('40123456', ImportValueNormalizer::studentNumber('۴۰۱۲۳۴۵۶')['value']);
        $this->assertSame('001234', ImportValueNormalizer::studentNumber('001234')['value']);
        $this->assertSame('ST-401_2', ImportValueNormalizer::studentNumber('ST-401_2')['value']);

        $decimal = ImportValueNormalizer::studentNumber(12.5);

        $this->assertNull($decimal['value']);
        $this->assertSame('شمارهٔ دانشجویی باید عدد صحیح باشد.', $decimal['reason']);

        $empty = ImportValueNormalizer::studentNumber(' ');

        $this->assertNull($empty['value']);
        $this->assertSame('شمارهٔ دانشجویی خالی است.', $empty['reason']);
    }

    public function test_phone_is_normalized_to_iranian_mobile_and_invalid_is_only_a_warning(): void
    {
        $this->assertSame('09123456789', ImportValueNormalizer::phone('+98 912 345 6789')['value']);
        $this->assertSame('09121234567', ImportValueNormalizer::phone('0098 912 123 4567')['value']);
        $this->assertSame('09121234567', ImportValueNormalizer::phone('9121234567')['value']);
        $this->assertSame('09123456789', ImportValueNormalizer::phone('۰۹۱۲۳۴۵۶۷۸۹')['value']);

        $invalid = ImportValueNormalizer::phone('123');

        $this->assertNull($invalid['value']);
        $this->assertSame('شمارهٔ همراه نامعتبر است و خالی ذخیره می‌شود.', $invalid['warning']);
        $this->assertNull(ImportValueNormalizer::phone('')['warning']);
    }

    public function test_gender_course_and_text_synonyms_are_normalized(): void
    {
        $this->assertSame('male', ImportValueNormalizer::gender('آقا'));
        $this->assertSame('male', ImportValueNormalizer::gender('M'));
        $this->assertSame('female', ImportValueNormalizer::gender('خانم'));
        $this->assertSame('female', ImportValueNormalizer::gender('female'));
        $this->assertNull(ImportValueNormalizer::gender('نامشخص'));

        $this->assertSame('daily', ImportValueNormalizer::courseType('روزانه'));
        $this->assertSame('evening', ImportValueNormalizer::courseType('شبانه'));
        $this->assertSame('evening', ImportValueNormalizer::courseType('نوبت دوم'));
        $this->assertSame('daily', ImportValueNormalizer::courseType('Day'));
        $this->assertNull(ImportValueNormalizer::courseType('نامشخص'));

        $this->assertSame('علی یکی', ImportValueNormalizer::text(" علی يكي\u{200F} "));
    }

    public function test_full_name_is_split_on_the_first_space(): void
    {
        $this->assertSame(
            ['first_name' => 'علی', 'last_name' => 'رضا محمدی'],
            ImportValueNormalizer::splitFullName('علی رضا محمدی'),
        );
    }

    public function test_header_guessing_matches_persian_arabic_and_english_names(): void
    {
        $this->assertSame('national_id', ImportValueNormalizer::guessField('کد ملی'));
        $this->assertSame('national_id', ImportValueNormalizer::guessField('کد ملی دانشجو'));
        $this->assertSame('student_number', ImportValueNormalizer::guessField('شمارهٔ دانشجویی'));
        $this->assertSame('full_name', ImportValueNormalizer::guessField('نام و نام خانوادگی'));
        $this->assertSame('last_name', ImportValueNormalizer::guessField('Last Name'));
        $this->assertSame('phone', ImportValueNormalizer::guessField('Mobile'));
        $this->assertSame('course_type', ImportValueNormalizer::guessField('نوع دوره'));
        $this->assertNull(ImportValueNormalizer::guessField('توضیحات'));
    }
}
