# CLAUDE.md : règles permanentes du site de la ligue

Refonte de https://billardnormandie.fr/ (WordPress chez OVH, accès pas encore obtenus). Le livrable est un thème
enfant (`themes/lnb`) et une petite extension (`plugins/lnb-core`), installés sur le site existant.
Le travail suit la méthode du site du BCS (dépôt `bcs-site`, à lire seulement).

## Ce dépôt est public

- Jamais de donnée venant du dépôt privé `lnb-calendar` (`data/` : joueurs, licences, convocations, contacts).
- Jamais de téléphone, d'adresse e-mail ni d'adresse de domicile d'une personne, dans le contenu, le code, les
  documents ou les messages de commit. Une salle de billard peut avoir son adresse.
- L'export brut (`tools/export/data/`) n'est jamais committé. Seul le contenu trié l'est : `tools/export/tri.json` liste
  les articles et les images écartés, et `to-wxr.mjs` s'arrête s'il reste un téléphone, un e-mail ou un domicile.
- Une info inconnue est marquée [À CONFIRMER] ; on n'invente ni nom, ni date, ni chiffre.

## Thème

- Thème enfant de Twenty Twenty-Five, **blocs uniquement** : pas de page builder, de jQuery, de framework CSS ni
  d'étape de build. Le parent n'est jamais modifié.
- Réglages visuels **d'abord dans `theme.json`**, CSS ensuite. Couleurs, polices et espacements sont ceux du design
  system de `lnb-calendar` (`DESIGN.md`) : le site et le calendrier doivent se ressembler.
- Polices hébergées dans `assets/fonts`, aucun appel à un service tiers sans accord de l'internaute.
- Cookies : la fenêtre (`assets/js/cookies.js`, services dans `lnb_services()`) s'ouvre à la première visite, choix gardé six
  mois, rouvert par tout lien de classe `lnb-gerer-cookies`. Un cadre d'un autre site passe par `lnb_service()` ;
  `lnb_proteger_cadres()` retient ceux des articles et d'Elementor. Un nouveau service s'ajoute à `lnb_services()`.
- Tout nouvel élément est ajouté à la page `/design-system/` (composition `lnb/design-system`).
- Noms en français dans le code, comme au BCS. Préfixes : `lnb_` (PHP), `lnb/` (compositions et blocs), `lnb-` (CSS).
  Domaines de traduction : `lnb` et `lnb-core`.
- WordPress 7.1 et PHP 8.1 au minimum, dernière version visée. Sorties échappées, aucune requête SQL directe.
- Le thème s'affiche sans erreur si LNB Core ou Contact Form 7 est absent.

## Pages

- Le contenu d'une page est une composition `patterns/<page>-contenu.php`, écrite avec les fonctions de
  `inc/composition.php` ; le blueprint la copie dans la page. Pour changer une mise en page, on change la composition.
- Le bandeau, l'en-tête et le pied de page sont des compositions fixes appelées par les modèles.
- Les identifiants des pages existantes sont gardés. Adresses, pages retirées et redirections : `tools/export/adresses.json`
  (voir `docs/adresses-des-pages.md`), à garder identique à `plugins/lnb-core/includes/redirections.php`.
  Un lien du thème part toujours de `lnb_url( 'clubs' )`, jamais d'une adresse écrite en dur.
- Un lien vers le formulaire de contact donne son objet : `lnb_url_contact( 'Stage' )`, avec le libellé exact de la liste
  « objet » du formulaire. Seuls le menu, le pied de page et les plans mènent à Contact sans objet choisi.
- Deux boutons dans une page restent côte à côte sur téléphone : libellés courts.
- Les maquettes S01 à S09 (page « Site » du canvas Claude Design) sont validées par Nathan (21 décembre 2026) et font
  foi. Téléphone d'abord ; carambole d'abord, snooker ensuite. Toujours montrer les logos (Facebook, FFB, comités). « La ligue et ses
  instances » : la FFB et les comités départementaux qui ont un site (ni CEB ni UMB, choix de Nathan).
- Snooker (52) : copie à l'identique de la page actuelle (demande de Nathan), faite par `tools/export/snooker.mjs` dans
  `playground/snooker.html`, styles limités à `.lnb-copie`. En production, la page existante reste en place.
- `clubs` (13), `calendrier` (23) et `documents` (69) sont des pages faites par LNB Core, bandeau compris : modèles
  `page-13.html`, `page-23.html` et `page-69.html`.
- Photo en arrière-plan : classe `lnb-sur-photo` (voile marine, texte blanc), première section de l'accueil, bande `'photo'`,
  bandeaux des pages sauf Snooker (`lnb_photo_bandeau()`). Photos prises en Normandie, ou de la FFB, de la CEB et de l'UMB, sans
  visage reconnaissable, source et crédit notés dans `docs/photos.md`.
- Une rangée de cartes (publications, étapes) défile sur téléphone : classe `lnb-carrousel`, module `carrousel.js`.

## Extension LNB Core

- Clubs (type `lnb_club`), infos de la ligue (option `lnb_infos`), calendrier (page, agendas, prochaines dates),
  redirections. Le contenu y vit, jamais dans le thème.
- Documents : LNB Core lit chaque heure le Google Drive de la ligue (`LNB_DRIVE_CLE`) ; sans clé, la page montre les
  dossiers, qui s'ouvrent dans Drive. Un fichier de contacts n'est jamais montré (`lnb_core_document_prive()`).
- Actualités (bloc `lnb/actualites`, `includes/actualites.php`) : une carte par publication Facebook et par article du
  site, mélangés par date, sur l'accueil et la page Actualités. Facebook est lu chaque heure (`LNB_FACEBOOK_JETON`), photos
  recopiées sur le site, anciennes publications gardées. Sans jeton : les articles et le bouton « Suivre » (l'aperçu ajoute
  deux publications d'exemple). Jamais le cadre officiel de Facebook (Nathan, 22 décembre 2026).
- Calendrier : la page 23 est faite par LNB Core, bandeau compris (bloc `lnb/calendrier`, `includes/calendrier-*.php`), avec les
  données que l'outil envoie quand la commission publie (`LNB_CALENDRIER_CLE`, une option par saison,
  `lnb_calendrier_<saison>`, liste dans `lnb_calendriers`). Ni cadre ni appel à l'outil. L'aspect est celui de la page
  publique de `lnb-calendar` (Nathan, 23 décembre 2026) : toute la saison sur une page, sans pagination, ouverte en haut (boutons « Prochain week-end » et « Haut de page »), saisons gardées,
  aucune annonce de changement. Bandeau léger : titre, mise à
  jour, « Carambole / Snooker » et « S'abonner » ; onglets et filtres sous la photo. Tout lien vers une date, un joueur ou un club passe par `lnb_core_adresse_calendrier()`.
  Filtres à plusieurs choix : `lnb_core_choix_multiple()` et `cases.js`. Voir `docs/calendrier-dans-le-site.md`.
- Snooker dans le calendrier : choix « Carambole / Snooker » en haut de la page 23, toujours en vue ; la vue Snooker est à
  `/calendrier/snooker/` (`includes/snooker.php`), lue chaque heure sur la page CueScore de la ligue, une page à la fois. On
  n'en garde que nom, jours, club et adresse, jamais les joueurs. Avant la première lecture : `donnees/tournois-snooker.json`
  (`php tools/export/tournois.php`).
- Archives : les fichiers de l'ancien site (`donnees/archives.json`, écrit par `tools/export/archives.mjs`) forment le
  groupe « Archives du site » de la page Documents. `assets/js/documents.js` change de dossier sans recharger la page ;
  sur ordinateur, ouvrir un groupe ferme les autres.
- Clés et jetons vivent dans `wp-config.php`, jamais dans le dépôt. L'aperçu montre des exemples marqués comme inventés
  (`LNB_EXEMPLES`, posée par `playground/apercu.php`, jamais en production).
- Espace ligue : `/espace-ligue/` (`includes/espace.php`), en service seulement avec la connexion unique.
- Administration simplifiée (`includes/simplification.php`, `includes/tableau-de-bord.php`) pour tout compte sans
  `manage_options`, au strict minimum : articles, stages, clubs, comité directeur, infos de la ligue. On masque, on ne supprime
  pas. Une page nouvelle s'ajoute à `lnb_core_pages_du_site()`. Le tableau de bord suit celui du BCS : actions
  en gros boutons, puis le site page par page (`lnb_core_pages_a_changer()`, `lnb_core_pages_automatiques()`) ; tout ce qui
  se clique est un bouton. Mode d'emploi : `docs/guide-de-la-redaction.md`.
- Mise en place du vrai site (`includes/reprise.php`, écran dans Outils, `wp lnb reprise`) : pose le contenu de
  `donnees/reprise.json`, écrit par `tools/export/reprise.mjs` à partir de `content.xml`. À relancer après `to-wxr.mjs`.
  Toujours réversible. Le formulaire de contact est `donnees/formulaire.txt`, pour l'aperçu comme pour le vrai site.
- Stages (`includes/stages.php`, type `lnb_stage`, `/formation/stages/…`) : saisis sur le site, listés dans Formation. Une fiche
  de formateur (`lnb_formateur`) est écrite une fois et reprise dans chaque stage ; sans l'accord de la personne, seul son nom
  s'affiche. Inscription en ligne (`includes/inscriptions.php`) : le rang est l'ordre d'arrivée, jamais enregistré ; au-delà
  des places, liste d'attente, et un mail quand une place se libère. La page montre nom et club, jamais l'e-mail, reste hors des
  moteurs de recherche et n'affiche plus de noms une fois le stage fini ; tout est effacé 90 jours après. Aucun inscrit réel,
  ni le nom du responsable des stages, dans ce dépôt. Chacun annule par le lien signé de son mail, après confirmation (ouvrir le
  lien n'annule rien). Règlements notés dans l'écran « Inscrits » seulement (`lnb_reglement`), jamais sur le site. Heures sans espace : `lnb_core_heures()`. La liste est un tableau
  (`lnb_core_tableau_stages()`, choix de Nathan, 23 décembre 2026). Écrans : `includes/stages-administration.php`.
- L'adresse du calendrier et celle de la commission sont des réglages. Aucun calendrier reçu ou aucune date à venir : le bloc
  « Prochaines dates » ne s'affiche pas.

## Interface

- Site en français, public souvent senior : WCAG AA, cibles d'au moins 44 px (32 px entre les liens du pied de page),
  clavier (contour seulement avec la touche Tab, jamais à la souris : `clavier.js`), mouvement réduit respecté, tout le contenu lisible sans JavaScript.
- Titre court, une ligne de texte, pas plus. Ni point médian, ni tiret long. Peu d'arrondis.
- Jamais de liste déroulante native visible : `select[data-lnb-liste]` et `assets/js/liste.js`.
- Longue liste : pagination « Précédent, numéros, Suivant ». Une carte ou une ligne est cliquable en entier.
- Ce qui n'est pas renseigné ne s'affiche pas.

## Aperçu

- WordPress Playground, à partir de `playground/blueprint.json`, qui doit toujours fonctionner sur la branche de travail.
- Sur une nouvelle branche ou après une modification du blueprint : `node tools/playground/set-branch.mjs`. Ce script
  écrit `playground/apercu-visiteur.json`, `playground/apercu-redaction.json` et les liens du README : ne pas les modifier à la main.
- Les liens à partager (visiteur, rédaction) n'ont que `playground/instantane.zip` à charger : le site tout installé, code
  compris. Après toute modification du thème, de l'extension ou de `playground/`, le refaire avant l'envoi avec
  `node tools/playground/instantane.mjs`, sinon ces liens montrent l'ancien site (`set-branch.mjs` le signale). Le changement
  de branche seul ne le demande pas.
- Vérifier avant chaque envoi avec `node tools/playground/local.mjs`, à 1 440 px et 390 px.
- Les images du contenu restent à leur adresse d'origine sur billardnormandie.fr (seules les photos des bandeaux sont dans le
  thème) ; `playground/apercu.php` ne sert qu'à l'aperçu.
