<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\StockEntry;
use App\Support\Reminders;
use App\Support\Stock;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The tablets at home: how long they last, what to buy, and who bought it. It is Saturday, 26 December 2026, 12:00. */
class StockTest extends TestCase
{
    private function look(array $medicine): object
    {
        $this->medicine($medicine);

        return Stock::of($this->person->fresh())->first();
    }

    /** One tablet at 8:00 and one at 22:00, unless something else is said. The one of this morning is not taken yet. */
    #[DataProvider('plans')]
    public function test_it_says_until_when_the_tablets_last(array $medicine, string $state, string $words, int $buy): void
    {
        $one = $this->look($medicine);

        $this->assertSame([$state, $words, $buy], [$one->state, Stock::inWords($one), $one->buy]);
    }

    public static function plans(): array
    {
        $old = ['starts_at' => '2026-12-01'];

        return [
            'nobody has counted' => [[...$old, 'stock' => null], 'unknown', 'Not counted yet', 60],
            'nothing left' => [[...$old, 'stock' => 0], 'out', 'No tablet left for the next dose', 60],
            'one for now' => [[...$old, 'stock' => 1], 'low', 'Enough until today, morning', 59],
            'a week' => [[...$old, 'stock' => 14], 'low', 'Enough until 1 January, night', 46],
            'more than a week' => [[...$old, 'stock' => 18], 'ok', 'Enough until 3 January, night', 42],
            'more than a month' => [[...$old, 'stock' => 100], 'ok', 'Enough for more than 30 days', 0],
            'half tablets' => [[...$old, 'stock' => 3, 'morning' => .5, 'night' => 0], 'low', 'Enough until 31 December, morning', 12],
            'once a week' => [['starts_at' => '2026-12-21', 'stock' => 1, 'every' => 7, 'night' => 0], 'ok', 'Enough until 28 December, morning', 3],
            'the course is shorter' => [['starts_at' => '2026-12-26', 'stock' => 10, 'ends_at' => '2026-12-31'], 'ok', 'Enough until the end', 0],
            'too old' => [[...$old, 'stock' => 50, 'expires_on' => '2026-11-30'], 'expired', 'Too old, the date on the strip is over', 60],
        ];
    }

    public function test_a_dose_that_was_taken_today_does_not_count_again(): void
    {
        $medicine = $this->medicine(['stock' => 1, 'starts_at' => '2026-12-01']);
        $this->taken($medicine);

        $this->assertSame('Enough until today, night', Stock::inWords(Stock::of($this->person->fresh())->first()));
    }

    public function test_bought_tablets_are_added_and_the_entry_says_who_and_how_many(): void
    {
        foreach ([[2.5, '৩০', 32.5], [null, 10, 10.0], [9500, 1000, 9999.0]] as [$before, $add, $after]) {
            $medicine = $this->medicine(['stock' => $before]);
            $this->post(route('stock.bought', [$this->person, $medicine]), ['add' => $add])->assertSessionHasNoErrors();
            $this->assertSame($after, $medicine->refresh()->stock);
        }

        $this->assertSame(['bought', 9500.0, 9999.0, $this->person->owner_id], array_values(StockEntry::latest('id')->first()->only('kind', 'before', 'after', 'user_id')));
        $this->get(route('stock', $this->person))->assertSee('+30')->assertSee('Arif');
    }

    public function test_counting_again_replaces_the_number_and_keeps_the_date_of_the_strip(): void
    {
        $medicine = $this->medicine(['stock' => 20]);
        $this->put(route('stock.counted', [$this->person, $medicine]), ['stock' => '১৭', 'expires_on' => '2027-02'])->assertSessionHasNoErrors();
        $this->assertSame([17.0, '2027-02-28'], [$medicine->refresh()->stock, $medicine->expires_on->toDateString()]);

        $this->put(route('stock.counted', [$this->person, $medicine]), ['stock' => 17, 'expires_on' => '']);
        $this->assertSame([null, 1], [$medicine->refresh()->expires_on, StockEntry::count()]);          // the same number is no news

        foreach ([['stock' => -1], ['stock' => ''], ['stock' => 5, 'expires_on' => 'soon'], ['stock' => 5, 'expires_on' => '1999-01']] as $wrong) {
            $this->put(route('stock.counted', [$this->person, $medicine]), $wrong)->assertSessionHasErrors();
        }
    }

    public function test_undo_takes_back_only_what_was_added(): void
    {
        $medicine = $this->medicine(['stock' => 4]);
        $undo = $this->post(route('stock.bought', [$this->person, $medicine]), ['add' => 30])->getSession()->get('undo');
        $this->post(route('dose.store', $this->person), ['slot' => 'morning', 'date' => '2026-12-26']);          // one was taken in between
        $this->delete($undo)->assertRedirect();

        $this->assertSame([3.0, 0], [$medicine->refresh()->stock, StockEntry::count()]);
        $this->delete($undo)->assertNotFound();
    }

    public function test_the_list_for_the_pharmacy_has_the_whole_family_but_only_whom_i_look_after(): void
    {
        $mother = $this->profileMadeBy($this->person->owner, ['name' => 'Salma']);
        $neighbour = $this->profileOf($this->member('Rokeya'));
        $neighbour->accesses()->create(['user_id' => $this->person->owner_id, 'level' => 'view']);

        foreach ([[$this->person, 'Mine'], [$mother, 'Hers'], [$neighbour, 'Not my business']] as [$person, $name]) {
            $this->medicine(['name' => $name, 'stock' => 1], $person);
        }

        $page = $this->get(route('stock', $this->person));
        $this->assertSame(['Mine', 'Hers'], $page->viewData('lists')->flatMap->rows->pluck('medicine.name')->all());
        $page->assertDontSee('Not my business');
    }

    public function test_the_phone_reminds_three_days_and_one_day_before_the_last_tablet(): void
    {
        $medicine = $this->medicine(['name' => 'Losartan', 'starts_at' => '2026-12-01']);
        $texts = function (int $tablets, string $time) use ($medicine) {
            $medicine->update(['stock' => $tablets]);

            return Reminders::between($this->person->owner->fresh(), Carbon::parse("2026-12-26 $time:00")->subMinute(), Carbon::parse("2026-12-26 $time:00"))->pluck('text')->all();
        };

        $this->assertSame(['Losartan. Enough until 28 December, night'], $texts(6, '10:00'));
        $this->assertSame(['Losartan. Enough until today, night'], $texts(2, '10:00'));
        $this->assertSame([[], [], []], [$texts(4, '10:00'), $texts(0, '10:00'), $texts(6, '10:01')]);
    }

    public function test_a_stopped_medicine_has_no_stock(): void
    {
        $medicine = $this->medicine(['stock' => 5, 'stopped_at' => now()]);

        $this->post(route('stock.bought', [$this->person, $medicine]), ['add' => 10])->assertNotFound();
        $this->assertSame(5.0, Medicine::first()->stock);
    }
}
