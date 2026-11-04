<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\GalleryRequest;
use App\Models\GalleryItem;
use App\Services\PublicContentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $gallery = GalleryItem::orderBy('sort_order')->orderBy('id')->paginate(12);

        return view('admin.gallery.index', compact('gallery'));
    }

    public function edit(GalleryItem $gallery): View
    {
        return view('admin.gallery.edit', compact('gallery'));
    }

    public function store(GalleryRequest $request, PublicContentFiles $files): RedirectResponse
    {
        $files->save(new GalleryItem, $request->safe()->except('image'), ['image' => $request->file('image')], 'gallery');

        return to_route('admin.gallery.index')->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function update(GalleryRequest $request, GalleryItem $gallery, PublicContentFiles $files): RedirectResponse
    {
        $files->save($gallery, $request->safe()->except('image'), ['image' => $request->file('image')], 'gallery');

        return to_route('admin.gallery.index')->with('success', 'Foto galeri berhasil diperbarui.');
    }

    public function destroy(GalleryItem $gallery, PublicContentFiles $files): RedirectResponse
    {
        $files->delete($gallery);

        return to_route('admin.gallery.index')->with('success', 'Foto galeri berhasil dihapus.');
    }
}
