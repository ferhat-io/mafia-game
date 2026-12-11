<?php

/**
 * Spelersprofiel met beoordeling en prikbord.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{ContactKind, Contacts, PlainText, Player, Profile};

final class ProfileController
{
    public function mine(): void
    {
        redirect(profile_url(Auth::player()->name));
    }

    public function show(string $name): void
    {
        $me = Auth::player();
        $target = strcasecmp($name, $me->name) === 0 ? $me : Player::named($name);
        if ($target === null) {
            $newName = Profile::renamed($name);
            if ($newName !== null) {
                redirect(profile_url($newName));
            }
            http_response_code(404);
            View::page('spelers/profile-missing', ['title' => 'Speler niet gevonden', 'name' => $name]);

            return;
        }

        $extra = Profile::extra($target->id);
        $pager = new Pager(Profile::commentTotal($target->id), 10);
        View::page('spelers/profile', [
            'title' => $target->name,
            'target' => $target,
            'isMe' => $target->id === $me->id,
            'extra' => $extra,
            'rank' => Profile::title($target, (int) $extra['house_price']),
            'away' => Profile::whereabouts($target),
            'actions' => $target->id === $me->id ? [] : Profile::actions($me, $target),
            'lists' => Contacts::kinds($me->id, $target->id),
            'rating' => Profile::rating($target->id, $me->id),
            'friends' => Contacts::countAdded($target->id, ContactKind::Friend),
            'enemies' => Contacts::countAdded($target->id, ContactKind::Blocked),
            'comments' => Profile::comments($target->id, $pager),
            'commentLock' => Profile::commentLocked($me, $target),
            'pager' => $pager,
        ]);
    }

    public function rate(string $name): void
    {
        $me = Auth::player();
        $target = $this->find($name);
        $score = match (input('oordeel')) {
            'goed' => 1,
            'slecht' => -1,
            default => 0,
        };
        if ($target->id === $me->id) {
            Flash::add('info', 'Je kan jezelf niet beoordelen.');
        } elseif ($score !== 0) {
            Profile::rate($target->id, $me->id, $score);
            Flash::add('good', $score === 1 ? "Je geeft {$target->name} een goede naam." : "Je geeft {$target->name} een slechte naam.");
        }
        redirect(profile_url($target->name));
    }

    public function comment(string $name): void
    {
        $me = Auth::player();
        $target = $this->find($name);
        $message = PlainText::clean(input('reactie'));
        $max = (int) config('spelers.comment.max');
        $lock = Profile::commentLocked($me, $target);
        $error = match (true) {
            $lock !== null => $lock . '.',
            $message === '' => 'Schrijf eerst iets.',
            mb_strlen($message) > $max => 'Dat is te lang. Hou het onder de ' . num($max) . ' tekens.',
            !Profile::comment($me, $target, $message) => 'Rustig aan. Wacht even voor je opnieuw iets schrijft.',
            default => null,
        };
        if ($error !== null) {
            Flash::keepInput('reactie');
            flash_to(profile_url($target->name), 'info', $error);
        }
        redirect(profile_url($target->name) . '#prikbord');
    }

    public function removeComment(string $id): void
    {
        $name = Profile::removeComment(Auth::player(), (int) $id);
        $name === null
            ? flash_to('/profiel', 'info', 'Deze reactie kan je niet weghalen.')
            : flash_to(profile_url($name), 'good', 'De reactie is weg.');
    }

    private function find(string $name): Player
    {
        return Player::named($name) ?? flash_to('/spelers', 'info', 'Deze speler bestaat niet.');
    }
}
