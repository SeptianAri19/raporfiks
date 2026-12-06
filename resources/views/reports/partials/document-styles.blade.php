<style>
    .report-document {
        width: 100%;
        background: #fff;
        color: #111;
        font-family: "DejaVu Sans", Arial, Tahoma, sans-serif;
        font-size: 9px;
        line-height: 1.35;
    }

    .report-letterhead {
        width: 100%;
        margin: 0 0 4mm;
        border-bottom: 3px solid #000;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .report-letterhead td {
        padding: 0 0 2mm;
        vertical-align: middle;
    }

    .report-letterhead-logo {
        width: 18%;
        text-align: center;
    }

    .report-letterhead-logo img {
        display: block;
        width: 96px;
        max-width: 96px;
        height: auto;
        margin: 0 auto;
    }

    .report-letterhead-info {
        width: 82%;
        text-align: center;
    }

    .report-letterhead-name {
        margin: 0 0 1.2mm;
        font-size: 17px;
        font-weight: 700;
        line-height: 1.08;
        text-align: center;
        text-transform: uppercase;
    }

    .report-letterhead-name span {
        display: block;
    }

    .report-letterhead-detail {
        margin: 0;
        font-size: 9px;
        font-weight: 700;
        line-height: 1.25;
        text-align: center;
    }

    .report-letterhead-contact {
        font-size: 8.5px;
    }

    .report-document-title {
        margin: 0 0 4mm;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: .5px;
        text-align: center;
    }

    .report-identity {
        width: 100%;
        margin-bottom: 5mm;
        border-collapse: collapse;
    }

    .report-identity td {
        padding: .7mm 1mm;
        vertical-align: top;
    }

    .report-identity-label {
        width: 25mm;
        font-weight: 700;
    }

    .report-identity-separator {
        width: 3mm;
        text-align: center;
    }

    .report-date-line {
        margin: 8mm 0 2mm;
        font-size: 9px;
        font-weight: 700;
        text-align: right;
    }

    .report-signatures {
        width: 100%;
        margin-top: 8px;
        border-collapse: collapse;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .report-signatures td {
        width: 33.333%;
        padding: 0 3mm;
        text-align: center;
        vertical-align: top;
    }

    .report-signature-role {
        margin-bottom: 1.5mm;
        font-weight: 700;
    }

    .report-signature-qr {
        width: 16mm;
        height: 16mm;
        margin: 0 auto 1.5mm;
    }

    .report-signature-qr img {
        display: block;
        width: 16mm;
        height: 16mm;
    }

    .report-signature-name {
        margin: 0;
        font-weight: 700;
        text-decoration: underline;
    }

    .report-signature-meta {
        margin: .5mm 0 0;
        font-size: 8px;
    }

    .report-teacher-signature + .report-teacher-signature {
        margin-top: 2mm;
    }
</style>
