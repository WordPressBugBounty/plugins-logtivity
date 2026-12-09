=== Activity Logs, User Activity Tracking, Multisite Activity Log from PublishPress ===

Contributors: logtivity, stevejburge
Tags: activity log, user activity, audit log, event monitoring, logs
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 3.3.15
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

PublishPress Activity tracks user activity and site events across every WordPress site you maintain.

== Description ==

<strong>When you set up PublishPress Activity to monitor your WordPress sites, you can relax. We track everything that happens on the sites you maintain, and PublishPress Activity also sends you alerts for important events!</strong>

PublishPress Activity is a unified platform that tracks activity across all your WordPress sites. We record everything that happens, and then send you alerts for important events! You can install the PublishPress Activity plugin and then use our service to keep a close eye on everything that happens on your sites.

If you work with clients, they never have to know that you’re using PublishPress Activity. You can either show a white label version of the activity logs, or you can hide PublishPress Activity entirely.

### WordPress Activity Logs ###

PublishPress Activity provides the best activity logs for WordPress agencies. You can record all the user activity on your clients' sites. Then you can use the activity log data to send notifications to email or Slack. Plus, you can easily search and export the information. And you can turn the activity log data into beautiful, useful charts.

If you have customers on your clients' WordPress site, you’ll find PublishPress Activity to be invaluable. Because PublishPress Activity records all the important activity, you can see real customer journeys across the WordPress sites. This can be incredibly helpful for customer support: the activity log will show exactly what a user has done on your site.

To get started, simply install the PublishPress Activity plugin and then connect your site to [PublishPress Activity](https://activity.publishpress.com). You’ll immediately start to see the results.

[Click here to see more about activity logs](https://activity.publishpress.com/features/event-tracking/).

### Instant Alerts for WordPress Sites  ###

With PublishPress Activity alerts, you can keep an eye on all your clients’ sites. You can set up flexible alerts for single sites or all your clients’ sites.

These notifications can go directly to your email inbox or to Slack channels.

If you have many sites, you can set up global alerts. For example, even if you have 100 sites, you only need to configure the alert once.

One PublishPress Activity customer chooses to receive an email every time a plugin or theme is updated. Another WordPress agency has a Slack alert for every time an administrator logs in.

[Click here to see more about alerts](https://activity.publishpress.com/features/instant-alerts/).

### Charts from Your Activity Logs

PublishPress Activity is a WordPress activity log with a big difference. You can track all the activity on your clients’ sites, and you can also turn that information into beautiful and useful charts.

Displaying data in charts gives you a helpful and organized overview of your clients’ key metrics. You can use these charts to show logins, purchases, subscriptions, cancellations, downloads, or any other key events. If it happens in WordPress site, PublishPress Activity can turn it into a bar chart or a line chart.

You can also customize the date range for charts. Your charts have advanced date ranges, so you can zoom in to view any time period.

[Click here to see more about charts](https://activity.publishpress.com/features/customisable-reporting-dashboard/).

### Large Activity Log Exports ###

Normal WordPress activity plugins can not handle large amounts of data.

PublishPress Activity is able to handle exports for even the biggest WordPress sites! If your clients’ site uses PublishPress Activity, you can export millions and millions of logs.

In the image next to this text, you can see over a dozen CSV files. Each of these files is a PublishPress Activity export that contains 100,000 logs. This export has 13 files, so it’s over 1,300,000 million logs in total.

PublishPress Activity is the activity log solution for large WordPress sites!

[Click here to see more about log exports](https://activity.publishpress.com/features/large-exports/).

### View Activity Logs Inside WordPress ###

PublishPress Activity has a central dashboard where you can see the logs for all your clients’ WordPress sites.

Plus, you and your clients can also view and search the logs from inside each WordPress site.

The image on this screen shows what you’ll see inside WordPress after installing the PublishPress Activity plugin.

All of the activity log data is visible and searchable in the WordPress admin area. And if you want more information on any specific log entry, you can click the “View” button next to each log.

[Click here to see more about the WordPress integration](https://activity.publishpress.com/features/easy-wordpress-integration/).

### PublishPress Activity has a White Label Mode for Agencies ###

The most frequent users of PublishPress Activity are WordPress agencies and maintenance services who want to keep an eye on lots of websites.

Agencies and maintenance services often white label the services they use, and so we’ve made this possible for PublishPress Activity also.

There’s a “White Label Mode” in PublishPress Activity, so you can provide the smoothest experience possible for clients. You can remove all the references to PublishPress Activity from the WordPress admin area.

[Click here to see more about the White Label mode](https://activity.publishpress.com/features/white-label/).

### Join PublishPress Activity and Start Your Monitoring ###

> <strong>PublishPress Activity is a SaaS service</strong><br />
> You will need to create a PublishPress Activity account to store your activity logs and create alerts. <a href="https://app.publishpress.com/register" rel="friend" title="PublishPress Activity Registration">Click here to get started with PublishPress Activity!</a>

== Screenshots ==

1. The best activity log for WordPress sites
2. See your clients' site logs inside WordPress
3. Get alerts for all key WordPress events
4. Create charts from your activity logs
5. Export large data files from your activity logs

== Installation ==
#### From your WordPress dashboard
Visit 'Plugins > Add New'
Search for 'logtivity'
Activate PublishPress Activity from your Plugins page.

#### From WordPress.org
Download logtivity.
Upload the 'logtivity' directory to your '/wp-content/plugins/' directory, either through the UI (Plugins > Add new) or via SFTP or example.
Activate PublishPress Activity from your Plugins page.

#### Once Activated
Visit 'Tools > PublishPress Activity' to view the settings page.
Enter your PublishPress Activity API Key, configure your options and your event monitoring will start!

== Frequently Asked Questions ==

= What plugins does PublishPress Activity support? =

PublishPress Activity has some support for most WordPress plugins. If the plugin uses post types, we record when most post types are updated, created or deleted.

We currently have integrations with Easy Digital Downloads, Memberpress and Download Monitor. These integrations allow you to track things like Memberpress subscription creations, changes, or cancellations and also track when files are downloaded through Download Monitor.

We are working on more detailed event monitor support for some key plugins, including eCommerce plugins such as WooCommerce and Easy Digital Downloads.

Please contact us for specific details on any plugin that you are using.

= Can I log custom events? =

Yes, our user activity tracking plugin provides a flexible API to log and store custom events with PublishPress Activity. An example of logging a custom event is below. This example is recording information from Stripe.com for a customer:

`
Logtivity::log()
	->setAction('My Custom Action')
	->addMeta('Meta Label', $meta)
	->addMeta('Another Meta label', $someOtherMeta)
	->addUserMeta('Stripe Customer ID', $stripeCustomerId)
	->send();
`

[Click here to see more about custom activity logs](https://activity.publishpress.com/docs/custom-events/).

= What user activities does PublishPress Activity record? =

PublishPress Activity records all core WordPress actions. In addition to support for the WordPress core, PublishPress Activity records events for many plugins and themes.

[Click here to see more about what PublishPress Activity records](https://activity.publishpress.com/docs/what-logs/).

= Does PublishPress Activity have activity logs for WordPress user logins? =

It’s important to have an activity log on your WordPress site. You need user tracking because you need to know many people are visiting, making purchases, and logging in to your site. Yes, you can track visitors with Google Analytics, and you can track purchases with your payment gateway, but it’s harder to track WordPress-specific information such as log ins. Using PublishPress Activity, you can get an overview of who is logging in to your site, and how many people are logging in every day.

If PublishPress Activity is active on your site, you can go to the “Logs” screen and search for all the “User Logged in” events. You can use the search boxes to drill down for more specific user tracking information. For example, you can use the “Context” box to search for a particular user role. You can use this to search for all "Administrator" logins or all "Editor" logins.

You can also use the search option as a security log and look for nefarious patterns in the audit logs. For example, you can search by IP address to see if one person is using multiple logins. Or you can search by username to see if one account is being shared by different people.

[Click here to see more about activity logs for user logins](https://activity.publishpress.com/track-user-logins-wordpress/).

= Is PublishPress Activity a GDPR-compliant activity log? =

Yes, PublishPress Activity gives you complete control over the user tracking information recorded in the audit logs. You can choose your GDPR settings. You can decide to only log a profile link, user ID, username, IP address, or nothing at all.

* Inside your WordPress site, go to “PublishPress Activity” and then “Settings”.
* Under “User data”, turn off any detail you don't want PublishPress Activity to record.

Here's an overview of the key GDPR-compliant settings:

* Store User ID: Include the user's ID in each logged action.
* Store Profile Link: Include a link to the user's profile in each logged action.
* Store Username: Include the user's username in each logged action.
* Store IP Address: Include the user's IP address in each logged action.

[Click here for more about the GDPR and activity logs](https://activity.publishpress.com/docs/personal-data/).

= Can I disable all activity logs and only store custom logs? =

Yes! You can easily disable all event monitoring that this plugin provides so that you can only store the user tracking audit logs that matter to you manually. You can also disable built in logs on an individual basis via the filter example below:

`
add_action('wp_logtivity_instance', function($Logtivity_Logger) {

	if (strpos($Logtivity_Logger->action, 'Page was updated') !== false) {
		$Logtivity_Logger->stop();
	}

});
`
[Click here for more about disabling activity logs](https://activity.publishpress.com/docs/select-events/).

= Can I rename the activity logs? =

Yes, it is possible to rename the events that are stored in PublishPress Activity’s audit logs. For example, you can add this code to your site’s functions.php file. This code will result in an event “File Downloaded” being logged as “Resource Downloaded”.

`
add_action('wp_logtivity_instance', function($Logtivity_Logger) {
    if (strpos($Logtivity_Logger->action, 'File Downloaded') !== false) {
        $Logtivity_Logger->setAction('Resource Downloaded');
    }
});
`
[Click here for more about renaming activity logs](https://activity.publishpress.com/docs/rename-events/).

= Can I export the activity logs? =

Yes, PublishPress Activity makes it easy to export your user activity data into a CSV file. Follow these steps for your audit log export:

* To get started, visit the “Logs” area inside [https://app.publishpress.com](https://app.publishpress.com).
* You can either search for a specific result, or you can use export all your event monitoring logs.
* When you see the logs you want to export, click “Actions” and then “Export to CSV”.
* The PublishPress Activity dashboard will show you the following message: “Export scheduled”.
* When the export file is ready, PublishPress Activity will send you an email with a download link to the CSV file.

[Click here to see more about exporting activity logs](https://activity.publishpress.com/docs/export-data/).

= Can I send activity log notifications to Slack channels? =

Yes, You can use the PublishPress Activity dashboard to send alerts to your Slack account. Follow these steps to connect PublishPress Activity to a channel in your Slack account:

* In the PublishPress Activity dashboard, click on the name of your team.
* Click "Alert Channels".
* Check the "Slack" box.
* Enter the name of your Slack channel.
* Click the "Add Channel" button.
* You will now see a screen where Slack asks you to allow PublishPress Activity access. Click the "Allow" button.
* You will be redirected back to the PublishPress Activity dashboard.
* Any alert for this PublishPress Activity team will now be sent to your Slack account.

[Click here to see more about activity logs and Slack notifications](https://activity.publishpress.com/docs/slack/).

= How does PublishPress Activity compare to other activity log plugins? =

There are some good WordPress activity log plugins including WP Activity Log, WP User Activity, User Activity Log, Activity Log, WP Cerber, Jetpack activity log, User Activity Tracking and Log, WP Stream, Simple History, Aryo Activity Log and more.

PublishPress Activity is different from those plugins in several important ways:

* It is a hosted service, so you don't have to store all the data in your site's database. This can really slow down your site! PublishPress Activity allows you to store much more data, and export it more easily.
* Deeper integration with key plugins such as Easy Digital Downloads and MemberPress.
* Visualize your data with the PublishPress Activity dashboard's charts.

= How does PublishPress Activity compare to other management services? =

There are some hosted solutions such as ManageWP, MainWP, WPMU Dev, Jetpack, WP Umbrella, WP Remote, InfiniteWP, CMS Commander, iControlWP and more. PublishPress Activity is different because it is focused on more advanced tools for agencies. With PublishPress Activity you have very detailed activity logs. We're committed to building expert levels tools to help WordPress professionals.

= PublishPress Activity branding information =

PublishPress Activity is the official brand name. When writing about this activity plugin, please write it exactly as shown:

* PublishPress Activity (correct)
* Publishpress activity, Publishpress Activity, Publish Press Activity (all incorrect)

== Changelog ==

= 3.3.15 - 09 Dec 2026 =
  * Make the remaining admin text translatable, including the Register Site page, the connection status and the Settings link on the Plugins screen
  * Keep the same logs page address in White Label Mode, and redirect the old address
  * Use the custom plugin name as the menu label in White Label Mode, and hide the author, plugin site and View details links on the Plugins screen
  * Add the user's role to the User Created, User Logged In and User Logged Out logs
  * Log Role Changed, with the old and new roles, whenever a user's roles change: from the profile screen, the bulk action on the Users screen, the REST API, WP-CLI or another plugin. A role change is no longer part of User Updated, so an alert on User Updated that watches for role changes needs one on Role Changed as well
  * Fix role changes and new users made through the REST API. A role change was logged as two User Updated logs that showed the old role removed and never the new one, and User Created had no role. User Created, User Updated and Role Changed are now sent once the whole request is saved, so they show the user's new role
  * Fix User Updated listing every one of the user's meta keys as new when the save changed no meta
  * Leave WooCommerce's last update time out of User Updated. WooCommerce sets it on every profile save, so a save that changed nothing else was logged
  * Hide the values of user meta holding tokens and Jetpack API secrets
  * Hide user meta that looks like a credential, salt or key, as settings already are, and hide sensitive values inside user meta arrays
  * Give the debug log file a name that can't be guessed, since its .htaccess file protects it only on Apache
  * Log a user's capabilities in full in User Updated, instead of shortening them
  * Log this plugin's own activation, which was missing because its loggers aren't running while it is inactive
  * Link the user in the log viewer to their profile
  * Say which items were added, removed, changed or reordered in Menu Updated. Item changes made in the Customizer, through the REST API, or by deleting the page an item links to are now logged as well
  * Link View Revision in a post update log to the revision the update saved, not the one before it, and count that revision in Revisions
  * Fix running out of memory when a changed option, post or user meta, widget or theme setting holds an object that contains itself. Since 3.3.14 this could fail admin requests, such as Wordfence's AJAX requests, with a 502

= 3.3.14 - 03 Dec 2026 =
  * Redesign the admin screens
  * Fix Register Site form submission and open the logs afterwards
  * Keep sending logs after a temporary server error, instead of pausing until the next check-in
  * Use api endpoints on new domain
  * Replace the Logtivity logo with the PublishPress logo
  * Rename the plugin to PublishPress Activity
  * Use the slug instead of the name as context for plugin and theme logs, and for the MemberPress and API key Settings Updated logs
  * Fix the Theme Installed log for themes whose name differs from their folder name
  * Fix the Theme Deleted log missing the theme's name and version
  * Fix garbled characters in the Comment Created context when a comment has accented or non-Latin characters
  * Fix PHP warnings when a plugin file is edited and the plugin's details can't be read
  * Fix missed or misreported changes in post, term and user update logs, show only the changed entries of array values, and shorten long values around the change
  * Log comment status changes from every source, including restoring from the trash and the Edit Comment screen, with the post, author and old and new status
  * Log permanently deleted comments as Comment Deleted, except when they are deleted along with their post
  * Fix fake Settings Updated logs from requests that never saved anything. Settings saves are now logged after WordPress checks the request, with the options that changed, and their old and new values when option logging is on
  * Option logging now covers added and deleted options, shows only the changed entries of array options, includes REST API and WP-CLI changes, and hides passwords, keys and tokens
  * Fix a fatal error when a widget save was rejected, stop logging widget previews, and log only the widget settings that changed
  * Log the old and new version for WordPress core updates, and stop logging failed or rolled back updates
  * Log menus being created, deleted and assigned to locations
  * Fix Plugin Updated logs for plugins that weren't updated. Updates and installs are now logged only when they succeed, and a bulk update logs only the plugins it updated
  * Log automatic plugin updates that WordPress rolls back after a fatal error, with the failed version
  * Fix Plugin File Edited logs for saves that failed or were reverted. The edit is now logged only when the file changed
  * Show why a plugin was deactivated or reactivated during a plugin update, or deactivated because its files are missing. Plugins removed from the server are now logged when WordPress deactivates them
  * Log a failed plugin deletion as Plugin Deletion Failed instead of Plugin Deleted, and drop the Deletion Successful detail from plugin deletion logs
  * Fix automatic theme updates being logged as an update of the active theme. Theme updates and installs are now logged only when they succeed, with the old and new version, and a bulk update logs only the themes it updated
  * Log a parent theme that WordPress installs along with a child theme
  * Fix Theme File Edited logs for saves that failed or were reverted. The edit is now logged only when the file changed
  * Theme Customizer Updated is now logged after the changes are saved, with each setting's new value, hiding passwords, keys and tokens. Scheduled changes are credited to the user who made them, and a theme switch with no other changes is no longer logged twice
  * Log the old theme's version when a theme is activated, and show why WordPress switched themes itself, when the active theme is missing or broken or an update renamed it
  * Log a failed theme deletion as Theme Deletion Failed instead of Theme Deleted, and drop the Deletion Successful detail from theme deletion logs

= 3.3.13 - 03 Nov 2026 =
  * Fix fatal error on update from 3.3.11 caused by a leftover class file

= 3.3.12 - 03 Nov 2026 =
  * Consolidate settings into single option key
  * Fix action filter on log listing
  * Cleanup of request/response process
  * Fix plugin list cut short on sites with many plugins

= 3.3.11 - 14 Oct 2026 =
  * Prevent sending confidential user data
  * Fix all phpcs warnings and errors
  * User logs always use target user for context

= 3.3.10 - 07 Oct 2026 =
  * Improved debugging option
  * Send inventory on all plugin/theme changes

= 3.3.9 - 22 Sep 2026 =
  * Update Code Snippet Logger for newest version
  * Stricter test for production/development configurations
  * Improved plugin status logging
  * Various security/accessibility fixes

= 3.3.8 - 02 Sep 2026 =
  * Security updates / sanitize all inputs
  * Never log draft posts
  * Always use user role for contexts
  * Display notice if not using production application.
  * Remove error logging/capture
  * Accessibility improvements

= 3.3.7 - 15 Apr 2026 =
  * Catch null auth header on API call
  * Catch bad auth header on API call
  * Allow null post ID for getting titles

= 3.3.6 - 15 Dec 2025 =
  * Include plugin version number in api responses
  * Stricter consistency with action texts
  * Fix: Exceptions were never being logged

= 3.3.5 - 25 Nov 2025 =
  * Pay attention to filtering out separate post meta logs

= 3.3.4 - 10 Nov 2025 =
  * Fix: "Nesting Level" error on Woo Commerce option updates

= 3.3.3 - 03 Nov 2025 =
  * Display log times using General Settings
  * Fix: Bulk user updates can cause WSOD
  * Fix: WSOD with more complicated arrays
  * Fix: Sometimes post id doesn't exist
  * Fix: EDD Logger unable to handle empty customer name
  * Fix: Handle no previous post information

= 3.3.2 - 22 Oct 2025 =
  * Remove separate post-meta logger
  * Consolidate all post logging to single entries
  * Provide more consistent display of field keys and values
  * Prevent permissions error on activation with leftover settings
  * FIX: WSOD on older versions of WordPress

= 3.3.1 - 07 Oct 2025 =
  * Fix WSOD on some cached sites

= 3.3.0 - 25 Sep 2025 =
  * Provide more detailed information for term updates
  * Provide more detailed information for user updates

= 3.2.1 - 02 Sep 2025 =
  * Fix: issues with disable log string matching
  * Fix: Improve domain matching for API token security
  * Update: Allow send method to return response
  * Update: Send additional data from options endpoint
  * Update: Link to Team API
  * Update: Improve error message retrieval from latest response
  * Fix: Disabled log string matching
  * Fix: Improve domain checks on API Endpoints
  * Update: Always include occurred_at in request properties

= 3.2.0 - 28 Jul 2025 =
  * Add JSON Web Token halper class
  * Add REST api listener
  * Retrieve more detailed error information on connection fails
  * Normalize response data
  * Fix automatic settings checkin
  * Prevent disconnect on timeout errors

= 3.1.12 - 04 Jun 2025 =
  * New: Register Site with Team API
  * Update: Adjust screen styles and messaging

= 3.1.11 - 15 May 2025 =
  * Update: Improvements to welcome messaging
  * Update: Redirect on activate
  * Update: WordPress version compatibility

= 3.1.10 - 08 May 2025 =
  * Fix: error handling conflict with other error handlers
  * Fix: Allow passing null to method
  * Fix: Allow optional second argument
  * Check in periodically when in failed/paused state
  * Add codeception testing suite

= 3.1.9 - 14 Apr 2025 =
  * Fix fatal error on new installs

= 3.1.8 - 14 Apr 2025 =
  * Add option to verify site url with the app

= 3.1.7 - 27 Mar 2025 =
  * Fix: Check for installed custom capabilities
  * Improved input sanitization

= 3.1.6 - 06 Mar 2025 =
  * Update: Automatically check and ensure capabilities exist

= 3.1.5 - 25 Feb 2025 =
  * Add: new capabilities - 'view logs', 'view log settings'

= 3.1.4 - 09 Jan 2025 =
  * Fix: Deprecation warning, #50
  * Fix: Unable to uncheck settings

= 3.1.3 - 21 Nov 2024 =
  * Fix: Grammar, #46
  * Change: Language for disabled logs, #47
  * Change: Checkboxes checked by default, #48
  * Fix: Close potential security issue

= 3.1.2 - 30 Sep 2024 =
  * Backout to v3.0.2 due to breaking changes

= 3.1.1 - 12 Sep 2024 =
  * Fix: Updating failed. The response is not a valid JSON response, #38;

= 3.1.0 - 11 Sep 2024 =
  * Change: Update plugin description, #31;
  * Change: Enable the settings by default, #12;
  * Change: Welcome message, #11;
  * Change: Hide the "Disable Individual Logs" box if is empty, #22;
  * Change: Text updates, #23, #33;
  * Change: Check if api exists in order to hide the free trial sidebar, #36;
  * Change: Go fullwidth when API exists
  * Fix: Text is not translatable, #24;
  * Fix: Redesign the modal for log details, #19;
  * Fix: Redirect users to Settings page on plugin activation, #8;
  * Standards updates/code refresh

= 3.0.2 - 19 Jun 2024 =
  * Fix incompatibility with Code Snippets plugin
  * Design changes

= 3.0.1 - 06 Jan 2024 =
  * Change Logtivity settings URL in white label mode.
  * Fix User Logged In event firing when external system logs in for backups etc.

= 3.0.0 - 11 Nov 2023 =
  * Add site health features.

= 2.3.0 - 02 Mar 2023 =
  * Add ability to set a custom name for the plugin when listed in /wp-admin/plugins.php
  * Reduce timeout when checking in the with API for settings updates to ensure to not affect performance.

= 2.2.1 - 16 Feb 2023 =
  * Fix error on PHP7.0 on activation.
  * Rename 'Profile Updated' log to User Updated.

= 2.2.0 - 07 Feb 2023 =
  * Add support for globally disabling default logs and enabling/disabling Options table and Post Meta changes.

= 2.1.1 - 18 Jan 2023 =
  * Fix undefined variable $meta in _logs-loop.php admin page when not connected to Logtivity.

= 2.1.0 - 06 Dec 2022 =
  * Add ability to hide Logtvity from the WP UI using global settings.
  * Check for new global settings every 10 minutes.
  * When registering a site dynamically, pull in the site name.

= 2.0.1 - 07 Nov 2022 =
  * Wrap better messaging on logs page when there are no results.
  * Refine Option Updated meta sent.
  * Add wrap error logging in try catch just incase of issue during logging.

= 2.0.0 - 26 Oct 2022 =
  * Add error logging.
  * Refine Option meta update logging by only logging updates done via a POST request. This avoids logging of less useful updates such as plugins setting last_check/synced timestamps that don't need to be logged.

= 1.20.1 - 17 Jun 2022 =
  * Fix minor layout issue in log modal.
  * Disable some unuseful Option Updated logs.

= 1.20.0 - 17 Jun 2022 =
  * Add integration with Code Snippets plugin.

= 1.19.0 - 16 Jun 2022 =
  * Start logging after plugins_loaded hook to ensure everything has loaded first.

= 1.18.0 - 13 Jun 2022 =
  * Add logging of Option Updates.
  * Allow wildcards when disabling specific logs.

= 1.17.1 - 04 Jun 2022 =
  * Fix occasional User Logged Out logging unnecessarily.
  * Hide latest response info when debug mode is off.

= 1.17.0 - 13 May 2022 =
  * Added ability to globally disable logs across all sites from the Logtivity dashboard.
  * Added ability to white label the Logtivity plugin across all sites from the Logtivity dashboard.

= 1.16.0 - 02 May 2022 =
  * Add support for WP All Import

= 1.15.0 - 19 Apr 2022 =
  * Add ability for admins to disable individual actions from being logged.

= 1.14.0 - 10 Apr 2022 =
  * Add logging of post meta changes.

= 1.13.0 - 26 Mar 2022 =
  * Add logging of Term Created and Deleted.

= 1.12.0 - 24 Mar 2022 =
  * Fix unexpected ) error on old vesions of php.
  * Add logging of Term Updated.

= 1.11.1 - 20 Feb 2022 =
  * Fix md5 hash of site_url relative to previous release of detecting url change.

= 1.11.0 - 20 Feb 2022 =
  * Disable logging if site_url changes and show notice to admin to stop accidental logs coming from dev/staging environments.

= 1.10.0 - 14 Feb 2022 =
  * Add ability to register site with Logtivity from within the plugin by running a code snippet.

= 1.9.2 - 23 Jan 2022 =
  * Allow the Logtivity config to be set via filters.

= 1.9.1 - 22 Dec 2021 =
  * Fix bug where logs weren't displaying when Logtivity debug mode was set to false.

= 1.9.0 - 22 Dec 2021 =
  * Moved settings page to top level menu item to allow for sub menu.
  * Added new logs page in wp-admin to allow viewing logs inside WordPress.

= 1.8.2 - 10 Dec 2021 =
  * Fix unnecessary encoding of hyphens being passed to the context field in the API.

= 1.8.1 - 09 Dec 2021 =
  * Fix conflict between Logtivity and Jetpack Widget Visibility where updating widget visibility in the customiser would fail.

= 1.8.0 - 08 Dec 2021 =
  * Added Formidable Pro integration.
  * Added CSS tweaks to Logtivity Settings page.

= 1.7.1 - 07 Nov 2021 =
  * Change action that Logout log hooks into to ensure user_id is attached to log.

= 1.7.0 - 17 Aug 2021 =
  * Improvements to Settings page.
  * Log EDD License Renewed
  * Log EDD License Renewal Notification Unsubscribed
  * Log EDD License Status Changed to [new_status]
  * Log EDD License Upgraded
  * Log EDD Site Deactivated
  * Log EDD Site Added
  * Log EDD Subscription Renewed
  * Log EDD Subscription Created
  * Log EDD Subscription Updated
  * Log EDD Subscription [status] eg. Expired, Cancelled etc.
  * Log EDD Subscription Deleted
  * Log EDD Payment Method Updated

= 1.6.1 - 04 Aug 2021 =
  * Begin adding support for the Easy Digital Downloads Software Licensing Addon.
  * Log License Created events.
  * Log License Activated events.
  * Log License Activation Failed events.
  * Log License Deactivated events.
  * Don't log new comments when they are marked as spam.

= 1.6.0 =
  * Added initial Easy Digital Downloads core integration.
  * Track when Core Settings are updated.
  * Track when Permalinks are updated.
  * Track when Memberpress Transactions are Created/Updated.
  * Track when Memberpress Emails are sent.
  * Track when a Memberpress User Profile is updated.
  * Track when Memberpress Settings are Updated.
  * Track WordPress comments CRUD.

= 1.5.0 =
  * Renamed Download Monitor Action name to File Downloaded.
  * Added Request URL as log meta.
  * Added Request Type as log meta.

= 1.4.0 =
  * Removed deprecated async method from Logtivity_Logger class.
  * Added API Key verification when updating Logtivity settings.

= 1.3.1 =
  * Fix user info not always being picked up on User login action.
  * Fix 0 being logged for username when not logged in.
  * Fixed duplicate logs being recorded when Updating a post in Gutenberg.

= 1.3.0 =
  * Added revision link to Post Updated logs.
  * Added Role to Content parameter for User Logged In and User Logged Out.

= 1.2.0 =
  * Added context parameter to API calls to separate out Actions from Titles.

= 1.1.0 =
  * Add logging when updating menus.
  * Add logging when updating widgets.
  * Fix spelling mistake in postPermanentlyDeleted method.

= 1.0 =
  * Fix php warning when tracking a logout event.
