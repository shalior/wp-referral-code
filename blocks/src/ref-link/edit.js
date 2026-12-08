import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	AlignmentToolbar,
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import WrcServerSidePreview from '../shared/block-preview';
import { WrcLoggedOutPanel, WrcPreviewPanel } from '../shared/preview-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		asLink,
		linkText,
		openInNewTab,
		prefix,
		suffix,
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
					title={ __( 'Link Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<ToggleControl
						label={ __(
							'Render as clickable link',
							'wp-referral-code'
						) }
						help={ __(
							'Turn off to display the referral URL as plain text.',
							'wp-referral-code'
						) }
						checked={ asLink }
						onChange={ ( value ) =>
							setAttributes( { asLink: value } )
						}
					/>
					{ asLink && (
						<>
							<TextControl
								label={ __(
									'Custom link text',
									'wp-referral-code'
								) }
								help={ __(
									'Leave empty to display the full referral URL.',
									'wp-referral-code'
								) }
								value={ linkText }
								onChange={ ( value ) =>
									setAttributes( { linkText: value } )
								}
							/>
							<ToggleControl
								label={ __(
									'Open in new tab',
									'wp-referral-code'
								) }
								checked={ openInNewTab }
								onChange={ ( value ) =>
									setAttributes( { openInNewTab: value } )
								}
							/>
						</>
					) }
					<TextControl
						label={ __( 'Prefix text', 'wp-referral-code' ) }
						value={ prefix }
						onChange={ ( value ) =>
							setAttributes( { prefix: value } )
						}
					/>
					<TextControl
						label={ __( 'Suffix text', 'wp-referral-code' ) }
						value={ suffix }
						onChange={ ( value ) =>
							setAttributes( { suffix: value } )
						}
					/>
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
					block="wp-referral-code/ref-link"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
