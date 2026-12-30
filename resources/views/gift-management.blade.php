@extends('layout')
@section('title', 'Kho quà & cấp lượt quay')
@section('content')
<div class="design-heading"><div><h1>Kho quà & cấp lượt quay</h1><p>Mỗi lượt chọn ngẫu nhiên một loại quà đang bật và còn hàng, cơ hội bằng nhau giữa các loại.</p></div><a href="{{ route('admin', ['section'=>'gifts']) }}">Xem lịch sử nhận quà →</a></div>
<section class="panel"><h2>Thêm món quà</h2><form method="post" action="{{ route('admin.inventory.store') }}" class="admin-filters">@csrf
<label>Tên quà<input name="name" maxlength="150" required></label><label>Số lượng ban đầu<input type="number" name="quantity" min="0" max="1000000" required value="0"></label><button>Thêm quà</button></form></section>
<section class="panel"><h2>Kho quà</h2><p>Nhập số lượng hiện còn trong kho. Mỗi kết quả mới tự trừ một quà. Quà hết hàng hoặc tắt sẽ không được chọn.</p>
@foreach($inventory as $item)<form method="post" action="{{ route('admin.inventory.update', $item->id) }}" class="admin-filters">@csrf @method('PUT')
<label>Tên quà<input name="name" value="{{ $item->name }}" maxlength="150" required></label>
<label>Còn lại<input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="1000000" required></label>
<label><input type="checkbox" name="active" value="1" @checked($item->active)> Đang bật</label><button>Lưu quà</button></form>@endforeach</section>
<section class="panel"><h2>Cấp thêm lượt cho cá nhân</h2><p>Mỗi kỳ sinh nhật có một lượt gốc trong ngày sinh nhật. Lượt bổ sung dùng được cả sau ngày sinh nhật, tại thiệp của kỳ được cấp. Quà đã nhận luôn giữ trong lịch sử.</p>
<form method="get" class="admin-filters"><input name="q" value="{{ $q }}" placeholder="Tìm tên người nhận" aria-label="Tìm người nhận"><button>Tìm</button></form>
@forelse($events as $birthday)<form method="post" action="{{ route('admin.spins.grant', $birthday) }}" class="admin-filters">@csrf
<div><b>{{ $birthday->name }}</b><small> · {{ $birthday->date }} · Còn {{ $birthday->bonus_spins }} lượt bổ sung</small></div>
<label>Số lượt thêm<input name="quantity" type="number" min="1" max="100" value="1" required></label><label>Lý do<input name="reason" maxlength="500" required placeholder="Ví dụ: Quà sinh nhật bổ sung"></label><button>Cấp lượt</button></form>
@empty<p>Không tìm thấy kỳ sinh nhật đã mở phù hợp.</p>@endforelse
@include('partials.admin-pagination', ['paginator'=>$events])</section>
<section class="panel"><h2>20 lần cấp lượt gần nhất</h2>@forelse($grants as $grant)<p><b>{{ $grant->name }}</b> · +{{ $grant->quantity }} lượt · {{ $grant->created_at }}<br>{{ $grant->reason }}</p>@empty<p>Chưa có lần cấp lượt bổ sung.</p>@endforelse</section>
@endsection
