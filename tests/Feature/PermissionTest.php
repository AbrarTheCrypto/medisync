<?php

namespace Tests\Feature;

use App\Models\Person;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Who may do what with a profile. The three lists hold the name of every route about a person, see routes/web.php. */
class PermissionTest extends TestCase
{
    /** For everyone who may see the profile. */
    private const SEE = 'today records records.export reading.show medicines stock alarms alarms.calendar checkups family emergency report';

    /** Only with "see and manage". The routes that delete something come last. */
    private const MANAGE = 'person.edit person.update alarms.update reading.create reading.store reading.edit reading.update '
        .'dose.store dose.destroy medicine.create medicine.store medicine.edit medicine.update medicine.stop medicine.resume '
        .'stock.bought stock.counted stock.undo prescription prescription.read prescription.save prescription.forget '
        .'checkup.create checkup.store checkup.complaint checkup.close contact.store reading.destroy medicine.destroy contact.destroy';

    /** Only the owner, or the maker as long as there is no owner. */
    private const OWN = 'person.destroy invite.create access.change card.toggle invite.cancel access.remove';

    /** One of everything that belongs to a profile, for the addresses. */
    private function thingsOf(Person $person): array
    {
        $this->helperOf($person, 'view');

        $invite = ['created_by' => $person->created_by, 'kind' => 'helper', 'token_hash' => 'x', 'expires_at' => now()->addDay()];

        return [
            'person' => $person, 'reading' => $this->pressure(person: $person), 'medicine' => $medicine = $this->medicine(['stock' => 5], $person),
            'stockEntry' => $medicine->stockEntries()->create(['kind' => 'bought', 'before' => 0, 'after' => 5]),
            'doctor' => $doctor = $this->doctor(), 'checkup' => $this->checkup($doctor, person: $person), 'access' => $person->accesses()->first(),
            'contact' => $person->contacts()->create(['name' => 'Rafi', 'phone' => '01712345678']), 'invite' => $person->invites()->create($invite),
        ];
    }

    /** reading.show is GET people/{person}/readings/{reading}, so it needs a person and a reading. */
    private function visit(string $name, array $things)
    {
        $route = Route::getRoutes()->getByName($name);

        return $this->call($route->methods()[0], route($name, Arr::only($things, $route->parameterNames())));
    }

    /** "No" is 403, or the way to another page: guests go to the log in page, doctors and admins to their own first page. */
    #[DataProvider('people')]
    public function test_who_may_do_what(string $who, bool $see, bool $manage, bool $own): void
    {
        $things = $this->thingsOf($this->person);
        match ($who) {
            'guest' => $this->asGuest(),
            'owner' => $this->logInAs($this->person->owner),
            'view', 'manage' => $this->logInAs($this->helperOf($this->person, $who)),
            default => $this->logInAs($this->user($who)),
        };

        foreach ([[self::SEE, $see], [self::MANAGE, $manage], [self::OWN, $own]] as [$names, $allowed]) {
            foreach (explode(' ', $names) as $name) {
                $answer = $this->visit($name, $things);
                $no = $answer->isForbidden() || in_array($answer->headers->get('Location'), [route('login'), route('desk'), route('admin')]);
                $this->assertSame([$allowed, true], [! $no, in_array($answer->getStatusCode(), [200, 302, 403])], "$name for $who");
            }
        }
    }

    public static function people(): array
    {
        return [
            'the owner' => ['owner', true, true, true], 'a helper' => ['manage', true, true, false], 'a helper who may only see' => ['view', true, false, false],
            'a stranger' => ['member', false, false, false], 'a guest' => ['guest', false, false, false],
            'a doctor' => ['doctor', false, false, false], 'an admin' => ['admin', false, false, false],
        ];
    }

    /** Both profiles belong to Arif, so only the address is wrong. */
    public function test_a_record_does_not_open_under_the_address_of_another_person(): void
    {
        $things = [...$this->thingsOf($this->profileMadeBy($this->person->owner)), 'person' => $this->person];

        foreach (['reading', 'medicine', 'stockEntry', 'checkup', 'contact', 'access', 'invite'] as $thing) {
            foreach (preg_grep("/^$thing\./", explode(' ', self::SEE.' '.self::MANAGE.' '.self::OWN)) as $name) {
                in_array($thing, Route::getRoutes()->getByName($name)->parameterNames()) && $this->visit($name, $things)->assertNotFound();
            }
        }
    }

    public function test_no_route_was_forgotten(): void
    {
        $rules = ['view' => self::SEE.' family.leave', 'manage' => self::MANAGE, 'own' => self::OWN];
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'people/{person}'));

        foreach ($rules as $rule => $names) {
            $found = $routes->filter(fn ($route) => in_array("can:$rule,person", $route->gatherMiddleware()))->map->getName();
            $this->assertEqualsCanonicalizing(explode(' ', $names), $found->values()->all());
        }
        $this->assertCount($routes->count(), explode(' ', implode(' ', $rules)));
    }

    public function test_the_owner_changes_and_removes_a_permission_and_a_helper_can_leave(): void
    {
        [$first, $second] = [$this->helperOf($this->person, 'view'), $this->helperOf($this->person, 'view')];
        $address = route('access.change', [$this->person, $this->person->accesses()->first()]);
        $this->patch($address, ['level' => 'owner'])->assertSessionHasErrors('level');
        $this->patch($address, ['level' => 'manage']);
        $this->assertSame('manage', $this->person->fresh()->levelFor($first));

        $this->delete($address)->assertSessionHas('done', 'Permission removed');
        $this->delete(route('family.leave', $this->person))->assertNotFound();       // the owner cannot leave
        $this->logInAs($second)->delete(route('family.leave', $this->person))->assertRedirect(route('app'));
        $this->assertSame(0, $this->person->accesses()->count());
        $this->assertSame(['access.left', 'access.removed', 'access.manage'], $this->person->activities()->pluck('action')->all());
    }
}
