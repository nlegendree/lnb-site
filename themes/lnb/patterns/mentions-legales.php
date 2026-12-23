<?php
/**
 * Title: Mentions légales : contenu
 * Slug: lnb/mentions-legales
 * Categories: lnb
 * Description: Éditeur, hébergeur, données personnelles.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Éditeur du site', 'lnb' ) ),
	lnb_texte( __( 'Ligue de Normandie de Billard, association régie par la loi du 1er juillet 1901, instance régionale de la Fédération Française de Billard.', 'lnb' ) ),
	lnb_texte( lnb_a_confirmer( __( 'siège, numéro RNA et numéro SIRET', 'lnb' ) ) ),
	lnb_titre( __( 'Directeur de la publication', 'lnb' ), 3 ),
	lnb_texte( lnb_a_confirmer( __( 'nom et fonction', 'lnb' ) ) )
);
echo lnb_section(
	lnb_titre( __( 'Hébergeur', 'lnb' ) ),
	lnb_texte( __( 'OVH SAS, 2 rue Kellermann, 59100 Roubaix, France.', 'lnb' ) )
);
echo lnb_section(
	lnb_titre( __( 'Données personnelles', 'lnb' ), 2, 'donnees' ),
	lnb_texte( __( 'Le formulaire de contact demande un nom, une adresse e-mail et un message. Ils servent uniquement à répondre, et sont effacés au plus tard trois ans après.', 'lnb' ) ),
	lnb_texte( __( 'L’inscription à un stage demande un nom, un club et une adresse e-mail. Le nom et le club sont affichés sur la page du stage jusqu’à sa fin ; l’adresse sert seulement à écrire au sujet du stage. La ligue note aussi le règlement, sans l’afficher. Tout est effacé trois mois après. Pour masquer un nom, il suffit de le demander.', 'lnb' ) ),
	lnb_texte( __( 'L’agenda, les plans et les vidéos d’autres sites ne sont chargés qu’avec votre accord : ', 'lnb' ) . '<a href="' . esc_url( lnb_url( 'cookies' ) ) . '">' . __( 'voir la politique de cookies', 'lnb' ) . '</a>' ),
	lnb_texte( __( 'Pour voir, corriger ou effacer vos données, écrivez à la ligue par ', 'lnb' ) . '<a href="' . esc_url( lnb_url_contact( 'Données personnelles' ) ) . '">' . __( 'la page Contact', 'lnb' ) . '</a>' ),
	lnb_texte( __( 'En cas de désaccord, vous pouvez saisir la CNIL (www.cnil.fr).', 'lnb' ) )
);
echo lnb_section(
	lnb_titre( __( 'Textes et photos', 'lnb' ) ),
	lnb_texte( __( 'Ils appartiennent à la ligue ou à leurs auteurs. Une personne photographiée peut demander le retrait de sa photo, par la même page.', 'lnb' ) ),
	lnb_texte( __( 'Photos des bandeaux : ligue et clubs de Normandie, Fédération Française de Billard, Confédération Européenne de Billard (Helga Ackermann, Touch-PR), Union Mondiale de Billard (Five&amp;Six).', 'lnb' ) )
);
