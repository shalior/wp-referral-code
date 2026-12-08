const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const wpScriptsDir = path.dirname(
	require.resolve( '@wordpress/scripts/package.json' )
);
const babelPresetDir = path.dirname(
	require.resolve( '@wordpress/babel-preset-default/package.json', {
		paths: [ wpScriptsDir ],
	} )
);
const transformReactJsx = require.resolve(
	'@babel/plugin-transform-react-jsx',
	{
		paths: [ babelPresetDir, wpScriptsDir ],
	}
);

/**
 * Override Babel JSX transform to classic wp.element.createElement so compiled
 * blocks do not depend on `react-jsx-runtime` (introduced in WordPress 6.6),
 * maintaining full WordPress 6.0+ compatibility.
 */
const rules = defaultConfig.module.rules.map( ( rule ) => {
	if ( ! Array.isArray( rule.use ) ) {
		return rule;
	}

	const usesBabel = rule.use.some(
		( loader ) =>
			typeof loader === 'object' &&
			loader.loader &&
			loader.loader.includes( 'babel-loader' )
	);

	if ( ! usesBabel ) {
		return rule;
	}

	return {
		...rule,
		use: rule.use.map( ( loader ) => {
			if (
				typeof loader !== 'object' ||
				! loader.loader ||
				! loader.loader.includes( 'babel-loader' )
			) {
				return loader;
			}

			return {
				...loader,
				options: {
					...loader.options,
					plugins: [
						...( loader.options?.plugins || [] ),
						[
							transformReactJsx,
							{
								runtime: 'classic',
								pragma: 'wp.element.createElement',
								pragmaFrag: 'wp.element.Fragment',
							},
						],
					],
				},
			};
		} ),
	};
} );

module.exports = {
	...defaultConfig,
	module: {
		...defaultConfig.module,
		rules,
	},
};
