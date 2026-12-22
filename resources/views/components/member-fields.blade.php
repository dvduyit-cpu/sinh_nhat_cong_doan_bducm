@props(['member'=>null])
<label>Họ tên<input name="name" value="{{ $member?->name }}" required maxlength="100"></label>
<label>Đơn vị / chức vụ<input name="unit" value="{{ $member?->unit }}" maxlength="150"></label>
<label>Ngày<input type="number" name="day" min="1" max="31" value="{{ $member?->day }}" required></label>
<label>Tháng<input type="number" name="month" min="1" max="12" value="{{ $member?->month }}" required></label>
<label>Giới tính<select name="gender"><option value="unspecified" @selected(($member?->gender??'unspecified')==='unspecified')>Chưa chọn</option><option value="female" @selected($member?->gender==='female')>Nữ · Thiệp hồng</option><option value="male" @selected($member?->gender==='male')>Nam</option></select></label>
<label>Màu thiệp nam / chưa chọn<select name="card_color"><option value="blue" @selected(($member?->card_color??'blue')==='blue')>Xanh sapphire</option><option value="red" @selected($member?->card_color==='red')>Đỏ ruby</option></select></label>
<label class="check"><input type="checkbox" name="active" value="1" @checked($member?->active??true)> Hiển thị đúng ngày sinh nhật</label>
