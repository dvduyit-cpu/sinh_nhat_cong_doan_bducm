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
    public function test_card_and_branch_greeting_text_can_be_edited_in_admin(): void
    {
        $data = SiteSettings::defaults();
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data['card_title'] = 'Chúc mừng tuổi mới';
        $data['card_letter'] = "Bình an\nHạnh phúc";
        $data['extra_11'] = 'Lời chúc của đơn vị';
        $data['copy_31'] = 'Phân hiệu chúc bạn nhiều niềm vui <script>test</script>';
        $this->withSession(['admin' => true])->put('/admin/design', $data)->assertSessionHasNoErrors();
        $this->assertSame($data['card_title'], SiteSettings::get()['card_title']);
        $this->assertSame($data['card_letter'], SiteSettings::get()['card_letter']);
        $this->get('/admin/design')->assertOk()->assertSee('Tiêu đề trên thiệp')
            ->assertSee('Tiêu đề lời chúc Phân hiệu');
        $this->get('/')->assertOk()->assertSee('Lời chúc của đơn vị')->assertSee('card-alignment.css')
            ->assertSee('&lt;script&gt;test&lt;/script&gt;', false)->assertDontSee('<script>test</script>', false);
        $person = new \App\Models\Member(['name' => 'An', 'gender' => 'female']);
        $event = new \App\Models\BirthdayEvent(['name' => 'An', 'date' => today()->toDateString()]);
        $this->blade('<x-greeting-card :event="$event" :person="$person" :preview="true" />', compact('event', 'person'))
            ->assertSee('Chúc mừng tuổi mới')->assertSee('Bình an');
    }
    public function test_logo_sizes_are_saved_independently_and_validated(): void
    {
        DB::table('settings')->insert(['name' => 'site_design', 'value' => json_encode([
            'logo' => 'uploads/design/school.png', 'union_logo' => 'uploads/design/union.png',
        ])]);
        $data = SiteSettings::defaults();
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data = array_replace($data, ['logo_size' => 220, 'union_logo_size' => 180, 'logo_mobile_size' => 130, 'union_logo_mobile_size' => 90]);
        $this->withSession(['admin' => true])->put('/admin/design', $data)->assertSessionHasNoErrors();
        $this->assertSame(220, SiteSettings::get()['logo_size']);
        $this->assertSame(180, SiteSettings::get()['union_logo_size']);
        $this->get('/')->assertOk()->assertSee('--logo-size:220px;--logo-mobile-size:130px', false)
            ->assertSee('--logo-size:180px;--logo-mobile-size:90px', false);
        $this->get('/admin/design')->assertOk()->assertSee('name="logo_size"', false)
            ->assertSee('data-logo-remove-white', false);
        $data['logo_size'] = 321;
        $data['union_logo_mobile_size'] = 0;
        $this->put('/admin/design', $data)->assertSessionHasErrors(['logo_size', 'union_logo_mobile_size']);
        $this->assertSame(220, SiteSettings::get()['logo_size']);
    }
    public function test_music_upload_preservation_and_removal(): void
    {
        $data = SiteSettings::defaults();
        foreach (['music_file','logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $samples = str_repeat(chr(128), 800);
        $wav = 'RIFF'.pack('V',36+strlen($samples)).'WAVEfmt '.pack('VvvVVvv',16,1,1,8000,8000,1,8).'data'.pack('V',strlen($samples)).$samples;
        $data['music_file'] = UploadedFile::fake()->createWithContent('birthday.wav',$wav);
        $this->put('/admin/design',$data)->assertRedirect('/admin');
        $path = null;
        try {
            $this->withSession(['admin'=>true])->put('/admin/design',$data)->assertSessionHasNoErrors();
            $path = SiteSettings::get()['music_file'];
            $this->assertStringStartsWith('uploads/music/', $path);
            $this->assertFileExists(public_path($path));
            $this->get('/admin/design')->assertOk()->assertSee(asset($path),false);
            $this->get('/')->assertOk()->assertDontSee('data-music-src');
            unset($data['music_file']);
            $this->put('/admin/design',$data)->assertSessionHasNoErrors();
            $this->assertSame($path,SiteSettings::get()['music_file']);
            $data['remove_music_file'] = 1;
            $this->put('/admin/design',$data)->assertSessionHasNoErrors();
            $this->assertSame('',SiteSettings::get()['music_file']);
        } finally { if ($path) @unlink(public_path($path)); }
    }

    public function test_music_upload_rejects_executable_content(): void
    {
        $data = SiteSettings::defaults();
        foreach (['music_file','logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $temporary = tempnam(storage_path('framework'), 'music-test-');
        try {
            file_put_contents($temporary, '<?php echo "test";');
            $data['music_file'] = new UploadedFile($temporary, 'music.mp3', null, null, true);
            $this->withSession(['admin'=>true])->put('/admin/design',$data)->assertSessionHasErrors('music_file');
            $this->assertSame('',SiteSettings::get()['music_file']);
        } finally { @unlink($temporary); }
    }
    public function test_music_volume_can_be_muted_and_is_validated(): void
    {
        $data = SiteSettings::defaults();
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data['music_volume'] = 0;
        $this->withSession(['admin'=>true])->put('/admin/design', $data)->assertSessionHasNoErrors();
        $this->assertSame(0, SiteSettings::get()['music_volume']);
        $this->get('/')->assertOk()->assertSee('data-music-volume="0"', false);
        $data['music_volume'] = 85;
        $this->put('/admin/design', $data)->assertSessionHasNoErrors();
        $this->assertSame(85, SiteSettings::get()['music_volume']);
        $data['music_volume'] = 101;
        $this->put('/admin/design', $data)->assertSessionHasErrors('music_volume');
        $this->assertSame(85, SiteSettings::get()['music_volume']);
    }

    public function test_hero_typography_is_saved_and_applied_to_public_page(): void
    {
        $data = SiteSettings::defaults();
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) unset($data[$key]);
        $data += ['hero_heading_font' => 'montserrat', 'hero_heading_size' => 60, 'hero_heading_mobile_size' => 32,
            'hero_heading_weight' => 600, 'hero_heading_style' => 'normal', 'hero_birthday_font' => 'golden'];
        $this->withSession(['admin' => true])->put('/admin/design', $data)->assertSessionHasNoErrors();
        $this->assertSame('montserrat', SiteSettings::get()['hero_heading_font']);
        $this->assertSame(60, SiteSettings::get()['hero_heading_size']);
        $this->get('/')->assertOk()->assertSee('--hero-heading-size: 60px', false)
            ->assertSee('--hero-heading-mobile-size: 32px', false)->assertSee('hero-typography.css');
        $this->get('/admin/design')->assertOk()->assertSee('hero_heading_font')->assertSee('hero-preview-device');
        $data['hero_heading_font'] = 'untrusted; color:red';
        $data['hero_heading_size'] = 999;
        $data['hero_heading_style'] = 'invalid';
        $this->put('/admin/design', $data)->assertSessionHasErrors(['hero_heading_font', 'hero_heading_size', 'hero_heading_style']);
        $this->assertSame(60, SiteSettings::get()['hero_heading_size']);
    }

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
