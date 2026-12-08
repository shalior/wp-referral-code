import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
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
		listStyle,
		displayField,
		showAvatar,
		avatarSize,
		showDate,
		limit,
		order,
		emptyMessage,
		loggedOutMessage,
	} = attributes;

	const [ previewSampleData, setPreviewSampleData ] = useState( false );
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'List Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'List type', 'wp-referral-code' ) }
						value={ listStyle }
						options={ [
							{
								label: __(
									'Unordered list (bullets)',
									'wp-referral-code'
								),
								value: 'ul',
							},
							{
								label: __(
									'Ordered list (numbers)',
									'wp-referral-code'
								),
								value: 'ol',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { listStyle: value } )
						}
					/>
					<SelectControl
						label={ __( 'User display field', 'wp-referral-code' ) }
						value={ displayField }
						options={ [
							{
								label: __( 'Username', 'wp-referral-code' ),
								value: 'user_login',
							},
							{
								label: __( 'Display name', 'wp-referral-code' ),
								value: 'display_name',
							},
							{
								label: __( 'First name', 'wp-referral-code' ),
								value: 'first_name',
							},
							{
								label: __( 'Nicename', 'wp-referral-code' ),
								value: 'user_nicename',
							},
							{
								label: __( 'Email', 'wp-referral-code' ),
								value: 'user_email',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { displayField: value } )
						}
					/>
					<SelectControl
						label={ __( 'Order', 'wp-referral-code' ) }
						value={ order }
						options={ [
							{
								label: __( 'Oldest first', 'wp-referral-code' ),
								value: 'asc',
							},
							{
								label: __( 'Newest first', 'wp-referral-code' ),
								value: 'desc',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { order: value } )
						}
					/>
					<RangeControl
						label={ __( 'Maximum users', 'wp-referral-code' ) }
						help={ __(
							'Set to 0 to display all invited users.',
							'wp-referral-code'
						) }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value || 0 } )
						}
						min={ 0 }
						max={ 100 }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Item Display', 'wp-referral-code' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __( 'Show avatar', 'wp-referral-code' ) }
						checked={ showAvatar }
						onChange={ ( value ) =>
							setAttributes( { showAvatar: value } )
						}
					/>
					{ showAvatar && (
						<RangeControl
							label={ __(
								'Avatar size (px)',
								'wp-referral-code'
							) }
							value={ avatarSize }
							onChange={ ( value ) =>
								setAttributes( { avatarSize: value || 32 } )
							}
							min={ 16 }
							max={ 96 }
						/>
					) }
					<ToggleControl
						label={ __(
							'Show registration date',
							'wp-referral-code'
						) }
						checked={ showDate }
						onChange={ ( value ) =>
							setAttributes( { showDate: value } )
						}
					/>
					<TextControl
						label={ __( 'Empty list message', 'wp-referral-code' ) }
						placeholder={ __(
							'You have invited no one yet!',
							'wp-referral-code'
						) }
						value={ emptyMessage }
						onChange={ ( value ) =>
							setAttributes( { emptyMessage: value } )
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
					block="wp-referral-code/invited-list"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
