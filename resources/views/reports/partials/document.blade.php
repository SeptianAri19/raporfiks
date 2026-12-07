<article class="report-document" data-report-document>
    <header>
        @include('reports.partials.letterhead')
    </header>

    <main>
        <h1 class="report-document-title">RAPOR TAHFIDZ DAN TILAWAH</h1>

        <table class="report-identity" aria-label="Identitas siswa dan periode">
            <tr>
                <td class="report-identity-label">Nama Siswa</td>
                <td class="report-identity-separator">:</td>
                <td>{{ $placement->student->user->name }}</td>
                <td class="report-identity-label">Tahun Ajaran</td>
                <td class="report-identity-separator">:</td>
                <td>{{ $placement->academicPeriod->academic_year }}</td>
            </tr>
            <tr>
                <td class="report-identity-label">NIS</td>
                <td class="report-identity-separator">:</td>
                <td>{{ $placement->student->nis }}</td>
                <td class="report-identity-label">Semester</td>
                <td class="report-identity-separator">:</td>
                <td>{{ $placement->academicPeriod->semester }}</td>
            </tr>
            <tr>
                <td class="report-identity-label">Kelas</td>
                <td class="report-identity-separator">:</td>
                <td>{{ $placement->classAssignment->class_name }}</td>
                <td colspan="3"></td>
            </tr>
        </table>

        @include('reports.partials.assessment-tables')

        @php($reportDate = $placement->academicPeriod?->report_date ?? now())
        <p class="report-date-line">Boyolali, {{ $reportDate->locale('id')->translatedFormat('d F Y') }}</p>

        <table class="report-signatures" aria-label="Penandatangan">
            <tr>
                <td>
                    <div class="report-signature-role">Guru Pengampu</div>
                    <div class="report-signature-qr">
                        <img src="{{ $verifications['guru']['qr_data_uri'] }}" alt="QR verifikasi guru pengampu">
                    </div>
                    @forelse($signatories['teachers'] as $teacher)
                        <div class="report-teacher-signature">
                            <p class="report-signature-name">{{ $teacher['name'] }}</p>
                            <p class="report-signature-meta">{{ $teacher['position'] }}</p>
                        </div>
                    @empty
                        <p class="report-signature-name">Belum diatur</p>
                        <p class="report-signature-meta">Guru Pengampu</p>
                    @endforelse
                </td>
                <td>
                    <div class="report-signature-role">Wali Kelas</div>
                    <div class="report-signature-qr">
                        <img src="{{ $verifications['wali_kelas']['qr_data_uri'] }}" alt="QR verifikasi wali kelas">
                    </div>
                    <p class="report-signature-name">{{ $signatories['homeroom']['name'] }}</p>
                    <p class="report-signature-meta">{{ $signatories['homeroom']['position'] }}</p>
                </td>
                <td>
                    <div class="report-signature-role">Kepala Madrasah</div>
                    <div class="report-signature-qr">
                        <img src="{{ $verifications['kepala_madrasah']['qr_data_uri'] }}" alt="QR verifikasi kepala madrasah">
                    </div>
                    <p class="report-signature-name">{{ $signatories['principal']['name'] }}</p>
                    @if($signatories['principal']['nip'])
                        <p class="report-signature-meta">NIP. {{ $signatories['principal']['nip'] }}</p>
                    @endif
                    <p class="report-signature-meta">{{ $signatories['principal']['position'] }}</p>
                </td>
            </tr>
        </table>
    </main>
</article>
