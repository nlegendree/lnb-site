# Le calendrier dans la page du site

Le site fait lui-même la page `/calendrier/` (23), les agendas et les prochaines dates, avec les données que l'outil de la
commission (`lnb-calendar`) lui envoie. Ni cadre, ni appel à l'outil pendant la visite : si l'outil est arrêté, le calendrier
reste en ligne. Choix de Nathan, 22 décembre 2026.

## Le chemin des dates

1. La commission clique sur « Publier le calendrier » dans l'outil.
2. L'outil envoie les données au site : `POST /wp-json/lnb/v1/calendrier`.
3. Le site vérifie la clé et le contenu, puis garde la saison (option `lnb_calendrier_<saison>`, liste des saisons dans
   `lnb_calendriers`). Un envoi refusé ou incomplet laisse le
   calendrier précédent, et l'outil propose « Envoyer à nouveau ».

Seules des données déjà publiques sont envoyées : dates, clubs, noms des joueurs et compétitions. Ni licence, ni mail, ni
téléphone.

## La clé

Une même clé d'au moins 32 caractères, tirée au hasard, écrite aux deux endroits et nulle part ailleurs :

- sur le site, dans `wp-config.php` : `define( 'LNB_CALENDRIER_CLE', '…' );` ;
- là où tourne l'outil : `LNB_WP_PUBLISH_KEY`, avec l'adresse du site en https dans `LNB_WP_URL`.

L'envoi porte l'heure (`X-LNB-Heure`, en secondes Unix) et une signature (`X-LNB-Signature`, HMAC-SHA256 de l'heure, d'un
retour à la ligne et du contenu). Sont refusés : une autre clé (403), un envoi de plus de cinq minutes (403), des données
incomplètes (422), un calendrier plus ancien que celui en ligne (409). Sans clé, le site ne reçoit rien (503).

**Un tour annulé** (`cancelled`) garde son nom, l'adresse de sa fiche et sa place dans les agendas : il est marqué « Annulé », et ne
compte plus dans les prochaines dates.

**Avant le premier envoi**, le site peut lire chaque heure le `calendar.json` d'une page publique de l'outil, si son adresse
est réglée dans « Infos de la ligue ». Dès qu'un calendrier a été reçu, cette adresse ne sert plus.

## Adresses

| Adresse | Page |
| --- | --- |
| `/calendrier/` | La saison en cours, en entier (pas de pages : Nathan, 23 décembre 2026). Elle s'ouvre en haut ; « Prochain week-end » descend au premier samedi ou dimanche qui a des dates, « Haut de page » remonte ; sur ordinateur, il est contre le bord droit de l'écran, hors de la liste |
| `?saison=2025-2026` | Une saison passée, sur toutes les vues |
| `/calendrier/joueur/`, `/calendrier/joueur/<nom>/` | Chercher un joueur, ses dates |
| `/calendrier/club/`, `/calendrier/club/<nom>/` | Chercher un club, ce qu'il reçoit |
| `/calendrier/date/<date>/` | Une date : lieu, poules, joueurs, règle |
| `/calendrier/agenda/<agenda>.ics` | Agenda à suivre : la saison, un joueur, un club, une date |
| `/calendrier/snooker/` | La vue Snooker |

`lnb_core_adresse_calendrier()` écrit ces liens, avec `?page_id=23&lnb_vue=…` si les permaliens sont simples. Les pages d'un
joueur et d'une date ne sont pas proposées aux moteurs de recherche.

## Les fichiers de LNB Core

- `calendrier-donnees.php` : réception, signature, contrôle des champs.
- `calendrier.php` : lecture (dates d'un joueur, d'un club, prochaines dates), adresses, recherche d'un nom.
- `calendrier-page.php` : la page et ses vues, filtres, saisons, fiche d'une date.
- `calendrier-agenda.php` : les agendas `.ics`.

La page est complète sans JavaScript. `cases.js` accorde les listes à cocher entre elles, `joueurs.js` propose les noms.

Sont conservées de la page publique de l'outil : les trois vues, l'aspect, les filtres, la prochaine date, le détail d'une ligne, la fiche d'une date et l'abonnement. La page publique de l'outil reste en place tant que celle-ci n'est pas
validée. L'annonce des changements de la semaine n'est pas reprise (Nathan, 23 décembre 2026).

## Les saisons

L'outil envoie une saison à la fois. Le site garde chaque saison reçue : à la première publication de la suivante, la
précédente reste consultable par la liste « Saison » et les boutons du bas de page. Un nouvel envoi ne remplace que sa propre
saison. Les saisons d'avant le premier envoi n'y sont pas : il faudrait que l'outil les envoie depuis ses archives.

## Format des données

C'est le `calendar.json` de l'outil (`src/lnb_calendar/site.py`). Le site ne garde que les champs qu'il connaît
(`lnb_core_calendrier_nettoyer()`) : `season`, `zone`, `published_at`, `fixtures` (dates de la ligue), `official` (FFB, CEB,
UMB), `clubs`, `players`, `entrants`. Un nouveau champ de l'outil s'ajoute à cette fonction pour être montré.

L'aperçu montre deux saisons et des joueurs inventés (`playground/apercu.php`).

## La vue Snooker

En haut de la page, le choix « Carambole / Snooker » : `/calendrier/` et `/calendrier/snooker/`. Il reste sous l'en-tête quand
la page défile.

- **Source** : la page CueScore de la ligue (https://cuescore.com/normandie). L'agenda Google de la page Snooker porte une
  adresse d'agenda importé : il recopie sans doute lui-même CueScore.
- **Lecture** (`plugins/lnb-core/includes/snooker.php`) : une page par heure, la liste toutes les six heures, puis la fiche de
  chaque tournoi à venir pour son club. Sont gardés le nom, les jours, le club et l'adresse ; jamais les joueurs, que la fiche
  nomme.
- **Si CueScore ne répond pas** ou change sa page : la dernière liste reste, et le tableau de bord le signale après un jour.
  CueScore n'offre pas de fichier fait pour cela : c'est sa page qui est lue.
