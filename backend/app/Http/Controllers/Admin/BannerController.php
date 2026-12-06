<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::query()->orderBy('placement')->orderBy('sort_order')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', [
            'banner' => new Banner(['placement' => 'hero', 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image_path'] = $this->storeImage($request);

        Banner::query()->create($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->validated($request);
        $imagePath = $this->storeImage($request);

        if ($imagePath !== null) {
            if ($banner->image_path) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $data['image_path'] = $imagePath;
        }

        $banner->update($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        if ($banner->image_path) {
            Storage::disk('public')->delete($banner->image_path);
        }

        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    private function validated(Request $request): array
    {
        $this->assertUploadSucceeded($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', Rule::in(['announcement', 'hero', 'home_secondary', 'home_featured', 'teamwear'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        unset($data['image']);

        return $data;
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw ValidationException::withMessages([
                'image' => 'Image upload failed. Try a JPG/PNG/WebP under 5 MB.',
            ]);
        }

        return $file->store('banners', 'public');
    }

    /**
     * PHP silently drops oversized uploads (upload_max_filesize). Surface that clearly.
     */
    private function assertUploadSucceeded(Request $request): void
    {
        $file = $request->file('image');

        if ($file instanceof UploadedFile && ! $file->isValid()) {
            $limit = ini_get('upload_max_filesize') ?: '2M';
            $message = match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Image is too large for the server (max {$limit}). Compress it or use a smaller file.",
                UPLOAD_ERR_PARTIAL => 'Image upload was incomplete. Please try again.',
                UPLOAD_ERR_NO_FILE => 'No image was selected.',
                default => 'Image upload failed. Please try again with a JPG/PNG/WebP under 5 MB.',
            };

            throw ValidationException::withMessages(['image' => $message]);
        }

        // File field present in $_FILES but Laravel rejected it as invalid / empty
        if ($request->files->has('image') && ! $request->hasFile('image')) {
            $limit = ini_get('upload_max_filesize') ?: '2M';
            throw ValidationException::withMessages([
                'image' => "Image upload failed. File may exceed the server limit ({$limit}).",
            ]);
        }
    }
}
