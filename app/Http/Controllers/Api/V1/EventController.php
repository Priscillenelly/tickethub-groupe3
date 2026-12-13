<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateEvent;
use App\Actions\ListPublishedEvents;
use App\Actions\PublishEvent;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Requests\Api\V1\StoreEventRequest;
use App\Http\Requests\Api\V1\UpdateEventRequest;
use App\Http\Resources\V1\EventResource;
use App\Models\Event;
use App\Models\User;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    /**
     * Lister les événements publiés
     *
     * Renvoie les événements publiés et à venir, paginés.
     * Filtres disponibles : filter[city], filter[category],
     * filter[starts_after], filter[starts_before],
     * filter[price_max] et filter[available].
     * Recherche plein texte : q. Tri : sort.
     */
    #[Response(
        422,
        'Données invalides',
        type: 'array{type: string, title: string, status: int, detail: string, errors: array<string, string[]>}'
    )]
    public function index(
        ListEventsRequest $request,
        ListPublishedEvents $action
    ): AnonymousResourceCollection {
        return EventResource::collection(
            $action->handle($request->filters())
        );
    }

    /**
     * Afficher le détail d'un événement publié
     *
     * Renvoie les informations détaillées d'un événement publié.
     */
    #[Response(
        404,
        'Événement introuvable',
        type: 'array{type: string, title: string, status: int, detail: string}'
    )]
    public function show(
        int $event,
        ShowPublishedEvent $action
    ): EventResource {
        return EventResource::make($action->handle($event));
    }

    public function store(
        StoreEventRequest $request,
        CreateEvent $action
    ): JsonResponse {
        /** @var User $organizer */
        $organizer = $request->user();

        $event = $action->handle(
            $organizer,
            $request->validated()
        );

        return EventResource::make($event->load('venue'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateEventRequest $request,
        Event $event
    ): EventResource {
        $event->update($request->validated());

        return EventResource::make($event->load('venue'));
    }

    public function publish(
        Event $event,
        PublishEvent $action
    ): EventResource {
        Gate::authorize('publish', $event);

        return EventResource::make(
            $action->handle($event)->load('venue')
        );
    }
}
