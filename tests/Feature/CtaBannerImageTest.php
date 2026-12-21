<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CtaBannerImageTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    public function test_upload_saves_the_background_image(): void
    {
        $this->login();

        $this->post('/admin/contenido', [
            'cta_banner_image' => UploadedFile::fake()->create('banner.jpg', 120, 'image/jpeg'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasNoErrors();

        $path = SiteContent::first()->cta_banner_image;
        $this->assertStringStartsWith('/uploads/cta/', $path);

        $absolute = public_path(ltrim($path, '/'));
        $this->assertFileExists($absolute);
        unlink($absolute);
    }

    public function test_invalid_file_is_rejected(): void
    {
        $this->login();

        $this->from('/admin/contenido')->post('/admin/contenido', [
            'cta_banner_image' => UploadedFile::fake()->create('notas.txt', 10, 'text/plain'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasErrors('cta_banner_image');

        $this->assertNull(SiteContent::first()->cta_banner_image);
    }

    public function test_remove_checkbox_clears_the_background(): void
    {
        $this->login();

        $directory = public_path('uploads/cta');
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
        $name = bin2hex(random_bytes(8)).'.jpg';
        file_put_contents($directory.'/'.$name, 'x');
        SiteContent::first()->update(['cta_banner_image' => '/uploads/cta/'.$name]);

        $this->post('/admin/contenido', ['cta_banner_image_remove' => '1'])
            ->assertRedirect('/admin/contenido')
            ->assertSessionHasNoErrors();

        $this->assertNull(SiteContent::first()->cta_banner_image);
        $this->assertFileDoesNotExist($directory.'/'.$name);
    }

    public function test_home_renders_the_background_style(): void
    {
        $this->seed();
        SiteContent::first()->update(['cta_banner_image' => '/images/amaranta-brasa.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('cta-banner--has-bg', false)
            ->assertSee("url('/images/amaranta-brasa.jpg')", false);
    }

    public function test_home_hides_the_class_when_the_file_is_missing(): void
    {
        $this->seed();
        SiteContent::first()->update(['cta_banner_image' => '/images/que-no-existe.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('cta-banner--has-bg', false);
    }
}
