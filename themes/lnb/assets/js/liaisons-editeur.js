/**
 * Bandeau des pages dans l'éditeur : la ligne sous le titre (liaison « lnb/chapeau ») montre l'extrait de la page,
 * en suivant les modifications en cours. Les boutons liés aux infos de la ligue (« lnb/infos ») montrent leur adresse.
 */
( function () {
	const blocks = window.wp && window.wp.blocks;
	if ( ! blocks || ! blocks.registerBlockBindingsSource ) {
		return;
	}
	blocks.registerBlockBindingsSource( {
		name: 'lnb/chapeau',
		usesContext: [ 'postId', 'postType' ],
		getValues( { select, context, bindings } ) {
			const page = context?.postId ? select( 'core' ).getEditedEntityRecord( 'postType', context.postType, context.postId ) : null;
			const extrait = 'string' === typeof page?.excerpt ? page.excerpt : '';
			return Object.fromEntries( Object.keys( bindings ).map( ( cle ) => [ cle, extrait ] ) );
		},
	} );
	blocks.registerBlockBindingsSource( {
		name: 'lnb/infos',
		getValues: ( { bindings } ) =>
			Object.fromEntries( Object.entries( bindings ).map( ( [ cle, { args } ] ) => [ cle, window.lnbInfos?.[ args?.cle ] || '' ] ) ),
	} );
} )();
