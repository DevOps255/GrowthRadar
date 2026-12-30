<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GrowthRadar : suivi des sites clients pour agences</title>
<link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link href="/landing/css/bootstrap.min.css" rel="stylesheet"><link href="/landing/css/style.css" rel="stylesheet"></head><body>
<div class="container-xxl position-relative p-0">
<nav class="navbar navbar-light px-4 px-lg-5 py-3"><a href="/" class="navbar-brand"><h1 class="m-0">GrowthRadar</h1></a><a href="/dashboard" class="btn btn-secondary rounded-pill py-2 px-4">Se connecter</a></nav>
<div class="container-xxl py-5 bg-primary hero-header mb-5"><div class="container my-5 py-5 px-lg-5"><div class="row g-5 py-5">
<div class="col-lg-6"><h1 class="text-white mb-4">Les sites de vos clients, audités et suivis au même endroit</h1>
<p class="text-white pb-3">GrowthRadar explore chaque site, liste les problèmes techniques, mesure la performance mobile et compte les visites, clics et formulaires.</p>
<a href="#contact" class="btn btn-secondary py-sm-3 px-sm-5 rounded-pill">Demander un accès</a></div>
<div class="col-lg-6 text-center"><img class="img-fluid" src="/landing/img/hero.png" alt=""></div></div></div></div></div>

<div class="container py-5"><h2 class="text-center mb-5">Ce que fait la plateforme</h2><div class="row g-4">
@foreach(['Audit technique' => 'Erreurs HTTP, titres, descriptions, images sans texte alternatif, données structurées et sitemap.', 'Suivi des prospects' => 'Un script à installer relève les visites, les sources, les clics et les envois de formulaires.', 'Rapport PDF' => 'Un document au logo de votre agence, comparé à l’audit précédent, et un espace réservé à chaque client.'] as $title => $text)
<div class="col-lg-4"><div class="bg-light rounded p-4 h-100"><h5>{{ $title }}</h5><p class="m-0">{{ $text }}</p></div></div>
@endforeach</div></div>

<div id="contact" class="container py-5" style="max-width:640px"><h2 class="text-center mb-4">Nous contacter</h2>
@if(session('sent'))<div class="alert alert-success">Message enregistré. Nous vous répondrons par e-mail.</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="post" action="/contact#contact">@csrf
<select name="kind" class="form-select mb-3" aria-label="Objet"><option value="access">Demander un accès</option><option value="contact" @selected(old('kind') === 'contact')>Poser une question</option></select>
<input name="name" class="form-control mb-3" placeholder="Votre nom" value="{{ old('name') }}" maxlength="100" required>
<input name="email" type="email" class="form-control mb-3" placeholder="Votre e-mail" value="{{ old('email') }}" maxlength="150" required>
<textarea name="message" class="form-control mb-3" rows="4" placeholder="Votre message" maxlength="2000" required>{{ old('message') }}</textarea>
<input name="website" class="d-none" tabindex="-1" autocomplete="off">
<button class="btn btn-primary w-100 py-3">Envoyer</button></form></div>

<div class="container-fluid bg-primary text-light text-center py-4 mt-5">GrowthRadar. Modèle conçu par <a class="text-light" href="https://htmlcodex.com">HTML Codex</a>.</div>
</body></html>
