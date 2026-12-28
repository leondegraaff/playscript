<?php

namespace App\Support;

use App\Models\Production;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Photos of props and scenery. Not public: only members may see them.
 */
class Photos
{
    public const RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];

    public static function replace(Request $request, Production $production, Model $model, string $column = 'photo_path'): void
    {
        $request->validate(['photo' => self::RULES]);

        /** @var UploadedFile $file */
        $file = $request->file('photo');
        $old = $model->getAttribute($column);

        $model->setAttribute($column, $file->store("productions/{$production->id}"));
        $model->save();

        self::delete($old);
    }

    public static function clear(Model $model, string $column = 'photo_path'): void
    {
        $old = $model->getAttribute($column);
        $model->setAttribute($column, null);
        $model->save();

        self::delete($old);
    }

    public static function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::delete($path);
        }
    }

    public static function response(?string $path): StreamedResponse
    {
        abort_if($path === null || ! Storage::exists($path), 404);

        return Storage::response($path, headers: ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** For a page that carries everything itself. */
    public static function dataUri(?string $path): ?string
    {
        return $path === null || ! Storage::exists($path)
            ? null
            : 'data:'.Storage::mimeType($path).';base64,'.base64_encode((string) Storage::get($path));
    }

    /** Changes with every new photo, so that a browser may keep the old one. */
    public static function tag(?string $path): ?string
    {
        return $path === null ? null : substr(md5($path), 0, 8);
    }
}
