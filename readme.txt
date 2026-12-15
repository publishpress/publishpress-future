=== Schedule Post Changes With PublishPress Future: Unpublish, Delete, Change Status, Trash, Change Categories ===
Contributors: publishpress, kevinB, stevejburge, andergmartins
Author: publishpress
Author URI: https://publishpress.com
Tags: automation, workflow, schedule, expire, unpublish posts
Requires at least: 7.0
Requires PHP: 8.2
Tested up to: 7.2
License: GPLv2 or later
Stable tag: 4.13.0

Schedule and automate changes to your WordPress posts. Unpublish, expire, change status or categories, and build workflows with multiple steps.

== Description ==

PublishPress Future is content automation for WordPress. It makes changes to your posts, pages and other content types so you do not have to remember to do it. You can schedule a single change, such as unpublishing a post on a set date. You can also build workflows that run several steps on their own, such as moving a post to Draft 15 days after it is published, adding a category, and emailing the editor.

Here's an overview of what you can do with PublishPress Future:

* Select future action dates in the right sidebar when you are editing a post. This makes it very easy to expire, unpublish, or update your content on a set date.
* Build Action Workflows in a visual editor. A workflow starts when something happens to a post, then runs the steps you choose: wait, change the status, update the categories, send an email, and more.
* Start with the sample workflows that are added when you install the plugin, and change them to fit your site.
* Receive email notifications when Future makes changes to your content.
* Add conditions, scheduled runs, post queries, custom fields, and more workflow steps (available in the Pro version).
* Control post changes via integrations with Advanced Custom Fields and other plugins (available in the Pro version).

## PublishPress Future Pro ##

> <strong>Upgrade to PublishPress Future Pro</strong><br />
> This plugin is the free version of the PublishPress Future plugin. The Pro version comes with all the features you need to schedule changes to your WordPress content. <a href="https://publishpress.com/future"  title="PublishPress Future Pro">Click here to purchase the best plugin for scheduling WordPress content updates!</a>

## Options for Future Actions on Posts

With PublishPress Future, you can configure actions that will happen automatically to your content. Here are the changes you can choose for your posts:

* Change the status to "Draft", "Private", "Trash", or "Published".
* Delete the post.
* Enable the “Stick to the top of the blog” option.
* Disable the “Stick to the top of the blog” option.
* Remove all existing categories, and add new categories.
* Keep all existing categories, and add new categories.
* Keep all existing categories, except for those specified in this change.
* Remove all existing categories.
* Move the post to a custom status (available in the Pro version)

[Click here for details on scheduling post changes](https://publishpress.com/knowledge-base/ways-to-expire-posts/).

## Automate Content Changes With Action Workflows

With PublishPress Future, you can build Action Workflows. A workflow has a trigger that starts it and one or more steps that run afterwards. You build it in a visual editor by connecting the steps. Here are some examples of what you can do with Action Workflows:

* Email the site admin when a post is updated.
* Change the post status to “Trash” a week after it was published.
* 15 days after the post is published, move the post to the “Draft” status and add a new category.
* 1 year after a post is published, send an email to the author asking them to check the content.

These triggers are available to start a workflow:

* A post is published.
* A post is saved.
* A post is updated.
* Categories or other terms are added to a post.
* The workflow is enabled by hand on a single post.
* A Future Action in the post sidebar runs the workflow.

These steps are available to use in a workflow:

* Wait before the next step runs.
* Change the post status.
* Add, remove, or replace the categories and other terms.
* Stick or unstick the post.
* Delete the post.
* Send an email.
* Turn the workflow off for that post.
* Write the workflow data to the debug log.

PublishPress Future Pro adds more triggers and steps:

* Run a workflow on a schedule, without waiting for a post to change.
* Find a group of posts with a query and update all of them.
* Add conditions, so a workflow can take different paths.
* Start a workflow when a post is created or scheduled, or when its status, author, or custom fields change.
* Start a workflow when a user role changes, from a link on the posts list, or when the site or the admin area loads.
* Update the post content and custom fields, add or delete custom fields, or duplicate the post.
* Send notifications inside the WordPress admin and ask a user to make a choice.
* Connect workflows to other plugins with custom actions.

[Click here for details on workflows for changes](https://publishpress.com/knowledge-base/workflows/).

## Display the Action Date in Your Content

PublishPress Future can automatically show the expiry or action date inside your articles. The date will be added at the bottom of your post.

[Click here to see the Footer Display options](https://publishpress.com/knowledge-base/footer-display/).

You can use shortcodes to show the expiration date inside your posts. You can customize the shortcode output with several formatting options.

[Click here to see the shortcode options](https://publishpress.com/knowledge-base/shortcodes-to-show-expiration-date/).

## Choose Actions Defaults for Post Types

PublishPress Future can support any post type in WordPress. Go to Future > Post Types and you can choose default actions for each post type. Turn on "Automatically create actions" if new content should get that action on its own.

[Click here to see the default options](https://publishpress.com/knowledge-base/defaults-for-post-types/).

## Create Workflows with AI

Connect an AI provider in WordPress Connections, then choose a model in Future > Settings > Advanced. Future offers installation of the official OpenAI adapter when no provider adapter is installed. Credentials are managed by WordPress; Future does not collect a separate API key.

When you request a workflow draft, Future sends your description and the available step catalog through the WordPress AI Client to the selected provider and model. Provider usage charges may apply. Requests are limited to 2,048 output tokens and a 16 KiB prompt, with up to eight attempts per user every ten minutes. Generated workflows are validated and saved inactive for review.

Enable Debug Workflow Blueprint in the Create with AI dialog to inspect the generated YAML and each compiled node before opening the draft.

When using OpenAI, its [terms](https://openai.com/policies/terms-of-use/) and [privacy policy](https://openai.com/policies/privacy-policy/) apply. For another connected service, consult that provider's terms and privacy policy.

## PublishPress Future Email Notifications

The PublishPress Future plugin can send you email notifications when your content is changed. You can control the emails by going to Future > Notifications.

[Click here to see the notification options](https://publishpress.com/knowledge-base/email-notifications/).

## Integrations With Other Plugins

In PublishPress Future Pro it is possible to schedule changes to your posts based on metadata. This makes it possible to integrate PublishPress Future with other plugins. For example, you can create a date field in the Advanced Custom Fields plugin and use that to control the date for Future Actions.

When you are using an integration, there are five types of data that you can update in PublishPress Future:

* Action Status: This field specifies if the action should be enabled.
* Action Date: This field stores the scheduled date for the action.
* Action Type: This field stores the type of action that will be executed.
* Taxonomy Name: The taxonomy name for being used when selecting terms.
* Taxonomy Terms: A list of term's IDs for being used by the action.

[Click here to see how to integrate Future with other plugins](https://publishpress.com/knowledge-base/metadata-scheduling/).

## Import the Future Actions

PublishPress Future Pro supports imports from external data sources. You can import posts and automatically create Future Actions associated with those posts.

The best approach is to use the Metadata Scheduling feature. If you're using a plugin such as WP All Import, you can match up the import tables with the fields you have selected in the Metadata Scheduling feature.

[Click here to see how to import data for Future Actions](https://publishpress.com/knowledge-base/imports-and-metadata-scheduling/).

## Details on How Post Changes Works

Each scheduled change is stored as an Action Scheduler action. Action Scheduler usually runs that queue through WP-Cron, which keeps the load down on busy sites. If a change does not happen, check that WP-Cron is running. Sites that disable WP-Cron on purpose can still process the queue with Action Scheduler's async runner or with WP-CLI.

[Click here to see the technical details for this plugin](https://publishpress.com/knowledge-base/scheduling-cron-jobs/).

## Logs for All Your Post Changes

PublishPress Future Pro allows you to keep a detailed record of all the post updates. PublishPress Future records several key data points for all actions:

* The post that the action was performed on.
* Details of the post update.
* When the change was made to the post.

[Click here to see more about the logs feature](https://publishpress.com/knowledge-base/action-logs/).

## Join PublishPress and get the Pro plugins ##

The Pro versions of the PublishPress plugins are well worth your investment. The Pro versions have extra features and faster support. [Click here to join PublishPress](https://publishpress.com/pricing/).

Join PublishPress and you'll get access to these Pro plugins:

* [PublishPress Authors Pro](https://publishpress.com/authors) allows you to add multiple authors and guest authors to WordPress posts.
* [PublishPress Blocks Pro](https://publishpress.com/blocks) has everything you need to build professional websites with the WordPress block editor.
* [PublishPress Capabilities Pro](https://publishpress.com/capabilities) is the plugin to manage your WordPress user roles, permissions, and capabilities.
* [PublishPress Checklists Pro](https://publishpress.com/checklists) enables you to define tasks that must be completed before content is published.
* [PublishPress Future Pro](https://publishpress.com/future)  is the plugin for scheduling changes to your posts.
* [PublishPress Permissions Pro](https://publishpress.com/permissions)  is the plugin for advanced WordPress permissions.
* [PublishPress Planner Pro](https://publishpress.com/publishpress) is the plugin for managing and scheduling WordPress content.
* [PublishPress Revisions Pro](https://publishpress.com/revisions) allows you to update your published pages with teamwork and precision.
* [PublishPress Series Pro](https://publishpress.com/series) enables you to group content together into a series.
* [PublishPress Shortlinks Pro](https://publishpress.com/shortlinks) allows you to create custom URLs for your posts and external links.
* [PublishPress Statuses Pro](https://publishpress.com/statuses) enables you to create additional publishing steps for your posts.

Together, these plugins are a suite of powerful publishing tools for WordPress. If you need to create a professional workflow in WordPress, with moderation, revisions, permissions and more... then you should try PublishPress.

= Bug Reports =

Bug reports for PublishPress Future are welcomed in our [repository on GitHub](https://github.com/publishpress/publishpress-future). Please note that GitHub is not a support forum, and that issues that are not properly qualified as bugs will be closed.

== Installation ==

= Install from within WordPress =

1. Go to Plugins > Add New in your WordPress admin.
2. Search for "PublishPress Future".
3. Click Install Now, then Activate.

= Install manually =

1. Unzip the plugin contents to the `/wp-content/plugins/post-expirator/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.

= After activating =

Open a post and look for the Future panel in the right sidebar to set your first action date. To apply an action to a whole post type by default, go to Future > Post Types and turn on "Automatically create actions".

Scheduled changes are stored with Action Scheduler, which usually runs through WP-Cron. See the FAQ below.

== Screenshots ==

1. You can select future action dates in the right sidebar when you are editing a post. This works with Gutenberg, the Classic Editor, and most page builder plugins.
2. You can modify action dates using the “Quick Edit” and “Bulk Edit” modes. This enables you to quickly add automatic actions to as many posts as you need.
3. PublishPress Future allows you to modify, remove or completely delete content when the scheduled date arrives.
4. The PublishPress Future plugin can send you email notifications when automatic actions happen on your content.
5. PublishPress Future allows you to choose action dates for post, pages, WooCommerce products, LearnDash classes, or any other custom post types.
6. PublishPress Future allows you to automatically show the scheduled date inside your articles. The action date will be added at the bottom of your post. You can also use shortcodes to show the action date and customize the output.
7. The PublishPress Future plugin creates a log of all the modified posts. This allows you to have a detailed record of all the automatic actions for your posts.
8. PublishPress Future Pro supports custom statuses such as those provided by WooCommerce. This means that Pro users can set their content to move to any status in WordPress.

== Frequently Asked Questions ==

= What can PublishPress Future do to a post when the date arrives? =

Change the status to Draft or Private, send the post to the Trash, delete it, turn the "Stick to the top of the blog" option on or off, or change its categories — replacing them, adding to them, or removing only the ones you name. The Pro version can also move a post to a custom status.

= How do I schedule a change to a post? =

While editing it. The Future panel in the right sidebar sets the action and the date, and it works with the block editor, the Classic Editor and most page builders.

= Can I schedule changes to a lot of posts at once? =

Yes. Action dates can be set through Quick Edit and Bulk Edit on the posts list, so you can apply the same action to as many posts as you need without opening each one.

= Can I set a default action for a whole post type? =

Yes. Go to Future > Post Types, choose the action and timing for that post type, and turn on "Automatically create actions". The default action alone does not schedule anything; that option is what creates the action on new content.

= Which post types does it work with? =

Any of them. Posts and pages, WooCommerce products, LearnDash courses, and any custom post type — you enable each one under Future > Post Types.

= Can I schedule changes to WooCommerce Products? =

Yes. Go to Future > Post Types and check the "Active" box in the "Product" area.

[Click here for more details on WooCommerce changes](https://publishpress.com/knowledge-base/schedule-changes-woocommerce-products/)

= Can I schedule changes to Elementor posts? =

Yes. Go to Future > Post Types and check the "Active" box for the post type you are using with Elementor.

[Click here for more details on Elementor post changes](https://publishpress.com/knowledge-base/schedule-changes-elementor/)

= Will I be told when a change happens? =

Yes, if you want to be. PublishPress Future can email you when it acts on your content. Turn the emails on under Future > Notifications.

= Can I show the scheduled date to my readers? =

Yes, in two ways. The footer display adds the date to the bottom of the post automatically, and a shortcode puts it anywhere in the content, with formatting options for how the date reads.

= Does this plugin need WP-Cron? =

Scheduled changes are Action Scheduler actions, not separate WP-Cron events. Action Scheduler usually runs its queue through WP-Cron, so a broken or disabled WP-Cron is the first thing to check if a change does not happen. Sites that disable WP-Cron on purpose can still run the queue with Action Scheduler's async runner or with WP-CLI. Some hosts disable WP-Cron.

[Click here for the technical details](https://publishpress.com/knowledge-base/scheduling-cron-jobs/)

= Is there a record of what was changed? =

PublishPress Future Pro keeps a log of every action: which post it ran on, what was changed, and when.

= Can I use a date from Advanced Custom Fields to control the action? =

Yes, in the Pro version. Metadata Scheduling lets a date field from ACF, or another plugin, supply the action date, along with the action status, action type and taxonomy terms.

= Can I import posts that already have action dates? =

Yes, in the Pro version. Importers such as WP All Import can map their columns onto the Metadata Scheduling fields, so imported posts arrive with their Future Actions already set.

= What do I get in the Pro version? =

Action Workflows with multiple steps and schedules, custom post statuses, the action log, Metadata Scheduling and its plugin integrations, and imports.

== Changelog ==

The full changelog can be found on [GitHub](https://github.com/publishpress/PublishPress-Future/blob/main/CHANGELOG.md).
