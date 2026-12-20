<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GalleryUploadTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->seed();
        $this->post('/login', ['username' => 'admin', 'password' => 'admin1234'])->assertRedirect('/admin');
    }

    public function test_upload_without_caption_does_not_crash(): void
    {
        $this->login();

        $this->post('/admin/galeria', [
            'image' => UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'),
            'caption' => '',
            'display_order' => '',
        ])->assertRedirect('/admin/galeria')->assertSessionHasNoErrors();

        $image = GalleryImage::latest('id')->first();
        $this->assertNotNull($image, 'La foto debe guardarse aunque el pie de foto esté vacío.');
        $this->assertSame('', $image->caption);
        $this->assertSame(0, $image->display_order);
        $this->assertStringStartsWith('/uploads/gallery/', $image->image_url);

        $path = public_path(ltrim($image->image_url, '/'));
        $this->assertFileExists($path);
        unlink($path);
    }

    public function test_upload_with_caption_saves_the_photo(): void
    {
        $this->login();

        $this->post('/admin/galeria', [
            'image' => UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'),
            'caption' => 'La brasa encendida',
            'display_order' => 3,
        ])->assertRedirect('/admin/galeria')->assertSessionHasNoErrors();

        $image = GalleryImage::latest('id')->first();
        $this->assertSame('La brasa encendida', $image->caption);
        $this->assertSame(3, $image->display_order);

        unlink(public_path(ltrim($image->image_url, '/')));
    }

    public function test_upload_without_image_shows_an_error(): void
    {
        $this->login();
        $before = GalleryImage::count();

        $this->from('/admin/galeria')->post('/admin/galeria', [
            'caption' => 'Sin imagen',
            'display_order' => 0,
        ])->assertRedirect('/admin/galeria')->assertSessionHasErrors('image');

        $this->assertSame($before, GalleryImage::count(), 'Sin imagen no debe crearse ningún registro.');
    }

    public function test_delete_removes_the_photo(): void
    {
        $this->login();
        $image = GalleryImage::create([
            'image_url' => '/images/amaranta-ambiente.jpg',
            'caption' => 'Foto',
            'display_order' => 0,
        ]);

        $this->delete("/admin/galeria/{$image->id}")->assertRedirect('/admin/galeria');

        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
    }
}
