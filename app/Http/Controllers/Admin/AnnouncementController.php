<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AnnouncementCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Content\AnnouncementRequest;
use App\Models\Announcement;
use App\Services\PublicContentFiles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('search')) ? mb_substr($request->query('search'), 0, 255) : '';
        $category = is_string($request->query('category')) ? AnnouncementCategory::tryFrom($request->query('category')) : null;
        $publication = in_array($request->query('publication'), ['draft', 'published', 'scheduled'], true) ? $request->query('publication') : null;
        $announcements = Announcement::with('author')->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.$search.'%'))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($publication === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($publication === 'published', fn ($q) => $q->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now()))
            ->when($publication === 'scheduled', fn ($q) => $q->where('is_published', true)->where('published_at', '>', now()))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.announcements.index', compact('announcements', 'search', 'category', 'publication'));
    }

    public function create(): View
    {
        return view('admin.announcements.create', ['announcement' => new Announcement]);
    }

    public function store(AnnouncementRequest $request, PublicContentFiles $files): RedirectResponse
    {
        $data = $this->data($request);
        $data['author_id'] = $request->user()->id;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $data['slug'] = $request->filled('slug') ? $request->input('slug') : $this->availableSlug($data['title']);
            try {
                $files->save(new Announcement, $data, ['image' => $request->file('image')], 'announcements');

                return to_route('admin.announcements.index')->with('success', 'Berita/pengumuman berhasil disimpan.');
            } catch (UniqueConstraintViolationException $e) {
                if ($request->filled('slug')) {
                    break;
                }
            }
        }
        throw ValidationException::withMessages(['slug' => 'Slug sudah digunakan. Silakan pilih slug lain atau coba lagi.']);
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', compact('announcement'));
    }

    public function update(AnnouncementRequest $request, Announcement $announcement, PublicContentFiles $files): RedirectResponse
    {
        $data = $this->data($request, $announcement);
        // A title edit alone never changes the public permalink or original author.
        $data['slug'] = $request->filled('slug') ? $request->input('slug') : $announcement->slug;
        try {
            $files->save($announcement, $data, ['image' => $request->file('image')], 'announcements');
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['slug' => 'Slug sudah digunakan. Pilih slug lain.']);
        }

        return to_route('admin.announcements.index')->with('success', 'Berita/pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement, PublicContentFiles $files): RedirectResponse
    {
        $files->delete($announcement);

        return to_route('admin.announcements.index')->with('success', 'Berita/pengumuman berhasil dihapus.');
    }

    private function data(AnnouncementRequest $request, ?Announcement $announcement = null): array
    {
        $data = $request->safe()->except(['image', 'slug']);
        $data['is_important'] = $request->boolean('is_important');
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['published_at'] ?? $announcement?->published_at;
        if ($data['is_published'] && ! $data['published_at']) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function availableSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'informasi', 240, '');
        $slug = $base;
        $suffix = 2;
        while (Announcement::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
