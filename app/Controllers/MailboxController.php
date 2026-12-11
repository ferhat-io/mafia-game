<?php

/**
 * Postvak: ontvangen, verzonden, gesprekken en nieuwe berichten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Contacts, Mailbox, PlainText, Player};

final class MailboxController
{
    public function inbox(): void
    {
        $me = Auth::player();
        $pager = new Pager(Mailbox::senders($me->id));
        $this->list('Postvak', false, $pager, Mailbox::inbox($me->id, $pager));
    }

    public function sent(): void
    {
        $me = Auth::player();
        $pager = new Pager(Mailbox::sentTotal($me->id));
        $this->list('Verzonden', true, $pager, Mailbox::sent($me->id, $pager));
    }

    public function talk(string $name): void
    {
        $me = Auth::player();
        $other = $this->find($name);
        $pager = new Pager(Mailbox::talkTotal($me->id, $other->id), 20);
        $messages = Mailbox::talk($me->id, $other->id, $pager);
        Mailbox::markRead($me->id, $other->id);
        View::page('spelers/conversation', [
            'title' => "Post met {$other->name}",
            'other' => $other,
            'messages' => $messages,
            'pager' => $pager,
            'lock' => Mailbox::locked($me, $other),
        ]);
    }

    public function compose(): void
    {
        $me = Auth::player();
        $to = old('aan') !== '' ? old('aan') : (is_string($_GET['aan'] ?? null) ? mb_substr(trim($_GET['aan']), 0, 20) : '');
        $other = $to === '' || strcasecmp($to, $me->name) === 0 ? null : Player::named($to);
        View::page('spelers/compose', [
            'title' => 'Nieuw bericht',
            'to' => $to,
            'lock' => $other === null ? null : Mailbox::locked($me, $other),
            'names' => Contacts::names($me->id),
        ]);
    }

    public function send(): void
    {
        $me = Auth::player();
        $name = input('aan');
        $subject = mb_substr(PlainText::clean(strtr(input('onderwerp'), "\r\n", '  ')), 0, (int) config('spelers.message.subject_max'));
        $body = PlainText::clean(input('bericht'));
        $max = (int) config('spelers.message.body_max');
        $to = $name === '' ? null : (strcasecmp($name, $me->name) === 0 ? $me : Player::named($name));

        $error = match (true) {
            $name === '' => 'Vul in naar wie je bericht moet.',
            $to === null => "Er is geen speler die {$name} heet.",
            $to->id === $me->id => 'Een bericht aan jezelf heeft weinig zin.',
            $body === '' => 'Schrijf eerst een bericht.',
            mb_strlen($body) > $max => 'Je bericht is te lang. Hou het onder de ' . num($max) . ' tekens.',
            default => null,
        };
        if ($error === null && Mailbox::isDouble($me->id, $to->id, $body)) {
            redirect($this->talkUrl($to) . '#laatste');
        }
        $lock = $error === null ? Mailbox::locked($me, $to) : null;
        $error ??= $lock !== null ? $lock . '.' : (Mailbox::tooFast($me->id) ? 'Je verstuurt te snel. Wacht een minuutje.' : null);
        if ($error !== null) {
            Flash::keepInput('aan', 'onderwerp', 'bericht');
            Flash::add('info', $error);
            redirect(input('gesprek') === '1' && $to !== null && $to->id !== $me->id ? $this->talkUrl($to) : '/postvak/nieuw');
        }

        Mailbox::send($me->id, $to->id, $subject, $body);
        Flash::add('good', "Je bericht aan {$to->name} is verstuurd.");
        redirect($this->talkUrl($to) . '#laatste');
    }

    public function read(): void
    {
        $count = Mailbox::markRead(Auth::player()->id);
        flash_to('/postvak', 'info', $count === 0 ? 'Je had alles al gelezen.' : 'Alles staat op gelezen.');
    }

    public function clear(string $side): void
    {
        $sent = $side === 'verzonden';
        $count = Mailbox::clear(Auth::player()->id, $sent);
        flash_to($sent ? '/postvak/verzonden' : '/postvak', 'good', $count === 1 ? 'Er is 1 bericht gewist.' : 'Er zijn ' . num($count) . ' berichten gewist.');
    }

    public function delete(string $id): void
    {
        $name = input('met');
        $ok = Mailbox::delete(Auth::player()->id, (int) $id);
        $other = $name === '' ? null : Player::named($name);
        flash_to($other === null ? '/postvak' : $this->talkUrl($other), $ok ? 'good' : 'info', $ok ? 'Het bericht is gewist.' : 'Dit bericht is er niet meer.');
    }

    public function deleteTalk(string $name): void
    {
        $other = $this->find($name);
        Mailbox::deleteTalk(Auth::player()->id, $other->id);
        flash_to('/postvak', 'good', "Je post met {$other->name} is gewist.");
    }

    public function report(string $id): void
    {
        $ok = Mailbox::report(Auth::player()->id, (int) $id, mb_substr(PlainText::clean(input('reden')), 0, 255));
        $other = input('met') === '' ? null : Player::named(input('met'));
        flash_to($other === null ? '/postvak' : $this->talkUrl($other), $ok ? 'good' : 'info', $ok ? 'Bedankt. De crew bekijkt dit bericht.' : 'Dit bericht is al gemeld of bestaat niet meer.');
    }

    public function download(string $side): void
    {
        $me = Auth::player();
        $sent = $side === 'verzonden';
        $lines = [($sent ? 'Verzonden' : 'Ontvangen') . " berichten van {$me->name}, " . day(date('Y-m-d H:i:s')), ''];
        foreach (Mailbox::archive($me->id, $sent) as $m) {
            array_push($lines, str_repeat('-', 40), ($sent ? 'Aan: ' : 'Van: ') . $m['username'], 'Wanneer: ' . day($m['created_at']));
            if ($m['subject'] !== '') {
                $lines[] = 'Onderwerp: ' . $m['subject'];
            }
            array_push($lines, '', $m['body'], '');
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="post-' . ($sent ? 'verzonden' : 'ontvangen') . '-' . date('Y-m-d') . '.txt"');
        header('Cache-Control: no-store');
        echo implode("\r\n", $lines);
    }

    private function list(string $title, bool $sent, Pager $pager, array $rows): void
    {
        $me = Auth::player();
        View::page('spelers/mailbox', [
            'title' => $title,
            'sent' => $sent,
            'rows' => $rows,
            'pager' => $pager,
            'unread' => Mailbox::unread($me->id),
        ]);
    }

    private function find(string $name): Player
    {
        $other = Player::named($name);
        if ($other === null || $other->id === Auth::player()->id) {
            flash_to('/postvak', 'info', 'Met deze speler kan je geen post wisselen.');
        }

        return $other;
    }

    private function talkUrl(Player $other): string
    {
        return '/postvak/gesprek/' . rawurlencode($other->name);
    }
}
