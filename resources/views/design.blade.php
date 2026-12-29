@extends('layout')
@section('title', 'Tùy chỉnh website | ' . $site['site_name'])
@section('content')
    <div class="design-heading">
        <div>
            <p class="design-eyebrow">KHÔNG GIAN SÁNG TẠO</p>
            <h1>Giao diện & nội dung</h1>
            <p>Biến góc kỷ niệm thành không gian mang dấu ấn của bạn.</p>
        </div><a class="design-link" href="{{ route('home') }}" target="_blank" rel="noopener">Mở trang công khai ↗</a>
    </div>
    <form method="post" action="{{ route('admin.design.update') }}" enctype="multipart/form-data" id="design-form">
        @csrf @method('PUT')
        <div class="design-workspace">
            <div>
                <section class="panel">
                    <h2>01 · Thương hiệu & hình ảnh</h2><label>Tên website / đơn vị<input name="site_name" maxlength="120"
                            value="{{ old('site_name', $site['site_name']) }}" required></label>
                    <div class="design-fields">
                        @foreach(['logo' => 'Logo', 'hero_image' => 'Ảnh đầu trang', 'memory_image_1' => 'Ảnh kỷ niệm thứ nhất', 'memory_image_2' => 'Ảnh kỷ niệm thứ hai'] as $key => $label)
                            <div class="design-upload"><label>{{ $label }}<input type="file" name="{{ $key }}"
                                        accept="image/png,image/jpeg,image/webp"></label>@if($site[$key])<img
                                            src="{{ asset($site[$key]) }}" alt="{{ $label }}"><label class="check-row"><input
                                        type="checkbox" name="remove_{{ $key }}" value="1"> Gỡ ảnh hiện tại</label>@endif</div>
                        @endforeach
                    </div><small>PNG, JPG hoặc WebP · Tối đa 4 MB mỗi ảnh. Logo nên dùng nền trong suốt.</small>
                </section>
                <section class="panel">
                    <h2>02 · Phông chữ & màu sắc</h2><label>Phông chữ<select
                            name="font">@foreach(['vietnam' => 'Be Vietnam Pro · Hiện đại', 'serif' => 'Georgia · Thanh lịch', 'arial' => 'Arial · Đơn giản', 'system' => 'Phông hệ thống'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('font', $site['font']) === $key)>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    <div class="design-fields">
                        @foreach(['primary' => 'Màu chủ đạo', 'accent' => 'Màu nhấn', 'background' => 'Nền trang', 'surface' => 'Nền các khối', 'text_color' => 'Màu chữ'] as $key => $label)<label>{{ $label }}<input
                        type="color" name="{{ $key }}" value="{{ old($key, $site[$key]) }}"></label>@endforeach</div>
                </section>
                <section class="panel">
                    <h2>03 · Bố cục cân đối</h2>
                    <div class="design-fields">
                        @foreach(['spacing' => ['Khoảng cách chung', 16, 48], 'radius' => ['Độ bo góc', 0, 32], 'font_size' => ['Cỡ chữ nội dung', 12, 20]] as $key => $spec)<label>{{ $spec[0] }}
                            <output>{{ old($key, $site[$key]) }} px</output><input type="range" name="{{ $key }}"
                                min="{{ $spec[1] }}" max="{{ $spec[2] }}"
                        value="{{ old($key, $site[$key]) }}"></label>@endforeach</div>
                    <p>Cùng một thước khoảng cách được áp dụng cho các khu vực để trang luôn gọn gàng.</p>
                    @foreach(['show_sidebar' => 'Cột thiệp & quà tặng', 'show_games' => 'Trạm niềm vui', 'show_memories' => 'Khoảnh khắc đáng nhớ', 'show_greeting' => 'Lời chúc của đơn vị'] as $key => $label)<label
                    class="check-row"><input type="checkbox" name="{{ $key }}" value="1" @checked(old('_token') ? old($key, false) : $site[$key])>{{ $label }}</label>@endforeach
                </section>
                <section class="panel">
                    <h2>04 · Chỉnh sửa nội dung</h2>
                    <p>Mở từng mục để sửa tiêu đề, lời giới thiệu và nhãn hiển thị. Nội dung được lưu dưới dạng văn bản.</p>
                    <input type="search" id="copy-search" placeholder="Tìm nội dung cần chỉnh…"
                        aria-label="Tìm nội dung">@foreach(\App\Services\SiteSettings::texts() as $key => $default)
                            <details class="copy-field">
                                <summary>{{ \Illuminate\Support\Str::limit($default, 85) }}</summary><label>Nội dung hiển
                                    thị<textarea name="{{ $key }}" rows="{{ mb_strlen($default) > 150 ? 5 : 2 }}" required
                                        maxlength="3000">{{ old($key, $site[$key]) }}</textarea></label>
                        </details>@endforeach
                </section>
            </div>
            <aside class="design-preview">
                <section class="panel"><span class="design-eyebrow">XEM TRƯỚC PHONG CÁCH</span>
                    <div id="style-preview"><small>GÓC KỶ NIỆM CỦA BẠN</small>
                        <h2 data-preview-name>{{ old('site_name', $site['site_name']) }}</h2>
                        <p>Mỗi ngày đặc biệt, một lời chúc yêu thương.</p>
                        <div class="preview-card">✦<h3>Chúc mừng sinh nhật</h3>
                            <p>Chúc bạn một tuổi mới bình an và hạnh phúc.</p><button type="button">Gửi lời chúc ♡</button>
                        </div>
                    </div>
                    <p class="preview-note">Bản mẫu phản ánh màu, phông chữ và khoảng cách. Lưu rồi mở trang công khai để
                        xem toàn bộ nội dung.</p>
                </section>
            </aside>
        </div>
        <div class="design-save"><span>Thay đổi chỉ áp dụng khi bạn lưu.</span><button type="submit">Lưu giao diện & nội
                dung</button></div>
    </form>
@endsection
@push('scripts')
<script src="{{ asset('customization.js') }}?v=1" defer></script>@endpush