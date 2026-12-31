<?php

namespace Tests\Feature;

use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalKeepsakePrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_contains_only_approved_wishes_for_the_unlocked_person_and_year(): void
    {
        foreach (['one', 'two'] as $id) Member::create(['id' => $id, 'name' => $id, 'unit' => 'Phân hiệu',
            'email' => $id.'@example.test', 'day' => today()->day, 'month' => today()->month, 'active' => true]);
        app(Birthdays::class)->sync();
        $first = BirthdayEvent::where('member', 'one')->firstOrFail();
        $second = BirthdayEvent::where('member', 'two')->firstOrFail();
        $past = BirthdayEvent::create(['id' => 'one-past', 'member' => 'one', 'name' => 'one', 'unit' => 'Phân hiệu',
            'date' => today()->subYear()->toDateString(), 'greeting' => 'Past greeting']);
        foreach ([[$first, 'approved', 'Personal approved wish'], [$first, 'pending', 'Pending private wish'],
            [$second, 'approved', 'Another recipient wish'], [$past, 'approved', 'Previous year wish']] as [$event, $status, $message]) {
            $event->wishes()->create(['id' => uniqid(), 'sender' => 'Sender', 'message' => $message, 'status' => $status, 'time' => now()]);
        }
        $this->get(route('events.keepsake', $first))->assertForbidden();
        $this->withSession(['keepsake_members.one' => 'one@example.test'])
            ->get(route('events.keepsake', $first))->assertOk()->assertSee('Personal approved wish')
            ->assertSee('Sender')->assertSee('window.print()', false)
            ->assertDontSee('Pending private wish')->assertDontSee('Another recipient wish')->assertDontSee('Previous year wish')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('events.keepsake', $second))->assertForbidden();
        $this->get(route('events.keepsake', $past))->assertOk()->assertSee('Previous year wish')->assertDontSee('Personal approved wish');
        $this->get(route('events.show', $first))->assertOk()->assertSee(route('events.keepsake', $first), false);
        $this->get('/')->assertOk()->assertDontSee('data-print-wishes', false)->assertDontSee('keepsake-frame', false);
        Member::find('one')->delete();
        $this->get(route('events.keepsake', $first))->assertNotFound();
    }
}
