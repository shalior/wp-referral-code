import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	AlignmentToolbar,
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import WrcServerSidePreview from '../shared/block-preview';
import { WrcLoggedOutPanel, WrcPreviewPanel } from '../shared/preview-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		prefix,
		suffix,
		tag,
		copyOnClick,
		copiedText,
		textAlign,
		loggedOutMessage,
	} = attributes;

	const [ previewSampleData, setPreviewSampleData ] = useState( false );

	const blockProps = useBlockProps( {
		className: textAlign ? `has-text-align-${ textAlign }` : undefined,
	} );

	return (
		<>
			<BlockControls>
				<AlignmentToolbar
					value={ textAlign }
					onChange={ ( nextAlign ) =>
						setAttributes( { textAlign: nextAlign || '' } )
					}
				/>
			</BlockControls>

			<InspectorControls>
				<PanelBody
					title={ __( 'Display Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Prefix text', 'wp-referral-code' ) }
						help={ __(
							'Optional text shown before the referral code.',
							'wp-referral-code'
						) }
						value={ prefix }
						onChange={ ( value ) =>
							setAttributes( { prefix: value } )
						}
					/>
					<TextControl
						label={ __( 'Suffix text', 'wp-referral-code' ) }
						help={ __(
							'Optional text shown after the referral code.',
							'wp-referral-code'
						) }
						value={ suffix }
						onChange={ ( value ) =>
							setAttributes( { suffix: value } )
						}
					/>
					<SelectControl
						label={ __( 'HTML Element', 'wp-referral-code' ) }
						value={ tag }
						options={ [
							{ label: '<span>', value: 'span' },
							{ label: '<p>', value: 'p' },
							{ label: '<div>', value: 'div' },
							{ label: '<code>', value: 'code' },
							{ label: '<strong>', value: 'strong' },
						] }
						onChange={ ( value ) =>
							setAttributes( { tag: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Click to copy', 'wp-referral-code' ) }
						help={ __(
							'Allow users to click their referral code to copy it to the clipboard.',
							'wp-referral-code'
						) }
						checked={ copyOnClick }
						onChange={ ( value ) =>
							setAttributes( { copyOnClick: value } )
						}
					/>
					{ copyOnClick && (
						<TextControl
							label={ __(
								'Copied feedback text',
								'wp-referral-code'
							) }
							placeholder={ __( 'Copied!', 'wp-referral-code' ) }
							value={ copiedText }
							onChange={ ( value ) =>
								setAttributes( { copiedText: value } )
							}
						/>
					) }
				</PanelBody>

				<WrcLoggedOutPanel
					loggedOutMessage={ loggedOutMessage }
					onChange={ ( value ) =>
						setAttributes( { loggedOutMessage: value } )
					}
				/>

				<WrcPreviewPanel
					previewSampleData={ previewSampleData }
					setPreviewSampleData={ setPreviewSampleData }
				/>
			</InspectorControls>

			<div { ...blockProps }>
				<WrcServerSidePreview
					block="wp-referral-code/ref-code"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
