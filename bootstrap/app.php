<?php

use App\Exceptions\NotEnoughSeatsException;
use App\Http\Middleware\ForceJsonResponse;
use App\Support\ProblemDetails;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // API v1
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/api_v1.php'));

            // API v2
            Route::middleware(['api', 'throttle:api'])
                ->prefix('api/v2')
                ->group(base_path('routes/api_v2.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForceJsonResponse::class);
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request): bool => $request->is('api/*');

        $exceptions->render(function (NotEnoughSeatsException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'type' => 'https://api.tickethub.test/errors/not-enough-seats',
                'title' => 'Places insuffisantes',
                'status' => 409,
                'detail' => 'Il ne reste pas assez de places dans cette catégorie.',
                'remaining' => $e->remaining,
            ], 409, ['Content-Type' => 'application/problem+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 422 : champs fautifs dans "errors"
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ProblemDetails::response(
                422,
                'validation-error',
                'Données invalides',
                'Les données envoyées ne sont pas valides.',
                $e->errors(),
            );
        });

        // 404 (inclut les findOrFail)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ProblemDetails::response(
                404,
                'not-found',
                'Ressource introuvable',
                'La ressource demandée est introuvable.',
            );
        });

        // 405
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ProblemDetails::response(
                405,
                'method-not-allowed',
                'Méthode non autorisée',
                'Cette méthode HTTP n\'est pas autorisée sur cette route.',
                headers: $e->getHeaders(),
            );
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi) {
            return $isApi($request)
                ? ProblemDetails::response(401, 'unauthenticated', 'Non authentifié', 'Un jeton valide est requis.')
                : null;
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException|MissingAbilityException $e, Request $request) use ($isApi) {
            return $isApi($request)
                ? ProblemDetails::response(403, 'forbidden', 'Accès refusé', 'Vous n\'avez pas le droit d\'effectuer cette action.')
                : null;
        });

        // 500 : en dernier, message générique, jamais de trace
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof AuthenticationException) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            if ($status !== 500) {
                return null;
            }

            return ProblemDetails::response(
                500,
                'server-error',
                'Erreur interne du serveur',
                'Une erreur inattendue est survenue.',
            );
        });
    })->create();
