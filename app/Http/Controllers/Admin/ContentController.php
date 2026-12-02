<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Activity;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    private const CONTENT_KEYS = [
        'rules_content',
        'faq_items',
    ];

    public function index()
    {
        $settings = Setting::getMany(self::CONTENT_KEYS);

        return view('admin.content.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'rules_content' => 'nullable|string',
            'faq_items' => 'nullable|string',
        ]);

        Setting::setMany($validated);

        Activity::log('content_updated', 'Updated site content (rules, FAQ)');

        return redirect()->route('admin.content.index')
            ->with('success', 'Content saved successfully!');
    }
}
