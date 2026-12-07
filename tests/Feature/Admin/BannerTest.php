<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_crud(): void
    {
        Storage::fake('public');
        $this->actingAs(Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'x']), 'admin');

        $this->post(route('admin.banners.store'), ['title' => 'No image'])->assertSessionHasErrors('image');

        $this->post(route('admin.banners.store'), [
            'title' => 'Winter Sale', 'link' => '/products', 'is_active' => '1',
            'image' => UploadedFile::fake()->image('b.jpg', 1600, 600),
        ])->assertRedirect(route('admin.banners.index'));

        $banner = Banner::firstOrFail();
        $this->get(route('admin.banners.index'))->assertOk()->assertSee('Winter Sale');

        $old = $banner->image;
        $this->put(route('admin.banners.update', $banner), [
            'title' => 'Summer Sale', 'image' => UploadedFile::fake()->image('n.jpg'),
        ])->assertSessionHas('success');
        Storage::disk('public')->assertMissing($old);
        $this->assertSame('Summer Sale', $banner->fresh()->title);

        $this->delete(route('admin.banners.destroy', $banner))->assertSessionHas('success');
        $this->assertModelMissing($banner);
    }

    public function test_banner_link_must_be_safe(): void
    {
        Storage::fake('public');
        $this->actingAs(Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'x']), 'admin');

        foreach (['javascript:alert(1)', '//evil.example', 'data:text/html,hi'] as $bad) {
            $this->post(route('admin.banners.store'), ['link' => $bad, 'image' => UploadedFile::fake()->image('b.jpg')])
                ->assertSessionHasErrors('link');
        }
        foreach (['/products?tag=flash_sale', 'https://facebook.com/myshop'] as $ok) {
            $this->post(route('admin.banners.store'), ['link' => $ok, 'image' => UploadedFile::fake()->image('b.jpg')])
                ->assertSessionHasNoErrors();
        }
    }
}
