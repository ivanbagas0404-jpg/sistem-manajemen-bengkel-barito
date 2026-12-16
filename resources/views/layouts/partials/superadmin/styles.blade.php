@if (file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@elseif (file_exists(public_path('build/manifest.json')))
    @php
        $saManifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    @endphp
    @if (!empty($saManifest['resources/css/app.css']['file']))
        <link rel="stylesheet" href="{{ asset('build/' . $saManifest['resources/css/app.css']['file']) }}">
    @endif
    @if (!empty($saManifest['resources/js/app.js']['file']))
        <script type="module" src="{{ asset('build/' . $saManifest['resources/js/app.js']['file']) }}"></script>
    @endif
@else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    boxShadow: {
                        '2xs': '0 1px 2px 0 rgba(15, 23, 42, 0.04)',
                        'xs': '0 1px 3px 0 rgba(15, 23, 42, 0.06), 0 1px 2px -1px rgba(15, 23, 42, 0.04)',
                    },
                    backdropBlur: {
                        'xs': '2px',
                    }
                }
            }
        }
    </script>
@endif

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=JetBrains+Mono:wght@500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background-color: #F8FAFC;
        background-image:
            radial-gradient(circle at 10% 6%, rgba(59, 130, 246, 0.06), transparent 36%),
            radial-gradient(circle at 90% 8%, rgba(245, 158, 11, 0.07), transparent 38%),
            linear-gradient(rgba(15, 23, 42, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(15, 23, 42, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 32px 32px, 32px 32px;
        background-attachment: fixed;
    }
    .font-hud { font-family: 'Chakra Petch', sans-serif; }
    .font-mono { font-family: 'JetBrains Mono', monospace; }

    .lux-card {
        background-color: #FFFFFF;
        box-shadow:
            0 10px 28px -10px rgba(15, 23, 42, 0.08),
            0 2px 6px -1px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .lux-card:hover {
        box-shadow:
            0 18px 36px -12px rgba(15, 23, 42, 0.13),
            0 4px 10px -2px rgba(15, 23, 42, 0.05);
    }

    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #F1F5F9; }
    ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #F59E0B; }
</style>
