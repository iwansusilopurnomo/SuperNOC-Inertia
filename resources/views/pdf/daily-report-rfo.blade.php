<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reason For Outage - Daily Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; margin: 30px; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 3px 5px; }
        .header-table td { border: none; }
        .title { text-align: center; font-weight: bold; font-size: 16px; margin-bottom: 5px; text-transform: uppercase; }
        .info-table td:first-child { width: 180px; font-weight: bold; }
        .footer { border-top: 2px solid #0046FF; margin-top: 25px; padding-top: 10px; font-size: 11px; }
        .logo { height: 45px; }
        hr { border: 0; border-top: 2px solid #0046FF; margin: 10px 0 20px 0; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <img src="{{ public_path('images/logo-global.png') }}" class="logo">
            </td>
            <td style="text-align: right;">
                <strong>Reason For Outage</strong><br>
                <small>Report ID: TICKET-{{ $report->id }}</small><br>
                <small>Date: {{ \Carbon\Carbon::now()->format('d F Y') }}</small>
            </td>
        </tr>
    </table>

    <hr>

    <p><strong>Dear Valued Customer,</strong></p>
    <p>
        Thank you for your trust in our services. We hereby inform you of the disruption that has occurred as follows:
    </p>

    <table class="info-table">
        <tr><td>Customer Name</td><td>: {{ $report->nama_pelanggan }}</td></tr>
        <tr><td>Issue Category</td><td>: {{ $report->issue_category }}</td></tr>
        <tr><td>Description of Incident</td><td>: {{ $report->issue_description }}</td></tr>
        <tr><td>Root Cause of Incident</td><td>: {{ $report->analysis ?: '-' }}</td></tr>
        <tr><td>Action / Resolution</td><td>: {{ $report->action_repair }}</td></tr>
        <tr><td>Handled By (NOC)</td><td>: {{ is_array($report->nama_noc) ? (implode(', ', array_filter($report->nama_noc)) ?: '-') : ($report->nama_noc ?: '-') }}</td></tr>
        <tr><td>Metro Vendor</td><td>: {{ $report->nama_metro ?: '-' }}</td></tr>
        <tr><td>Site / Location</td><td>: {{ $report->site_metro ?: '-' }}</td></tr>
        <tr><td>Status</td><td>: {{ $report->status_report }}</td></tr>
        <tr><td>Start Time</td><td>: {{ \Carbon\Carbon::parse($report->time_start)->format('d F Y H:i') }}</td></tr>
        <tr><td>Resolved Time</td><td>: 
            {{ $report->time_resolved ? \Carbon\Carbon::parse($report->time_resolved)->format('d F Y H:i') : '-' }}
        </td></tr>
        <tr><td>Duration</td><td>: {{ $report->duration ? $report->duration . ' minutes' : '-' }}</td></tr>
        <tr><td>Additional Notes</td><td>: {{ $report->note ?? '-' }}</td></tr>
    </table>

    <br>

    <p>
        We apologize for the inconvenience caused by the disruption that occurred on your network or service.
        If you have any further questions, you can contact our NOC or email at <strong>noc@gmdp.net.id</strong>.
    </p>

    <p>Sincerely,<br><br><strong>Network Operation Center (NOC)</strong></p>

    <div class="footer">
        <strong>PT Global Media Data Prima (GMDP)</strong><br>
        Kawasan Bisnis Terpadu The Park
        Office Park, Jl. Ir. Soekarno
        Block C No.25, Dusun II, Madegondo
        Kec. Grogol, Kab. Sukoharjo, Jawa Tengah<br>
        Telp: 0271-5723699 | Email: info@gmdp.net.id
    </div>
</body>
</html>