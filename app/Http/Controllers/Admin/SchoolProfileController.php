<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\SchoolProfileRequest;
use App\Models\SchoolProfile;
use App\Services\PublicContentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolProfileController extends Controller
{
    public function edit(): View
    {
        // Reading the settings must never invent data or insert another profile.
        $school = SchoolProfile::orderBy('id')->first() ?? new SchoolProfile;

        return view('admin.school-profile.edit', compact('school'));
    }

    public function update(SchoolProfileRequest $request, PublicContentFiles $files): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'headmaster_photo', 'org_structure_image']);
        $data['social_links'] = array_filter($data['social_links'] ?? []);
        $files->save(
            fn () => SchoolProfile::orderBy('id')->lockForUpdate()->first() ?? new SchoolProfile,
            $data, ['logo' => $request->file('logo'), 'headmaster_photo' => $request->file('headmaster_photo'), 'org_structure_image' => $request->file('org_structure_image')], 'school',
        );

        return to_route('admin.school-profile.edit')->with('success', 'Profil madrasah berhasil diperbarui.');
    }
}
