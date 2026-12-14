{{--
    Halaman error mandiri: tanpa database, tanpa Vite, tanpa layout utama,
    agar tetap tampil walau database atau aset bermasalah (APP_DEBUG=false di hosting).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0B1F4B">
    <title>@yield('code') · @yield('title') – TikiTix</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#F8FAFC;color:#334155}
        header{background:#0B1F4B;padding:16px 24px}
        .logo{color:#fff;font-weight:800;font-size:20px;letter-spacing:.04em;text-decoration:none}
        .logo span{color:#FBBF24}
        main{flex:1;display:flex;align-items:center;justify-content:center;padding:48px 24px}
        .box{max-width:480px;text-align:center}
        .code{font-size:88px;font-weight:800;line-height:1;color:#0B1F4B;margin:0}
        h1{font-size:22px;color:#0B1F4B;margin:12px 0 8px}
        p{margin:0 0 28px;line-height:1.6}
        .btn{display:inline-block;background:#F5B301;color:#06122E;font-weight:700;padding:12px 24px;border-radius:999px;text-decoration:none}
        .btn:hover{background:#FBBF24}
        .ghost{display:inline-block;margin-left:12px;color:#132C66;font-weight:600}
    </style>
</head>
<body data-error-page="@yield('code')">
    <header><a href="{{ url('/') }}" class="logo">TIKI<span>TIX</span></a></header>
    <main>
        <div class="box">
            <p class="code">@yield('code')</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}" class="btn">Kembali ke Beranda</a>
            @hasSection('back')
                <a href="javascript:history.back()" class="ghost">Halaman sebelumnya</a>
            @endif
        </div>
    </main>
</body>
</html>
