<?php
namespace Tests\Feature;

use App\Models\Member;
use App\Services\SiteSettings;
use Database\Seeders\HostingSeeder;
use Database\Seeders\HostingMembersSeeder;
use Database\Seeders\HostingDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HostingSeedTest extends TestCase
{
    use RefreshDatabase;
    private string $directory;
    protected function setUp():void {
        parent::setUp();
        $this->directory=storage_path('framework/seed-test-'.bin2hex(random_bytes(6)));
        mkdir($this->directory,0777,true);
        config(['birthday.seed_data_directory'=>$this->directory,'birthday.initial_admin_password'=>null]);
        Mail::fake();
    }
    protected function tearDown():void {
        foreach(['hosting-members.json','hosting-design.json'] as $file)if(is_file($this->directory.'/'.$file))unlink($this->directory.'/'.$file);
        rmdir($this->directory);
        parent::tearDown();
    }
    private function payload(array $members):void { file_put_contents($this->directory.'/hosting-members.json',json_encode(['version'=>1,'members'=>$members],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)); }
    private function person():array { return ['id'=>'host-test','name'=>'Nguyễn Ánh','unit'=>'Đào tạo','email'=>'anh@example.test','day'=>today()->day,'month'=>today()->month,'gender'=>'female','card_color'=>'blue','active'=>true]; }

    public function test_production_seed_creates_missing_settings_but_never_overwrites_password_or_design():void {
        config(['birthday.initial_admin_password'=>'a-long-private-password']);
        $design=SiteSettings::defaults();$design['site_name']='Đơn vị trên hosting';
        file_put_contents($this->directory.'/hosting-design.json',json_encode(['version'=>1,'site_design'=>$design],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        $this->seed(HostingSeeder::class);
        $stored=DB::table('settings')->where('name','password')->value('value');
        $this->assertTrue(Hash::check('a-long-private-password',$stored));
        $this->assertSame('Đơn vị trên hosting',SiteSettings::get()['site_name']);
        DB::table('settings')->where('name','site_design')->update(['value'=>json_encode(['site_name'=>'Đã chỉnh trên host'])]);
        config(['birthday.initial_admin_password'=>'another-long-password']);
        $this->seed(HostingSeeder::class);
        $this->assertSame($stored,DB::table('settings')->where('name','password')->value('value'));
        $this->assertSame('Đã chỉnh trên host',SiteSettings::get()['site_name']);
        $this->assertDatabaseCount('members',0);Mail::assertNothingSent();
    }
    public function test_member_seed_is_idempotent_and_preserves_deleted_members_and_their_draws():void {
        $this->payload([$this->person()]);$this->seed(HostingMembersSeeder::class);
        $this->assertDatabaseHas('members',['id'=>'host-test','name'=>'Nguyễn Ánh']);
        $person=Member::firstOrFail();$person->update(['name'=>'Tên đã chỉnh']);
        $this->seed(HostingMembersSeeder::class);
        $this->assertSame('Tên đã chỉnh',$person->fresh()->name);
        $person->delete();$this->seed(HostingMembersSeeder::class);
        $this->assertSoftDeleted('members',['id'=>'host-test']);
        $this->assertDatabaseCount('members',1);$this->assertDatabaseCount('events',1);$this->assertDatabaseCount('gift_draws',0);Mail::assertNothingSent();
    }
    public function test_invalid_dates_do_not_partially_import_members():void {
        $valid=$this->person();$invalid=array_replace($valid,['id'=>'invalid-date','day'=>31,'month'=>2]);
        $this->payload([$valid,$invalid]);
        try{$this->seed(HostingMembersSeeder::class);$this->fail('Expected invalid date rejection');}catch(\RuntimeException $exception){$this->assertStringContainsString('Ngày sinh',$exception->getMessage());}
        $this->assertDatabaseCount('members',0);
    }
    public function test_demo_seed_has_six_people_three_today_and_no_fake_gifts_or_emails():void {
        $this->seed(HostingDemoSeeder::class);$this->seed(HostingDemoSeeder::class);
        $this->assertDatabaseCount('members',6);$this->assertDatabaseCount('events',3);$this->assertDatabaseCount('messages',3);$this->assertDatabaseCount('gift_draws',0);
        $this->get('/')->assertOk()->assertSee('Nguyễn Ngọc Lan');Mail::assertNothingSent();
    }
}
