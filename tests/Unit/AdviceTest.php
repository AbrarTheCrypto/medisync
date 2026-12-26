<?php

namespace Tests\Unit;

use App\Support\BloodPressure;
use App\Support\BloodSugar;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The files with the advice: resources/steps.php and resources/first-aid/. Only their form is checked, the words may change. */
class AdviceTest extends TestCase
{
    /** Both languages need the same parts with the same number of lines, and no line may be empty. */
    private function assertComplete(array $advice, array $lists, array $sentences): void
    {
        $lines = fn (string $language) => array_map(fn ($part) => count((array) $part), $advice[$language]);
        $this->assertEquals($lines('en'), $lines('bn'));

        foreach (['en' => 0, 'bn' => 1] as $language => $bangla) {
            $this->assertSame([], array_diff([...$lists, ...$sentences], array_keys($advice[$language])));
            $this->assertSame($bangla, preg_match('/\p{Bengali}/u', $advice[$language]['title']));

            foreach ($advice[$language] as $part => $text) {
                $this->assertSame(in_array($part, $lists), is_array($text), $part);
                $this->assertNotContains('', array_map(trim(...), (array) $text), $part);
            }
        }
    }

    #[DataProvider('everyGroup')]
    public function test_every_group_of_pressure_and_sugar_says_what_to_do(string $group): void
    {
        $advice = (require resource_path('steps.php'))[$group];

        $this->assertComplete($advice, ['now', 'home', 'dont', 'danger'], ['title', 'later']);
        $this->assertIsBool($advice['call']);
        $this->assertTrue($advice['again'] === null || $advice['again'] > 0);
        $this->assertSame($advice['call'], ($advice['alert'] ?? 0) === 3);
        $this->assertSame([], array_diff($advice['once'] ?? [], array_keys($advice['en']['now'])));       // the lines that are only for the first measurement
    }

    public static function everyGroup(): array
    {
        return array_map(fn ($group) => [$group], [...BloodPressure::GROUPS, ...BloodSugar::GROUPS]);
    }

    #[DataProvider('everyTopic')]
    public function test_every_first_aid_file_is_complete(string $file): void
    {
        $topic = require __DIR__.'/../../resources/first-aid/'.$file;

        $this->assertMatchesRegularExpression('/^[a-z-]+\.php$/', $file);
        $this->assertComplete($topic, ['signs', 'do', 'dont'], ['title', 'line', 'words']);
        $this->assertContains($topic['group'], ['now', 'home', 'daily']);
        $this->assertIsBool($topic['call']);
        $this->assertTrue(str_contains(file_get_contents(public_path('icons.svg')), 'id="'.$topic['icon'].'"'), $topic['icon'].' is not in icons.svg');
        $this->assertNotEmpty($topic['sources']);
        $this->assertSame([], preg_grep('~^https://~', $topic['sources'], PREG_GREP_INVERT));
    }

    public static function everyTopic(): array
    {
        $files = array_map(basename(...), glob(__DIR__.'/../../resources/first-aid/*.php'));

        return array_combine($files, array_map(fn ($file) => [$file], $files));
    }
}
