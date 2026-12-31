<?php

namespace Tests\Feature;

use App\Models\Member;
use Database\Seeders\BirthdayTodayDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BirthdayTodayDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_adds_three_birthdays_today_without_duplicates_mail_or_changes_to_existing_members(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31));
        Mail::fake();
        Member::create(['id' => 'real-member', 'name' => 'Real person', 'unit' => 'Office',
            'email' => 'real@example.test', 'day' => 1, 'month' => 1, 'active' => true]);
        $this->seed(BirthdayTodayDemoSeeder::class);
        $this->seed(BirthdayTodayDemoSeeder::class);
        $this->assertSame(3, Member::where('day', 31)->where('month', 12)->count());
        $this->assertDatabaseCount('members', 4);
        $this->assertDatabaseCount('events', 3);
        $this->assertDatabaseHas('events', ['member' => 'birthday-demo-20261231-1', 'date' => '2026-12-31']);
        $this->assertDatabaseHas('members', ['id' => 'real-member', 'day' => 1, 'month' => 1, 'email' => 'real@example.test']);
        $this->assertDatabaseCount('gift_draws', 0);
        Member::findOrFail('birthday-demo-20261231-1')->delete();
        $this->seed(BirthdayTodayDemoSeeder::class);
        $this->assertSoftDeleted('members', ['id' => 'birthday-demo-20261231-1']);
        Mail::assertNothingSent();
    }
}
