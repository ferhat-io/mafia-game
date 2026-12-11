<?php

/**
 * Wat de crew op het forum, in de krant en op prikborden doet, met logboek.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Game\Admin\{Rights, StaffLog};
use App\Game\Markup;

final class AdminForumController extends AdminBaseController
{
    /** Onderwerp vastzetten, sluiten, verplaatsen of wissen. */
    public function topic(string $id): void
    {
        if (!Rights::can($this->me(), 'forum')) {
            flash_to('/forum/onderwerp/' . (int) $id, 'bad', Rights::closed('forum') . '.');
        }
        $topic = Db::row('SELECT title, is_pinned, is_locked FROM forum_topics WHERE id = ?', [(int) $id]);
        $what = $topic === null ? null : match (input('action')) {
            'delete' => 'wiste het onderwerp',
            'pin' => $topic['is_pinned'] ? 'haalde het onderwerp van bovenaan weg' : 'zette het onderwerp bovenaan',
            'lock' => $topic['is_locked'] ? 'opende het onderwerp' : 'sloot het onderwerp',
            'move' => 'verplaatste het onderwerp',
            default => null,
        };
        $this->note($what, $topic['title'] ?? '');
        new ForumController()->manage($id);
    }

    public function savePost(string $id): void
    {
        $this->others('SELECT user_id, body AS text FROM forum_posts WHERE id = ?', $id, 'paste een bericht van {naam} op het forum aan');
        new ForumController()->save($id);
    }

    public function removePost(string $id): void
    {
        $this->others('SELECT user_id, body AS text FROM forum_posts WHERE id = ?', $id, 'wiste een bericht van {naam} op het forum');
        new ForumController()->remove($id);
    }

    public function removeComment(string $id): void
    {
        $this->others('SELECT author_id AS user_id, message AS text FROM profile_comments WHERE id = ?', $id, 'wiste een briefje van {naam} op een prikbord');
        new ProfileController()->removeComment($id);
    }

    public function removeAd(string $id): void
    {
        $this->others('SELECT user_id, title AS text FROM newspaper_ads WHERE id = ?', $id, 'wiste een advertentie van {naam} uit de krant');
        new NewspaperController()->removeAd($id);
    }

    /** Schrijft het op als de crew aan iets van een ander komt. */
    private function others(string $sql, string $id, string $what): void
    {
        $row = Rights::can($this->me(), 'forum') ? Db::row($sql, [(int) $id]) : null;
        if ($row !== null && (int) $row['user_id'] !== $this->me()->id) {
            $name = $row['user_id'] === null ? null : Db::value('SELECT username FROM users WHERE id = ?', [$row['user_id']]);
            $this->note(str_replace('{naam}', (string) ($name ?? 'een verdwenen speler'), $what), $row['text']);
        }
    }

    private function note(?string $what, string $text): void
    {
        if ($what !== null) {
            StaffLog::add($this->me(), 'forum', "{$what}: " . Markup::plain($text, 150));
        }
    }
}
