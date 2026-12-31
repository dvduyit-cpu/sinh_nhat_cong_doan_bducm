<?php
namespace Tests\Feature;
use App\Models\Member;
use App\Models\BirthdayEvent;
use App\Models\Wish;
use App\Services\Birthdays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;
    public function test_birth_year_is_editable_and_shown_before_unit(): void {
        $person=$this->person('birth-year','Nguyễn An');
        $data=$person->getAttributes();
        $data['birth_year']=1990;
        $this->withSession(['admin'=>true])->put(route('members.update',$person),$data)->assertSessionHasNoErrors();
        $this->assertSame(1990,$person->fresh()->birth_year);
        $event=BirthdayEvent::where('member',$person->id)->firstOrFail();
        $this->get(route('events.show',$event))->assertOk()->assertSeeInOrder(['Nguyễn An',sprintf('%02d/%02d/1990',$person->day,$person->month),'Đào tạo']);
        $data['birth_year']=today()->year+1;
        $this->put(route('members.update',$person),$data)->assertSessionHasErrors('birth_year');
        $data['birth_year']=null;
        $this->put(route('members.update',$person),$data)->assertSessionHasNoErrors();
        $this->get(route('events.show',$event))->assertOk()->assertSee('Chưa cập nhật năm sinh');
    }
    private function person(string $id,string $name): Member {
        return Member::create(['id'=>$id,'name'=>$name,'unit'=>'Đào tạo','email'=>$id.'@example.test','day'=>today()->day,'month'=>today()->month,'active'=>true,'gender'=>'female','card_color'=>'blue']);
    }
    public function test_bulk_member_delete_requires_admin_and_preserves_unselected_members_and_history(): void {
        $first = $this->person('bulk-first', 'First');
        $second = $this->person('bulk-second', 'Second');
        $this->person('bulk-kept', 'Kept');
        app(Birthdays::class)->sync();
        $event = BirthdayEvent::where('member', $first->id)->firstOrFail();
        $payload = ['member_ids' => [$first->id, $second->id]];
        $this->delete(route('members.bulk-destroy'), $payload)->assertRedirect('/admin');
        $this->assertNotSoftDeleted($first);
        $this->withSession(['admin' => true])->get('/admin?section=members')->assertOk()
            ->assertSee('data-select-all-members', false)->assertSee('name="member_ids[]"', false);
        $this->delete(route('members.bulk-destroy'), $payload)->assertRedirect('/admin?section=members');
        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertDatabaseHas('members', ['id' => 'bulk-kept', 'deleted_at' => null, 'active' => true]);
        $this->assertDatabaseHas('events', ['id' => $event->id]);
        $this->assertFalse($first->fresh()->active);
        $this->withSession(['admin' => false])->get(route('events.show', $event))->assertNotFound();
    }
    public function test_bulk_member_delete_rejects_empty_and_invalid_selections_atomically(): void {
        $person = $this->person('bulk-valid', 'Valid');
        $this->withSession(['admin' => true])->delete(route('members.bulk-destroy'), [])
            ->assertSessionHasErrors('member_ids');
        $this->delete(route('members.bulk-destroy'), ['member_ids' => [$person->id, 'missing']])
            ->assertSessionHasErrors('member_ids.1');
        $this->assertNotSoftDeleted($person);
    }
    public function test_search_filters_members_and_pagination_preserves_query(): void {
        for($i=0;$i<17;$i++)$this->person('member-'.$i,'Nhân sự '.$i);
        $this->person('special','Nguyễn Ánh');
        $this->withSession(['admin'=>true])->get('/admin?section=members&q=Nguy%E1%BB%85n')->assertOk()->assertSee('Nguyễn Ánh')->assertDontSee('Nhân sự 0');
        $this->get('/admin?section=members')->assertOk()->assertSee('members_page=2',false)->assertSee('admin-sidebar')->assertSee('data-dialog-open',false);
        $this->get('/admin?section=import')->assertOk()->assertSee('Nhập thành viên từ Excel')->assertSee('mau-thanh-vien.xlsx')->assertDontSee('id="member-search"',false);
    }
    public function test_member_delete_preserves_history_and_revokes_public_access(): void {
        $person=$this->person('person','Nguyễn An');app(Birthdays::class)->sync();$event=BirthdayEvent::firstOrFail();
        $this->delete(route('members.destroy',$person))->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->delete(route('members.destroy',$person))->assertRedirect('/admin?section=members');
        $this->assertSoftDeleted('members',['id'=>'person']);
        $this->assertDatabaseHas('events',['id'=>$event->id]);
        Member::withTrashed()->whereKey($person->id)->update(['active'=>true]);
        $this->withSession(['admin'=>false])->get(route('events.show',$event))->assertNotFound();
        $this->withSession(['admin'=>true])->get('/archive')->assertOk()->assertSee('Nguyễn An');
        $this->get(route('events.show',$event))->assertOk();
    }
    public function test_admin_can_edit_delete_and_search_wishes_with_protected_endpoints(): void {
        $this->person('person','Nguyễn An');app(Birthdays::class)->sync();$event=BirthdayEvent::firstOrFail();
        $wish=$event->wishes()->create(['id'=>'wish-a','sender'=>'Người gửi','message'=>'Chúc sức khỏe','status'=>'approved','time'=>now()]);
        $this->put(route('wishes.update',$wish),[])->assertRedirect('/admin');
        $this->delete(route('wishes.destroy',$wish))->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->put(route('wishes.update',$wish),['sender'=>'Đồng nghiệp','message'=>'Chúc hạnh phúc'])->assertSessionHasNoErrors();
        $this->get('/admin?section=wishes&q=h%E1%BA%A1nh')->assertOk()->assertSee('Chúc hạnh phúc');
        $this->delete(route('wishes.destroy',$wish))->assertRedirect('/admin?section=wishes');
        $this->assertDatabaseMissing('messages',['id'=>'wish-a']);
    }
}
