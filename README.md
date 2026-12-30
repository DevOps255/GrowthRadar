# GrowthRadar (cœur, non testé)
Prérequis : PHP 8.3+, Composer, PostgreSQL, Redis (extension phpredis).

    composer create-project laravel/laravel:^12.0 growthradar
    cd growthradar
    composer require symfony/dom-crawler symfony/css-selector barryvdh/laravel-dompdf
    cp -r ../growthradar-core/{app,routes,database,resources,public} .

.env : DB_CONNECTION=pgsql (+ identifiants), QUEUE_CONNECTION=redis, REDIS_QUEUE_RETRY_AFTER=660, PAGESPEED_KEY=

    php artisan migrate
    php artisan tinker --execute="App\Models\User::create(['name'=>'Agence','email'=>'vous@exemple.com','password'=>'CHANGEZ-MOI'])"
    php artisan serve
    php artisan queue:work --timeout=600   # second terminal

Vitrine : / (modèle SEOMaster, conserver le crédit, voir public/landing/LICENSE.txt). Tableau de bord : /dashboard

Logo des rapports : storage/app/logo.png. Accès clients : créés depuis le tableau de bord.

Tests : copier aussi le dossier tests, puis `php artisan test` (SQLite en mémoire, extension pdo_sqlite requise).

E-mails des demandes : envoyés à MAIL_FROM_ADDRESS ; configurer MAIL_* (par défaut, ils vont seulement dans les logs).
