# Site de la Ligue de Normandie de Billard

Le futur site de [billardnormandie.fr](https://billardnormandie.fr/) : un thème WordPress (**LNB**) et une petite
extension (**LNB Core**), à installer sur le site actuel. Travail en cours, rien n'est encore en ligne.

## Voir l'aperçu

Les liens s'ouvrent dans le navigateur, sans rien installer, en une quinzaine de secondes (une trentaine pour le webmestre). Rien de ce qu'on y fait n'est
enregistré.

**Pour la ligue** : le site comme un internaute le verra. C'est le lien à partager.

<!-- apercu-visiteur -->
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nlegendree/lnb-site/claude/project-thread-sqysnk/playground/apercu-visiteur.json&mode=seamless&storage=temp
<!-- /apercu-visiteur -->

**Pour la personne qui met le site à jour** : l'administration simplifiée ([mode d'emploi](docs/guide-de-la-redaction.md)).

<!-- apercu-redaction -->
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nlegendree/lnb-site/claude/project-thread-sqysnk/playground/apercu-redaction.json
<!-- /apercu-redaction -->

**Pour le webmestre** : le même site, avec l'administration de WordPress.

<!-- apercu -->
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nlegendree/lnb-site/claude/project-thread-sqysnk/playground/blueprint.json
<!-- /apercu -->

Le **design system** (couleurs, boutons, cartes, listes) se voit à l'adresse `/design-system/` de l'aperçu.

Si l'aperçu ne s'ouvre pas : essayer dans une fenêtre de navigation privée, puis sans bloqueur de publicité. Après une
modification, l'ancienne version peut rester cinq minutes.

## Les documents

| Document | Ce qu'on y trouve |
|---|---|
| [Règles du projet](CLAUDE.md) | Contraintes techniques, choix, données à ne jamais publier |
| [Adresses des pages](docs/adresses-des-pages.md) | Les nouvelles adresses, les pages retirées, les redirections |
| [Mettre le site à jour](docs/guide-de-la-redaction.md) | Mode d'emploi pour la personne qui tient le site |
| [Mise en production](docs/mise-en-production.md) | Ce qu'il faudra faire une fois les accès obtenus |
| [Connexion unique](docs/connexion-unique.md) | Un seul compte pour WordPress et l'espace ligue : essai et réglages |

## Le dépôt

```
themes/lnb/          Thème enfant de Twenty Twenty-Five (thème à blocs, sans étape de build)
plugins/lnb-core/    Extension : clubs, stages et inscriptions, prochaines dates du calendrier, infos de la ligue, redirections
playground/          Aperçu : blueprints, contenu trié (content.xml, généré), clubs, images à la une
tools/               Export et tri du site actuel, relevé des clubs, aperçu local, fichiers ZIP
docs/                Documentation
```

Travailler en local (Node 22 ou plus) :

```
node tools/playground/local.mjs          # le site sur http://localhost:9400, avec les fichiers du dossier
node tools/playground/instantane.mjs     # refait le site tout prêt des liens à partager, avant chaque envoi
node tools/playground/set-branch.mjs     # sur une nouvelle branche : fait pointer l'aperçu sur elle
tools/paquets.sh                         # les deux ZIP à téléverser dans WordPress
```

Refaire le contenu depuis le site actuel : `node tools/export/export.mjs`, puis `node tools/export/to-wxr.mjs`.
Refaire la liste des clubs depuis le site de la fédération : `node tools/clubs/relever.mjs`.
