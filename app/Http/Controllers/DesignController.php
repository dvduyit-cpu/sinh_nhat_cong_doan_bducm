<?php
namespace App\Http\Controllers;

use App\Services\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class DesignController extends Controller
{
    public function edit() { return view('design'); }

    public function update(Request $request)
    {
        $rules = ['site_name'=>'required|string|max:120', 'font'=>['required',Rule::in(array_keys(SiteSettings::FONTS))], 'spacing'=>'required|integer|between:16,48', 'radius'=>'required|integer|between:0,32', 'font_size'=>'required|integer|between:12,20'];
        foreach (['primary','accent','background','surface','text_color'] as $key) $rules[$key] = ['required','regex:/^#[0-9a-fA-F]{6}$/'];
        foreach (SiteSettings::texts() as $key=>$text) $rules[$key] = 'required|string|max:3000';
        $rules['music_volume'] = 'sometimes|required|integer|between:0,100';
        foreach (['logo', 'union_logo'] as $logo) {
            $rules[$logo.'_size'] = 'sometimes|required|integer|between:40,320';
            $rules[$logo.'_mobile_size'] = 'sometimes|required|integer|between:32,160';
        }
        $rules['music_file'] = 'nullable|file|mimes:mp3,wav,ogg|extensions:mp3,wav,ogg|max:20480';
        $rules['remove_music_file'] = 'sometimes|boolean';
        foreach (['heading', 'birthday', 'description'] as $part) {
            $prefix = 'hero_'.$part.'_';
            $rules[$prefix.'font'] = ['sometimes', 'required', Rule::in(array_keys(SiteSettings::HERO_FONTS))];
            $rules[$prefix.'size'] = 'sometimes|required|integer|between:10,140';
            $rules[$prefix.'mobile_size'] = 'sometimes|required|integer|between:10,100';
            $rules[$prefix.'weight'] = ['sometimes', 'required', Rule::in([400, 500, 600, 700, 800, 900])];
            $rules[$prefix.'style'] = ['sometimes', 'required', Rule::in(['normal', 'italic'])];
        }
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) {
            $rules[$key] = 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:max_width=6000,max_height=6000';
            $rules['remove_'.$key] = 'sometimes|boolean';
        }
        foreach (['show_sidebar','show_games','show_memories','show_greeting'] as $key) $rules[$key] = 'sometimes|boolean';
        $data = $request->validate($rules);
        $settings = SiteSettings::get();
        foreach ($data as $key=>$value) if (array_key_exists($key,$settings) && !in_array($key,['music_file','logo','union_logo','hero_image','memory_image_1','memory_image_2'])) $settings[$key]=$value;
        if ($request->boolean('remove_music_file')) $settings['music_file'] = '';
        if ($request->hasFile('music_file')) {
            File::ensureDirectoryExists(public_path('uploads/music'));
            $file = $request->file('music_file');
            $name = (string) \Illuminate\Support\Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
            $file->move(public_path('uploads/music'), $name);
            $settings['music_file'] = 'uploads/music/'.$name;
        }
        foreach (['show_sidebar','show_games','show_memories','show_greeting'] as $key) $settings[$key]=$request->boolean($key);
        foreach (['logo','union_logo','hero_image','memory_image_1','memory_image_2'] as $key) {
            if ($request->boolean('remove_'.$key)) $settings[$key]='';
            if ($request->hasFile($key)) {
                File::ensureDirectoryExists(public_path('uploads/design'));
                $file=$request->file($key);
                $name=(string) \Illuminate\Support\Str::uuid().'.'.$file->extension();
                $file->move(public_path('uploads/design'),$name);
                $settings[$key]='uploads/design/'.$name;
            }
        }
        DB::table('settings')->updateOrInsert(['name'=>'site_design'],['value'=>json_encode($settings,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        return redirect()->route('admin.design')->with('success','Đã lưu giao diện và nội dung. Trang công khai đã được cập nhật.');
    }
}
