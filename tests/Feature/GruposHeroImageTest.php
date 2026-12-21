<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GruposHeroImageTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    public function test_upload_saves_the_hero_image(): void
    {
        $this->login();

        $this->post('/admin/contenido', [
            'grupos_hero_image' => UploadedFile::fake()->create('hero.jpg', 150, 'image/jpeg'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasNoErrors();

        $path = SiteContent::first()->grupos_hero_image;
        $this->assertStringStartsWith('/uploads/grupos/', $path);

        $absolute = public_path(ltrim($path, '/'));
        $this->assertFileExists($absolute);
        unlink($absolute);
    }

    public function test_invalid_file_is_rejected(): void
    {
        $this->login();

        $this->from('/admin/contenido')->post('/admin/contenido', [
            'grupos_hero_image' => UploadedFile::fake()->create('hero.gif', 10, 'image/gif'),
        ])->assertRedirect('/admin/contenido')->assertSessionHasErrors('grupos_hero_image');

        $this->assertNull(SiteContent::first()->grupos_hero_image);
    }

    public function test_remove_checkbox_clears_the_hero_image(): void
    {
        $this->login();

        $directory = public_path('uploads/grupos');
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
        $name = bin2hex(random_bytes(8)).'.jpg';
        file_put_contents($directory.'/'.$name, 'x');
        SiteContent::first()->update(['grupos_hero_image' => '/uploads/grupos/'.$name]);

        $this->post('/admin/contenido', ['grupos_hero_image_remove' => '1'])
            ->assertRedirect('/admin/contenido')
            ->assertSessionHasNoErrors();

        $this->assertNull(SiteContent::first()->grupos_hero_image);
        $this->assertFileDoesNotExist($directory.'/'.$name);
    }

    public function test_grupos_hero_uses_the_uploaded_image(): void
    {
        $this->seed();
        SiteContent::first()->update(['grupos_hero_image' => '/images/grupos-hero.jpg']);

        $this->get('/grupos')
            ->assertOk()
            ->assertSee("url('/images/grupos-hero.jpg')", false);
    }

    public function test_grupos_hero_falls_back_to_the_css_default(): void
    {
        $this->seed();
        SiteContent::first()->update(['grupos_hero_image' => null]);

        $this->get('/grupos')
            ->assertOk()
            ->assertDontSee('--hero-img: url(', false);
    }
}
