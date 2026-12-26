<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The certificate of a doctor: a private picture that only the admin can open. */
class Certificate
{
    public static function keep(UploadedFile $upload): string
    {
        $name = 'certificates/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($name, Photo::redraw($upload, 'certificate', 1600));

        return $name;
    }

    /** Send the picture to the browser. Only the admin controller calls this. */
    public static function show(?string $name)
    {
        abort_if($name === null, 404);

        $path = $name === 'sample' ? resource_path('demo/certificate.png') : Storage::disk('local')->path($name);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'no-store, private']);
    }

    public static function remove(?string $name): void
    {
        if ($name !== null && $name !== 'sample') {
            Storage::disk('local')->delete($name);
        }
    }
}
