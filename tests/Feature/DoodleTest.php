<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Pages that are empty or broken have a drawing (resources/views/doodles), and what deletes for ever needs more than one tap. */
class DoodleTest extends TestCase
{
    /** The view box of a drawing is its name tag: every drawing has another one. */
    private function drawingsOn(string $html): array
    {
        preg_match_all('/<svg class="doodle" viewBox="([^"]+)"/', $html, $found);

        return $found[1];
    }

    /** They were made on another site. Only plain shapes in the two colours of our pages may come in, and no code. */
    public function test_a_drawing_has_only_shapes_and_the_colours_of_the_page(): void
    {
        $files = File::files(resource_path('views/doodles'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $drawing = view('doodles.'.$file->getBasename('.blade.php'))->render();
            preg_match_all('/<([a-zA-Z]+)/', $drawing, $shapes);
            preg_match_all('/ ([a-zA-Z-]+)="/', $drawing, $details);
            preg_match_all('/ (?:fill|stroke)="([^"]*)"/', $drawing, $colours);
            preg_match_all('/ id="([^"]*)"/', $drawing, $ids);

            $this->assertSame([], array_values(array_diff($shapes[1], ['svg', 'defs', 'clipPath', 'g', 'path'])), $file->getFilename());
            $this->assertSame([], array_values(array_diff($details[1], ['class', 'viewBox', 'width', 'aria-hidden', 'id', 'clip-path', 'd', 'fill', 'stroke',
                'stroke-width', 'stroke-linecap', 'stroke-linejoin'])), $file->getFilename());
            $this->assertSame([], array_values(array_diff($colours[1], ['none', 'currentColor', 'var(--paper, #fff)'])), $file->getFilename());
            $this->assertSame(array_unique($ids[1]), $ids[1], $file->getFilename());
        }
    }

    public function test_every_broken_page_has_a_drawing_of_its_own_and_a_way_out(): void
    {
        $drawings = [];
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $page = view("errors.$code")->render();
            $this->assertCount(1, $this->drawingsOn($page), $code);
            $this->assertStringContainsString('<a class="btn" href="'.$this->person->owner->homeUrl().'"', $page);
            $drawings[] = $this->drawingsOn($page)[0];
        }
        $this->assertSame(array_unique($drawings), $drawings);
        $this->get('/nothing-here')->assertNotFound()->assertSee('class="doodle"', false);
        $this->assertCount(1, $this->drawingsOn($this->get(route('offline'))->getContent()));
    }

    public function test_the_drawing_goes_when_there_is_something_to_show(): void
    {
        $pages = ['today', 'records', 'medicines', 'stock', 'alarms'];
        foreach ($pages as $page) {
            $this->assertCount(1, $this->drawingsOn($this->get(route($page, $this->person))->getContent()), $page);
        }

        $this->pressure();
        $this->medicine();
        foreach ($pages as $page) {
            $this->assertCount(0, $this->drawingsOn($this->get(route($page, $this->person))->getContent()), $page);
        }
    }

    /** A search in an emergency that finds nothing leads to somebody who answers. */
    public function test_the_first_aid_search_ends_with_a_number_to_tap(): void
    {
        $this->get(route('first-aid'))->assertOk()->assertSee('data-nothing', false)->assertSee('href="tel:16263"', false);
    }

    /** js/app.js: held down the button deletes, a short tap asks the question of the form. Without a question a short tap would delete. */
    public function test_a_button_that_deletes_for_ever_has_a_question(): void
    {
        foreach ([route('person.edit', $this->person), route('medicine.edit', [$this->person, $this->medicine()]), route('account')] as $address) {
            $forms = array_values(preg_grep('/data-hold/', explode('<form ', $this->get($address)->assertOk()->getContent())));
            $this->assertCount(1, $forms, $address);
            $this->assertMatchesRegularExpression('/^[^>]*data-ask="[^"]+\?"/', $forms[0], $address);
        }
    }
}
