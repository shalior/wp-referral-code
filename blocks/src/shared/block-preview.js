import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

const BLOCK_SUPPORT_KEYS = [
	'style',
	'className',
	'align',
	'backgroundColor',
	'textColor',
	'gradient',
	'fontSize',
	'fontFamily',
	'borderColor',
	'anchor',
];

/**
 * Strips core block-support styling attributes before forwarding attributes to
 * ServerSideRender so useBlockProps() applies them once without doubling styles.
 *
 * @param {Object}  props                   Component props.
 * @param {string}  props.block             Block name.
 * @param {Object}  props.attributes        Block attributes.
 * @param {boolean} props.previewSampleData Local editor-only preview flag.
 * @return {JSX.Element} Rendered preview.
 */
export default function WrcServerSidePreview( {
	block,
	attributes,
	previewSampleData = false,
} ) {
	const filteredAttributes = {};

	Object.keys( attributes ).forEach( ( key ) => {
		if ( ! BLOCK_SUPPORT_KEYS.includes( key ) ) {
			filteredAttributes[ key ] = attributes[ key ];
		}
	} );

	filteredAttributes.previewSampleData = Boolean( previewSampleData );

	return (
		<Disabled>
			<ServerSideRender
				block={ block }
				attributes={ filteredAttributes }
			/>
		</Disabled>
	);
}
