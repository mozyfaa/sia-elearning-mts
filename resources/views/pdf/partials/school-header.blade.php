@php
    $logo = null;
    $root = realpath(\Illuminate\Support\Facades\Storage::disk('public')->path(''));
    $path = is_string($school->logo) && preg_match('~^school/[A-Za-z0-9_.-]+\.(png|jpe?g)$~i', $school->logo) ? realpath(\Illuminate\Support\Facades\Storage::disk('public')->path($school->logo)) : false;
    if ($root && $path && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) && filesize($path) <= 2097152) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (in_array($mime,['image/png','image/jpeg'],true) && @getimagesize($path)) {
            $logo = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
        }
    }
@endphp
<table style="width:100%;border-bottom:3px double #047857;padding-bottom:7px;margin-bottom:10px">
    <tr>@if($logo)<td style="width:60px"><img src="{{ $logo }}" style="width:48px;max-height:55px" alt="Logo madrasah"></td>@endif
    <td style="text-align:center">
        <strong style="font-size:13pt;color:#047857">{{ $school->official_name ?: $school->name }}</strong><br>
        <span style="font-size:8pt">{{ $school->address }}</span><br>
        <span style="font-size:8pt">{{ $school->phone }}{{ $school->phone && $school->email ? ' | ' : '' }}{{ $school->email }}</span>
    </td></tr>
</table>
