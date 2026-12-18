### Localization for Waterhole Control Panel

title = Control Panel

## Dashboard

dashboard-title = Dashboard

configure-mail-message = You need to configure a mail driver in order for Waterhole to be able to send out verification emails and notifications.
debug-mode-on-message = Debug mode is ON. Sensitive configuration values may be exposed.

getting-started-title = Get Started With Waterhole
getting-started-strategy-title = Read the Docs
getting-started-strategy-description = Learn how to build a successful community with Waterhole.
getting-started-structure-title = Set Up Your Structure
getting-started-structure-description = Configure the channels and pages that make up the skeleton of your community.
getting-started-groups-title = Define User Groups
getting-started-groups-description = Set up groups for moderators, staff, and superusers.
getting-started-design-title = Join the Waterhole Community
getting-started-design-description = Ask questions, share tips, and learn how to get the most out of your community.

dashboard-users-title = Users
dashboard-posts-title = Posts
dashboard-comments-title = Comments

period-today = Today
period-last-7-days = Last 7 days
period-last-4-weeks = Last 4 weeks
period-last-3-months = Last 3 months
period-last-12-months = Last 12 months
period-this-month = This month
period-this-quarter = This quarter
period-this-year = This year
period-all-time = All time
period-current-heading = Current Period
preiod-previous-heading = Previous Period

## Structure

structure-title = Structure

structure-channel-label = Channel
structure-page-label = Page
structure-link-label = Link
structure-heading-label = Heading
structure-create-child-button = Add Child
structure-visibility-public-label = Public
structure-visibility-members-label = Members

structure-name-label = Name
structure-description-label = Description
structure-description-description = A brief description of this item.
structure-discoverability-label = Discoverability
structure-listed-label = Listed
structure-listed-description = Listed items appear in navigation and may be indexed by search engines. Unlisted pages and channels remain accessible by URL to anyone with permission.
structure-unlisted-label = Unlisted

delete-structure-confirm-message = Are you sure you want to delete this node?
delete-structure-children-promoted-message = Child items will be moved up one level.

## Structure - Heading

edit-heading-title = Edit Heading
create-heading-title = Create a Heading
heading-name-label = Name

## Structure - Link

edit-link-title = Edit Link
create-link-title = Create a Link
link-details-title = Details
link-name-label = Name
link-url-label = URL
link-permissions-title = Permissions

## Structure - Page

edit-page-title = Edit Page
create-page-title = Create a Page
page-details-title = Details
page-slug-label = Slug
page-slug-url-label = This page will be accessible at:
page-body-label = Body
page-permissions-title = Permissions

## Structure - Channel

edit-channel-title = Edit Channel
create-channel-title = Create a Channel
channel-details-title = Details
channel-slug-label = Slug
channel-slug-url-label = This channel will be accessible at:
channel-options-title = Options
channel-visibility-label = Default Visibility
channel-ignore-label = Ignore this channel by default
channel-ignore-description = Hide posts from this channel on Home and in parent channel feeds unless members unignore it.
channel-layout-title = Feed
channel-subchannels-label = Sub-channels
channel-include-subchannels-label = Include posts from sub-channels
channel-include-subchannels-description = Show posts from channels nested beneath this one in its feed.
channel-layout-label = Layout
channel-layout-show-author-label = Show post author
channel-layout-show-excerpt-label = Show post excerpt
channel-layout-show-reaction-label = Show first reaction instead of author avatar
channel-filters-label = Filters
channel-custom-filters-label = Use custom filters for this channel
channel-custom-filters-description = Override the global filters for this channel.
channel-permissions-title = Permissions
channel-approval-label = Approval
channel-approval-moderators-exempt = Moderators are exempt from approval.
channel-require-approval-posts-label = Require approval for posts
channel-require-approval-comments-label = Require approval for comments
channel-features-title = Features
channel-reactions-label = Reactions
channel-reactions-posts-label = Posts
channel-reactions-comments-label = Comments
reaction-set-picker-default = Default ({ $name })
reaction-set-picker-none = None
channel-taxonomies-label = Taxonomies
channel-answers-label = Answers
channel-enable-answers-label = Enable answers on this channel
channel-enable-answers-description = Allow post authors to mark a comment as the answer.
channel-related-posts-title = Related Posts
channel-show-related-posts-label = Show related posts below discussions
channel-posting-title = Posting
channel-instructions-label = Posting Instructions
channel-instructions-description = Give instructions to be shown to users as they create posts in this channel.
channel-similar-posts-title = Similar Posts
channel-show-similar-posts-label = Suggest existing posts while writing a new post

delete-channel-title = Delete Channel:
delete-channel-posts-label = Delete { $count } { $count ->
    [one] post
    *[other] posts
}
move-to-channel-posts-label = Move { $count } { $count ->
    [one] post
    *[other] posts
} to another channel

## Groups

groups-title = Groups
create-group-button = Create Group
group-user-count = { $count } { $count ->
    [one] user
    *[other] users
}

edit-group-title = Edit Group
create-group-title = Create a Group
group-details-title = Details
group-name-label = Name
group-visibility-label = Visibility
group-mentionable-label = Mentions
group-mentionable-description = Controls who can notify members by typing @group:{ $name }.
group-mentionable-moderators-label = Moderators only
group-mentionable-members-label = Moderators & group members
group-mentionable-anyone-label = Anyone
group-show-as-badge-label = Show this group as a user badge
group-color-label = Color
group-icon-label = Icon
group-rules-title = Participation
group-auto-assign-label = Auto-assign this group to new members
group-rules-requires-approval-label = Require approval for new members' content
group-rules-remove-after-approval-label = Remove from group after approval
group-permissions-title = Permissions
group-global-permissions-title = Global Permissions
group-structure-permissions-title = Structure Permissions
permission-parent-required-message = Hidden by { $parent }
group-permission-suspend-users-label = Allow suspending users

delete-group-confirm-message = Are you sure you want to delete this group?

## Users

users-title = Users
users-filter-placeholder = Filter users
users-filter-group-description = Filter by group
create-user-button = Create User

users-name-column = Name
users-email-column = Email
users-groups-column = Groups
users-created-at-column = Created
users-last-seen-at-column = Last Seen
users-empty-message = No Results Found

edit-user-title = Edit User
create-user-title = Create a User
user-account-title = Account
user-name-label = Name
user-email-label = Email
user-email-verified-label = Verified
user-password-label = Password
user-set-password-label = Set new password
user-groups-label = Groups
user-profile-title = Profile
users-email-unverified-tooltip = Unverified
user-created-message = User created.
user-saved-message = User saved.

delete-user-title = Delete { $count ->
    [one] User:
    *[other] { $count } Users
}
keep-user-content-label = Keep content and mark as anonymous
delete-user-content-label = Delete content permanently
delete-user-success-message = User deleted.

## Reactions

reactions-title = Reactions
reaction-sets-title = Reaction Sets
create-reaction-set-button = Create Reaction Set
edit-reaction-set-title = Edit Reaction Set
create-reaction-set-title = Create a Reaction Set
reaction-set-details-title = Details
reaction-set-name-label = Name
reaction-set-options-title = Options
reaction-set-allow-multiple-label = Allow multiple reactions
reaction-set-usage-label = Usage
reaction-set-default-posts = Use as default for posts
reaction-set-default-comments = Use as default for comments
delete-reaction-set-confirm-message = Are you sure you want to delete this reaction set?
reaction-set-saved-message = Reaction set saved.

reaction-types-title = Reaction Types
reaction-types-empty-message = No Reaction Types
reaction-types-add-button = Add
edit-reaction-type-title = Edit Reaction Type
create-reaction-type-title = Create a Reaction Type
reaction-type-name-label = Name
reaction-type-score-label = Score
reaction-type-score-description = The number of points that this reaction is worth.
delete-reaction-type-confirm-message = Are you sure you want to delete this reaction type?
reaction-type-saved-message = Reaction type saved.

## Taxonomies

taxonomies-title = Taxonomies
create-taxonomy-button = Create Taxonomy
create-taxonomy-title = Create a Taxonomy
edit-taxonomy-title = Edit Taxonomy
taxonomy-details-title = Details
taxonomy-permissions-title = Permissions
taxonomy-tags-title = Tags
taxonomy-name-label = Name
taxonomy-options-title = Options
taxonomy-required-label = Require a tag to be selected on post creation
taxonomy-allow-multiple-label = Allow selection of multiple tags
taxonomy-saved-message = Taxonomy saved.
delete-taxonomy-confirm-message = Are you sure you want to delete this taxonomy?

create-tag-title = Create a Tag
edit-tag-title = Edit Tag
tag-name-label = Name
tag-saved-message = Tag saved.
delete-tag-confirm-message = Are you sure you want to delete this tag?

## Licensing

license-error-message = Your license could not be validated, because there was an error communicating with the Waterhole API. ({ $status })
license-invalid-message = Please purchase or enter a valid license key for this site to comply with the License Agreement.
license-expired-message = You are not licensed to use this version of Waterhole. Please downgrade or renew your license.
license-suspended-message = Your Waterhole license has been suspended. Please contact us for more information.

trial-badge = Trial
licensed-badge = Licensed
unlicensed-badge = Unlicensed
