<?php
namespace Tests\Feature;
use App\Models\Member;
use App\Models\BirthdayEvent;
use App\Models\Wish;
use App\Services\Birthdays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class BirthdayFlowTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->travelTo(now()->setDate(2026,11,26)->setTime(12,0)); }
    private function member(string $id,array $extra=[]): Member {
        return Member::create(array_replace(['id'=>$id,'name'=>$id,'unit'=>'Đại học','day'=>26,'month'=>11,'active'=>true,'gender'=>'female','card_color'=>'blue'],$extra));
    }
    private function event(string $id): BirthdayEvent { app(Birthdays::class)->sync(); return BirthdayEvent::findOrFail($id.'-2026'); }
    public function test_only_current_active_birthdays_are_public_and_events_are_unique(): void {
        $this->member('birthday-today'); $this->member('birthday-tomorrow',['day'=>27]); $this->member('hidden-birthday',['active'=>false]);
        $this->get('/')->assertOk()->assertSee('birthday-today')->assertSee('theme-rose')->assertDontSee('birthday-tomorrow')->assertDontSee('hidden-birthday')->assertDontSee('<header>',false)->assertDontSee('union-menu',false)->assertDontSee('party-heading');
        $this->get('/')->assertOk(); $this->assertDatabaseCount('events',1);
        $this->get('/')->assertSee('wish-lounge')->assertDontSee('class="wish-feed"',false);
    }
    public function test_templates_and_legacy_urls_work(): void {
        $this->get('/templates')->assertRedirect('/admin');
        $this->get('/archive')->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->get('/templates')->assertOk()->assertSee('theme-rose')->assertSee('theme-ocean')->assertSee('theme-ruby');
        $this->withSession(['admin'=>false]);
        $this->get('/?templates=1')->assertRedirect('/templates'); $this->get('/?admin=1')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }
    public function test_wishes_are_public_immediately_and_escape_html(): void {
        $this->member('person'); $event=$this->event('person');
        $this->post(route('wishes.home'),['event'=>$event->id,'sender'=>'Friend','message'=>'<script>alert(1)</script>'])->assertRedirect(route('events.show',$event).'?open=1');
        $wish=Wish::first(); $this->assertSame('approved',$wish->status);
        $this->get('/')->assertOk()->assertSee('wish-lounge')->assertDontSee('home-hero')->assertDontSee('keepsake-frame');
        $feed = $this->getJson(route('wishes.public'))->assertOk()->json('html');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $feed);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $feed);
        $this->get(route('events.show',$event))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee('<script>alert(1)</script>',false);
        $this->getJson(route('wishes.public'))->assertOk()->assertJsonPath('count',1);
        $this->withSession(['admin'=>true])->patch(route('wishes.moderate',$wish),['status'=>'hidden'])->assertRedirect();
        $this->withSession(['admin'=>false])->getJson(route('wishes.public'))->assertJsonPath('count',0);
        $this->get('/')->assertDontSee('alert(1)');
        $this->travel(1)->days();
        $this->get(route('events.show',$event))->assertOk()->assertSee('data-personal-unlock',false);
        $this->post(route('wishes.home'),['event'=>$event->id,'sender'=>'Friend','message'=>'Late wish'])->assertForbidden();
        $this->getJson(route('wishes.public'))->assertJsonPath('count',0);
        $this->assertDatabaseCount('messages',1);
    }
    public function test_hiding_or_changing_birthday_revokes_access_immediately(): void {
        $person=$this->member('person'); $event=$this->event('person');
        $person->update(['active'=>false]); $this->get(route('events.show',$event))->assertNotFound();
        $person->update(['active'=>true,'day'=>27]); $this->get(route('events.show',$event))->assertNotFound();
        $this->post(route('wishes.store',$event),['sender'=>'Test','message'=>'Blocked'])->assertForbidden();
    }
    public function test_wishes_can_be_sent_without_reloading_the_page(): void {
        $this->member('ajax-person'); $event=$this->event('ajax-person');
        $this->postJson(route('wishes.home'),['event'=>$event->id,'sender'=>'Friend','message'=>'A smooth birthday wish'])->assertCreated()->assertJsonStructure(['message']);
        $this->assertDatabaseHas('messages',['event'=>$event->id,'message'=>'A smooth birthday wish','status'=>'approved']);
        $this->postJson(route('wishes.home'),['event'=>$event->id,'sender'=>'','message'=>''])->assertUnprocessable()->assertJsonValidationErrors(['sender','message']);
        $this->getJson(route('wishes.public'))->assertJsonPath('count',1);
    }
    public function test_flipped_cards_only_show_wishes_for_their_own_person(): void {
        $this->member('first-person'); $first=$this->event('first-person');
        $this->member('second-person'); $second=$this->event('second-person');
        $this->postJson(route('wishes.store',$first),['sender'=>'First Friend','message'=>'Only for first person'])->assertCreated();
        $this->postJson(route('wishes.store',$second),['sender'=>'Second Friend','message'=>'Only for second person'])->assertCreated();
        $firstFeed=$this->getJson(route('wishes.public',['event'=>$first->id,'layout'=>'card']))->assertOk()->assertJsonPath('count',1)->json('html');
        $this->assertStringContainsString('Only for first person',$firstFeed);
        $this->assertStringNotContainsString('Only for second person',$firstFeed);
        $this->get('/')->assertOk()->assertSee('data-open-card',false)->assertSee('card-back-'.$first->id)->assertSee('birthday-toon');
        $this->get(route('events.show',$first))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee('Only for second person');
        $this->travel(1)->days();
        $this->getJson(route('wishes.public',['event'=>$first->id,'layout'=>'card']))->assertJsonPath('count',0);
    }
    public function test_setup_login_and_member_editing_use_laravel_sessions(): void {
        $this->post('/admin/members',[])->assertRedirect('/admin');
        $this->post('/admin/setup',['password'=>'a-long-secret-password'])->assertSessionHas('admin',true)->assertRedirect('/admin');
        $payload=['name'=>'Nguyễn Thị Hoa','unit'=>'Phòng đào tạo','day'=>26,'month'=>11,'gender'=>'female','card_color'=>'red','active'=>'1'];
        $this->post('/admin/members',$payload)->assertSessionHasNoErrors()->assertRedirect('/admin');
        $person=Member::first(); $this->assertSame('rose',$person->theme()); $this->assertDatabaseCount('events',1);
        $this->put(route('members.update',$person),array_replace($payload,['gender'=>'male','card_color'=>'red']))->assertSessionHasNoErrors();
        $this->assertSame('ruby',$person->fresh()->theme());
        $this->post('/admin/logout')->assertRedirect('/');
        $this->post('/admin/login',['password'=>'wrong'])->assertSessionHasErrors('password');
        $this->post('/admin/login',['password'=>'a-long-secret-password'])->assertSessionHas('admin',true);
    }
    public function test_existing_php_password_is_preserved_and_works(): void {
        $hash=password_hash('existing-password',PASSWORD_DEFAULT);
        DB::table('settings')->where('name','password')->update(['value'=>$hash]);
        $this->post('/admin/login',['password'=>'existing-password'])->assertSessionHas('admin',true);
        $this->post('/admin/setup',['password'=>'replacement-secret'])->assertSessionHasErrors('password');
        $this->assertSame($hash,DB::table('settings')->where('name','password')->value('value'));
    }
    public function test_csv_import_is_atomic_and_validates_dates(): void {
        $this->withSession(['admin'=>true]);
        $csv=UploadedFile::fake()->createWithContent('members.csv',"Name,Unit,Day,Month\nOne,Office,26,11\nTwo,Office,31,2\n");
        $this->post('/admin/import',['csv'=>$csv])->assertSessionHasErrors('csv'); $this->assertDatabaseCount('members',0);
        $csv=UploadedFile::fake()->createWithContent('members.csv',"Name,Unit,Day,Month\nOne,Office,26,11\n");
        $this->post('/admin/import',['csv'=>$csv])->assertSessionHasNoErrors(); $this->assertDatabaseCount('members',1);
    }
    public function test_leap_day_policy_and_vietnam_midnight(): void {
        $this->member('leap',['day'=>29,'month'=>2]);
        $this->travelTo(now()->setDate(2027,2,28)->setTime(23,59)); app(Birthdays::class)->sync();
        $event=BirthdayEvent::first(); $this->assertSame('2027-02-28',$event->date); $this->assertTrue($event->visibleToday());
        $this->travel(2)->minutes(); $this->assertFalse($event->visibleToday());
        $this->travelTo(now()->setDate(2028,2,28)); app(Birthdays::class)->sync(); $this->assertDatabaseCount('events',1);
        $this->travel(1)->days(); app(Birthdays::class)->sync(); $this->assertDatabaseHas('events',['date'=>'2028-02-29']);
    }
}
