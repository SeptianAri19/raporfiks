@php($achievementKeySuffix = ($pdfMode ?? false) ? '_pdf' : '')

<style>
    .assessment-report-section {
        margin: 0;
        color: #000;
    }

    .assessment-report-section + .assessment-report-section {
        margin-top: 8mm;
    }

    .assessment-report-title {
        margin: 0 0 2.5mm;
        color: #000;
        font-size: 12pt;
        font-weight: 700;
        text-align: center;
    }

    .assessment-report-table-wrap {
        width: 100%;
    }

    .report-table,
    .assessment-report-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        background: #fff;
        color: #000;
        font-size: 10pt;
        line-height: 1.2;
    }

    .assessment-report-table thead {
        display: table-header-group;
    }

    .report-table th,
    .report-table td {
        border: 1px solid #000;
        padding: 5px 8px;
        background: #fff;
        color: #000;
        vertical-align: middle;
        font-weight: 400;
    }

    .report-table th:nth-child(1),
    .report-table td:nth-child(1) {
        width: 7%;
    }

    .report-table th:nth-child(2),
    .report-table td:nth-child(2) {
        width: 73%;
    }

    .report-table th:nth-child(3),
    .report-table td:nth-child(3) {
        width: 20%;
    }

    .report-table .assessment-report-header th {
        background-color: #d9d9d9;
        color: #000;
        font-weight: 700;
        font-size: 10pt;
        line-height: 1.15;
        padding: 5px 8px;
        text-align: center;
        text-transform: uppercase;
        vertical-align: middle;
    }

    .report-table td.no,
    .assessment-report-number-column {
        width: 7%;
        text-align: center;
    }

    .report-table td.competency,
    .assessment-report-competency-column {
        width: 73%;
        text-align: left;
        white-space: normal;
        word-wrap: break-word;
    }

    .report-table td.achievement,
    .assessment-report-achievement-column {
        width: 20%;
        text-align: center;
    }

    .report-table .group-row td,
    .assessment-report-group-row td {
        background: #fff;
        font-weight: 700;
    }

    .assessment-report-component-row,
    .assessment-report-data-row,
    .assessment-report-tilawah-group {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .assessment-report-arabic {
        font-family: "DejaVu Sans", Arial, Tahoma, sans-serif;
        font-size: 12pt;
        line-height: 1.15;
        direction: rtl;
        text-align: center;
        unicode-bidi: embed;
    }

    .assessment-report-empty {
        padding: 5px 8px !important;
        text-align: center;
    }

    @media print {
        .report-table .assessment-report-header th {
            background-color: #d9d9d9 !important;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }
</style>

<section class="assessment-report-section" aria-labelledby="assessment-report-tahfidz-title">
    <h2 id="assessment-report-tahfidz-title" class="assessment-report-title">MATERI TAHFIDZ</h2>
    <div class="assessment-report-table-wrap {{ ($pdfMode ?? false) ? '' : 'table-responsive' }}">
        <table class="report-table assessment-report-table" aria-label="Materi Tahfidz" data-report-table="tahfidz">
            <colgroup>
                <col style="width: 7%">
                <col style="width: 73%">
                <col style="width: 20%">
            </colgroup>
            <thead>
                <tr class="assessment-report-header">
                    <th>NO</th>
                    <th>KOMPETENSI DASAR</th>
                    <th>NILAI AKHIR</th>
                </tr>
            </thead>
            @forelse($tahfidzGroups as $group)
                <tbody class="assessment-report-tahfidz-group">
                    <tr class="group-row assessment-report-group-row assessment-report-month-row">
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column">{{ $group['label'] }}</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                    @foreach($group['rows'] as $row)
                        <tr class="assessment-report-data-row">
                            <td class="no assessment-report-number-column">{{ $row['number'] }}</td>
                            <td class="competency assessment-report-competency-column">{{ $row['competency'] }}</td>
                            <td class="achievement assessment-report-achievement-column assessment-report-arabic" dir="rtl">{{ $row['final_achievement'.$achievementKeySuffix] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column assessment-report-empty">Belum ada data Tahfidz.</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                </tbody>
            @endforelse
        </table>
    </div>
</section>

<section class="assessment-report-section" aria-labelledby="assessment-report-tilawah-title">
    <h2 id="assessment-report-tilawah-title" class="assessment-report-title">MATERI TILAWAH</h2>
    <div class="assessment-report-table-wrap {{ ($pdfMode ?? false) ? '' : 'table-responsive' }}">
        <table class="report-table assessment-report-table" aria-label="Materi Tilawah" data-report-table="tilawah">
            <colgroup>
                <col style="width: 7%">
                <col style="width: 73%">
                <col style="width: 20%">
            </colgroup>
            <thead>
                <tr class="assessment-report-header">
                    <th>NO</th>
                    <th>KOMPETENSI DASAR</th>
                    <th>NILAI AKHIR</th>
                </tr>
            </thead>
            @forelse($tilawahGroups as $group)
                <tbody class="assessment-report-tilawah-group">
                    @if(! empty($group['month_label']))
                        <tr class="group-row assessment-report-group-row assessment-report-month-row">
                            <td class="no assessment-report-number-column"></td>
                            <td class="competency assessment-report-competency-column">{{ $group['month_label'] }}</td>
                            <td class="achievement assessment-report-achievement-column"></td>
                        </tr>
                    @endif
                    <tr class="group-row assessment-report-group-row assessment-report-competency-row">
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column">{{ $group['competency'] }}</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                    @foreach($group['rows'] as $row)
                        <tr class="assessment-report-component-row">
                            <td class="no assessment-report-number-column">{{ $row['number'] }}</td>
                            <td class="competency assessment-report-competency-column">{{ $row['component'] }}</td>
                            <td class="achievement assessment-report-achievement-column assessment-report-arabic" dir="rtl">{{ $row['final_achievement'.$achievementKeySuffix] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column assessment-report-empty">Belum ada data Tilawah.</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                </tbody>
            @endforelse
        </table>
    </div>
</section>

<section class="assessment-report-section" aria-labelledby="assessment-report-hadist-title">
    <h2 id="assessment-report-hadist-title" class="assessment-report-title">MATERI HADIST</h2>
    <div class="assessment-report-table-wrap {{ ($pdfMode ?? false) ? '' : 'table-responsive' }}">
        <table class="report-table assessment-report-table" aria-label="Materi Hadist" data-report-table="hadist">
            <colgroup>
                <col style="width: 7%">
                <col style="width: 73%">
                <col style="width: 20%">
            </colgroup>
            <thead>
                <tr class="assessment-report-header">
                    <th>NO</th>
                    <th>KOMPETENSI DASAR</th>
                    <th>NILAI AKHIR</th>
                </tr>
            </thead>
            @forelse(($hadistGroups ?? []) as $group)
                <tbody class="assessment-report-hadist-group">
                    <tr class="group-row assessment-report-group-row assessment-report-month-row">
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column">{{ $group['label'] }}</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                    @foreach($group['rows'] as $row)
                        <tr class="assessment-report-data-row">
                            <td class="no assessment-report-number-column">{{ $row['number'] }}</td>
                            <td class="competency assessment-report-competency-column">{{ $row['competency'] }}</td>
                            <td class="achievement assessment-report-achievement-column assessment-report-arabic" dir="rtl">{{ $row['final_achievement'.$achievementKeySuffix] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td class="no assessment-report-number-column"></td>
                        <td class="competency assessment-report-competency-column assessment-report-empty">Belum ada data Hadist.</td>
                        <td class="achievement assessment-report-achievement-column"></td>
                    </tr>
                </tbody>
            @endforelse
        </table>
    </div>
</section>
