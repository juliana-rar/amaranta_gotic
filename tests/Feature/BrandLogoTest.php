<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    /** Rutas públicas de los archivos creados por el propio test. */
    private array $createdLogos = [];

    protected function tearDown(): void
    {
        foreach ($this->createdLogos as $path) {
            $absolute = public_path(ltrim($path, '/'));
            if (is_file($absolute)) {
                @unlink($absolute);
            }
        }

        parent::tearDown();
    }

    /** Crea un archivo de logo de prueba y devuelve su ruta pública. */
    private function fakeLogo(): string
    {
        $directory = public_path('uploads/logo');
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $name = bin2hex(random_bytes(8)).'.png';
        file_put_contents($directory.'/'.$name, 'x');
        $path = '/uploads/logo/'.$name;
        $this->createdLogos[] = $path;

        return $path;
    }

    public function test_upload_saves_the_logo(): void
    {
        $this->login();

        $this->post('/admin/contenido', [
            'brand_logo' => UploadedFile::fake()->create('logo.png', 12, 'image/png'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasNoErrors();

        $path = SiteContent::first()->brand_logo;
        $this->assertStringStartsWith('/uploads/logo/', $path);

        $absolute = public_path(ltrim($path, '/'));
        $this->assertFileExists($absolute);
        unlink($absolute);
    }

    public function test_invalid_file_is_rejected(): void
    {
        $this->login();

        $this->from('/admin/contenido')->post('/admin/contenido', [
            'brand_logo' => UploadedFile::fake()->create('notas.txt', 10, 'text/plain'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasErrors('brand_logo');

        $this->assertNull(SiteContent::first()->brand_logo);
    }

    public function test_remove_checkbox_clears_the_logo(): void
    {
        $this->login();

        $path = $this->fakeLogo();
        SiteContent::first()->update(['brand_logo' => $path]);

        $this->post('/admin/contenido', ['brand_logo_remove' => '1'])
            ->assertRedirect('/admin/contenido')
            ->assertSessionHasNoErrors();

        $this->assertNull(SiteContent::first()->brand_logo);
        $this->assertFileDoesNotExist(public_path(ltrim($path, '/')));
    }

    public function test_public_header_uses_the_uploaded_logo(): void
    {
        $this->seed();

        $path = $this->fakeLogo();
        SiteContent::first()->update(['brand_logo' => $path]);
        Cache::forget('site.content');

        $this->get('/')
            ->assertOk()
            ->assertSee('<span class="site-header__brand-mark"><img src="'.$path.'"', false);
    }

    public function test_admin_sidebar_uses_the_uploaded_logo(): void
    {
        $this->login();

        $path = $this->fakeLogo();
        SiteContent::first()->update(['brand_logo' => $path]);
        Cache::forget('site.content');

        $this->get('/admin/contenido')
            ->assertOk()
            ->assertSee('<span class="adm-brand__mark"><img src="'.$path.'"', false);
    }

    public function test_header_falls_back_to_the_design_logo_when_the_file_is_missing(): void
    {
        $this->seed();

        SiteContent::first()->update(['brand_logo' => '/uploads/logo/que-no-existe.png']);
        Cache::forget('site.content');

        $this->get('/')
            ->assertOk()
            ->assertSee('<span class="site-header__brand-mark"><img src="/images/amaranta-logo.png"', false);
    }
}
