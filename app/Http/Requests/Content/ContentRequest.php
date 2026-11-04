<?php

namespace App\Http\Requests\Content;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

abstract class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && ($this->user()->role === UserRole::SUPERADMIN
            || ($this instanceof AnnouncementRequest && $this->user()->role === UserRole::ADMIN));
    }

    protected function imageRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'];
    }

    protected function textRules(): array
    {
        return ['required', 'string', function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 65535) {
                $fail('Isi teks terlalu panjang untuk disimpan (maksimal 65.535 byte).');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.', 'max.file' => ':attribute maksimal 2 MB.',
            'max.numeric' => ':attribute tidak boleh melebihi :max.',
            'email' => ':attribute harus berupa email yang valid.', 'date' => ':attribute harus berupa tanggal yang valid.',
            'array' => ':attribute tidak valid.', 'url' => ':attribute harus berupa URL HTTP atau HTTPS yang valid.',
            'image' => ':attribute harus berupa gambar.', 'mimes' => ':attribute harus berformat JPG, JPEG, PNG, atau WebP.',
            'extensions' => ':attribute harus berekstensi JPG, JPEG, PNG, atau WebP.',
            'integer' => ':attribute harus berupa bilangan bulat.', 'min' => ':attribute minimal :min.',
            'boolean' => ':attribute tidak valid.', 'enum' => ':attribute tidak valid.',
            'unique' => ':attribute sudah digunakan. Pilih slug lain.',
            'regex' => ':attribute hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'after' => ':attribute harus setelah :date.', 'before' => ':attribute harus sebelum :date.',
            'after_or_equal' => ':attribute harus pada atau setelah :date.', 'before_or_equal' => ':attribute harus pada atau sebelum :date.',
            'uploaded' => ':attribute gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama madrasah', 'official_name' => 'nama resmi', 'npsn' => 'NPSN', 'school_status' => 'status sekolah',
            'founded_date' => 'tanggal pendirian', 'address' => 'alamat', 'email' => 'email', 'phone' => 'telepon',
            'service_hours' => 'jam layanan', 'social_links' => 'media sosial', 'social_links.*' => 'tautan media sosial',
            'welcome_message' => 'sambutan', 'headmaster_name' => 'nama kepala madrasah', 'history' => 'sejarah',
            'vision' => 'visi', 'mission' => 'misi', 'accreditation' => 'akreditasi', 'accreditation_sk' => 'SK akreditasi',
            'treasurer_name' => 'nama bendahara', 'ppdb_requirements' => 'persyaratan PPDB', 'ppdb_flow' => 'alur PPDB',
            'logo' => 'logo', 'headmaster_photo' => 'foto kepala madrasah', 'org_structure_image' => 'gambar struktur organisasi',
            'title' => 'judul', 'slug' => 'slug', 'excerpt' => 'ringkasan', 'content' => 'isi artikel', 'category' => 'kategori',
            'image' => 'gambar', 'sort_order' => 'urutan', 'published_at' => 'tanggal terbit',
            'is_published' => 'status publikasi', 'is_important' => 'penanda penting',
        ];
    }
}
