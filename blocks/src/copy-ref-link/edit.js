import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	InspectorControls,
	PanelColorSettings,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import WrcServerSidePreview from '../shared/block-preview';
import { WrcLoggedOutPanel, WrcPreviewPanel } from '../shared/preview-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		copyTarget,
		label,
		buttonText,
		showIcon,
		copiedText,
		buttonPosition,
		buttonBgColor,
		buttonTextColor,
		inputBgColor,
		inputTextColor,
		borderRadius,
		loggedOutMessage,
	} = attributes;

	const [ previewSampleData, setPreviewSampleData ] = useState( false );
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Copy Box Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Value to copy', 'wp-referral-code' ) }
						value={ copyTarget }
						options={ [
							{
								label: __(
									'Full referral link',
									'wp-referral-code'
								),
								value: 'ref_link',
							},
							{
								label: __(
									'Referral code only',
									'wp-referral-code'
								),
								value: 'ref_code',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { copyTarget: value } )
						}
					/>
					<TextControl
						label={ __( 'Field label', 'wp-referral-code' ) }
						placeholder={ __(
							'e.g. Share your referral link',
							'wp-referral-code'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
					<TextControl
						label={ __( 'Button text', 'wp-referral-code' ) }
						help={ __(
							'Optional label next to (or instead of) the copy icon.',
							'wp-referral-code'
						) }
						placeholder={ __( 'e.g. Copy', 'wp-referral-code' ) }
						value={ buttonText }
						onChange={ ( value ) =>
							setAttributes( { buttonText: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show copy icon', 'wp-referral-code' ) }
						checked={ showIcon }
						onChange={ ( value ) =>
							setAttributes( { showIcon: value } )
						}
					/>
					<SelectControl
						label={ __( 'Button position', 'wp-referral-code' ) }
						value={ buttonPosition }
						options={ [
							{
								label: __( 'Right', 'wp-referral-code' ),
								value: 'right',
							},
							{
								label: __( 'Left', 'wp-referral-code' ),
								value: 'left',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { buttonPosition: value } )
						}
					/>
					<TextControl
						label={ __(
							'Copied tooltip text',
							'wp-referral-code'
						) }
						placeholder={ __( 'Copied!', 'wp-referral-code' ) }
						value={ copiedText }
						onChange={ ( value ) =>
							setAttributes( { copiedText: value } )
						}
					/>
				</PanelBody>

				<PanelColorSettings
					title={ __( 'Box Colors', 'wp-referral-code' ) }
					initialOpen={ false }
					colorSettings={ [
						{
							value: buttonBgColor,
							onChange: ( value ) =>
								setAttributes( { buttonBgColor: value || '' } ),
							label: __(
								'Button background',
								'wp-referral-code'
							),
						},
						{
							value: buttonTextColor,
							onChange: ( value ) =>
								setAttributes( {
									buttonTextColor: value || '',
								} ),
							label: __( 'Button text/icon', 'wp-referral-code' ),
						},
						{
							value: inputBgColor,
							onChange: ( value ) =>
								setAttributes( { inputBgColor: value || '' } ),
							label: __( 'Input background', 'wp-referral-code' ),
						},
						{
							value: inputTextColor,
							onChange: ( value ) =>
								setAttributes( {
									inputTextColor: value || '',
								} ),
							label: __( 'Input text', 'wp-referral-code' ),
						},
					] }
				/>

				<PanelBody
					title={ __( 'Box Shape', 'wp-referral-code' ) }
					initialOpen={ false }
				>
					<RangeControl
						label={ __( 'Border radius (px)', 'wp-referral-code' ) }
						value={ borderRadius }
						onChange={ ( value ) =>
							setAttributes( {
								borderRadius:
									typeof value === 'number' ? value : 3,
							} )
						}
						min={ 0 }
						max={ 32 }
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
					block="wp-referral-code/copy-ref-link"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
