import { __ } from '@wordpress/i18n';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';

/**
 * Editor-only Inspector panel for toggling sample preview data.
 *
 * @param {Object}   props                      Component props.
 * @param {boolean}  props.previewSampleData    Current preview toggle value.
 * @param {Function} props.setPreviewSampleData State setter.
 * @return {JSX.Element} Inspector panel.
 */
export function WrcPreviewPanel( {
	previewSampleData,
	setPreviewSampleData,
} ) {
	return (
		<PanelBody
			title={ __( 'Editor Preview', 'wp-referral-code' ) }
			initialOpen={ false }
		>
			<ToggleControl
				label={ __( 'Preview with sample data', 'wp-referral-code' ) }
				help={ __(
					'Shows realistic placeholder data in the editor only. Never displayed on the live site.',
					'wp-referral-code'
				) }
				checked={ previewSampleData }
				onChange={ setPreviewSampleData }
			/>
		</PanelBody>
	);
}

/**
 * Shared Inspector panel for logged-out visitor fallback message.
 *
 * @param {Object}   props                  Component props.
 * @param {string}   props.loggedOutMessage Current fallback message.
 * @param {Function} props.onChange         Attribute update handler.
 * @param {string}   props.help             Optional custom help text.
 * @return {JSX.Element} Inspector panel.
 */
export function WrcLoggedOutPanel( { loggedOutMessage, onChange, help } ) {
	return (
		<PanelBody
			title={ __( 'Logged-Out Visitors', 'wp-referral-code' ) }
			initialOpen={ false }
		>
			<TextControl
				label={ __( 'Logged-out message', 'wp-referral-code' ) }
				help={
					help ||
					__(
						'Optional message shown to visitors who are not logged in. Leave empty to hide the block.',
						'wp-referral-code'
					)
				}
				value={ loggedOutMessage || '' }
				onChange={ onChange }
			/>
		</PanelBody>
	);
}
