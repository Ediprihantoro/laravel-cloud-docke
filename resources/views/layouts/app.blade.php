<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Catatan') · {{ config('app.name') }}</title>
    <style>
        :root {
            --bg: #f6f7f9;
            --card: #ffffff;
            --text: #1d2330;
            --muted: #667085;
            --line: #e3e6ec;
            --accent: #2f5bea;
            --accent-text: #ffffff;
            --danger: #c0392b;
            --ok-bg: #e8f6ee;
            --ok-text: #1e6b3e;
            --err-text: #b42318;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #12151c;
                --card: #1b1f29;
                --text: #e8eaf0;
                --muted: #98a2b3;
                --line: #2b3140;
                --accent: #6c8cff;
                --accent-text: #0e1118;
                --danger: #ff8a7a;
                --ok-bg: #16301f;
                --ok-text: #8fdca9;
                --err-text: #ff9b8f;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.55;
        }
        .wrap { max-width: 760px; margin: 0 auto; padding: 0 16px; }
        .topbar { background: var(--card); border-bottom: 1px solid var(--line); }
        .topbar .wrap { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 14px; padding-bottom: 14px; flex-wrap: wrap; }
        .brand { font-weight: 700; font-size: 1.1rem; color: var(--text); text-decoration: none; }
        .served { font-size: .85rem; color: var(--muted); border: 1px solid var(--line); border-radius: 999px; padding: 3px 12px; }
        .served strong { color: var(--accent); }
        main { padding-top: 28px; padding-bottom: 28px; }
        h1 { margin: 0; font-size: 1.5rem; }
        .head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
        .btn, button.btn {
            display: inline-block; border: 0; cursor: pointer; font: inherit; font-weight: 600;
            background: var(--accent); color: var(--accent-text);
            padding: 8px 16px; border-radius: 8px; text-decoration: none;
        }
        .btn.ghost { background: transparent; color: var(--accent); border: 1px solid var(--line); }
        .btn.danger { background: transparent; color: var(--danger); border: 1px solid var(--line); }
        .btn.small { padding: 4px 12px; font-size: .875rem; }
        .link { color: var(--muted); }
        .alert { background: var(--ok-bg); color: var(--ok-text); border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; }
        .notes { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; display: flex; justify-content: space-between; gap: 16px; }
        .card h2 { margin: 0 0 4px; font-size: 1.1rem; }
        .card p { margin: 0 0 8px; color: var(--muted); white-space: pre-line; overflow-wrap: anywhere; }
        .card small { color: var(--muted); }
        .actions { display: flex; align-items: flex-start; gap: 8px; flex-shrink: 0; }
        .actions form { margin: 0; }
        .empty { background: var(--card); border: 1px dashed var(--line); border-radius: 12px; padding: 32px; text-align: center; color: var(--muted); }
        .pager { display: flex; justify-content: space-between; align-items: center; margin-top: 18px; color: var(--muted); font-size: .9rem; }
        .pager a { color: var(--accent); }
        form.panel { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 20px; }
        label { display: block; font-weight: 600; margin: 14px 0 6px; }
        label:first-of-type { margin-top: 0; }
        input[type=text], textarea {
            width: 100%; font: inherit; color: var(--text); background: var(--bg);
            border: 1px solid var(--line); border-radius: 8px; padding: 9px 12px;
        }
        input:focus, textarea:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        .error { color: var(--err-text); font-size: .875rem; margin-top: 4px; }
        .form-actions { display: flex; align-items: center; gap: 16px; margin-top: 20px; }
        footer { padding-bottom: 32px; font-size: .85rem; color: var(--muted); }
        footer a { color: var(--muted); }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <a class="brand" href="{{ route('notes.index') }}">{{ config('app.name') }}</a>
            <span class="served" title="Nama container yang melayani request ini">
                Dilayani oleh <strong>{{ gethostname() }}</strong>
            </span>
        </div>
    </header>

    <main class="wrap">
        @if (session('status'))
            <div class="alert" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="wrap">
        Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} · <a href="{{ route('info') }}">/info</a>
    </footer>
</body>
</html>
