# Adresses des pages

La liste fait foi dans `tools/export/adresses.json` ; les redirections sont servies par LNB Core
(`plugins/lnb-core/includes/redirections.php`). Les pages existantes gardent leur identifiant, donc les anciens liens
`?page_id=` continuent de marcher. Les articles gardent leur adresse actuelle (`/2023/03/12/formation-arbitrage/`).

## Pages du site

| Page (identifiant) | Adresse |
|---|---|
| 7 | `/` |
| 23 | `/calendrier/` |
| 52 | `/snooker/` |
| 2298 | `/snooker/tous-les-classements-sur-cuescore/` |
| 13 | `/clubs/` |
| 546 | `/formation/` |
| 38 | `/ligue/` |
| 9 | `/ligue/presentation-et-role/` |
| 11 | `/ligue/comite-directeur/` |
| 69 | `/ligue/documents/` |
| 71 | `/actualites/` |
| 90001 | `/design-system/` |
| 90002 | `/mentions-legales/` |
| 90003 | `/politique-de-cookies/` |
| 90004 | `/contact/` |
| 90005 | `/plan-du-site/` |

Les identifiants à partir de 90001 sont des pages nouvelles : en production, WordPress leur donnera un autre numéro.

Chaque stage a sa page sous `/formation/stages/`, hors des moteurs de recherche (elle montre les noms des inscrits).

`/calendrier/` affiche le calendrier public de l'outil dans la page (`docs/calendrier-dans-le-site.md`).

## Pages retirées

Vides, en double, ou remplacées par un écran validé (carambole : le calendrier ; billards à poches : les clubs ;
aide aux clubs : un groupe de la page Documents), elles renvoient (301) vers la page qui les remplace.

| Ancienne page | Renvoie vers |
|---|---|
| 44, Carambole | `/calendrier/` |
| 46, Billard à poches | `/clubs/` |
| 777, Aide aux clubs | `/ligue/documents/` |
| 17, Carambole : Résultats (vide) | `/calendrier/` |
| 384, Inscriptions aux championnats | `/calendrier/` |
| 15, Billard à poches : Calendrier | `/calendrier/` |
| 19, Carambole : Calendrier | `/calendrier/` |
| 21, Américain : Résultats (vide) | `/clubs/` |
| 25, Blackball : Résultats (vide) | `/clubs/` |
| 50, Américain (vide) | `/clubs/` |
| 75, Comptes rendus | `/ligue/documents/` |
| 77, Feuilles de match | `/ligue/documents/` |
| 79, Divers | `/ligue/documents/` |
| 81, Photos | `/actualites/` |
| 83, Vidéos (vide) | `/actualites/` |
| 2285, Snooker : agenda et calendrier | `/snooker/` |
| 2341, Snooker : galerie de photos | `/snooker/` |

## Anciennes adresses

| Ancienne adresse | Nouvelle adresse |
|---|---|
| `/carambole/` | `/calendrier/` |
| `/billards-a-poches/` | `/clubs/` |
| `/ligue/aide-aux-clubs/` | `/ligue/documents/` |
| `/ligue/liste-des-clubs/` | `/clubs/` |
| `/calendrier-3/` | `/calendrier/` |
| `/carambole/calendrier-2/` | `/calendrier/` |
| `/blackball/calendrier/` | `/calendrier/` |
| `/carambole/resultats/` | `/calendrier/` |
| `/carambole/inscriptions-aux-championnats/` | `/calendrier/` |
| `/carambole/stages/` | `/formation/` |
| `/blackball/` | `/clubs/` |
| `/blackball/resultats-3/` | `/clubs/` |
| `/americain/` | `/clubs/` |
| `/americain/resultats-2/` | `/clubs/` |
| `/snooker/calendrier-des-competitions/` | `/snooker/` |
| `/snooker/galerie-photos/` | `/snooker/` |
| `/documents/` | `/ligue/documents/` |
| `/documents/comptes-rendus/` | `/ligue/documents/` |
| `/documents/feuilles-de-match/` | `/ligue/documents/` |
| `/documents/divers/` | `/ligue/documents/` |
| `/documents/aide-aux-clubs/` | `/ligue/documents/` |
| `/galeries/` | `/actualites/` |
| `/galeries/photos/` | `/actualites/` |
| `/galeries/videos/` | `/actualites/` |
