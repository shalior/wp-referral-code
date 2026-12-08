import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	AlignmentToolbar,
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import WrcServerSidePreview from '../shared/block-preview';
import { WrcLoggedOutPanel, WrcPreviewPanel } from '../shared/preview-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		prefix,
		suffix,
		singularLabel,
		pluralLabel,
		zeroText,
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
					title={ __( 'Formatting Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Prefix text', 'wp-referral-code' ) }
						placeholder={ __(
							'e.g. Invited users: ',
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
							'Used when singular/plural labels are not set.',
							'wp-referral-code'
						) }
						value={ suffix }
						onChange={ ( value ) =>
							setAttributes( { suffix: value } )
						}
					/>
					<TextControl
						label={ __( 'Singular label', 'wp-referral-code' ) }
						placeholder={ __( ' referral', 'wp-referral-code' ) }
						help={ __(
							'Appended when the count is exactly 1.',
							'wp-referral-code'
						) }
						value={ singularLabel }
						onChange={ ( value ) =>
							setAttributes( { singularLabel: value } )
						}
					/>
					<TextControl
						label={ __( 'Plural label', 'wp-referral-code' ) }
						placeholder={ __( ' referrals', 'wp-referral-code' ) }
						help={ __(
							'Appended when the count is 0 or more than 1.',
							'wp-referral-code'
						) }
						value={ pluralLabel }
						onChange={ ( value ) =>
							setAttributes( { pluralLabel: value } )
						}
					/>
					<TextControl
						label={ __( 'Zero count text', 'wp-referral-code' ) }
						placeholder={ __(
							'e.g. No referrals yet',
							'wp-referral-code'
						) }
						help={ __(
							'Optional text shown instead of 0 when the user has no referrals.',
							'wp-referral-code'
						) }
						value={ zeroText }
						onChange={ ( value ) =>
							setAttributes( { zeroText: value } )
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
					block="wp-referral-code/invited-count"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
