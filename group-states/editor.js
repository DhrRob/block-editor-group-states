/**
 * Extend the native CSS compiler for Group's container and descendant styles.
 * This function is inserted into the core bundle alongside its state compiler.
 */
function ibrainsGroupStateCSS( style, options, compile, config ) {
	const { name, baseSelector, state, ibrainsGroupPreview } = options;
	if ( name !== 'core/group' || ( ! state && ! ibrainsGroupPreview ) ) {
		return compile( style, options );
	}

	const selector = baseSelector + ( config.states[ state ] ?? '' );
	const compileFor = ( styles, target ) =>
		compile( styles, { ...options, baseSelector: target, state: '' } );
	const rules = [ compileFor( style, selector ) ];

	for ( const [ element, target ] of Object.entries( config.elements ) ) {
		const elementStyle = style?.elements?.[ element ];
		if ( ! elementStyle ) {
			continue;
		}

		// :is() keeps each core element selector scoped to this Group.
		rules.push( compileFor( elementStyle, `${ selector } :is(${ target })` ) );
		if ( element === 'link' && elementStyle[ ':hover' ] ) {
			rules.push(
				compileFor( elementStyle[ ':hover' ], `${ selector } :is(${ target }):hover` )
			);
		}
	}

	const gap = style?.spacing?.blockGap;
	const row = gap?.top ?? ( typeof gap === 'object' ? undefined : gap );
	const column = gap?.left ?? ( typeof gap === 'object' ? undefined : gap );
	const gapValue = ( value ) =>
		typeof value === 'string' || typeof value === 'number'
			? wp.styleEngine.getCSSValueFromRawStyle( String( value ) )
			: '';

	for ( const [ property, value ] of [
		[ 'row-gap', gapValue( row ) ],
		[ 'column-gap', gapValue( column ) ],
	] ) {
		if ( ! value || ! CSS.supports( property, value ) ) {
			continue;
		}

		rules.push( `${ selector }${ config.gapLayouts } { ${ property }: ${ value } !important; }` );
		if ( property === 'row-gap' ) {
			rules.push( `${ selector }${ config.gapMargins } { margin-block-start: ${ value } !important; }` );
		}
	}

	return rules.filter( Boolean ).join( '\n' ) || undefined;
}
