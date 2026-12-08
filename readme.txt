=== WP Referral Code ===
Contributors: shalior
Tags: referral marketing, refer, referral, affiliate, affiliate marketing
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin brings referral marketing to your WordPress website. It's dead simple, fast, customizable, and it's all free!

== Description ==
WP Referral Code is a WordPress plugin that helps you generate a unique referral code for each of your users, enabling you to start your own version of referral marketing. Upon user registration, the plugin captures the refer code automatically. Additionally, WP Referral Code provides a user-friendly "copy refer link box" that allows users to easily copy and share their referral link.

This plugin is dependent only on the WordPress core and can be used with all other plugins. However, the logic after successful referral registration is up to you. To help with this, two important hooks are provided. For more information on how to use them, please refer to the plugin documentation, which can be found on the plugin website [Documentation](http://shalior.ir/wp-referral-code "Shalior").

Six dedicated **Block Editor (Gutenberg) blocks** (under the **WP Referral Code** category) and matching **shortcodes** are available so you can place and customize referral widgets anywhere on your site:

* **Copy Referral Link** (`wp-referral-code/copy-ref-link` / `[wp-referral-code var="copy_ref_link"]`)
* **Referral Code** (`wp-referral-code/ref-code` / `[wp-referral-code var="ref_code"]`)
* **Referral Link** (`wp-referral-code/ref-link` / `[wp-referral-code var="ref_link"]`)
* **Invited Users Count** (`wp-referral-code/invited-count` / `[wp-referral-code var="invited_count"]`)
* **Invited Users List** (`wp-referral-code/invited-list` / `[wp-referral-code var="invited_list"]`)
* **Top Referring Users** (`wp-referral-code/most-referring-users` / `[wp-referral-code var="most_referring_users"]`)

A full reference of shortcodes, attributes, and block equivalents is available in the plugin settings page.

All information related to the referral status of a user can be found on the user edit and profile pages (Dashboard -> Users -> select a user or Your Profile). Here, you can view how many users the user has invited and who they were referred by.

= Source Code =
Unminified source code for the compiled Block Editor JavaScript bundles (`blocks/build/`) and admin script (`admin/js/main.min.js`) is publicly available on GitHub at [github.com/shalior/wp-referral-code](https://github.com/shalior/wp-referral-code) (`blocks/src/` and `admin/js/`). Assets can be rebuilt with `npm install && npm run build`.

== Installation ==
1. Upload the plugin files to `/wp-content/plugins/wp-referral-code`, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Configure the options under **Referral Code** in the WordPress admin menu. Referral codes are generated automatically for each user on demand.

== Screenshots ==
1. Copy Referral Link block and shortcode example
2. WP Referral Code settings page
3. Available shortcodes and Block Editor blocks
4. Managing referrals on the User edit screen

== Changelog ==

= 2.0.0 =
* Drop support for PHP 5.6 and WordPress versions below 6.0 (now requires PHP 7.4+ and WordPress 6.0+)
* Add 6 dynamic Gutenberg editor blocks under the "WP Referral Code" category with live preview, sample-data preview toggle, and native styling/Inspector controls
* Refactor shortcode and block rendering into a shared renderer and add backward-compatible customization options to all shortcodes
* Stop generating referral codes for all users on plugin activation (codes are now generated lazily on demand)
* Show referral information on user profile pages (`profile.php`) in addition to user edit pages (`user-edit.php`)
* Centralize plugin options and user meta key constants without breaking existing data or hooks
* Harden AJAX handlers with capability checks and proper user existence validation
* Fix users table invite count sorting, multi-instance copy link tooltips, shortcode empty-attribute/HTML table markup, and referral relation deletion cleanup

= 1.4.12 =
* minor fix to ensure default options are used

= 1.4.11 =
* Add an option to hide referral info in users table
* Make referral counts sortable in users table

= 1.4.10 =
* UI enhancements.

= 1.4.9 =
* Update styles to support more themes.

= 1.4.7 =
* Redesign copy link box, fix minor bugs.

= 1.4.6 =
* Minor fix to remove spaces around refer link in copy ref link box

= 1.4.5 =
* Fix: Make more statements translatable.
* Document: Add new shortcode to shortcodes list.

= 1.4.4 =
* Feature: New shortcode [wp-referral-code var="most_referring_users"] shows users with most referring

= 1.4.3 =
* Fixed: Prevent submitting himself and already referred user.

= 1.4.2 =
* Minor bug fix, correctly loading styles.

= 1.4.1 =
* Add support for PHP 8.*

= 1.4.0 =
* You can now manually add referral relation for users.
* Check user edit page (Wordpress admin -> users -> select a user -> scroll down) to see the new Add button.

= 1.3.2 =
* General fixes and refactors

= 1.3.1 =
* Fix a bug related to updating/setting custom refer codes

= 1.3.0 =
* new feature which allows setting custom refer code for users, See the new filed in edit user page

= 1.2.1 =
* show referral data in users table

= 1.2.0 =
* new feature to remove referral relation in user edit admin page

= 1.1.1 =
* update tested up to version: 5.7
* fix copy box shortcode not rendering in some page builders.

= 1.1.0 =
* New option to set ref code expiration time
* New shortcode to show invited users list in frontend. new hooks to customize list's look.
* New important filter to modify ref code on registration ('wp_referral_code_new_user_ref_code') which makes it possible to capture possible refer code value from registration form or other sources.
* minor bug fixes and performance improvements
* -Many thanks to Stefano (@sdotb) for testing and reviewing plugin

= 1.0.2 =
* this update ensures values in the invited users list are unique.

= 1.0.1 =
* This minor update includes code improvements and some new hooks to make the plugin easier to extend by developers. no breaking changes.
* add new filter 'wp_referral_code_validate_submission' to control wheter refer data should be submited to database.
* new helper function 'wp_referral_code_add_user_to_referrer_invite_list($user_id, $referrer_id)'

= 1.0.0 =
* First version
