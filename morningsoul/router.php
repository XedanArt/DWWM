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
 * - tout le reste est transmis au Kernel Symfony (environnement dev).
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
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/.env', 'dev', ['test']);

$kernel = new App\Kernel('dev', true);

$request = Symfony\Component\HttpFoundation\Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
