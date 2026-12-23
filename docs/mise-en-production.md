# Mise en production

Rien n'est fait à ce jour : la ligue doit d'abord donner les accès. Ce document liste les étapes, il sera complété.

## Ce qu'il faut obtenir de la ligue

- L'accès à l'espace client OVH (hébergement, base de données, sauvegardes).
- Un compte administrateur WordPress.
- Son accord sur le tri du contenu (articles écartés, noms et photos) et sur les pages retirées.
- Les infos marquées [À CONFIRMER] : adresse e-mail publique, contacts, mentions légales.

## Étapes

1. **Sauvegarder** les fichiers et la base, et vérifier que la sauvegarde se restaure.
2. **Travailler sur une copie** du site, jamais directement sur le site en ligne.
3. **Mettre à jour PHP et WordPress.** Le site tourne en WordPress 5.1 (relevé du 15 décembre 2026) ; le thème demande
   WordPress 7.1 et PHP 8.1. Désactiver d'abord les extensions qui ne servent plus.
4. **Installer** Twenty Twenty-Five, puis les deux ZIP de `tools/paquets.sh` (thème LNB, extension LNB Core), et
   Contact Form 7.
5. **Mettre en place le contenu** : Outils > Mise en place du site (ou `wp lnb reprise --essai`, puis `wp lnb reprise`).
   L'écran liste d'abord ce qui va changer, puis pose les pages, les articles mis en forme, les 22 clubs, le formulaire
   et les réglages. Rien n'est supprimé, et « Remettre le site comme avant » annule tout. Essayé le 22 décembre 2026
   sur une copie du contenu public du site actuel (28 pages, 81 articles), aller et retour. Juste avant, refaire le
   relevé (`export.mjs`, `to-wxr.mjs`, `reprise.mjs`) : un article modifié depuis le relevé est laissé tel quel.
   Ensuite, vérifier le destinataire du formulaire (par défaut, l'adresse de l'administrateur du site).
   La liste « objet » du formulaire garde les libellés et les options `default:get first_as_label` de l'aperçu : les liens
   du site choisissent l'objet. Sur la page Snooker, remplacer les deux liens de courrier par
   `/contact/?objet=Snooker#formulaire`.
6. **Relier le calendrier** : la même clé dans `wp-config.php` (`LNB_CALENDRIER_CLE`) et dans l'outil, puis « Publier »
   (`docs/calendrier-dans-le-site.md`). Régler l'adresse de l'espace ligue, puis forcer le passage en `https`.
7. **Relier Facebook et Google Drive** (facultatif, voir plus bas).
8. **Essayer une inscription à un stage** : créer chez OVH une adresse de la ligue pour les stages (jamais celle d'une personne), l'écrire dans Infos de la ligue, « E-mail des stages », s'inscrire, vérifier que les
   deux mails arrivent (et pas dans les indésirables), puis retirer l'inscription. Prévoir un compte « Éditeur » pour la
   personne qui tient les stages : les autres rôles n'y ont pas accès.
9. **Vérifier** : toutes les adresses de `docs/adresses-des-pages.md`, le formulaire, l'accueil sur téléphone.
10. **Mettre en ligne**, en gardant l'ancienne version prête à être remise.

## Facebook et Google Drive

Sans ces réglages, le site marche : les actualités sont les articles du site, avec le bouton « Suivre la ligue sur Facebook », et les dossiers s'ouvrent dans Google Drive.
Avec eux, le site se met à jour seul, une fois par heure, sans rien demander aux internautes. Lecture essayée avec des
réponses simulées seulement.

- **Documents** : une clé d'API Google, limitée à « Google Drive API » et au site de la ligue, dans `wp-config.php` :
  `define( 'LNB_DRIVE_CLE', '…' );`. Elle ne lit que les dossiers déjà publics.
- **Actualités** : un jeton de la page Facebook, créé par un administrateur de la page, en lecture seule :
  `define( 'LNB_FACEBOOK_JETON', '…' );`.
- Retirer du Drive public le fichier « liste des contacts » (Compétitions, Documents divers). Le site ne le montre pas,
  mais il reste lisible par toute personne qui a le lien du dossier. Le dossier « Documents divers » n'est pas proposé
  par le site tant que le Drive n'est pas relié.
- Demander son logo au comité de l'Eure (le thème écrit « CDBE 27 » à la place) et l'accord des deux comités.

## À décider avant

- L'hébergement : l'outil du calendrier est en Python, que l'hébergement OVH actuel ne fait pas tourner.
- La connexion unique entre WordPress et l'espace ligue : essayée en local, voir `docs/connexion-unique.md`.

## Contenu de l'ancien site

- **Page Snooker** : ne pas la remplacer. La page actuelle, faite avec Elementor, reste en place et son responsable la
  modifie comme avant. L'aperçu en montre une copie. Garder l'extension Elementor active.
- **Cookies** : la fenêtre du thème retient l'agenda, les plans et les vidéos jusqu'à l'accord. Vérifier, une fois en ligne,
  qu'aucune demande ne part vers Google avant ce choix, et ne pas installer une autre extension de cookies.
- **Documents d'archives** : les 68 fichiers restent dans la médiathèque de WordPress. Ne pas les supprimer.
- **Articles** : 77 articles sur 81 sont repris (les 4 autres sont vides). Les coordonnées personnelles sont retirées des
  textes, et deux affiches qui en portent ne sont pas affichées (`tools/export/tri.json`). Toutes les autres photos sont
  reprises, comme sur le site actuel (choix de Nathan). La ligue doit avoir l'accord des familles pour les photos
  d'enfants.
- **Photos d'illustration** : les articles 578, 906, 927 et 950 montrent des images de banques de photos avec leur
  filigrane. La ligue doit vérifier qu'elle en a la licence, ou les remplacer.
