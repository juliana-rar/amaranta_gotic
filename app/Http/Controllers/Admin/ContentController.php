<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class ContentController extends Controller
{
    public function edit(): View
    {
        return view('admin.content', [
            'content' => SiteContent::first() ?? new SiteContent,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'menu_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'cta_banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'grupos_hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'brand_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $content = SiteContent::firstOrNew(['id' => 1]);
        $data = $request->only($content->getFillable());
        unset($data['menu_pdf_path'], $data['cta_banner_image'], $data['grupos_hero_image'], $data['brand_logo']);

        if ($request->hasFile('menu_pdf')) {
            $this->deleteMenuPdf($content->menu_pdf_path);

            $directory = public_path('uploads/menu');
            if (! is_dir($directory)) {
                @mkdir($directory, 0755, true);
            }

            $name = bin2hex(random_bytes(16)).'.pdf';
            $request->file('menu_pdf')->move($directory, $name);
            $data['menu_pdf_path'] = '/uploads/menu/'.$name;
        } elseif ($request->boolean('menu_pdf_remove')) {
            $this->deleteMenuPdf($content->menu_pdf_path);
            $data['menu_pdf_path'] = null;
        }

        if ($request->hasFile('cta_banner_image')) {
            $this->deleteUploadedImage($content->cta_banner_image, '/uploads/cta/');
            $data['cta_banner_image'] = $this->storeImage($request->file('cta_banner_image'), 'cta');
        } elseif ($request->boolean('cta_banner_image_remove')) {
            $this->deleteUploadedImage($content->cta_banner_image, '/uploads/cta/');
            $data['cta_banner_image'] = null;
        }

        if ($request->hasFile('grupos_hero_image')) {
            $this->deleteUploadedImage($content->grupos_hero_image, '/uploads/grupos/');
            $data['grupos_hero_image'] = $this->storeImage($request->file('grupos_hero_image'), 'grupos');
        } elseif ($request->boolean('grupos_hero_image_remove')) {
            $this->deleteUploadedImage($content->grupos_hero_image, '/uploads/grupos/');
            $data['grupos_hero_image'] = null;
        }

        if ($request->hasFile('brand_logo')) {
            $this->deleteUploadedImage($content->brand_logo, '/uploads/logo/');
            $data['brand_logo'] = $this->storeImage($request->file('brand_logo'), 'logo');
        } elseif ($request->boolean('brand_logo_remove')) {
            $this->deleteUploadedImage($content->brand_logo, '/uploads/logo/');
            $data['brand_logo'] = null;
        }

        $content->fill($data);
        $content->save();

        Cache::forget('site.content');

        return redirect('/admin/contenido')->with('saved', 'Cambios guardados.');
    }

    private function deleteMenuPdf(?string $path): void
    {
        if (! $path || ! str_starts_with($path, '/uploads/menu/')) {
            return;
        }

        $absolute = public_path(ltrim($path, '/'));

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** Guarda una imagen subida desde el panel en public/uploads/<carpeta>. */
    private function storeImage(UploadedFile $file, string $folder): string
    {
        $directory = public_path('uploads/'.$folder);
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $name = bin2hex(random_bytes(16)).'.'.($file->extension() ?: 'jpg');
        $file->move($directory, $name);

        return '/uploads/'.$folder.'/'.$name;
    }

    /** Borra el archivo solo si vive dentro de esa carpeta de subidas. */
    private function deleteUploadedImage(?string $path, string $prefix): void
    {
        if (! $path || ! str_starts_with($path, $prefix)) {
            return;
        }

        $absolute = public_path(ltrim($path, '/'));

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}
