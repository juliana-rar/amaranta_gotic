<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);

        $content = SiteContent::firstOrNew(['id' => 1]);
        $data = $request->only($content->getFillable());
        unset($data['menu_pdf_path']);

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
}
