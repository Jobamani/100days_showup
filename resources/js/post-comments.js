document.addEventListener('DOMContentLoaded', () => {
    const commentsList = document.getElementById('comments-list');
    const commentsCount = document.getElementById('comments-count');

    // Run only on the post detail page.
    if (!commentsList || !commentsCount || !window.Echo) {
        return;
    }

    const postId = commentsList.dataset.postId;

    window.Echo
        .private(`posts.${postId}`)
        .listen('.post.comment.created', (event) => {

            // Prevent the same comment from being displayed more than once.
            const existingComment = commentsList.querySelector(
                `[data-comment-id="${event.id}"]`
            );

            if (existingComment) {
                return;
            }

            // Remove the empty-state message if present.
            document.getElementById('no-comments')?.remove();

            // Create comment elements safely.
            const commentElement = document.createElement('div');

            commentElement.className = 'py-3';
            commentElement.dataset.commentId = event.id;

            const author = document.createElement('p');
            author.className = 'text-sm font-semibold text-ink';
            author.textContent = event.user.name;

            const body = document.createElement('p');
            body.className = 'mt-1 text-sm text-ink';
            body.textContent = event.body;

            commentElement.append(author, body);

            commentsList.appendChild(commentElement);

            // Update comment count only for a newly added comment.
            commentsCount.textContent =
                Number(commentsCount.textContent) + 1;
        });
});
