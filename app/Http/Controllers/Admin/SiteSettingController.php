<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteSettingController extends Controller
{
    public function index()
    {
        SiteSetting::firstOrCreate(
            ['key' => 'youtube_url'],
            ['value' => '', 'group' => 'social', 'label' => 'YouTube URL (Optional)']
        );
        $settings = SiteSetting::orderBy('id')->get()->groupBy('group');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'files.*' => ['nullable', 'image', 'max:15360'],
        ]);

        $inputs = $request->input('settings', []);
        foreach ($inputs as $key => $val) {
            SiteSetting::where('key', $key)->update(['value' => $val]);
        }

        $dest = public_path('uploads/brand');
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }

        foreach (['logo_dark', 'logo_white', 'hero_banner_image'] as $fileKey) {
            if ($request->hasFile("files.{$fileKey}") && $request->file("files.{$fileKey}")->isValid()) {
                $maxWidth = $fileKey === 'hero_banner_image' ? 1280 : 480;
                $quality = $fileKey === 'hero_banner_image' ? 82 : 85;
                $name = ImageOptimizer::saveUploadedAsWebp($request->file("files.{$fileKey}"), $dest, $fileKey, $maxWidth, $quality);
                SiteSetting::where('key', $fileKey)->update(['value' => "uploads/brand/{$name}"]);
            }
        }

        SiteSetting::flushCache();
        return back()->with('success', 'Global site settings updated across entire website!');
    }
}
