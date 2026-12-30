@props(['member' => null])
@php($restore = old('dialog_id') === ($member ? 'edit-' . $member->id : 'add-member'))
<label>Họ tên<input name="name" value="{{ $restore ? old('name') : $member?->name }}" required maxlength="100"></label>
<label>Đơn vị / chức vụ<input name="unit" value="{{ $restore ? old('unit') : $member?->unit }}" maxlength="150"></label>
<label>Email nhận mã quay quà<input type="email" name="email" value="{{ $restore ? old('email') : $member?->email }}"
        maxlength="254" placeholder="Email riêng của người sinh nhật"></label>
<label>Ngày<input type="number" name="day" min="1" max="31" value="{{ $restore ? old('day') : $member?->day }}"
        required></label>
<label>Tháng<input type="number" name="month" min="1" max="12" value="{{ $restore ? old('month') : $member?->month }}"
        required></label>
<label>Năm sinh (4 chữ số)<input type="number" name="birth_year" min="1900" max="{{ today()->year }}" value="{{ $restore ? old('birth_year') : $member?->birth_year }}" placeholder="Ví dụ: 1999"><small>Ngày và tháng lấy từ hai ô bên trên. Chỉ nhập năm, ví dụ 1999.</small></label>
<label>Giới tính<select name="gender">
        <option value="unspecified"
            @selected(($restore ? old('gender') : ($member?->gender ?? 'unspecified')) === 'unspecified')>Chưa chọn</option>
        <option value="female" @selected(($restore ? old('gender') : $member?->gender) === 'female')>Nữ · Thiệp hồng</option>
        <option value="male" @selected(($restore ? old('gender') : $member?->gender) === 'male')>Nam</option>
    </select></label>
<label>Màu thiệp nam / chưa chọn<select name="card_color">
        <option value="blue" @selected(($restore ? old('card_color') : ($member?->card_color ?? 'blue')) === 'blue')>Xanh
            sapphire</option>
        <option value="red" @selected(($restore ? old('card_color') : $member?->card_color) === 'red')>Đỏ ruby</option>
    </select></label>
<label class="check"><input type="checkbox" name="active" value="1"
        @checked($restore ? old('active', false) : ($member?->active ?? true))> Hiển thị đúng ngày sinh nhật</label>
