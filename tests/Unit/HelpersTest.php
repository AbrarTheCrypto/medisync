<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The small functions in app/helpers.php: what they write on an English page and on a Bangla page. */
class HelpersTest extends TestCase
{
    #[DataProvider('texts')]
    public function test_numbers_tablets_times_and_days_in_both_languages(callable $text, string $english, string $bangla): void
    {
        $this->assertSame($english, $text());

        app()->setLocale('bn');
        $this->assertSame($bangla, $text());
    }

    public static function texts(): array
    {
        return [
            [fn () => num(128), '128', '১২৮'], [fn () => num('130/80'), '130/80', '১৩০/৮০'], [fn () => num(6.40), '6.4', '৬.৪'], [fn () => num(null), '', ''],
            [fn () => units(0), '0', '০'], [fn () => units(10), '10', '১০'], [fn () => units(0.25), '¼', '¼'], [fn () => units(1.5), '1½', '১½'],
            [fn () => units(2.75), '2¾', '২¾'], [fn () => units(0.33), '0.33', '০.৩৩'],
            [fn () => clock('00:15'), '12:15 AM', 'রাত ১২:১৫'], [fn () => clock('04:00'), '4:00 AM', 'ভোর ৪:০০'],
            [fn () => clock('08:00'), '8:00 AM', 'সকাল ৮:০০'], [fn () => clock(now()), '12:00 PM', 'দুপুর ১২:০০'],
            [fn () => clock('15:30'), '3:30 PM', 'বিকাল ৩:৩০'], [fn () => clock('18:00'), '6:00 PM', 'সন্ধ্যা ৬:০০'],
            [fn () => day(today()), '26 December', '২৬ ডিসেম্বর'], [fn () => day(today(), weekday: true), 'Saturday, 26 December', 'শনিবার, ২৬ ডিসেম্বর'],
            [fn () => nearDay(now()->subDay()), 'Yesterday', 'গতকাল'], [fn () => nearDay(now()->subDays(2)), '24 December', '২৪ ডিসেম্বর'],
        ];
    }

    public function test_bangla_digits_become_latin_digits(): void
    {
        $this->assertSame('0123456789/80', latinDigits('০১২৩৪৫৬৭৮৯/৮0'));
    }
}
