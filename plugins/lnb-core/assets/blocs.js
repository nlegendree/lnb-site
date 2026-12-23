/**
 * Blocs de la ligue dans l'éditeur : leur rendu vient du serveur (includes/blocs.php), sans étape de build.
 */
( function ( { blocks, blockEditor, components, element, serverSideRender } ) {
	const { createElement: h } = element;
	const Rendu = serverSideRender.ServerSideRender || serverSideRender;

	Object.entries( window.lnbBlocs || {} ).forEach( ( [ nom, bloc ] ) => {
		blocks.registerBlockType( nom, {
			...bloc,
			apiVersion: 3,
			category: 'widgets',
			usesContext: [ 'lnb/club', 'lnb/stage' ].includes( nom ) ? [ 'postId', 'postType' ] : [],
			edit( { attributes, context } ) {
				const vide = () => h( components.Placeholder, { label: bloc.title, instructions: bloc.description } );
				return h(
					'div',
					blockEditor.useBlockProps(),
					h( components.Disabled, {}, h( Rendu, { block: nom, attributes, urlQueryArgs: context.postId ? { post_id: context.postId } : {}, EmptyResponsePlaceholder: vide } ) )
				);
			},
			save: () => null,
		} );
	} );
} )( window.wp );
