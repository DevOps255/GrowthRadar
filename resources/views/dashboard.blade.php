<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
@if($sites->contains(fn ($s) => $s->audits->whereIn('status', ['en attente', 'en cours'])->isNotEmpty()))<meta http-equiv="refresh" content="20">@endif
<title>GrowthRadar</title>
<style>body{font:15px system-ui;max-width:860px;margin:2rem auto;padding:0 1rem}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #ddd;padding:6px;text-align:left;word-break:break-word}section{margin:2.5rem 0}form{margin:.5rem 0}code{word-break:break-all}</style></head><body>
@php($agency = !auth()->user()->site_id)
<h1>GrowthRadar</h1>
<p>Période : @foreach([7, 30, 90] as $d) @if($d === $days)<strong>{{ $d }} jours</strong>@else<a href="?days={{ $d }}">{{ $d }} jours</a>@endif @endforeach</p>
@if($errors->any())<p>{{ $errors->first() }}</p>@endif
@if($agency)<form method="post" action="/sites">@csrf <input name="name" placeholder="Client" required> <input name="url" type="url" placeholder="https://..." required> <button>Ajouter</button></form>@endif

@foreach($sites as $s)
@php($visits = $s->stats['visit'] ?? 0)
@php($forms = $s->stats['form'] ?? 0)
<section><h2>{{ $s->name }}</h2><p>{{ $s->url }}</p>
<table><tr><th>Visites</th><th>Clics</th><th>Formulaires</th><th>Conversion</th></tr>
<tr><td>{{ $visits }}</td><td>{{ $s->stats['click'] ?? 0 }}</td><td>{{ $forms }}</td><td>{{ $visits ? number_format($forms / $visits * 100, 1, ',', ' ').' %' : '-' }}</td></tr></table>
<p>Sources : @forelse($s->sources as $src => $n) {{ $src }} ({{ $n }}) @empty aucune visite @endforelse</p>
@if($s->daily->isNotEmpty())
@php($max = max(1, $s->daily->max('visits')))
<svg viewBox="0 0 {{ $days * 10 }} 80" width="100%" height="80" preserveAspectRatio="none" role="img" aria-label="Visites par jour, maximum {{ $max }}">
@foreach($s->daily as $day)
@php($x = ($days - 1 - (int) \Carbon\Carbon::parse($day->d)->diffInDays(today(), true)) * 10)
<rect x="{{ $x }}" y="{{ 80 - $day->visits / $max * 80 }}" width="8" height="{{ $day->visits / $max * 80 }}" fill="#2124b1"><title>{{ $day->d }} : {{ $day->visits }} visites</title></rect>
@endforeach</svg>
@endif
<details><summary>Évolution par jour (jours avec activité)</summary><table><tr><th>Jour</th><th>Visites</th><th>Formulaires</th></tr>
@foreach($s->daily as $day)<tr><td>{{ $day->d }}</td><td>{{ $day->visits }}</td><td>{{ $day->forms }}</td></tr>@endforeach</table></details>

<h3>Audits</h3>
<table><tr><th>Date</th><th>État</th><th>Pages</th><th>Mobile</th><th>Ordinateur</th><th>Problèmes</th></tr>
@foreach($s->audits as $a)
@php($issues = json_decode($a->issues ?? '[]'))
<tr><td>{{ $a->created_at }}</td><td>{{ $a->status }}</td><td>{{ $a->pages }}</td><td>{{ $a->perf ?? '-' }}</td><td>{{ $a->perf_desktop ?? '-' }}</td>
<td><details><summary>{{ count($issues) }}</summary>@foreach($issues as $i)<div>{{ $i->type }} : {{ $i->url }}</div>@endforeach</details></td></tr>
@endforeach</table>
@if($s->diff)
<details><summary>Depuis l’audit précédent : {{ count($s->diff[1]) }} nouveaux, {{ count($s->diff[2]) }} plus détectés</summary>
@foreach($s->diff[1] as $line)<div>Nouveau : {{ str_replace('|', ', ', $line) }}</div>@endforeach
@foreach($s->diff[2] as $line)<div>Plus détecté : {{ str_replace('|', ', ', $line) }}</div>@endforeach</details>
@endif
@if($s->audits->contains('status', 'terminé'))<p><a href="/sites/{{ $s->id }}/report">Rapport PDF</a></p>@endif

@if($agency)
<p><code>&lt;script src="{{ url('gr.js') }}" data-key="{{ $s->key }}" defer&gt;&lt;/script&gt;</code></p>
<form method="post" action="/sites/{{ $s->id }}/audit">@csrf <button>Lancer un audit</button></form>
<form method="post" action="/sites/{{ $s->id }}/client">@csrf <input name="email" type="email" placeholder="E-mail client" required> <input name="password" type="password" minlength="12" placeholder="Mot de passe" required> <button>Créer l’accès</button></form>
@foreach($s->clients as $c)<form method="post" action="/clients/{{ $c->id }}" onsubmit="return confirm('Supprimer cet accès ?')">@csrf @method('DELETE') {{ $c->email }} <button>Supprimer l’accès</button></form>@endforeach
<form method="post" action="/sites/{{ $s->id }}">@csrf @method('PUT') <input name="name" value="{{ $s->name }}" required> <input name="url" type="url" value="{{ $s->url }}" required> <button>Modifier</button></form>
<form method="post" action="/sites/{{ $s->id }}" onsubmit="return confirm('Supprimer le site, ses audits, statistiques et accès ?')">@csrf @method('DELETE') <button>Supprimer le site</button></form>
@endif
</section>
@endforeach

@if($leads->isNotEmpty())
<section><h2>Demandes reçues</h2>
@foreach($leads as $l)<p>{{ $l->created_at }}, {{ $l->kind === 'access' ? 'accès' : 'question' }} : {{ $l->name }} ({{ $l->email }})<br>{{ $l->message }}</p>@endforeach</section>
@endif

@if($agency)<form method="post" action="/logo" enctype="multipart/form-data">@csrf Logo des rapports (PNG, 1 Mo max) : <input name="logo" type="file" accept="image/png" required> <button>Envoyer</button></form>@endif
<details><summary>Changer mon mot de passe</summary><form method="post" action="/password">@csrf
<input name="current" type="password" placeholder="Actuel" required> <input name="password" type="password" minlength="12" placeholder="Nouveau" required> <input name="password_confirmation" type="password" placeholder="Confirmation" required> <button>Changer</button></form></details>
</body></html>
