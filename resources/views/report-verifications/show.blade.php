<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Rapor</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            color: #1f2937;
            font-family: Arial, Tahoma, sans-serif;
        }

        .verification-card {
            width: 100%;
            max-width: 520px;
            padding: 28px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(15, 23, 42, .08);
        }

        .verification-title {
            margin: 0;
            color: #111827;
            font-size: 24px;
            text-align: center;
        }

        .verification-role {
            display: table;
            margin: 12px auto 24px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            font-size: 13px;
            font-weight: 700;
        }

        .verification-status {
            margin-bottom: 24px;
            padding: 16px;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            background: #f0fdf4;
            text-align: center;
        }

        .verification-status-label {
            margin: 0 0 4px;
            color: #4b5563;
            font-size: 12px;
            text-transform: uppercase;
        }

        .verification-status-value {
            margin: 0;
            color: #15803d;
            font-size: 18px;
            font-weight: 700;
        }

        .verification-section-title {
            margin: 22px 0 10px;
            color: #111827;
            font-size: 15px;
        }

        .verification-details {
            margin: 0;
            border-top: 1px solid #e5e7eb;
        }

        .verification-row {
            display: grid;
            grid-template-columns: minmax(120px, 40%) 1fr;
            gap: 14px;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .verification-row dt {
            color: #6b7280;
        }

        .verification-row dd {
            margin: 0;
            color: #111827;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .verification-description {
            margin: 18px 0 0;
            color: #4b5563;
            font-size: 13px;
            line-height: 1.55;
            text-align: center;
        }

        @media (max-width: 520px) {
            body {
                padding: 14px;
                align-items: flex-start;
            }

            .verification-card {
                padding: 22px 18px;
            }

            .verification-row {
                grid-template-columns: 1fr;
                gap: 4px;
            }
        }
    </style>
</head>
<body>
    <main class="verification-card">
        <h1 class="verification-title">VERIFIKASI RAPOR</h1>
        <span class="verification-role">{{ $roleLabel }}</span>

        <section class="verification-status" aria-label="Status verifikasi">
            <p class="verification-status-label">Status</p>
            <p class="verification-status-value">&#10003; Terverifikasi</p>
        </section>

        <h2 class="verification-section-title">Informasi Rapor</h2>
        <dl class="verification-details">
            <div class="verification-row">
                <dt>Nama Siswa</dt>
                <dd>{{ $placement->student->user->name }}</dd>
            </div>
            <div class="verification-row">
                <dt>NIS</dt>
                <dd>{{ $placement->student->nis }}</dd>
            </div>
            <div class="verification-row">
                <dt>Kelas</dt>
                <dd>{{ $placement->classAssignment->class_name }}</dd>
            </div>
            <div class="verification-row">
                <dt>Semester</dt>
                <dd>{{ $placement->academicPeriod->semester }}</dd>
            </div>
            <div class="verification-row">
                <dt>Tahun Ajaran</dt>
                <dd>{{ $placement->academicPeriod->academic_year }}</dd>
            </div>
        </dl>

        <h2 class="verification-section-title">Informasi Penandatangan</h2>
        <dl class="verification-details">
            <div class="verification-row">
                <dt>{{ $signatoryLabel }}</dt>
                <dd>{{ $signatoryName }}</dd>
            </div>
        </dl>

        <p class="verification-description">{{ $description }}</p>
    </main>
</body>
</html>
