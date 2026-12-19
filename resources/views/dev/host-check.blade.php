{{-- Phase 0 developer page (HostCheckController). Not part of the website: its words are not content. --}}
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Host layout check</title>
    <x-site.font-preload />
    @vite(['resources/css/site.css', 'resources/js/site.ts'])
</head>
<body class="host-check">
<main>
    <h1>Host layout check</h1>
    <p data-check="status">The page was drawn by PHP {{ $php }} and read the database below.</p>

    <h2>Host layout</h2>
    @if ($layout)
        <dl data-check="layout">
            <dt>current.php</dt><dd>{{ $layout->home }}/current.php</dd>
            <dt>Release named in current.php</dt><dd data-check="current-release">{{ $layout->currentRelease }}</dd>
            <dt>This code's release folder</dt><dd>{{ $layout->thisRelease }}</dd>
        </dl>
    @else
        <p data-check="layout">Not found: this is a plain checkout, so Laravel's usual folders are used.</p>
    @endif

    <h2>Folders</h2>
    <dl>
        @foreach ($paths as $label => $path)
            <dt>{{ $label }}</dt><dd>{{ $path }}</dd>
        @endforeach
    </dl>

    <h2>Database</h2>
    <dl data-check="database">
        @foreach ($database as $label => $value)
            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
        @endforeach
    </dl>
</main>
</body>
</html>
