<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Support\Prescription;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** A photo of a prescription becomes a list, the family checks it, and then it goes into the profile. */
class PrescriptionTest extends TestCase
{
    /** Lines the way Tesseract gives them back: text, how far down, height of the letters */
    private function lines(string ...$texts): array
    {
        return collect($texts)->values()->map(fn ($text, $i) => ['text' => $text, 'y' => 100 + $i * 40, 'height' => 20])->all();
    }

    private function words(array $medicine): string
    {
        $dose = $medicine['dose'];

        return $medicine['name'].': '.($dose ? implode('+', [$dose['morning'], $dose['noon'], $dose['evening'], $dose['night']])." {$dose['food']} {$dose['days']}" : 'open').($medicine['sure'] ? '' : ' ?');
    }

    public function test_names_and_doses_are_put_together(): void
    {
        $both = $this->lines('Dr. Farhana Islam', 'BP: 150/90 mmHg', '1. TAB. AMLODIPINE 5mg', '1+0+0 after food 30 days', '2. Cap. Esoprex 20 mg 1+0+1 before food 7 days', 'Syp. Tusca 2 spoons', 'Come back after 1 month');
        $found = Prescription::medicines($both, $both, $both);

        $this->assertSame(['Amlodipine 5 mg: 1+0+0+0 after 30', 'Esoprex 20 mg: 1+0+0+1 before 7', 'Tusca 2 spoons: open ?'], array_map($this->words(...), $found));
        $this->assertSame(['round', 'capsule', null], array_column($found, 'shape'));
    }

    /** A wrong dose is worse than none. */
    public function test_a_dose_stays_open_when_the_two_readings_differ(): void
    {
        $name = 'Tab. Losartan 50 mg';
        $read = fn (string $one, string $other) => $this->words(Prescription::medicines([], $this->lines($name, $one), $this->lines($name, $other))[0]);

        $this->assertSame('Losartan 50 mg: 1+0+0+1 any ', $read('1+0+1', '১+০+১'));
        $this->assertSame('Losartan 50 mg: open ?', $read('1+0+1', '১+০+০'));
        $this->assertSame('Losartan 50 mg: 1+0+0+1 any  ?', $read('1+0+1', 'x y z'));           // only one of them could read it: look twice
        $this->assertSame('Losartan 50 mg: open ?', $read('9+0+9', '7+0+7'));                    // nobody takes nine tablets
    }

    public function test_the_sample_goes_from_the_photo_into_the_profile(): void
    {
        $this->medicine(['name' => 'Linatab M 2.5/500']);
        $this->post(route('prescription.read', $this->person), ['sample' => 1])->assertRedirect(route('prescription', $this->person));

        $page = $this->get(route('prescription', $this->person))->assertOk()->assertSee('Ace XR 665 mg')->assertSee('Already on the list')->assertSee('Antazol');
        $this->assertCount(7, $page->viewData('found')['medicines']);
        $this->assertDatabaseCount('medicines', 1);                                            // nothing is saved before the family says yes

        $rows = [
            ['add' => 1, 'name' => 'Ace XR 665 mg', 'dose' => '১+০+১ খাবারের পরে ৭ দিন', 'shape' => 'round'],
            ['name' => 'Not ticked', 'dose' => '', 'shape' => 'round'],
            ['add' => 1, 'name' => 'Esoprex 20 mg', 'dose' => '1+0+1 before food', 'shape' => 'capsule'],
        ];
        $this->put(route('prescription.save', $this->person), ['medicines' => $rows])->assertRedirect(route('medicines', $this->person))->assertSessionHasNoErrors();

        $this->assertSame(['Linatab M 2.5/500', 'Ace XR 665 mg', 'Esoprex 20 mg'], Medicine::orderBy('id')->pluck('name')->all());
        $this->assertSame(['1+0+1', 'after', 7, null], [($ace = Medicine::firstWhere('name', 'Ace XR 665 mg'))->dose(), $ace->food, $ace->courseDays(), $ace->stock]);
        $this->get(route('prescription', $this->person))->assertDontSee('Esoprex');           // the list is gone

        // On a slow line the same list comes twice. Nothing is doubled, and nobody hears about a mistake.
        $this->put(route('prescription.save', $this->person), ['medicines' => $rows])->assertRedirect(route('medicines', $this->person))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('medicines', 3);
    }

    public function test_nothing_is_saved_when_one_ticked_line_is_wrong(): void
    {
        $this->medicine(['name' => 'Losartan 50 mg']);
        $row = ['add' => 1, 'name' => 'Napa', 'dose' => '1+0+1', 'shape' => 'round'];

        foreach ([[...$row, 'dose' => 'three'], [...$row, 'dose' => ''], [...$row, 'name' => ''], [...$row, 'name' => 'LOSARTAN 50 mg'], [...$row, 'shape' => 'star'], [...$row, 'name' => str_repeat('x', 81)]] as $wrong) {
            $this->put(route('prescription.save', $this->person), ['medicines' => [[...$row, 'name' => 'Good one'], $wrong]])->assertSessionHasErrors();
        }

        $this->put(route('prescription.save', $this->person), ['medicines' => [$row, $row]])->assertSessionHasErrors();         // twice the same
        $this->put(route('prescription.save', $this->person), ['medicines' => [['name' => 'Napa']]])->assertSessionHasErrors('medicines');
        $this->put(route('prescription.save', $this->person), ['medicines' => 'text'])->assertSessionHasErrors('medicines');
        $this->assertDatabaseCount('medicines', 1);
    }

    public function test_the_list_belongs_to_one_person_only(): void
    {
        $mother = $this->profileMadeBy($this->person->owner);
        $this->post(route('prescription.read', $this->person), ['sample' => 1]);

        $this->get(route('prescription', $mother))->assertDontSee('Ace XR');
        $this->delete(route('prescription.forget', $this->person));
        $this->get(route('prescription', $this->person))->assertDontSee('Ace XR');
    }

    public function test_only_a_picture_is_read_and_it_is_not_kept(): void
    {
        Process::fake(['*' => "level\n"]);                                                     // a reading without a single word
        $before = glob(sys_get_temp_dir().'/photo*');

        foreach ([UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;'), UploadedFile::fake()->image('x.jpg')->size(9000), null] as $file) {
            $this->post(route('prescription.read', $this->person), ['photo' => $file])->assertSessionHasErrors('photo');
        }
        Process::assertNothingRan();

        $this->post(route('prescription.read', $this->person), ['photo' => UploadedFile::fake()->image('x.jpg', 900, 1200)])->assertSessionHasErrors('photo');
        Process::assertRanTimes(fn ($process) => $process->command[0] === 'tesseract', 3);
        $this->assertSame($before, glob(sys_get_temp_dir().'/photo*'));
    }

    /** With the real program, where it is installed */
    public function test_tesseract_reads_the_printed_sample(): void
    {
        if (! Prescription::canRead()) {
            $this->markTestSkipped('Tesseract is not on this computer.');
        }

        $found = Prescription::read(file_get_contents(public_path('img/prescription.jpg')));

        $this->assertSame(['Ace XR 665 mg', 'Antazol 0.1%', 'Fexofast 120 mg', 'Esoprex 20 mg', 'Montilab 10 mg', 'Renovit', 'Linatab M 2.5/500'], array_column($found, 'name'));
        $this->assertSame([[1.0, 0.0, 0.0, 1.0], 7], [array_values(array_slice($found[0]['dose'], 0, 4)), $found[0]['dose']['days']]);
    }
}
