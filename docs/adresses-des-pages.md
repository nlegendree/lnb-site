# Adresses des pages

La liste fait foi dans `tools/export/adresses.json` ; les redirections sont servies par LNB Core
(`plugins/lnb-core/includes/redirections.php`). Les pages existantes gardent leur identifiant, donc les anciens liens
`?page_id=` continuent de marcher. Les articles gardent leur adresse actuelle (`/2023/03/12/formation-arbitrage/`).

## Pages du site

| Page (identifiant) | Adresse |
|---|---|
| 7 | `/` |
| 23 | `/calendrier/` |
| 44 | `/carambole/` |
| 52 | `/snooker/` |
| 2298 | `/snooker/tous-les-classements-sur-cuescore/` |
| 46 | `/billards-a-poches/` |
| 13 | `/clubs/` |
| 546 | `/formation/` |
| 38 | `/ligue/` |
| 9 | `/ligue/presentation-et-role/` |
| 11 | `/ligue/comite-directeur/` |
| 69 | `/ligue/documents/` |
| 777 | `/ligue/aide-aux-clubs/` |
| 71 | `/actualites/` |
| 90001 | `/design-system/` |
| 90002 | `/mentions-legales/` |
| 90003 | `/politique-de-cookies/` |
| 90004 | `/contact/` |
| 90005 | `/plan-du-site/` |

Les identifiants à partir de 90001 sont des pages nouvelles : en production, WordPress leur donnera un autre numéro.

`/calendrier/` présente aujourd'hui les calendriers de la ligue. Quand le calendrier public sera installé sur le même
hébergement, il pourra prendre cette adresse.

## Pages retirées

Vides ou en double sur le site actuel, elles renvoient (301) vers la page qui les remplace.

| Ancienne page | Renvoie vers |
|---|---|
| 17, Carambole : Résultats (vide) | `/carambole/` |
| 384, Inscriptions aux championnats | `/carambole/` |
| 15, Billard à poches : Calendrier | `/calendrier/` |
| 19, Carambole : Calendrier | `/calendrier/` |
| 21, Américain : Résultats (vide) | `/billards-a-poches/` |
| 25, Blackball : Résultats (vide) | `/billards-a-poches/` |
| 50, Américain (vide) | `/billards-a-poches/` |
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
| `/ligue/liste-des-clubs/` | `/clubs/` |
| `/calendrier-3/` | `/calendrier/` |
| `/carambole/calendrier-2/` | `/calendrier/` |
| `/blackball/calendrier/` | `/calendrier/` |
| `/carambole/resultats/` | `/carambole/` |
| `/carambole/inscriptions-aux-championnats/` | `/carambole/` |
| `/carambole/stages/` | `/formation/` |
| `/blackball/` | `/billards-a-poches/` |
| `/blackball/resultats-3/` | `/billards-a-poches/` |
| `/americain/` | `/billards-a-poches/` |
| `/americain/resultats-2/` | `/billards-a-poches/` |
| `/snooker/calendrier-des-competitions/` | `/snooker/` |
| `/snooker/galerie-photos/` | `/snooker/` |
| `/documents/` | `/ligue/documents/` |
| `/documents/comptes-rendus/` | `/ligue/documents/` |
| `/documents/feuilles-de-match/` | `/ligue/documents/` |
| `/documents/divers/` | `/ligue/documents/` |
| `/documents/aide-aux-clubs/` | `/ligue/aide-aux-clubs/` |
| `/galeries/` | `/actualites/` |
| `/galeries/photos/` | `/actualites/` |
| `/galeries/videos/` | `/actualites/` |
