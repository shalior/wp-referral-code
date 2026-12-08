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
import { WrcPreviewPanel } from '../shared/preview-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		limit,
		displayField,
		showRank,
		showAvatar,
		avatarSize,
		showHeader,
		rankHeading,
		userHeading,
		countHeading,
		isStriped,
		emptyMessage,
		showToGuests,
		loggedOutMessage,
	} = attributes;

	const [ previewSampleData, setPreviewSampleData ] = useState( false );
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Leaderboard Settings', 'wp-referral-code' ) }
					initialOpen={ true }
				>
					<RangeControl
						label={ __(
							'Number of users to show',
							'wp-referral-code'
						) }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value || 10 } )
						}
						min={ 1 }
						max={ 50 }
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
						] }
						onChange={ ( value ) =>
							setAttributes( { displayField: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show rank column', 'wp-referral-code' ) }
						checked={ showRank }
						onChange={ ( value ) =>
							setAttributes( { showRank: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show user avatar', 'wp-referral-code' ) }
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
						label={ __( 'Striped rows', 'wp-referral-code' ) }
						checked={ isStriped }
						onChange={ ( value ) =>
							setAttributes( { isStriped: value } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Table Headers', 'wp-referral-code' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __( 'Show table header', 'wp-referral-code' ) }
						checked={ showHeader }
						onChange={ ( value ) =>
							setAttributes( { showHeader: value } )
						}
					/>
					{ showHeader && (
						<>
							{ showRank && (
								<TextControl
									label={ __(
										'Rank column heading',
										'wp-referral-code'
									) }
									placeholder="#"
									value={ rankHeading }
									onChange={ ( value ) =>
										setAttributes( { rankHeading: value } )
									}
								/>
							) }
							<TextControl
								label={ __(
									'User column heading',
									'wp-referral-code'
								) }
								placeholder={ __( 'User', 'wp-referral-code' ) }
								value={ userHeading }
								onChange={ ( value ) =>
									setAttributes( { userHeading: value } )
								}
							/>
							<TextControl
								label={ __(
									'Count column heading',
									'wp-referral-code'
								) }
								placeholder={ __(
									'Count',
									'wp-referral-code'
								) }
								value={ countHeading }
								onChange={ ( value ) =>
									setAttributes( { countHeading: value } )
								}
							/>
						</>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Visibility & Messages', 'wp-referral-code' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __(
							'Visible to logged-out visitors',
							'wp-referral-code'
						) }
						checked={ showToGuests }
						onChange={ ( value ) =>
							setAttributes( { showToGuests: value } )
						}
					/>
					{ ! showToGuests && (
						<TextControl
							label={ __(
								'Logged-out message',
								'wp-referral-code'
							) }
							help={ __(
								'Optional message shown to visitors who are not logged in.',
								'wp-referral-code'
							) }
							value={ loggedOutMessage }
							onChange={ ( value ) =>
								setAttributes( { loggedOutMessage: value } )
							}
						/>
					) }
					<TextControl
						label={ __(
							'Empty leaderboard message',
							'wp-referral-code'
						) }
						placeholder={ __(
							'No Referrals yet! be the first one.',
							'wp-referral-code'
						) }
						value={ emptyMessage }
						onChange={ ( value ) =>
							setAttributes( { emptyMessage: value } )
						}
					/>
				</PanelBody>

				<WrcPreviewPanel
					previewSampleData={ previewSampleData }
					setPreviewSampleData={ setPreviewSampleData }
				/>
			</InspectorControls>

			<div { ...blockProps }>
				<WrcServerSidePreview
					block="wp-referral-code/most-referring-users"
					attributes={ attributes }
					previewSampleData={ previewSampleData }
				/>
			</div>
		</>
	);
}
