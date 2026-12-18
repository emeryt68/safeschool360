<!DOCTYPE html>
<html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $p->title }} (offline) – {{ config('app.name') }}</title>
<style>body{font-family:system-ui,sans-serif;max-width:46rem;margin:1.5rem auto;padding:0 1rem;color:#1d273b;line-height:1.5}.meta{background:#fff8e6;border:1px solid #f0d58a;border-radius:8px;padding:.75rem;font-size:.9rem}</style></head>
<body>
<p class="meta"><strong>Kopia offline.</strong> Wersja {{ $v->version }}, opublikowana {{ $v->published_at->timezone(config('safeschool.display_timezone'))->format('d.m.Y H:i') }}.
Zsynchronizowano: {{ now(config('safeschool.display_timezone'))->format('d.m.Y H:i') }}. Treść może być nieaktualna – po odzyskaniu sieci sprawdź aktualną wersję. W sytuacji zagrożenia dzwoń 112.</p>
<h1>{{ $p->title }}</h1>
{!! $v->content !!}
<p style="font-size:.85rem;color:#667">Źródło: {{ $v->source }}</p>
</body></html>
