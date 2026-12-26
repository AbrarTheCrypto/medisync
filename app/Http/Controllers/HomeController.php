<?php

namespace App\Http\Controllers;

use App\Support\BloodPressure;
use App\Support\FirstAid;
use Illuminate\Http\Request;

/** Pages that anyone can open without an account. */
class HomeController extends Controller
{
    public function landing()
    {
        return view('home', ['topics' => FirstAid::first()]);
    }

    /** How the scores work, who sees what, and where the health rules come from. */
    public function rules()
    {
        return view('rules');
    }

    /** The small "what does my pressure mean" box on the first page. Nothing is saved. */
    public function check(Request $request)
    {
        $data = $request->validate(BloodPressure::rules());
        $group = BloodPressure::group($data['systolic'], $data['diastolic']);

        return response()->json([
            'group' => $group,
            'label' => BloodPressure::label($group),
            'steps' => FirstAid::steps($group)->now,
        ]);
    }

    /** What a phone needs to keep the app on its home screen. The name comes from APP_NAME, like everywhere else. */
    public function manifest()
    {
        $icon = fn (int $size, string $file = 'icon') => ['src' => "/img/$file-$size.png", 'sizes' => "{$size}x{$size}", 'type' => 'image/png'];
        $shortcut = fn (string $name, string $url) => ['name' => $name, 'url' => $url, 'icons' => [$icon(192)]];

        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'description' => __('Medicines, blood pressure and sugar of your parents in one place. Write a number and the app says at once what to do.'),
            'lang' => app()->getLocale(),
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#ffffff',
            'categories' => ['health', 'lifestyle'],
            'icons' => [$icon(192), $icon(512), [...$icon(512, 'icon-mask'), 'purpose' => 'maskable']],
            'shortcuts' => [
                $shortcut(__('Write a reading'), '/app/log'),
                $shortcut(__('Medicines'), '/app/medicines'),
                $shortcut(__('Emergency'), '/app/emergency'),
            ],
        ], headers: ['Content-Type' => 'application/manifest+json'], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function language(string $language)
    {
        return back(fallback: route('home'))->withCookie(cookie()->forever('language', $language));
    }
}
