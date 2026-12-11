<?php

/**
 * Forum: lezen, schrijven en modereren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Forum, Markup, Player};

final class ForumController
{
    public function index(): void
    {
        View::page('gemeenschap/forum', ['title' => 'Forum', 'boards' => Forum::boards(Auth::player())]);
    }

    public function board(string $slug): void
    {
        $board = $this->findBoard($slug);
        $pager = new Pager(Forum::countTopics((int) $board['id']), (int) config('gemeenschap.topics_per_page'));
        View::page('gemeenschap/forum-bord', [
            'title' => $board['name'],
            'board' => $board,
            'topics' => Forum::topics((int) $board['id'], $pager->limit()),
            'pager' => $pager,
            'locked' => Forum::cannotOpen(Auth::player(), $board),
        ]);
    }

    public function create(string $slug): void
    {
        $board = $this->findBoard($slug);
        $reason = Forum::cannotOpen(Auth::player(), $board);
        if ($reason !== null) {
            flash_to("/forum/bord/{$board['slug']}", 'info', $reason . '.');
        }
        View::page('gemeenschap/forum-nieuw', ['title' => 'Nieuw onderwerp', 'board' => $board]);
    }

    public function open(string $slug): void
    {
        $board = $this->findBoard($slug);
        $title = Markup::clean(str_replace("\n", ' ', input('title')), 80);
        $body = Markup::clean(input('body'), (int) config('gemeenschap.post_max'));
        // Op slot, zodat een dubbele klik geen twee onderwerpen maakt.
        $result = Player::act(Auth::player()->id, static fn (Player $p): int|string => Forum::open($p, $board, $title, $body));
        if (is_string($result)) {
            Flash::keepInput('title', 'body');
            flash_to("/forum/bord/{$board['slug']}/nieuw", 'info', $result . '.');
        }
        flash_to("/forum/bericht/{$result}", 'good', 'Je onderwerp staat op het forum.');
    }

    public function topic(string $id): void
    {
        $player = Auth::player();
        $topic = $this->findTopic($id);
        $pager = new Pager(Forum::countPosts((int) $topic['id']), (int) config('gemeenschap.posts_per_page'));
        $quoted = isset($_GET['citeer']) ? Forum::post($player, (int) $_GET['citeer']) : null;
        View::page('gemeenschap/forum-onderwerp', [
            'title' => $topic['title'],
            'topic' => $topic,
            'posts' => Forum::posts((int) $topic['id'], $pager->limit()),
            'pager' => $pager,
            'locked' => Forum::cannotReply($player, $topic),
            'quote' => $quoted !== null && $quoted['topic_id'] === $topic['id'] ? Markup::quote($quoted['author_name'], $quoted['body']) : '',
            'boards' => $player->role->isStaff() ? Forum::boards($player) : [],
        ]);
    }

    public function reply(string $id): void
    {
        $topic = $this->findTopic($id);
        $body = Markup::clean(input('body'), (int) config('gemeenschap.post_max'));
        $result = Player::act(Auth::player()->id, static fn (Player $p): int|string => Forum::reply($p, $topic, $body));
        if (is_string($result)) {
            Flash::keepInput('body');
            flash_to("/forum/onderwerp/{$topic['id']}", 'info', $result . '.');
        }
        flash_to("/forum/bericht/{$result}", 'good', 'Je antwoord staat op het forum.');
    }

    /** Springt naar een bericht in zijn onderwerp. */
    public function jump(string $id): void
    {
        $post = $this->findPost($id);
        redirect(Forum::urlOf((int) $post['topic_id'], (int) $post['id']));
    }

    public function edit(string $id): void
    {
        $post = $this->findOwn($id);
        View::page('gemeenschap/forum-bewerken', ['title' => 'Bericht bewerken', 'post' => $post]);
    }

    public function save(string $id): void
    {
        $post = $this->findOwn($id);
        $title = $post['is_first'] ? Markup::clean(str_replace("\n", ' ', input('title')), 80) : null;
        $error = Forum::edit(Auth::player(), $post, Markup::clean(input('body'), (int) config('gemeenschap.post_max')), $title);
        if ($error !== null) {
            Flash::keepInput('title', 'body');
            flash_to("/forum/bericht/{$post['id']}/bewerken", 'info', $error . '.');
        }
        flash_to("/forum/bericht/{$post['id']}", 'good', 'Je bericht is aangepast.');
    }

    public function remove(string $id): void
    {
        $post = $this->findOwn($id);
        $error = Forum::remove(Auth::player(), $post);
        if ($error !== null) {
            flash_to("/forum/bericht/{$post['id']}", 'info', $error);
        }
        if ($post['is_first']) {
            flash_to("/forum/bord/{$post['topic']['slug']}", 'good', 'Het onderwerp is gewist.');
        }
        flash_to("/forum/onderwerp/{$post['topic_id']}", 'good', 'Het bericht is gewist.');
    }

    /** Onderwerp vastzetten, sluiten, verplaatsen of wissen, voor de crew. */
    public function manage(string $id): void
    {
        $topic = $this->findTopic($id);
        $topicId = (int) $topic['id'];
        $action = input('action');
        if ($action === 'delete') {
            Forum::delete($topicId);
            flash_to("/forum/bord/{$topic['slug']}", 'good', 'Het onderwerp is gewist.');
        }
        if ($action === 'pin') {
            Forum::toggle($topicId, 'is_pinned');
            Flash::add('good', $topic['is_pinned'] ? 'Het onderwerp staat niet meer bovenaan.' : 'Het onderwerp staat nu bovenaan.');
        } elseif ($action === 'lock') {
            Forum::toggle($topicId, 'is_locked');
            Flash::add('good', $topic['is_locked'] ? 'Het onderwerp is weer open.' : 'Het onderwerp is gesloten.');
        } elseif ($action === 'move') {
            $board = $this->findBoard(input('board'));
            Forum::move($topicId, (int) $board['id']);
            Flash::add('good', "Het onderwerp staat nu bij {$board['name']}.");
        }
        redirect("/forum/onderwerp/{$topicId}");
    }

    private function findBoard(string $slug): array
    {
        return Forum::board(Auth::player(), $slug) ?? flash_to('/forum', 'info', 'Dit bord bestaat niet.');
    }

    private function findTopic(string $id): array
    {
        return Forum::topic(Auth::player(), (int) $id) ?? flash_to('/forum', 'info', 'Dit onderwerp bestaat niet meer.');
    }

    private function findPost(string $id): array
    {
        return Forum::post(Auth::player(), (int) $id) ?? flash_to('/forum', 'info', 'Dit bericht bestaat niet meer.');
    }

    /** Bericht dat de speler mag aanpassen. */
    private function findOwn(string $id): array
    {
        $post = $this->findPost($id);
        if (!Forum::canEdit(Auth::player(), $post, $post['topic'])) {
            flash_to("/forum/bericht/{$post['id']}", 'info', Forum::banned(Auth::player()) !== null ? Forum::banned(Auth::player()) . '.' : 'Dit bericht kan je niet aanpassen.');
        }

        return $post;
    }
}
