<?php

namespace App\Http\Controllers;

use App\Models\BirthdayEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GiftManagementController extends Controller
{
    public function collect(int $award) {
        abort_unless(DB::table('gift_awards')->where('id', $award)->exists(), 404);
        DB::table('gift_awards')->where('id', $award)->whereNull('collected_at')->update(['collected_at' => now()]);
        return redirect()->route('admin', ['section' => 'gifts'])->with('success', 'Đã ghi nhận người nhận đã nhận quà hiện vật.');
    }
    public function index(Request $request) {
        app(\App\Services\Birthdays::class)->sync();
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $inventory = DB::table('gift_inventory')->orderBy('id')->get();
        $events = BirthdayEvent::with('person')->whereHas('person', fn ($q) => $q->where('active', true))
            ->where('date', '<=', today()->toDateString())->when($q, fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderByDesc('date')->paginate(15)->withQueryString();
        $grants = DB::table('gift_spin_grants')->join('events', 'events.id', '=', 'gift_spin_grants.event')
            ->select('gift_spin_grants.*', 'events.name')->orderByDesc('gift_spin_grants.id')->limit(20)->get();
        return view('gift-management', compact('inventory', 'events', 'grants', 'q'));
    }
    public function store(Request $request) {
        $data = $request->validate(['name' => 'required|string|max:150', 'quantity' => 'required|integer|between:0,1000000']);
        DB::table('gift_inventory')->insert($data + ['active' => true]);
        return back()->with('success', 'Đã thêm món quà vào kho.');
    }
    public function update(Request $request, int $id) {
        $data = $request->validate(['name' => 'required|string|max:150', 'quantity' => 'required|integer|between:0,1000000', 'active' => 'sometimes|boolean']);
        DB::transaction(function () use ($id, $data, $request) {
            abort_unless(DB::table('gift_inventory')->where('id', $id)->lockForUpdate()->first(), 404);
            DB::table('gift_inventory')->where('id', $id)->update($data + ['active' => $request->boolean('active')]);
        });
        return back()->with('success', 'Đã cập nhật quà và số lượng còn lại.');
    }
    public function grant(Request $request, BirthdayEvent $event) {
        $data = $request->validate(['quantity' => 'required|integer|between:1,100', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($event, $data) {
            $locked = BirthdayEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $locked->load('person');
            abort_unless($locked->availableForKeepsake(), 422, 'Chỉ cấp lượt cho thành viên đang hoạt động và kỳ sinh nhật đã mở.');
            $locked->increment('bonus_spins', $data['quantity']);
            DB::table('gift_spin_grants')->insert($data + ['event' => $event->id, 'created_at' => now()]);
        });
        return back()->with('success', 'Đã cấp thêm '.$data['quantity'].' lượt quay cho '.$event->name.'.');
    }
}
