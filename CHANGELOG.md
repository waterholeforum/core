# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### ⚠️ Breaking Changes

- **Requirements:** Require PHP 8.3 and Laravel 12.74 or later
- **Permissions:**
    - Replace `Waterhole\Models\PermissionCollection` with `Waterhole\Permissions\PermissionRepository`, which `Waterhole::permissions()` now returns
    - Remove the `waterhole.permissions` container binding; resolve `PermissionRepository` instead
    - Store `view` permissions for channels, pages, and links on their `Structure` node instead of the content model; use `permissionScope($ability)` to find where an ability is stored
- **Posts:** Replace the `posts.is_pinned` column with `pinned_scope` (a `PinnedScope` enum of `channel` or `global`)
- **Home page:** Remove `IndexController::home()` and the `MaybeRequireLogin` middleware. The home route renders `waterhole::forum.home` directly, and guests are no longer redirected to log in when nothing is public. To require login, replace the `home` route using the `ForumRoutes` extender with the `waterhole.auth` middleware
- **Components and fields:**
    - Remove the `PostFeedChannel` component and the `channel` item from the `PostFeed` extender's `header` list; channel and page headers are now rendered by `StructureHeader` on the index page
    - Replace the `ChannelName`, `ChannelDescription`, and `PageName` form fields with `StructureName` and `StructureDescription`
    - `PostFeedPinned` no longer accepts a `feed` argument
- **Frontend:**
    - `Waterhole.fetch` is now a Ky 2 instance; update extension code that relies on Ky 1 behavior
    - `Waterhole.fetchError` now receives the parsed error data as a second argument and returns a promise
    - Remove the unused `ui-accordion` and `ui-disclosure` custom elements
- **Search:**
    - `EngineInterface::search()` gains a `bool $counts = true` parameter; custom search engines must add it, and may skip computing `total` and `channelHits` when it is `false`
    - Search engines should return the same results regardless of who is searching, covering only posts and comments in the new `searchable()` scope. `Searcher` passes the channels the user can see as `channelIds` and applies other visibility rules to the results

### Added

- Nest channels, pages, and links beneath other channels and pages, with breadcrumbs and a list of child items on the parent's page
- Give pages and links a description
- Choose whether a post should be pinned globally or just in its channel
- Pinned posts now show a Pinned badge
- Filter posts by Answered or Unanswered in channels with answers enabled
- Filter post feeds by tag, and change a post's tags with the Edit Tags action
- Offer to clear filters when a filtered feed has no matching posts
- Show related posts below a post's comments, enabled per channel
- Add a `footer` list to the `PostPage` extender for content below the composer
- Choose whether a reaction set allows more than one reaction per user
- Optionally show a channel's first reaction in place of the author's avatar in the post list

### Changed

- Reorganise channel settings
- Search no longer finds posts and comments that are awaiting approval or deleted
- Search on PostgreSQL and SQLite now finds posts matching any of the search words, ranking those that match more of them higher
- Choose whether a structure item is listed from its edit form
- Pinned posts are no longer repeated in the feed below them

### Fixed

- Fix PostgreSQL search rankings changing with the interface language
- Fix mentions and images making user bios, channel descriptions, and link descriptions render blank
- Fix license checks ignoring the license server's `Retry-After` header
- Hide the empty reactions bar from users who can't react
- Stop sending notifications about content the recipient can no longer view
- Fix users being able to add the same reaction more than once
- Fix moved posts showing their old channel until the page is reloaded

## [0.7.6] - 2026-12-21

### Security

- Only allow internal URLs in `return` parameters to prevent cross-site scripting on the action confirmation page and open redirects after actions, post edits, login, and registration

## [0.7.5] - 2026-12-20

### Security

- Restrict profile website links to HTTP and HTTPS to prevent cross-site scripting

## [0.7.4] - 2026-12-09

### Security

- Fix search matching and showing excerpts of deleted and unapproved comments
- Fix opening a notification marking other users' grouped notifications as read ([#117](https://github.com/waterholeforum/core/issues/117) by @carfeii)
- Fix uploaded SVGs being able to run scripts on servers that detect them as `image/svg`

### Fixed

- Fix errors in search and notifications on PostgreSQL ([#113](https://github.com/waterholeforum/core/pull/113) by @efast1568)
- Fix comment relevance being scored against the post body in full-text search ([#113](https://github.com/waterholeforum/core/pull/113) by @efast1568)
- Fix full-text search results not always being sorted by relevance
- Fix search being case-sensitive on PostgreSQL when full-text search is unavailable
- Fix posts appearing more than once in search results when full-text search is unavailable
- Fix search results showing the post body instead of the matching comment on PostgreSQL
- Fix search results repeating or skipping posts between pages
- Fix untitled posts ranking above more relevant results in full-text search on PostgreSQL
- Fix full-text search excerpts changing between page loads when comments are equally relevant
- Fix `%` and `_` acting as wildcards in search, mentions, and user lookups
- Fix quoted names never matching in the CP user search
- Fix failed uploads leaving extra blank lines in the composer
- Fix uploads with the same file name sometimes swapping places in the composer
- Fix uploads with brackets or other Markdown characters in their file name breaking the link
- Fix following and ignoring channels on PostgreSQL
- Fix number formatting error on PHP 8.5 ([#114](https://github.com/waterholeforum/core/pull/114) by @efast1568)
- Fix new post notification emails showing the post body as escaped HTML
- Fix JavaScript error when navigating to a post with no comments ([#116](https://github.com/waterholeforum/core/pull/116) by @efast1568)

## [0.7.3] - 2026-11-10

### Security

- Store browser-executable uploads as plain text to prevent stored XSS ([GHSA-r324-29wm-vcjm](https://github.com/waterholeforum/core/security/advisories/GHSA-r324-29wm-vcjm))

### Fixed

- Fix resized channel and group icons being overwritten by the original file
- Fix editor keyboard shortcuts that use Shift
- Fix lightbox restoration after navigation
- Fix paragraph spacing and cursor position when inserting uploads

## [0.7.2] - 2026-08-31

### Changed

- Update Traditional Chinese translations ([#111](https://github.com/waterholeforum/core/pull/111) by @efast1568)

### Fixed

- Fix navigation and scrollspy behavior for Unicode heading fragments ([#112](https://github.com/waterholeforum/core/pull/112) by @efast1568)
- Fix user group and Post Author badge misalignment
- Fix the Delete Account action layout and redirect to forum home
- Prevent duplicate email verification emails and events
- Fix placeholder replacement and locale fallback behavior for missing translations
- Preserve the intended return URL through password confirmation
- Fix empty mention suggestions not including recent authors
- Fix translation lookup for locales with hyphenated subtags

## [0.7.1] - 2026-08-24

### Changed

- Improve how the image lightbox handles loading images and displays captions

### Fixed

- Fix attribution timestamps not respecting the application locale ([#109](https://github.com/waterholeforum/core/pull/109) by @efast1568)
- Fix notification popups missing notification type data ([#110](https://github.com/waterholeforum/core/issues/110))
- Fix crash when loading reaction counts on MariaDB ([#106](https://github.com/waterholeforum/core/issues/106))
- Support mention suggestions for multiword names ([#74](https://github.com/waterholeforum/core/issues/74))
- Fix mention previews
- Fix `LikeSearchEngine` queries failing on MySQL when sorting results
- Fix composer height on constrained viewports

## [0.7.0] - 2026-08-19

### ⚠️ Breaking Changes

- **Configuration:** Set `waterhole.system.search_engine` to an engine class name instead of the `full_text` shorthand
- **Images:** Upgrade Intervention Image dependencies to 4.x and use its updated decoding and encoding APIs
- **Actions:**
    - `Actions::actionsFor()` now accepts context before user (`actionsFor($models, $context, $user)`) and returns an `ActionsCollection`
    - Replace `Actions::hasActions()` with `ActionsCollection::hasRenderable()`
    - Update custom overrides of `Action::render()` and `Action::renderContent()` for their new signatures
    - Resource-specific Edit and Delete Actions are consolidated into `Edit` and `Delete`; inverse Actions (`Unfollow`, `Unignore`, `Unlock`, and `Unpin`) are merged into their corresponding toggle Actions; and built-in Action registry keys are normalized
- **Mentions:**
    - `HasBody::mentions()` now returns `Mention` models instead of users; access the mentioned user or group through each record's polymorphic `mentionable` relationship
    - Replace `FormatMentions::getMentionedUsers()` with `FormatMentions::getMentions()`
- **Layouts and components:**
    - Replace `<x-waterhole::cp>` with `<x-waterhole::cp-layout>`, and use the new `<x-waterhole::forum-layout>` for forum pages
    - `TextEditorButton`, `Attribution`, `FlagContainer`, `PostReplies`, `RelativeTime`, and `UserLink` are now anonymous Blade components instead of class components
    - `ThemeSelector` and `IndexFooterLanguage` are renamed to `ThemeMenuItem` and `LanguageMenuItem` and moved into the user menu
- **Forms:**
    - The Group form's `GroupAppearance` field and `appearance` component key are renamed to `GroupVisibility` and `visibility`
    - Reaction Set and Taxonomy forms now expose nested `details`, `reactionTypes`, and `tags` component lists

### Added

- Add bookmarks for posts and comments, with a Saved menu and JSON:API resource
- Add automatically saved drafts for posts and comments
- Allow groups to be mentioned, with per-group controls for who can mention them
- Add keyboard shortcuts for navigation, discussions, and the editor, with an extensible shortcut registry and built-in reference screen
- Add a full-screen composer mode with live preview
- Add warnings before leaving forms with unsaved changes
- Allow moderators to highlight important comments
- Add an image lightbox for formatted content
- Add an optional global forum sidebar (`waterhole.design.global_sidebar`)
- Add notifications for new reactions
- Show a post author badge on their comments
- Add a heading navigator to the post sidebar
- Show users' email verification state in the Control Panel
- Add support for Laravel 13
- Allow callables to be registered in asset bundles

### Changed

- Refresh the composer and text editor, including smoother transitions and improved mobile behavior
- Refresh forms throughout the forum and Control Panel with tab deep-linking and sticky action buttons
- Show time gaps between bursts of comments
- Encode uploaded avatars as WebP and enforce the configured upload size limit
- Move theme and language selectors into the user menu
- Improve rendering and query performance with Blaze templates, request-scoped caches, and reduced N+1 queries
- Use a LIKE-based search engine by default on SQLite
- Separate local development asset builds from CI release builds
- Scope core extender instances to each request
- Allow notification types to declare their supported delivery channels

### Fixed

- Fix feed cursor pagination skipping posts when sort values are identical
- Prevent fields in hidden form sections from being saved
- Fix the Following filter returning incorrect results
- Preserve the selected destination when moving posts between channels fails validation
- Fix display dimensions for high-density image uploads

### Removed

- Remove unused Workbench setup from the package Testbench configuration

## [0.6.2] - 2026-02-15

### Fixed

- Fix dismiss flag action authorization check
- Bypass global visibility scope in CLI/queue workers

## [0.6.1] - 2026-02-09

### Changed

- Switch discussion structured data on post/comment pages from JSON-LD to Microdata

### Fixed

- Fix migration using wrong database connection ([#100](https://github.com/waterholeforum/core/pull/100))
- Fix discussion structured data to include required forum fields (`author`, `datePublished`, `text`)
- Fix channel page SEO description containing HTML
- Filter out empty search results for posts that are not visible to the current user
- Fix strict flag eager loading error for non-moderators
- Fall back to the app default database connection when a Waterhole connection is not configured

## [0.6.0] - 2026-01-31

### ⚠️ Breaking Changes

- Replace public comment hiding with moderator-only soft-deletion
- Rename `PostScopes` extender to `PostVisibilityScopes`

### Added

- Add basic SEO, including meta descriptions, Open Graph tags, Twitter card tags, JSON-LD structured data, and nofollow rules configurable in `waterhole.seo` config
- Add user reports and moderator flag queue
- Allow groups and channels to require moderator approval for new posts/comments
- Allow groups to be auto-assigned to new users
- Add comment soft-deletion with ability to select a reason and message
- Add "Suspend users" permission for groups
- Add configurable post/comment edit time limit (`waterhole.forum.edit_time_limit`)
- Allow configuring permissions for the built-in Public and Member groups
- Allow configuring the appearance of the built-in Admin group badge
- Add support for SVG icon file uploads
- Add MariaDB, PostgreSQL, and SQLite database support
- Add support for Reverb as the broadcasting driver
- Allow disabling reactions per-channel
- Allow configuring uploads (`waterhole.uploads.disk`) and assets (`waterhole.system.assets_disk`) disks
- Add support for SSO `PendingUser::forceName` option
- Add success message to copy link action
- Add confirmation for Composer repository addition in `waterhole:make:extension`
- Add `CommentQuery` extender for comment list queries
- Allow configuring search engine via `waterhole.system.search_engine`
- Improve version number display in CP
- Add a "last" pagination link in sidebar while reading post

### Changed

- Use `DateTimeInterface` to support `CarbonImmutable` dates ([#88](https://github.com/waterholeforum/core/pulls/88) by @BasilLangevin)
- Various styling tweaks
- Migrate asset pipeline to `tsdown`
- Upgrade to Turbo 8
- Replace `inclusive-sort` with `dnd-kit` for sortable UI
- Upgrade Intervention Image to 3.x
- Use cursor pagination for notifications list
- Move license alert to more prominent location on CP dashboard
- Rename `PostScopes` extender to `PostVisibilityScopes`

### Fixed

- Improve compatibility with Statamic ([#82](https://github.com/waterholeforum/core/issues/82))
- Fix actions dropdown for trashed posts ([#89](https://github.com/waterholeforum/core/issues/89))
- Fix MariaDB crash due to mixed types in notification queries ([#90](https://github.com/waterholeforum/core/pulls/90) by @iamdarkle)
- Fix crash when saving a new channel with taxonomies ([#91](https://github.com/waterholeforum/core/pulls/91) by @iamdarkle)
- Fix crash when using table prefix ([#94](https://github.com/waterholeforum/core/issues/94))
- Retain tags when switching filters on the post feed
- Fix flash alerts sometimes not displaying
- Sort trashed items by latest deleted date
- Fix crash when viewing content that mentions a deleted user
- Fix edit user submission returning to actions menu route
- Fix modal backdrop persisting when `prefers-reduced-motion` is enabled

### Security

- Fix an XSS vulnerability
- Fix JSON:API exposing sensitive user information

## [0.5.0] - 2026-01-02

### ⚠️ Breaking Changes

- Refresh the extension API with new namespaces and container-resolved extenders
- Replace `reactionsSummary()` with `reactionCounts()` for reaction totals and user-reacted state

### Added

- Add a read-only JSON:API for forum data with includes, sorting, filtering, and pagination
- Add API configuration for enabling, public/private access, and path in `config/waterhole/api.php`
- Add `waterhole:openapi` commmand to generate an OpenAPI schema for the API

### Changed

- Rely on Laravel core for the `Registered` event email verification listener
- Add `Waterhole::isApiRoute()` and route-name based checks for forum/CP detection

### Fixed

- Fix permission lookups when IDs are returned as strings in some databases
- Avoid loading `userState` relationship for guests
- Fix PHP 8.4 deprecation warning

## [0.4.12] - 2025-04-23

### Fixed

- Fix incorrect RSS feed `pubDate` for unedited posts

## [0.4.11] - 2025-04-21

### Added

- Add support for Laravel 12
- Add descriptive error message for CSRF token expiry ([#73](https://github.com/waterholeforum/core/issues/73))

### Fixed

- Fix taxonomies not being assignable by non-admins ([#75](https://github.com/waterholeforum/core/issues/75))
- Fix error when sending non-Waterhole notifications ([#79](https://github.com/waterholeforum/core/issues/79))
- Fix `FluentTranslator` not forwarding macros calls ([#81](https://github.com/waterholeforum/core/pull/81) by @jacksleight)
- Prevent post page sidebar width from changing
- Fix MariaDB `ONLY_FULL_GROUP_BY` error
- Fix HTML entities in notification email subjects

## [0.4.10] - 2024-10-03

### Fixed

- Fix some search queries causing a server error
- Fix formatter rendering cache error when Waterhole is run across multiple servers

## [0.4.9] - 2024-05-16

### Fixed

- Fix redirecting to incorrect URL when there is a sole auth provider
- Fix lazy loading error in some reaction configurations
- Fix broken Dutch localization ([#77](https://github.com/waterholeforum/core/pull/77) by @Emmanuel71git)

## [0.4.8] - 2024-04-16

### Added

- Add support for Laravel 11

### Fixed

- Fix "show more" rendering incorrectly on Firefox ([#64](https://github.com/waterholeforum/core/issues/64))
- Fix videos having no max width
- Fix emojis appearing full-width in notification emails ([#67](https://github.com/waterholeforum/core/issues/67))
- Fix PHP deprecation error ([#69](https://github.com/waterholeforum/core/issues/69))

## [0.4.7] - 2024-03-17

### Added

- Add PHP 8.3 compatibility ([#62](https://github.com/waterholeforum/core/pull/62) by @saturnphp)
- Add Dutch translation ([#60](https://github.com/waterholeforum/core/pull/60) by @Emmanuel71)

### Fixed

- Fix Chrome bug where textarea scrolls the viewport when selecting text
- Fix post slug mutation when title is highlighted in search results
- Fix icons displaying incorrectly with latest version of `blade-tabler-icons` ([#63](https://github.com/waterholeforum/core/issues/63))

## [0.4.6] - 2024-02-02

### Fixed

- Fix compatibility with `Model::shouldBeStrict()` ([#56](https://github.com/waterholeforum/core/issues/56))
- Fall back to base translator when using translation string keys ([#57](https://github.com/waterholeforum/core/pull/57) by @dsturm)
- Fall back to resource directory for missing translation bundle ([#58](https://github.com/waterholeforum/core/pull/58) by @dsturm)

## [0.4.5] - 2024-01-31

### Fixed

- Fix incorrect database connection being used in some cases
- Fix success message not appearing after change email/password

## [0.4.4] - 2024-01-30

### Fixed

- Fix an issue with Laravel auth integration causing user to be logged out after registration

## [0.4.3] - 2024-01-26

### Fixed

- Fix incorrect database connection being used in some cases ([#55](https://github.com/waterholeforum/core/issues/55))

## [0.4.2] - 2023-12-31

### Fixed

- Fix issues with Laravel integration ([#53](https://github.com/waterholeforum/core/issues/53))
- Add missing translations for CP reactions

## [0.4.1] - 2023-12-24

### Fixed

- Fix auth routes using incorrect path ([#51](https://github.com/waterholeforum/core/issues/51))
- Fix reactions not working due to incorrect permission check
- Fix error when sending notification to unverified email

## [0.4.0] - 2023-12-23

### ⚠️ Breaking Changes

- `waterhole.auth.oauth_providers` config key renamed to `waterhole.auth.providers`
- `.oauth-button` class renamed to `.auth-button`
- `<x-waterhole::oauth-buttons>` component renamed to `<x-waterhole::auth-buttons>`
- `Waterhole\OAuth\Payload` class renamed to `Waterhole\Auth\SsoPayload`
- Waterhole Gate abilities are now prefixed with `waterhole.`
- Waterhole routes no longer use the `web` route middleware group

### Added

- New `sso` auth provider to support custom single sign-on flows
- Auth guard used by Waterhole requests can be configured by setting `waterhole.auth.guard`
- Database connection can be configured by setting `waterhole.system.database`
- Route domain can be configured by settings `waterhole.system.domain`
- Support implicit authentication from existing user base by implementing `Waterhole\Auth\AuthenticatesWaterhole` interface
- Automatically create the formatter and translation cache directories if they don't exist
- Laravel Socialite is now included by default
- Update Traditional Chinese (zh-Hant) translation ([#48](https://github.com/waterholeforum/core/pull/48) by @efast1568)

### Changed

- If there is a single auth provider and passwords are disabled, the login and registration pages will now automatically redirect to the provider
- Add color to inline code spans
- Reduce size of the Create Post button
- Waterhole routes no longer rely on app-aliased middleware

### Fixed

- Fix the forum URL shown at the end of the installation command
- Fix emoji picker inserting emoji multiple times after navigations
- Fix "last reply" link to jump to the last comment instead of below it
- Fix CP users table pagination/sorting links
- Only send notifications to verified email addresses

## [0.3.2] - 2023-12-02

### Added

- Show comment button in post footer on mobile

### Fixed

- Fix comment composer being unreachable on mobile ([#44](https://github.com/waterholeforum/core/issues/44))
- Prevent composer re-appearing on page reload after it has been closed ([#46](https://github.com/waterholeforum/core/issues/46))
- Fix comment composer not clearing after submission
- Prevent unnecessary post page load when jumping to page 1
- Only configure Laravel Echo if Pusher is configured
- Fix entire page scrolling when navigating through @mention suggestions

## [0.3.1] - 2023-11-17

### Added

- Add Traditional Chinese (zh-Hant) translation ([#8](https://github.com/waterholeforum/core/pull/8) by @efast1568)
- Update French translation ([#14](https://github.com/waterholeforum/core/pull/14) by @qiaeru)

### Changed

- Load reaction counts as a relationship rather than via query scopes

### Fixed

- Fix reactions disappearing when following/unfollowing a post
- Opt out of smooth scrolling on Google Chrome
- Fix Copy Link action not working
- Disable login submit button to prevent double-submission
- Fix mobile page selector sometimes displaying incorrect page number
- Fix active nav items and buttons not highlighted in Firefox
- Remove `max-height` from images causing loss of aspect ratio
- Remove extra space from post title on comment page
- Fix post Delete Forever action not working
- Fix crawlers causing 500 error with invalid pagination cursor
- Don't scroll all the way to bottom of the page when opening composer

## [0.3.0] - 2023-07-31

### Added

- Show recent commenters and original poster in @mention suggestions
- Add ability to pin posts to top of feed
- Add ability to hide comments
- Show links in channel picker when creating post
- Get a "mention" notification when someone replies to your comment
- Add a comment button in the post sidebar
- Add ability to soft-delete posts
- Add `.btn--start` and `.btn--end` classes
- Add `--color-fill-soft` token and `.bg-fill-soft` utility

### Changed

- Use more compact layout for comments on small screens
- Use color to make search result keyword highlights more prominent
- Clamp `--space-gutter` between `lg` and `xl`
- Reduce default number of posts/comments per page to improve performance
- Optimize performance of avatar component
- Lazy-load the list of reaction users to improve performance
- Lazy-load action menus to improve performance
- Make "Automatically follow posts I comment on" preference also follow posts you create
- Limit one notification per user per new comment
- Change from idiomorph to nanomorph (due to buggy behavior with some attributes of old nodes remaining)
- Refactored the way Turbo Frames show loading spinners - using CSS instead of HTML

### Removed

- Remove unread badge from channel navigation items to improve performance
- Remove greeting and subcopy from verify email/reset password emails
- Remove unnecessary action button `title` attribute ([#21](https://github.com/waterholeforum/core/issues/21))

### Fixed

- Fix emoji alignment in reactions menu
- Highlight code blocks in streamed content
- Fix unread posts sometimes jumping to the incorrect page
- Don't globally override pagination views which is problematic on Octane
- Fix default layout for Announcements channel
- Fix avatar display for UTF-8 usernames
- Fix highlighting UTF-8 characters and phrases in search results ([#12](https://github.com/waterholeforum/core/issues/12), [#25](https://github.com/waterholeforum/core/issues/25))
- Fix color picker disappearing on Chrome ([#15](https://github.com/waterholeforum/core/issues/15))
- Fix fetch error alerts not showing in some cases, and allow them to disappear
- Fix email verification alert layout
- Fix comment index being incorrectly calculated in some cases
- Fix composer not disappearing after submitting comment
- Encode UTF-8 symbols in CSS files
- Fix other users' notifications getting marked as read
- Remove whitespace in user links
- Fix not being able to edit comments on lazy-loaded pages ([#24](https://github.com/waterholeforum/core/issues/24))
- Add missing translations ([#22](https://github.com/waterholeforum/core/issues/22))
- Fix copy link action being run multiple times ([#20](https://github.com/waterholeforum/core/issues/20))
- Fix composer overlapping header on small screens ([#19](https://github.com/waterholeforum/core/issues/19))

## [0.2.0] - 2023-05-30

### Added

- Add Russian translation ([#2](https://github.com/waterholeforum/core/pull/2) by @Awilum)
- Add French translation ([#5](https://github.com/waterholeforum/core/pull/5) by @qiaeru)
- Add support for looking up users by ID
- Make post last activity time link to the last comment
- Set the `color-scheme` CSS property according to the current theme
- Add `waterhole:reformat` command to reparse formatted content
- Add `body_text` getter to `Post` and `Comment` to get plain-text version of the body
- Add `waterhole.design.emoji_url` config option to configure TextFormatter emoji rendering

### Changed

- Use TextFormatter to render emoji instead of php-twemoji
- Don't open internal links in a new window
- Adjust container width and typographic measure
- Decrease padding on nested comments
- Change default sort for users table to last created
- Display more dates using relative time component
- Stop using deprecated `micro` format for relative times
- Rename `time-ago` component to `relative-time`
- Rename `.twemoji` class to `.emoji`

### Removed

- Remove `Waterhole\Extend\Emoji` class
- Remove `waterhole.design.twemoji_base` config option
- Remove Twemoji rendering in the emoji picker for now
- Remove unused HTML truncation utils

### Fixed

- Fix text editor emoji popup not displaying
- Fix a JavaScript error on posts with no comments
- Fix untranslated variable in resend confirmation email message ([#4](https://github.com/waterholeforum/core/pull/4) by @askerakbar)
- Fix error when running `waterhole:make:extension` command ([#6](https://github.com/waterholeforum/core/issues/6))
- Emojify the post title on the single comment page
- Allow code blocks to wrap in notification emails
- Fix bottom of composer textarea going off-screen
- Remove top border from first comment
- Remove height limit on comment preview tooltips
- Prevent crashing if database content contains invalid XML
- Fix localization of dates

### Security

- Fix an XSS vulnerability where HTML could be injected into emojified text

## [0.1.1] - 2023-05-23

### Fixed

- Fix license error alert incorrectly appearing in trial mode.

## [0.1.0] - 2023-05-23

Initial release.

[Unreleased]: https://github.com/waterholeforum/core/compare/v0.7.6...HEAD
[0.7.6]: https://github.com/waterholeforum/core/compare/v0.7.5...v0.7.6
[0.7.5]: https://github.com/waterholeforum/core/compare/v0.7.4...v0.7.5
[0.7.4]: https://github.com/waterholeforum/core/compare/v0.7.3...v0.7.4
[0.7.3]: https://github.com/waterholeforum/core/compare/v0.7.2...v0.7.3
[0.7.2]: https://github.com/waterholeforum/core/compare/v0.7.1...v0.7.2
[0.7.1]: https://github.com/waterholeforum/core/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/waterholeforum/core/compare/v0.6.2...v0.7.0
[0.6.2]: https://github.com/waterholeforum/core/compare/v0.6.1...v0.6.2
[0.6.1]: https://github.com/waterholeforum/core/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/waterholeforum/core/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/waterholeforum/core/compare/v0.4.12...v0.5.0
[0.4.12]: https://github.com/waterholeforum/core/compare/v0.4.11...v0.4.12
[0.4.11]: https://github.com/waterholeforum/core/compare/v0.4.10...v0.4.11
[0.4.10]: https://github.com/waterholeforum/core/compare/v0.4.9...v0.4.10
[0.4.9]: https://github.com/waterholeforum/core/compare/v0.4.8...v0.4.9
[0.4.8]: https://github.com/waterholeforum/core/compare/v0.4.7...v0.4.8
[0.4.7]: https://github.com/waterholeforum/core/compare/v0.4.6...v0.4.7
[0.4.6]: https://github.com/waterholeforum/core/compare/v0.4.5...v0.4.6
[0.4.5]: https://github.com/waterholeforum/core/compare/v0.4.4...v0.4.5
[0.4.4]: https://github.com/waterholeforum/core/compare/v0.4.3...v0.4.4
[0.4.3]: https://github.com/waterholeforum/core/compare/v0.4.2...v0.4.3
[0.4.2]: https://github.com/waterholeforum/core/compare/v0.4.1...v0.4.2
[0.4.1]: https://github.com/waterholeforum/core/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/waterholeforum/core/compare/v0.3.2...v0.4.0
[0.3.2]: https://github.com/waterholeforum/core/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/waterholeforum/core/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/waterholeforum/core/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/waterholeforum/core/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/waterholeforum/core/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/waterholeforum/core/releases/tag/v0.1.0
