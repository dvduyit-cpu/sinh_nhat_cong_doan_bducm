<?php
namespace Tests\Feature;

use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DesignSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_requires_admin_and_persists_public_customization(): void
    {
        $this->get('/admin/design')->assertRedirect('/admin');
        $this->put('/admin/design',[])->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->get('/admin/design')->assertOk()->assertSee('design-form');
        $data=SiteSettings::defaults();
        foreach (['logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data['site_name']='My birthday community';
        $data['primary']='#125678';
        $data['font']='serif';
        $data['copy_31']='<script>unsafe()</script>';
        unset($data['show_sidebar'],$data['show_games']);
        $this->put('/admin/design',$data)->assertSessionHasNoErrors()->assertRedirect('/admin/design');
        $saved=SiteSettings::get();
        $this->assertSame('My birthday community',$saved['site_name']);
        $this->assertFalse($saved['show_sidebar']);
        $this->withSession(['admin'=>false])->get('/')->assertOk()->assertSee('My birthday community')->assertSee('--site-primary: #125678',false)->assertSee('&lt;script&gt;unsafe()&lt;/script&gt;',false)->assertDontSee('<script>unsafe()</script>',false)->assertDontSee('class="birthday-sidebar"',false)->assertDontSee('party-playground');
    }

    public function test_invalid_styles_and_executable_uploads_are_rejected_atomically(): void
    {
        $data=SiteSettings::defaults();
        foreach (['logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data['primary']='red;}body{display:none';
        $data['font']='untrusted-font';
        $data['logo']=UploadedFile::fake()->createWithContent('logo.svg','<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->withSession(['admin'=>true])->put('/admin/design',$data)->assertSessionHasErrors(['primary','font','logo']);
        $this->assertNull(DB::table('settings')->where('name','site_design')->value('value'));
    }

    public function test_logo_upload_and_removal_update_the_public_brand(): void
    {
        $data=SiteSettings::defaults();
        foreach (['logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data['logo']=UploadedFile::fake()->image('brand.png',80,80);
        $path=null;
        try {
            $this->withSession(['admin'=>true])->put('/admin/design',$data)->assertSessionHasNoErrors();
            $path=SiteSettings::get()['logo'];
            $this->assertFileExists(public_path($path));
            $this->get('/')->assertOk()->assertSee(asset($path),false);
            unset($data['logo']);
            $data['remove_logo']='1';
            $this->put('/admin/design',$data)->assertSessionHasNoErrors();
            $this->assertSame('',SiteSettings::get()['logo']);
        } finally {
            if ($path) @unlink(public_path($path));
        }
    }
}
