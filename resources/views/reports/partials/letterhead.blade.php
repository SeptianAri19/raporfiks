@php
    $defaultSchoolName = 'Madrasah Ibtidaiyah Muhammadiyah Al-Akbar Pandeyan';
    $schoolName = filled($school['name'] ?? null) ? trim($school['name']) : $defaultSchoolName;
    $normalizedSchoolName = preg_replace('/\s+/', ' ', $schoolName) ?? $schoolName;
    $usesDefaultSchoolName = strcasecmp($normalizedSchoolName, $defaultSchoolName) === 0;

    $schoolAddress = filled($school['address'] ?? null)
        ? trim($school['address'])
        : 'Jl. Garen Pandeyan Ngemplak Boyolali Pos 57375';
    $schoolPhone = filled($school['phone'] ?? null) ? trim($school['phone']) : '0271 7894358';
    $schoolEmail = filled($school['email'] ?? null)
        ? trim($school['email'])
        : 'mim.alakbarpandeyan@yahoo.com';
    $schoolWebsite = filled($school['website'] ?? null)
        ? trim($school['website'])
        : 'https://mimpandeyan.sch.id';

    $localLogoPath = public_path('logo.png');
    $localLogoDataUri = is_file($localLogoPath)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($localLogoPath))
        : null;
@endphp

<table class="report-letterhead" aria-label="Kop madrasah" data-report-letterhead>
    <tr>
        <td class="report-letterhead-logo">
            @if($localLogoDataUri)
                <img src="{{ $localLogoDataUri }}" alt="Logo Madrasah">
            @endif
        </td>
        <td class="report-letterhead-info">
            <p class="report-letterhead-name" aria-label="{{ $schoolName }}">
                @if($usesDefaultSchoolName)
                    <span>MADRASAH IBTIDAIYAH MUHAMMADIYAH</span>
                    <span>AL-AKBAR PANDEYAN</span>
                @else
                    <span>{{ $schoolName }}</span>
                @endif
            </p>
            <p class="report-letterhead-detail">
                Alamat : {{ $schoolAddress }} Telp. {{ $schoolPhone }}
            </p>
            <p class="report-letterhead-detail report-letterhead-contact">
                Email : {{ $schoolEmail }}&nbsp;&nbsp; Website : {{ $schoolWebsite }}
            </p>
        </td>
    </tr>
</table>
