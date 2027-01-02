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
                        @foreach(['logo' => 'Logo Phân hiệu', 'union_logo' => 'Logo Công đoàn', 'hero_image' => 'Ảnh đầu trang', 'memory_image_1' => 'Ảnh kỷ niệm thứ nhất', 'memory_image_2' => 'Ảnh kỷ niệm thứ hai'] as $key => $label)
                            <div class="design-upload"><label>{{ $label }}<input type="file" name="{{ $key }}"
                                        accept="image/png,image/jpeg,image/webp"></label>@if($site[$key])<img
                                            src="{{ asset($site[$key]) }}" alt="{{ $label }}"><label class="check-row"><input
                                        type="checkbox" name="remove_{{ $key }}" value="1"> Gỡ ảnh hiện tại</label>@endif
                                @if(in_array($key, ['logo', 'union_logo']))
                                    <label>Cỡ logo máy tính (px)<input type="number" name="{{ $key }}_size" min="40" max="320" value="{{ old($key.'_size', $site[$key.'_size']) }}" required></label>
                                    <label>Cỡ logo điện thoại (px)<input type="number" name="{{ $key }}_mobile_size" min="32" max="160" value="{{ old($key.'_mobile_size', $site[$key.'_mobile_size']) }}" required></label>
                                    <button type="button" data-logo-editor="{{ $key }}" data-logo-label="{{ $label }}">Zoom / Cắt logo</button>
                                    <small data-logo-status role="status"></small>
                                @endif
                            </div>
                        @endforeach
                    </div><small>PNG, JPG hoặc WebP · Tối đa 4 MB mỗi ảnh. Logo nên dùng nền trong suốt.</small>
                </section>
                <section class="panel">
                    <h2>Chữ trên thiệp & lời chúc Phân hiệu</h2>
                    <p>Chỉnh trực tiếp các dòng dưới đây rồi bấm Lưu giao diện & nội dung. Tên người nhận, đơn vị và ngày sinh nhật lấy từ danh sách thành viên.</p>
                    @foreach(['banner_title' => 'Tiêu đề đầu trang', 'banner_subtitle' => 'Lời giới thiệu đầu trang', 'card_title' => 'Tiêu đề trên thiệp (Happy Birthday)', 'card_letter' => 'Lời nhắn bên trong phong bì', 'card_recipient_label' => 'Nhãn gửi đến', 'card_open_label' => 'Lời mời mở thiệp', 'extra_11' => 'Tiêu đề lời chúc Phân hiệu', 'copy_31' => 'Nội dung lời chúc Phân hiệu'] as $textKey => $textLabel)
                        <label>{{ $textLabel }}<textarea name="{{ $textKey }}" rows="{{ $textKey === 'copy_31' ? 5 : 2 }}" maxlength="3000" required>{{ old($textKey, $site[$textKey]) }}</textarea></label>
                    @endforeach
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
                    <h2>Chữ ở phần chúc mừng sinh nhật</h2>
                    <p>Nhập nội dung, chọn font và cỡ chữ riêng cho từng dòng. Thay đổi chỉ áp dụng lên website sau khi lưu.</p>
                    <label>Dòng giới thiệu nhỏ<input name="hero_eyebrow" maxlength="3000" value="{{ old('hero_eyebrow', $site['hero_eyebrow']) }}" required></label>
                    <small>Ngày bên cạnh được tự động cập nhật mỗi ngày.</small>
                    @foreach(['heading' => 'Chúc mừng', 'birthday' => 'Sinh nhật', 'description' => 'Lời chúc bên dưới'] as $part => $label)
                        <fieldset class="hero-font-controls" data-hero-part="{{ $part }}">
                            <legend>{{ $label }}</legend>
                            @foreach(($part === 'description' ? ['extra_4' => 'Lời chúc · Dòng 1', 'copy_4' => 'Lời chúc · Dòng 2'] : [$part === 'heading' ? 'extra_3' : 'copy_3' => 'Nội dung hiển thị']) as $textKey => $textLabel)
                                <label>{{ $textLabel }}<textarea name="{{ $textKey }}" rows="2" maxlength="3000" required>{{ old($textKey, $site[$textKey]) }}</textarea></label>
                            @endforeach
                            <div class="design-fields">
                                <label>Font chữ<select name="hero_{{ $part }}_font">
                                    @foreach(['playfair' => 'Playfair Display', 'golden' => 'Golden Hopes', 'montserrat' => 'Montserrat', 'vietnam' => 'Be Vietnam Pro', 'serif' => 'Georgia', 'arial' => 'Arial', 'system' => 'Phông hệ thống'] as $fontKey => $fontLabel)
                                        <option value="{{ $fontKey }}" data-family="{{ \App\Services\SiteSettings::HERO_FONTS[$fontKey] }}" @selected(old('hero_'.$part.'_font', $site['hero_'.$part.'_font']) === $fontKey)>{{ $fontLabel }}</option>
                                    @endforeach
                                </select></label>
                                <label>Độ đậm<select name="hero_{{ $part }}_weight">
                                    @foreach([400 => 'Thường', 500 => 'Vừa', 600 => 'Hơi đậm', 700 => 'Đậm', 800 => 'Rất đậm', 900 => 'Đậm nhất'] as $weight => $weightLabel)
                                        <option value="{{ $weight }}" @selected((int) old('hero_'.$part.'_weight', $site['hero_'.$part.'_weight']) === $weight)>{{ $weightLabel }}</option>
                                    @endforeach
                                </select></label>
                                <label>Cỡ chữ máy tính (px)<input type="number" name="hero_{{ $part }}_size" min="10" max="140" value="{{ old('hero_'.$part.'_size', $site['hero_'.$part.'_size']) }}" required></label>
                                <label>Cỡ chữ điện thoại (px)<input type="number" name="hero_{{ $part }}_mobile_size" min="10" max="100" value="{{ old('hero_'.$part.'_mobile_size', $site['hero_'.$part.'_mobile_size']) }}" required></label>
                                <label>Kiểu chữ<select name="hero_{{ $part }}_style">
                                    <option value="normal" @selected(old('hero_'.$part.'_style', $site['hero_'.$part.'_style']) === 'normal')>Đứng</option>
                                    <option value="italic" @selected(old('hero_'.$part.'_style', $site['hero_'.$part.'_style']) === 'italic')>Nghiêng</option>
                                </select></label>
                            </div>
                        </fieldset>
                    @endforeach
                    <label>Xem trước trên<select id="hero-preview-device"><option value="desktop">Máy tính</option><option value="mobile">Điện thoại</option></select></label>
                    <div class="hero-font-preview" aria-label="Xem trước chữ phần sinh nhật">
                        <small data-hero-eyebrow></small>
                        <div data-hero-preview="heading"></div>
                        <div data-hero-preview="birthday"></div>
                        <p data-hero-preview="description"></p>
                    </div>
                    <small>Golden Hopes có một kiểu chữ gốc; trình duyệt có thể mô phỏng nét đậm hoặc nghiêng.</small>
                </section>
                <section class="panel">
                    <h2>Nhạc nền & âm lượng</h2>
                    <label>Tải file nhạc nền<input type="file" name="music_file" accept=".mp3,.wav,.ogg,audio/mpeg,audio/wav,audio/ogg"></label>
                    <small>MP3, WAV hoặc OGG · Tối đa 20 MB (phụ thuộc giới hạn tải lên của hosting). Nhạc phát lặp lại sau khi người nhận nhập đúng mã mở thiệp.</small>
                    @if($site['music_file'])
                        <p>Nghe thử nhạc đang lưu:</p>
                        <audio controls preload="none" src="{{ asset($site['music_file']) }}" style="width:100%">Trình duyệt chưa hỗ trợ phát nhạc.</audio>
                        <label class="check-row"><input type="checkbox" name="remove_music_file" value="1">Gỡ file nhạc, dùng nhạc mặc định</label>
                    @endif
                    <label>Âm lượng nhạc nền <output>{{ old('music_volume', $site['music_volume']) }}%</output><input type="range" name="music_volume" min="0" max="100" step="1" data-unit="%" value="{{ old('music_volume', $site['music_volume']) }}"></label>
                    <p>0% để tắt tiếng, 100% để phát lớn nhất. Lưu rồi tải lại trang sinh nhật để áp dụng.</p>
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
                            @continue(in_array($key, ['hero_eyebrow', 'extra_3', 'copy_3', 'extra_4', 'copy_4', 'banner_title', 'banner_subtitle', 'card_title', 'card_letter', 'card_recipient_label', 'card_open_label', 'extra_11', 'copy_31']))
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
    <dialog id="logo-editor" aria-labelledby="logo-editor-title">
        <h2 id="logo-editor-title">Điều chỉnh logo</h2>
        <p>Kéo ảnh để căn vị trí. Dùng thanh zoom để phóng to hoặc thu nhỏ.</p>
        <canvas width="500" height="500" aria-label="Xem trước vùng cắt logo"></canvas>
        <label>Zoom <output data-logo-zoom-value>100%</output><input data-logo-zoom type="range" min="0.25" max="4" step="0.01" value="1"></label>
        <label>Vị trí ngang<input data-logo-x type="range" min="-500" max="500" value="0"></label>
        <label>Vị trí dọc<input data-logo-y type="range" min="-500" max="500" value="0"></label>
        <label class="check-row"><input type="checkbox" data-logo-remove-white> Xóa nền trắng sát mép ảnh và thu gọn khoảng trống</label>
        <small>Bật để xuất logo PNG nền trong suốt. Xem trước trước khi áp dụng; các chi tiết trắng bên trong logo được giữ lại.</small>
        <p data-logo-error role="alert"></p>
        <div class="logo-editor-actions"><button type="button" data-logo-reset>Đặt lại</button><button type="button" data-logo-cancel>Hủy</button><button type="button" data-logo-apply>Áp dụng cắt</button></div>
        <small>Logo được xuất PNG 500 × 500 px. Bấm “Lưu giao diện & nội dung” để lưu lên website.</small>
    </dialog>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('fonts/hero-fonts.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('logo-editor.css') }}?v=1">
@endpush
@push('scripts')
<script src="{{ asset('customization.js') }}?v=4" defer></script>
<script src="{{ asset('logo-editor.js') }}?v=2" defer></script>@endpush
