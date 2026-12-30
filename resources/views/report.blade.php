<!doctype html><html lang="fr"><meta charset="utf-8">
<style>body{font:12px DejaVu Sans}td,th{border-bottom:1px solid #ddd;padding:4px;text-align:left;word-break:break-all}table{width:100%}</style>
@if($logo)<img src="{{ $logo }}" style="max-height:60px">@endif
<h1>Rapport d'audit : {{ $site->name }}</h1>
<p>{{ $site->url }}, {{ $audit->created_at }}</p>
<p>Pages analysées : {{ $audit->pages }}. Performance mobile : {{ $audit->perf ?? 'non mesurée' }}. Ordinateur : {{ $audit->perf_desktop ?? 'non mesurée' }}.</p>
@if($previous)<p>Depuis l'audit du {{ $previous->created_at }} : {{ count($added) }} nouveaux problèmes, {{ count($fixed) }} qui ne sont plus détectés.</p>@endif
<table><tr><th>Problème</th><th>Page</th></tr>
@forelse($issues as $line) @php([$type, $url] = explode('|', $line, 2))
<tr><td>{{ $type }}</td><td>{{ $url }}</td></tr>
@empty <tr><td colspan="2">Aucun problème détecté.</td></tr>
@endforelse</table>
