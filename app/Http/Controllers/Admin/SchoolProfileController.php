<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolProfileController extends Controller
{
    public function edit(): View
    {
        $school = SchoolProfile::firstOrCreate(['id' => 1], [
            'name' => 'MTs SA Raudhotut Tholibin Kembaran',
            'official_name' => 'MTsS SA Raudhotut Tholibin Kembaran',
            'npsn' => '20363426',
            'school_status' => 'Swasta',
            'founded_date' => '2010-10-20',
            'address' => 'Jl. Pesantren RT 02 RW 07, Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah',
            'email' => 'info@mtssaraudhotuttholibin.sch.id',
            'phone' => '081228491234',
            'service_hours' => 'Senin - Sabtu: 07.00 - 14.30 WIB',
            'short_description' => 'MTs SA Raudhotut Tholibin Kembaran adalah lembaga pendidikan tingkat Madrasah Tsanawiyah dengan sistem Satu Atap (SA) yang terletak di Kabupaten Banyumas, Jawa Tengah.',
            'welcome_message' => "Assalamu'alaikum Warahmatullahi Wabarakatuh. Selamat datang di portal resmi MTs SA Raudhotut Tholibin Kembaran.",
            'headmaster_name' => 'K.H. Masruchin, S.Pd.I',
            'history' => 'MTs SA Raudhotut Tholibin Kembaran didirikan pada tanggal 20 Oktober 2010 di Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas...',
            'vision' => 'Terwujudnya Santri yang Beraqidah Kokoh, Berakhlak Karimah, Unggul dalam Prestasi, dan Mandiri Berlandaskan Nilai-Nilai Pesantren.',
            'mission' => 'Melaksanakan pembelajaran terpadu kurikulum madrasah dan kepesantrenan satu atap.',
            'accreditation' => 'B',
            'accreditation_sk' => '137/BAP-SM/X/2014',
            'treasurer_name' => 'Siti Aminah, S.E.',
            'ppdb_requirements' => 'Persyaratan...',
            'ppdb_flow' => 'Alur...',
        ]);

        return view('admin.school-profile.edit', compact('school'));
    }

    public function update(Request $request): RedirectResponse
    {
        $school = SchoolProfile::firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'official_name' => 'nullable|string|max:255',
            'npsn' => 'nullable|string|max:20',
            'school_status' => 'required|string|max:50',
            'founded_date' => 'nullable|date',
            'address' => 'required|string',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'service_hours' => 'required|string|max:255',
            'short_description' => 'nullable|string',
            'welcome_message' => 'required|string',
            'headmaster_name' => 'required|string|max:255',
            'history' => 'required|string',
            'vision' => 'required|string',
            'mission' => 'required|string',
            'accreditation' => 'required|string|max:50',
            'accreditation_sk' => 'nullable|string|max:255',
            'treasurer_name' => 'required|string|max:255',
            'ppdb_requirements' => 'required|string',
            'ppdb_flow' => 'required|string',
            'social_links.facebook' => 'nullable|url',
            'social_links.instagram' => 'nullable|url',
            'social_links.youtube' => 'nullable|url',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'headmaster_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'org_structure_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'name.required' => 'Nama madrasah wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        // Upload Logo (public disk)
        if ($request->hasFile('logo')) {
            if ($school->logo) {
                Storage::disk('public')->delete($school->logo);
            }
            $validated['logo'] = $request->file('logo')->store('school', 'public');
        }

        // Upload Foto Kepala Madrasah
        if ($request->hasFile('headmaster_photo')) {
            if ($school->headmaster_photo) {
                Storage::disk('public')->delete($school->headmaster_photo);
            }
            $validated['headmaster_photo'] = $request->file('headmaster_photo')->store('school', 'public');
        }

        // Upload Bagan Struktur
        if ($request->hasFile('org_structure_image')) {
            if ($school->org_structure_image) {
                Storage::disk('public')->delete($school->org_structure_image);
            }
            $validated['org_structure_image'] = $request->file('org_structure_image')->store('school', 'public');
        }

        $school->update($validated);

        return redirect()->route('admin.school-profile.edit')
            ->with('success', 'Profil madrasah berhasil diperbarui.');
    }
}
