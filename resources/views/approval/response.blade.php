<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        :root {
            --approved: #16a34a;
            --approved-bg: #ecfdf5;
            --rejected: #dc2626;
            --rejected-bg: #fef2f2;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #eef2ff 0%, #f7fafc 50%, #f0fdf4 100%);
            color: #1a202c;
            padding: 24px;
        }

        .card {
            background: #ffffff;
            padding: 40px 32px;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(2, 6, 23, 0.12);
            max-width: 460px;
            width: 100%;
            text-align: center;
            animation: pop .35s ease-out;
        }

        @keyframes pop {
            from { opacity: 0; transform: translateY(8px) scale(.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: {{ $status === 'approved' ? 'var(--approved-bg)' : 'var(--rejected-bg)' }};
        }

        .icon-wrap svg {
            width: 36px;
            height: 36px;
            stroke: {{ $status === 'approved' ? 'var(--approved)' : 'var(--rejected)' }};
        }

        h1 {
            margin: 0 0 10px;
            font-size: 21px;
            font-weight: 700;
            color: {{ $status === 'approved' ? 'var(--approved)' : 'var(--rejected)' }};
        }

        p {
            margin: 0;
            font-size: 15px;
            line-height: 1.6;
            color: #4a5568;
        }

        .badge {
            display: inline-block;
            margin-top: 20px;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            background: {{ $status === 'approved' ? 'var(--approved-bg)' : 'var(--rejected-bg)' }};
            color: {{ $status === 'approved' ? 'var(--approved)' : 'var(--rejected)' }};
        }

        .footer-note {
            margin-top: 28px;
            font-size: 12px;
            color: #a0aec0;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="icon-wrap">
        @if ($status === 'approved')
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        @else
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        @endif
    </div>

    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>

    <span class="badge">
        {{ $status === 'approved' ? 'Disetujui' : 'Ditolak' }}
    </span>

    <div class="footer-note">
        Anda dapat menutup halaman ini.
    </div>
</div>
</body>
</html>