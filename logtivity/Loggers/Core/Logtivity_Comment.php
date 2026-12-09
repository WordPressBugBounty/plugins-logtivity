<?php

/**
 * @package   Logtivity
 * @author    PublishPress <help@publishpress.com>
 * @copyright 2024-2026 PublishPress. All rights reserved
 * @license   https://www.gnu.org/licenses/gpl.html GNU/GPL
 *
 * This file is part of PublishPress Activity.
 *
 * PublishPress Activity is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * PublishPress Activity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with PublishPress Activity.  If not, see <https://www.gnu.org/licenses/>.
 */

class Logtivity_Comment extends Logtivity_Abstract_Logger
{
    /**
     * Display names for the statuses passed to transition_comment_status,
     * which uses 'approved' and 'unapproved' for '1' and '0'
     *
     * @var string[]
     */
    protected array $statusLabels = [
        'approved'     => 'Approved',
        'unapproved'   => 'Pending',
        'spam'         => 'Spam',
        'trash'        => 'Trash',
        'post-trashed' => 'Post Trashed',
        'delete'       => 'Deleted',
    ];

    /**
     * Posts whose comments are being deleted along with the post. The post
     * deletion is logged, so each comment deletion isn't.
     *
     * @var bool[]
     */
    protected array $deletingPosts = [];

    /**
     * @inheritDoc
     */
    protected function registerHooks(): void
    {
        add_action('comment_post', [$this, 'commentCreated'], 10, 3);

        // Fires once for each real status change, whichever function made it
        add_action('transition_comment_status', [$this, 'statusChanged'], 10, 3);

        add_action('before_delete_post', [$this, 'postDeleting'], 10, 1);
        add_action('delete_attachment', [$this, 'postDeleting'], 10, 1);
        add_action('deleted_post', [$this, 'postDeleted'], 10, 1);
    }

    /**
     * @param int        $commentId
     * @param int|string $approved 1, 0, 'spam' or 'trash'
     * @param array      $commentData
     *
     * @return void
     */
    public function commentCreated($commentId, $approved, $commentData): void
    {
        if (in_array($approved, ['spam', 'trash'], true)) {
            return;
        }

        $comment = get_comment($commentId);
        if ($comment instanceof WP_Comment) {
            $this->getLog('Comment Created', $comment)
                ->addMeta('Status', $this->getStatusLabel($comment->comment_approved))
                ->send();
        }
    }

    /**
     * @param string     $newStatus
     * @param string     $oldStatus
     * @param WP_Comment $comment
     *
     * @return void
     */
    public function statusChanged($newStatus, $oldStatus, $comment): void
    {
        if ($comment instanceof WP_Comment == false) {
            return;
        }

        if ($newStatus == 'delete') {
            if (empty($this->deletingPosts[(int)$comment->comment_post_ID])) {
                $this->getLog('Comment Deleted', $comment)
                    ->addMeta('Status', $this->getStatusLabel($oldStatus))
                    ->send();
            }
        } else {
            $this->getLog('Comment Status Changed', $comment)
                ->addMeta('Old Status', $this->getStatusLabel($oldStatus))
                ->addMeta('New Status', $this->getStatusLabel($newStatus))
                ->send();
        }
    }

    /**
     * @param int $postId
     *
     * @return void
     */
    public function postDeleting($postId): void
    {
        $this->deletingPosts[(int)$postId] = true;
    }

    /**
     * @param int $postId
     *
     * @return void
     */
    public function postDeleted($postId): void
    {
        unset($this->deletingPosts[(int)$postId]);
    }

    /**
     * A log with the fields every comment log has
     *
     * @param string     $action
     * @param WP_Comment $comment
     *
     * @return Logtivity_Logger
     */
    protected function getLog(string $action, WP_Comment $comment): Logtivity_Logger
    {
        $postId = (int)$comment->comment_post_ID;

        return Logtivity::log($action)
            ->setContext(logtivity_get_the_title($postId))
            ->setPostId($postId)
            ->setPostType(get_post_type($postId) ?: null)
            ->addMeta('Comment ID', $comment->comment_ID)
            ->addMeta('Type', $comment->comment_type ?: 'comment')
            ->addMeta('Author', $comment->comment_author)
            ->addMeta('Comment', wp_html_excerpt($comment->comment_content, 100, '...'))
            ->addMeta('Post URL', get_permalink($postId) ?: null)
            ->addMeta(
                'Edit',
                add_query_arg(['action' => 'editcomment', 'c' => $comment->comment_ID], admin_url('comment.php'))
            );
    }

    /**
     * @param int|string $status A raw comment_approved value or a transition status
     *
     * @return string
     */
    protected function getStatusLabel($status): string
    {
        $raw = [
            '0'       => 'unapproved',
            '1'       => 'approved',
            'hold'    => 'unapproved',
            'approve' => 'approved',
        ];

        $status = $raw[$status] ?? (string)$status;

        return $this->statusLabels[$status] ?? ucwords(str_replace(['-', '_'], ' ', $status));
    }
}

new Logtivity_Comment();
