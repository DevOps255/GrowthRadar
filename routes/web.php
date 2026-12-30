<?php
use App\Jobs\AuditSite;
use App\Support\AuditDiff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Route};
use Illuminate\Support\Str;

Route::view('/', 'landing');

Route::post('/contact', function (Request $r) {
    if ($r->filled('website')) return redirect('/'); // piège à robots
    DB::table('leads')->insert($data = $r->validate(['kind' => 'required|in:access,contact', 'name' => 'required|string|max:100',
        'email' => 'required|email|max:150', 'message' => 'required|string|max:2000']));
    try {
        \Illuminate\Support\Facades\Mail::raw("{$data['name']} ({$data['email']})\n\n{$data['message']}",
            fn ($m) => $m->to(config('mail.from.address'))->subject('GrowthRadar : nouvelle demande'));
    } catch (\Throwable $e) { report($e); } // la demande reste enregistrée
    return redirect('/#contact')->with('sent', true);
})->middleware('throttle:5,1');

Route::post('/collect', function (Request $r) {
    $d = json_decode($r->getContent(), true) ?: [];
    $site = DB::table('sites')->where('key', $d['key'] ?? null)->value('id');
    if ($site && in_array($d['type'] ?? '', ['visit', 'click', 'form'])) {
        DB::table('events')->insert(['site_id' => $site, 'type' => $d['type'],
            'page' => Str::limit((string) ($d['page'] ?? ''), 500), 'source' => Str::limit((string) ($d['source'] ?? 'direct'), 200)]);
    }
    return response()->noContent();
})->middleware('throttle:120,1')->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

// Espace agence uniquement
Route::middleware('auth.basic')->group(function () {
    Route::get('/dashboard', function (Request $r) {
        $days = in_array((int) $r->query('days'), [7, 30, 90]) ? (int) $r->query('days') : 30;
        $since = now()->subDays($days - 1)->startOfDay();
        $own = $r->user()->site_id;
        $sites = DB::table('sites')->when($own, fn ($q) => $q->where('id', $own))->orderBy('name')->get()->map(function ($s) use ($since) {
            $events = fn () => DB::table('events')->where('site_id', $s->id)->where('created_at', '>=', $since);
            $s->stats = $events()->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type');
            $s->sources = $events()->where('type', 'visit')->selectRaw('source, count(*) n')->groupBy('source')->orderByDesc('n')->limit(5)->pluck('n', 'source');
            $s->daily = $events()->selectRaw("date(created_at) d, sum(case when type = 'visit' then 1 else 0 end) visits, sum(case when type = 'form' then 1 else 0 end) forms")
                ->groupByRaw('date(created_at)')->orderBy('d')->get();
            $s->audits = DB::table('audits')->where('site_id', $s->id)->latest('id')->limit(5)->get();
            $done = $s->audits->where('status', 'terminé')->values();
            $s->diff = $done->count() > 1 ? AuditDiff::compare($done[0], $done[1]) : null;
            $s->clients = DB::table('users')->where('site_id', $s->id)->get(['id', 'email']);
            return $s;
        });
        $leads = $own ? collect() : DB::table('leads')->latest()->limit(20)->get();
        return view('dashboard', compact('sites', 'leads', 'days'));
    });
    Route::post('/logo', function (Request $r) {
        abort_if($r->user()->site_id, 403);
        $r->validate(['logo' => 'required|image|mimes:png|max:1024']);
        $r->file('logo')->move(storage_path('app'), 'logo.png');
        return back();
    });
    Route::post('/password', function (Request $r) {
        $data = $r->validate(['current' => 'required|current_password', 'password' => 'required|min:12|confirmed']);
        $r->user()->forceFill(['password' => $data['password']])->save();
        return back();
    });
    Route::put('/sites/{id}', function (Request $r, int $id) {
        abort_if($r->user()->site_id, 403);
        $data = $r->validate(['name' => 'required|max:100', 'url' => 'required|url:http,https|max:200']);
        DB::table('sites')->where('id', $id)->update($data + ['updated_at' => now()]);
        return back();
    });
    Route::delete('/sites/{id}', function (int $id) {
        abort_if(auth()->user()->site_id, 403);
        DB::table('sites')->where('id', $id)->delete();
        return back();
    });
    Route::delete('/clients/{id}', function (int $id) {
        abort_if(auth()->user()->site_id, 403);
        DB::table('users')->where('id', $id)->whereNotNull('site_id')->delete();
        return back();
    });
    Route::post('/sites', function (Request $r) {
        abort_if($r->user()->site_id, 403);
        $data = $r->validate(['name' => 'required|max:100', 'url' => 'required|url:http,https|max:200']);
        DB::table('sites')->insert($data + ['key' => Str::uuid(), 'created_at' => now()]);
        return back();
    });
    Route::post('/sites/{id}/audit', function (int $id) {
        abort_if(auth()->user()->site_id, 403);
        $site = DB::table('sites')->find($id) ?? abort(404);
        $audit = DB::table('audits')->insertGetId(['site_id' => $id, 'created_at' => now()]);
        AuditSite::dispatch($audit, $site->url);
        return back();
    });

    Route::post('/sites/{id}/client', function (Request $r, int $id) {
        abort_if($r->user()->site_id, 403);
        abort_unless(DB::table('sites')->where('id', $id)->exists(), 404);
        $data = $r->validate(['email' => 'required|email|unique:users', 'password' => 'required|min:12']);
        \App\Models\User::forceCreate($data + ['name' => $data['email'], 'site_id' => $id]);
        return back();
    });
    Route::get('/sites/{id}/report', function (int $id) {
        $own = auth()->user()->site_id;
        abort_if($own && $own !== $id, 403);
        $site = DB::table('sites')->find($id) ?? abort(404);
        [$audit, $previous] = DB::table('audits')->where('site_id', $id)->where('status', 'terminé')
            ->latest('id')->limit(2)->get()->pad(2, null)->all();
        abort_unless($audit, 404, 'Aucun audit terminé.');
        [$issues, $added, $fixed] = AuditDiff::compare($audit, $previous);
        $file = storage_path('app/logo.png');
        $logo = is_file($file) ? 'data:image/png;base64,'.base64_encode(file_get_contents($file)) : null;
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('report', compact('site', 'audit', 'previous', 'issues', 'added', 'fixed', 'logo'))
            ->download("rapport-$id.pdf");
    });
});
