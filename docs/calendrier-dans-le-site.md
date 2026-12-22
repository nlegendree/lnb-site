# Le calendrier dans la page du site

La page `/calendrier/` (23) montre le calendrier public de l'outil, sans quitter le site. L'outil reste la seule source :
rien n'est recopié ici.

- **Bloc** `lnb/calendrier` (LNB Core), posé par le modèle `page-23.html`. Le contenu de la page ne s'affiche que
  dans la vue Snooker.
- **Affichage** : un cadre (`assets/js/calendrier.js`) aussi haut que son contenu, à l'adresse réglée dans « Infos de la
  ligue », avec `?embed=1` : l'outil retire alors son en-tête, son titre et son pied de page.
- **Adresses** : la vue est après le `#`, avec les paramètres de l'outil. `/calendrier/#v=player&p=…` (un joueur),
  `#v=club&h=…` (un club), `#d=f12` (une date). Le `#` évite `?p=` et `?m=`, que WordPress garde pour lui, et le nom du
  joueur n'est pas envoyé au serveur du site. `lnb_core_adresse_calendrier()` écrit ces liens.
- **Si le calendrier ne répond pas**, ou sans JavaScript : les douze prochaines dates connues et le bouton « Ouvrir le
  calendrier ». Les liens du site mènent alors à l'adresse de l'outil.

## La vue Snooker

En haut de la page, le choix « Carambole / Snooker » : `/calendrier/` et `/calendrier/snooker/`. Il reste sous l'en-tête quand
la page défile, car le calendrier de carambole s'ouvre sur le mois en cours.

- **Source** : la page CueScore de la ligue (https://cuescore.com/normandie). L'agenda Google de la page Snooker porte une
  adresse d'agenda importé : il recopie sans doute lui-même CueScore.
- **Lecture** (`plugins/lnb-core/includes/snooker.php`) : une page par heure, la liste toutes les six heures, puis la fiche de
  chaque tournoi à venir pour son club. Sont gardés le nom, les jours, le club et l'adresse ; jamais les joueurs, que la fiche
  nomme.
- **Si CueScore ne répond pas** ou change sa page : la dernière liste reste, et le tableau de bord le signale après un jour.
  CueScore n'offre pas de fichier fait pour cela : c'est sa page qui est lue.

## Messages échangés

Le cadre dit (`lnb: 'calendar'`) : `height`, sa hauteur ; `view`, `detail` et `filters`, la vue affichée, si une date est
ouverte et le nombre de filtres ; `scroll` et `opening`, où amener la page ; `panel`, si un panneau est ouvert ; `failed`,
si les dates n'ont pas pu être lues.

Le site dit (`lnb: 'site'`) : `top` et `height`, la partie du cadre visible sous l'en-tête ; `filter`, quand on appuie sur
« Filtrer » (la barre, sur téléphone, appartient au site).

L'outil n'a pas à autoriser le site : il accepte d'être affiché dans un cadre. S'il reçoit un jour un en-tête
`X-Frame-Options` ou `frame-ancestors`, y ajouter l'adresse du site.
