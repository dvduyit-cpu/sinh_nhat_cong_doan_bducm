@extends('layout')
@section('title', 'Bộ sưu tập thiệp sinh nhật | Góc kỷ niệm')
@section('content')
<div class="template-heading">
    <p class="eyebrow">BỘ SƯU TẬP THIỆP SINH NHẬT</p>
    <h1>Một tấm thiệp.<br>Ngàn điều muốn gửi.</h1>
    <p>Hồng ngọc trai cho nữ. Xanh sapphire hoặc đỏ ruby cho nam.<br>Mỗi lời chúc là một món quà dành riêng cho ngày đặc
        biệt.</p>
</div>
<div class="cards greeting-grid">
    @foreach([['gender' => 'female'], ['gender' => 'male', 'card_color' => 'blue'], ['gender' => 'male', 'card_color' => 'red']] as $sample)
    @php($person = new \App\Models\Member($sample))
    @php($event = new \App\Models\BirthdayEvent(['name' => 'Dành tặng bạn', 'unit' => 'Một người thật đặc biệt', 'date' => today()->toDateString(), 'greeting' => 'Chúc tuổi mới rực rỡ, bình an và ngập tràn những điều đẹp đẽ. Mong mọi ước mơ của bạn đều tìm được ngày nở hoa.']))
    <x-greeting-card :event="$event" :person="$person" :preview="true" />
    @endforeach
</div>
<p class="template-note">Đây là mẫu minh họa. Thiệp của thành viên chỉ xuất hiện vào đúng ngày sinh nhật.</p>
@endsection