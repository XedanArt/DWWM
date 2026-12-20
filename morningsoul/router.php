<?php

/**
 * Routeur pour le serveur PHP built-in — DÉVELOPPEMENT LOCAL UNIQUEMENT.
 *
 * `symfony serve -d` étant inutilisable sur cette machine (fichier log verrouillé),
 * on contourne avec le serveur built-in de PHP :
 *
 *     php -S 127.0.0.1:8000 -t public router.php
 *
 * - les fichiers statiques existants (css/js/img/fonts/uploads...) sont servis directement ;
 * - tout le reste est transmis au Kernel Symfony.
 *
 * L'environnement suit la variable d'environnement APP_ENV (défaut : dev) :
 *
 *     APP_ENV=prod php -S 127.0.0.1:8001 -t public router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . '/public' . $path;

if ($path !== '/' && is_file($file)) {
    return false; // laisse le serveur built-in servir le fichier statique
}

// Amorçage direct du Kernel (évite la magie de autoload_runtime.php,
// qui s'attend à être inclus depuis le script principal).
require __DIR__ . '/vendor/autoload.php';

// Charge .env, .env.dev, etc. — SymfonyRuntime le fait dans le setup classique,
// on le fait nous-mêmes ici (sinon APP_SECRET/DATABASE_URL sont vides → 500).
// APP_ENV fourni par le système d'exploitation prime sur les fichiers .env
// (Dotenv n'écrase pas les variables déjà définies).
$env = getenv('APP_ENV') ?: 'dev';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/.env', $env, ['test']);

$kernel = new App\Kernel($env, $env !== 'prod');

$request = Symfony\Component\HttpFoundation\Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
