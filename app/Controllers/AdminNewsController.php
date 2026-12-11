<?php

/**
 * Aankondigingen, krant en polls van de crew, met rechten en logboek.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Db, Flash};
use App\Game\Admin\{Rights, StaffLog};
use App\Game\{Announcement, Markup, Newspaper, Poll};

final class AdminNewsController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('news');
        $this->screen('nieuws', 'Nieuws', [
            'announcements' => Announcement::all('LIMIT 5'),
            'articles' => Newspaper::articles('LIMIT 5'),
            'polls' => Poll::running($this->me()->id),
            'totals' => [Announcement::count(), Newspaper::countArticles(), count(Poll::running($this->me()->id))],
        ]);
    }

    public function announce(): void
    {
        $this->crew('/aankondigingen');
        $title = Markup::clean(str_replace("\n", ' ', input('title')), 120);
        $this->publish(Announcement::publish($this->me()->id, $title, Markup::clean(input('body'), 5000)), '/aankondigingen', 'De aankondiging staat online. Alle spelers krijgen er een teller bij.', "zette een aankondiging online: {$title}", 'title', 'body');
    }

    public function removeAnnouncement(string $id): void
    {
        $this->crew('/aankondigingen');
        $title = Db::value('SELECT title FROM announcements WHERE id = ?', [(int) $id]) ?? flash_to('/aankondigingen', 'info', 'Die aankondiging is er niet meer.');
        Announcement::remove((int) $id);
        $this->done('/aankondigingen', 'De aankondiging is gewist.', "wiste de aankondiging: {$title}");
    }

    public function article(): void
    {
        $this->crew('/krant');
        $title = Markup::clean(str_replace("\n", ' ', input('title')), 120);
        $result = Newspaper::publish($this->me()->id, $title, Markup::clean(input('body'), 8000), input('image'));
        $this->publish($result, is_string($result) ? '/krant#crew' : "/krant/artikel/{$result}", 'Het artikel staat in de krant.', "schreef een artikel in de krant: {$title}", 'title', 'body', 'image');
    }

    public function removeArticle(string $id): void
    {
        $this->crew('/krant');
        $article = Newspaper::article((int) $id) ?? flash_to('/krant', 'info', 'Dit artikel bestaat niet meer.');
        Newspaper::removeArticle((int) $id);
        $this->done('/krant', 'Het artikel is weg uit de krant.', "wiste het artikel: {$article['title']}");
    }

    public function poll(): void
    {
        $this->crew('/polls');
        $question = Markup::clean(str_replace("\n", ' ', input('question')), 200);
        $this->publish(Poll::create($this->me()->id, $question, explode("\n", input('options')), input('hidden') === '1'), '/polls', 'De poll staat online.', "startte een poll: {$question}", 'question', 'options');
    }

    public function closePoll(string $id): void
    {
        $this->crew('/polls');
        if (!Poll::close((int) $id)) {
            flash_to('/polls/afgelopen', 'info', 'Deze poll is al gesloten.');
        }
        $question = (string) Db::value('SELECT question FROM polls WHERE id = ?', [(int) $id]);
        $this->done('/polls/afgelopen', 'De poll is gesloten.', "sloot de poll: {$question}");
    }

    /** Wie dit niet mag, blijft op de pagina waar hij was. */
    private function crew(string $path): void
    {
        if (!Rights::can($this->me(), 'news')) {
            flash_to($path, 'bad', Rights::closed('news') . '.');
        }
    }

    private function publish(int|string $result, string $path, string $good, string $log, string ...$keep): never
    {
        if (is_string($result)) {
            Flash::keepInput(...$keep);
            flash_to($path, 'info', $result . '.');
        }
        $this->done($path, $good, $log);
    }

    private function done(string $path, string $good, string $log): never
    {
        StaffLog::add($this->me(), 'nieuws', $log);
        flash_to($path, 'good', $good);
    }
}
