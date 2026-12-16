<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Redirecting...</title>
    <style>
        body { font-family: sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f4f6fb; }
        .box { text-align: center; color: #555; }
        .spinner { width: 40px; height: 40px; border: 4px solid #ddd; border-top-color: #3b82f6; border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 16px; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="box">
        <div class="spinner"></div>
        <p>Mengarahkan ke OPS GMDP&hellip;</p>
        <form id="sso-form" method="POST" action="{{ $opsUrl }}">
            @csrf
            <input type="hidden" name="payload" value="{{ $payload }}">
            <input type="hidden" name="sig" value="{{ $signature }}">
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('sso-form').submit();
        });
    </script>
</body>
</html>
