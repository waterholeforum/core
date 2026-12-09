### Forum

home-link = Home
structure-breadcrumbs-label = Breadcrumbs

## Header

log-in = Log In
register = Sign Up

## Search

search-placeholder = Search all discussions
search-results-title = Search Results for "{ $query }"
search-button = Search

search-filter-button = Filter

search-showing-results-title = Showing { $total } { $total ->
    [one] result
    *[other] results
}

search-showing-results-non-exhaustive-title = Showing { $total }+ { $total ->
    [one] result
    *[other] results
}

search-sort-relevance = Sort by Relevance
search-sort-latest = Sort by Latest
search-sort-top = Sort by Top

search-empty-message = No Results Found
search-keywords-too-short-message = Your keywords are too short – try something longer.

## Posts

post-activity-replied = replied
post-activity-posted = posted

post-new-badge = New
post-new-badge-tooltip = New post
post-pinned-badge = Pinned
post-locked-badge = Locked
post-answered-badge = Answered
post-saved-badge = Saved
post-draft-badge = Draft
post-trash-badge = Trash

post-removed-message = Post removed

post-answered-by = Answered by
post-view-answer-link = Jump to Answer

post-unread-comments-badge-tooltip = { $count } { $count ->
    [one] unread comment
    *[other] unread comments
}

post-comments-heading = { $count } { $count ->
    [one] Comment
    *[other] Comments
}

mark-as-read-instruction = Click to mark as read

post-comments-link = { $count } { $count ->
    [one] comment
    *[other] comments
}

add-reaction-button = Add Reaction

move-post-title = Move { $count ->
    [one] Post:
    *[other] { $count } Posts
}

move-to-channel-button = Move to Channel
move-to-channel-confirm-button = Move

mark-as-read-button = Mark as Read

create-post-button = Create a Post
resume-draft-button = Resume Draft
create-post-title = New Post
post-channel-label = Channel
post-submit-button = Post
edit-post-title = Edit Post
edit-post-link = Edit Post
post-title-label = Title
similar-posts-label = See these similar posts:
post-body-label = Body
post-tags-none-option = None
edit-tags-button = Edit Tags
edit-tags-title = Edit Tags

channel-picker-placeholder = Select a Channel

delete-post-confirm-message = Are you sure you want to permanently delete this post?
delete-post-success-message = Post deleted.

original-post-link = Original Post

pin-to-top-button = Pin to Top
pin-button = Pin
pin-post-title = Pin Post
pin-in-channel-prefix = Pin in
pin-globally-label = Pin Everywhere
pin-globally-description = Keep this post at the top of Home and its channel.
unpin-button = Unpin

post-comment-button = Comment

move-to-trash-button = Move to Trash
restore-button = Restore
delete-forever-button = Delete Forever

## Comments

comments-unread-heading = Unread
comments-unread-link = Unread
comments-time-gap-heading =
    { $unit ->
        [year] { $count } { $count ->
            [one] year later
            *[other] years later
        }
        [month] { $count } { $count ->
            [one] month later
            *[other] months later
        }
        *[day] { $count } { $count ->
            [one] day later
            *[other] days later
        }
    }

create-comment-title = Comment
edit-comment-title = Edit Comment
comment-number-title = Comment #{ $number }

comment-in-reply-to-link = In reply to
comment-show-replies-button = Show { $count } { $count ->
    [one] reply
    *[other] replies
}
comment-reply-button = Reply
mark-as-answer-button = Mark as Answer
unmark-as-answer-button = Unmark as Answer
comment-answer-badge = Answer
highlight-comment-button = Highlight Comment
unhighlight-comment-button = Remove Highlight
comment-highlighted-badge = Highlighted
comment-highlighted-tooltip = Highlighted Comment
highlighted-comments-tooltip = { $count } highlighted { $count ->
    [one] comment
    *[other] comments
}
comment-post-author-badge = Post Author

comments-locked-message = Comments are locked.
lock-comments-button = Lock Comments
unlock-comments-button = Unlock Comments

composer-placeholder = Write a comment...
composer-guest-placeholder = Log in to comment
composer-reply-to-placeholder = Reply to { $userName }...
composer-replying-to-label = Replying to
composer-clear-reply-button = Clear
composer-collapse-button = Collapse
composer-expand-button = Expand
composer-submit = Post

related-posts-heading = Related Posts

save-draft-button = Save Draft
discard-draft-button = Discard Draft
draft-saving-message = Saving...
draft-saved-message = Saved
draft-error-message = Save Failed

delete-comment-confirm-message = Are you sure you want to permanently delete this comment?

comment-removed-message = Comment removed
comment-removed-tooltip = { $user } removed { $timestamp }

## Moderation

remove-button = Remove
removed-by-label = Removed by

removal-reason-label = Removal Reason
removal-reason-unspecified-label = Unspecified
removal-message-label = Message to Author
report-button = Report
report-confirm-button = Submit Report
report-note-placeholder = Add a note (optional)
report-system-user = System
user-actions-label = User Actions
user-actions-suspend-label = Suspend { $user }
user-actions-suspend-days = Days
user-actions-suspend-weeks = Weeks
user-actions-suspend-indefinitely = Indefinitely

approve-button = Approve
flag-dismiss-button = Dismiss

report-reason-off-topic-label = Off-topic
report-reason-off-topic-description = This content is not relevant to the current discussion.

report-reason-inappropriate-label = Inappropriate
report-reason-inappropriate-description = This content is offensive, abusive, or violates the community guidelines.

report-reason-spam-label = Spam
report-reason-spam-description = This content is an advertisement or vandalism.

report-reason-other-label = Other
report-reason-other-description = This content requires attention for some other reason.

report-reason-approval-label = Pending approval

moderation-title = Moderation
moderation-empty-message = No Pending Flags
moderation-finished-message = You're all caught up.

pending-approval-title = Pending approval

## Misc

quote-button = Quote

attribution-timestamp-created-label = Posted
attribution-timestamp-edited-label = Edited

save-button = Save
unsave-button = Unsave
saved-button = Saved

saved-title = Saved
saved-empty-message = No Saved Content
saved-empty-description = Use the { $icon } Save action to save content for future reference.
saved-comment-title = Comment in { $post }

## Filters

filter-alphabetical = Alphabetical
filter-answered = Answered
filter-drafts = Drafts
filter-following = Following
filter-ignoring = Ignoring
filter-newest = Newest
filter-latest = Latest
filter-oldest = Oldest
filter-top = Top
filter-top-all-time = All Time
filter-top-year = Year
filter-top-quarter = Quarter
filter-top-month = Month
filter-top-week = Week
filter-top-day = Day
filter-trending = Trending
filter-trash = Trash
filter-unanswered = Unanswered

tags-filter-button = Tags
tags-filter-apply-button = Apply
tags-filter-clear-button = Clear

## Followables

follow-button = Follow
follow-button-following = Following
follow-button-ignored = Ignored

ignore-button = Ignore
unfollow-button = Unfollow
unignore-button = Unignore

channel-follow-description = Get notified when there are new posts in this channel.
post-follow-description = Get notified when there are new comments on this post.

post-following-badge = Following
post-ignored-badge = Ignored

## Index

menu-button = Menu
navigation-title = Forum Navigation

post-feed-new-activity-button = New Activity
post-feed-new-activity-heading = New Activity
post-feed-empty-message = No Posts
post-feed-filtered-empty-message = No Matching Posts
post-feed-clear-filters-button = Clear Filters
post-feed-controls-layout-heading = Display as
structure-children-label = Sections
