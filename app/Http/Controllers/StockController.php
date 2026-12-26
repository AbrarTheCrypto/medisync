<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Person;
use App\Models\StockEntry;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The tablets at home: what is there, until when it lasts, what to buy, and who bought it. */
class StockController extends Controller
{
    public function index(Request $request, Person $person)
    {
        // One way to the pharmacy is enough for the whole family. The invented people of the example stay on a list of their own.
        $lists = $request->user()->family()->where('is_sample', $person->is_sample)->load('medicines')
            ->filter(fn ($one) => $one->is($person) || $request->user()->can('manage', $one))
            ->sortByDesc(fn ($one) => $one->is($person))
            ->map(fn ($one) => (object) ['person' => $one, 'rows' => Stock::of($one)->where('state', '!=', 'ok')->sortBy(fn ($row) => $row->state === 'unknown')])
            ->filter(fn ($list) => $list->rows->isNotEmpty())->values();

        return view('medicines.stock', [
            'person' => $person,
            'stock' => Stock::of($person),
            'lists' => $lists,
            'entries' => $person->stockEntries()->with('medicine', 'user')->limit(6)->get(),
        ]);
    }

    /** "Bought": the new tablets are added to the old ones. */
    public function bought(Request $request, Person $person, Medicine $medicine)
    {
        $data = $request->validate(['add' => ['required', 'numeric', 'between:1,1000']]);

        return $this->write($person, $medicine, 'bought', fn ($before) => $before + $data['add'])
            ->with('done', __(':count tablets added', ['count' => units((float) $data['add'])]));
    }

    /** "Counted": the number at home is a different one, and the date printed on the strip. */
    public function counted(Request $request, Person $person, Medicine $medicine)
    {
        $data = $request->validate([
            'stock' => ['required', 'numeric', 'between:0,2000'],
            'expires_on' => ['nullable', 'date_format:Y-m', 'after:2020-01', 'before:2100-01'],
        ]);

        // On the strip stands only the month. It is good until the last day of it.
        $medicine->update(['expires_on' => isset($data['expires_on']) ? Carbon::createFromFormat('!Y-m', $data['expires_on'])->endOfMonth() : null]);

        if ((float) $data['stock'] === $medicine->stock) {
            return back()->with('done', __('Saved'));
        }

        return $this->write($person, $medicine, 'counted', fn () => (float) $data['stock'])->with('done', __('Saved'));
    }

    /** A tap on the wrong button: take it back. What was taken in the meantime stays taken. */
    public function undo(Person $person, StockEntry $stockEntry)
    {
        $person->oneAtATime(function () use ($stockEntry) {
            $medicine = $stockEntry->medicine()->first();
            $medicine->update(['stock' => max(0, $medicine->stock - ($stockEntry->after - $stockEntry->before))]);
            $stockEntry->delete();
        });

        return back()->with('done', __('Taken back'));
    }

    /** Changes the number and writes down who did it. $new makes the new number out of the old one. */
    private function write(Person $person, Medicine $medicine, string $kind, callable $new)
    {
        abort_if($medicine->hasEnded(), 404);

        $entry = $person->oneAtATime(function () use ($medicine, $kind, $new) {
            $before = $medicine->refresh()->stock ?? 0;
            $medicine->update(['stock' => min(9999, $new($before))]);

            return $medicine->stockEntries()->create(['user_id' => auth()->id(), 'kind' => $kind, 'before' => $before, 'after' => $medicine->stock]);
        });

        return back()->with('undo', route('stock.undo', [$person, $entry]));
    }
}
