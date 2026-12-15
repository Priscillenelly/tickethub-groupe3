# Décision 001 : stratégie de pagination

## Contexte
Mesures sur la table `tickets` en base `full` (513 883 lignes), 15 éléments par page, tri par `id`. Chaque valeur est la médiane de 5 exécutions, en millisecondes.

## Mesures

| Stratégie          | Page 1  | Page 20 000 |
| ------------------ | ------- | ----------- |
| `paginate()`       | 30,6 ms | 76,1 ms     |
| `cursorPaginate()` | 0,3 ms  | 0,4 ms      |

## Analyse
- `paginate()` : pour afficher la page 20 000, MySQL doit lire puis ignorer environ 300 000 lignes. Le temps augmente donc avec le numéro de page (de 30,6 ms à 76,1 ms). Il exécute aussi un `COUNT(*)` pour fournir le total, ce qui explique en grande partie le coût de la page 1.
- `cursorPaginate()` : la requête repart après le dernier élément vu, grâce à l'index sur `id`. Le temps reste quasi constant (0,3 ms puis 0,4 ms), quelle que soit la profondeur. En contrepartie, on ne peut pas sauter directement à la page N et on n'a pas le nombre total de pages.

## Décision
- **Catalogue public (liste des événements)** : `paginate()`. Le catalogue est un jeu de données de taille modeste (événements publiés et à venir), les utilisateurs naviguent rarement très loin, et l'application a besoin du total et des numéros de page. Le surcoût mesuré reste faible.
- **Export de billets** : `cursorPaginate()`. L'export parcourt toute la table, y compris les pages très profondes. Avec `paginate()`, chaque page serait plus lente que la précédente. Avec le curseur, le temps par page reste constant, et personne n'a besoin de sauter à une page précise.

## Conséquences
- Le catalogue garde les clés `data`, `links` et `meta` avec le total.
- L'export de billets n'aura pas de total de pages ni de saut direct vers une page, il se parcourt de proche en proche.
- Le tri doit rester stable et indexé (par exemple sur `id`) pour que le curseur fonctionne.
