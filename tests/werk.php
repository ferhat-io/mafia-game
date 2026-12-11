<?php

/**
 * Werk: banen, school, banken, sturen, vastgoed, reizen en bedrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;
use App\Game\{BankAccount, CompanyNight, Job, Player, School, Work};

$ago = static fn (int $seconds): string => date('Y-m-d H:i:s', time() - $seconds);
$has = static fn (string $flash, string $part): bool => str_contains($flash, $part);
$company = static fn (int $director, string $column): mixed => Db::value("SELECT {$column} FROM companies WHERE director_id = ?", [$director]);

$a = player('WerkEen', ['cash' => 1000]);
$b = player('WerkTwee', ['cash' => 1000]);
$c = player('WerkDrie', ['cash' => 1000]);
Db::run("DELETE FROM companies WHERE name IN ('Werk Test BV', 'Werk Nieuw BV')");

foreach (['/baan', '/school', '/bank', '/cyberbank', '/overmaken/WerkTwee', '/vastgoed', '/reisbureau', '/bedrijf', '/bedrijven', '/bedrijf/oprichten', '/bedrijf/oprichten?soort=3', '/bedrijf/punten', '/bedrijven?soort=2'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200, (string) $a->status);
}
check('onbekende speler geeft 404', $a->get('/overmaken/BestaatNiet')->status === 404);
check('onbekend bedrijf geeft 404', $a->get('/bedrijf/999999')->status === 404);

// Banen
$job = static fn (string $name): int => (int) Db::value('SELECT id FROM jobs WHERE name = ?', [$name]);
$rank = static fn (string $name): int => (int) Db::value('SELECT id FROM job_ranks WHERE name = ?', [$name]);
$a->post('/baan/' . $job('Ziekenhuis'));
check('te zwak voor het ziekenhuis', $a->stat('job_rank_id') === null && $has($a->flash(), 'Nog'), $a->flash());
check('promotie zonder baan', $has($a->post('/baan/promotie')->flash(), 'geen baan'));
$a->post('/baan/' . $job('McDaniels'));
check('aangenomen', (int) $a->stat('job_rank_id') === $rank('Schoonmaker'), $a->flash());
check('pagina van je baan', $has($a->get('/baan')->text(), 'Schoonmaker bij McDaniels'));
check('geen tweede baan', $has($a->post('/baan/' . $job('Politiek'))->flash(), 'al een baan'));
check('nog geen promotie', $has($a->post('/baan/promotie')->flash(), 'nog niet goed genoeg'));
$a->set(['strength' => 800, 'labour' => 1300, 'iq' => 60]);
$a->post('/baan/promotie');
check('promotie slaat rangen over', (int) $a->stat('job_rank_id') === $rank('Drive-inmedewerker'), $a->flash());
Job::payDue();
check('nog geen loon op de eerste dag', (int) $a->stat('cash') === 1000);
Db::run('UPDATE job_contracts SET paid_at = ? WHERE user_id = ?', [$ago(2 * 86400 + 60), $a->id]);
Job::payDue();
check('twee dagen loon', (int) $a->stat('cash') === 2000, (string) $a->stat('cash'));
check('twee dagen winst', (float) $a->stat('labour') === 1360.0 && (float) $a->stat('iq') === 70.0);
Job::payDue();
check('loon maar een keer', (int) $a->stat('cash') === 2000);
check('bericht over het loon', Db::value("SELECT 1 FROM player_events WHERE user_id = ? AND message LIKE '%loon%'", [$a->id]) !== null);
$a->post('/baan/ontslag');
check('ontslag', $a->stat('job_rank_id') === null && Db::value('SELECT 1 FROM job_contracts WHERE user_id = ?', [$a->id]) === null);

// School
$course = static fn (string $name): int => (int) Db::value('SELECT id FROM courses WHERE name = ?', [$name]);
$a->set(['cash' => 600, 'iq' => 10]);
check('te duur', $has($a->post('/school/' . $course('Parkour'))->flash(), 'tekort') && $a->stat('course_id') === null);
$a->post('/school/' . $course('Avondschool'));
check('opleiding begonnen', (int) $a->stat('course_id') === $course('Avondschool') && (int) $a->stat('cash') === 100, $a->flash());
$a->set(['cash' => 5000]);
check('een opleiding tegelijk', $has($a->post('/school/' . $course('Boekhouden'))->flash(), 'al een opleiding'));
School::finishDue();
check('nog niet klaar', $a->stat('course_id') !== null);
$a->set(['course_until' => $ago(5)]);
$a->get('/school');
check('diploma', $a->stat('course_id') === null && $a->stat('course_until') === null && (float) $a->stat('iq') === 30.0, (string) $a->stat('iq'));
School::finishDue();
check('winst maar een keer', (float) $a->stat('iq') === 30.0);
check('niet twee keer hetzelfde', $has($a->post('/school/' . $course('Avondschool'))->flash(), 'al gevolgd'));
$a->post('/school/' . $course('Boekhouden'));
$a->set(['course_until' => $ago(5)]);
School::finishDue();
check('diploma via de cron', $a->stat('course_id') === null && (float) $a->stat('iq') === 60.0);

// Bank
$a->set(['cash' => 19999]);
check('rekening te duur', $has($a->post('/bank/openen')->flash(), 'tekort') && $a->stat('bank') === null);
check('storten zonder rekening', $has($a->post('/bank/storten', ['amount' => '100'])->flash(), 'geen rekening'));
$a->set(['cash' => 30000]);
$a->post('/bank/openen');
check('rekening geopend', (int) $a->stat('bank') === 0 && (int) $a->stat('cash') === 10000, $a->flash());
check('geen tweede rekening', $has($a->post('/bank/openen')->flash(), 'al een rekening') && (int) $a->stat('cash') === 10000);
$a->post('/bank/storten', ['amount' => '1.000']);
check('storten kost 2%', (int) $a->stat('bank') === 980 && (int) $a->stat('cash') === 9000, $a->flash());
foreach (['-500', '0', 'abc', ''] as $wrong) {
    $a->post('/bank/storten', ['amount' => $wrong]);
    $a->post('/bank/opnemen', ['amount' => $wrong]);
    check("bedrag '{$wrong}' geweigerd", (int) $a->stat('bank') === 980 && (int) $a->stat('cash') === 9000, $a->flash());
}
$a->post('/bank/storten', ['amount' => '9001']);
check('meer storten dan je hebt', (int) $a->stat('cash') === 9000);
$a->post('/bank/opnemen', ['amount' => '981']);
check('meer opnemen dan er staat', (int) $a->stat('bank') === 980);
$a->post('/bank/opnemen', ['amount' => '480']);
check('opnemen is gratis', (int) $a->stat('bank') === 500 && (int) $a->stat('cash') === 9480);
check('overschrijven zonder rekening bij de ander', $has($a->post('/bank/overschrijven', ['name' => 'WerkTwee', 'amount' => '100'])->flash(), 'heeft geen rekening') && (int) $a->stat('bank') === 500);
check('overschrijven naar jezelf', $has($a->post('/bank/overschrijven', ['name' => 'WerkEen', 'amount' => '100'])->flash(), 'jezelf') && (int) $a->stat('bank') === 500);
$b->set(['bank' => 0]);
$a->post('/bank/overschrijven', ['name' => 'werktwee', 'amount' => '100']);
check('overgeschreven', (int) $a->stat('bank') === 400 && (int) $b->stat('bank') === 100, $a->flash());
$a->post('/bank/overschrijven', ['name' => 'WerkTwee', 'amount' => '401']);
check('niet meer overschrijven dan er staat', (int) $a->stat('bank') === 400);
check('overschrijving in het logboek', Db::value("SELECT amount FROM transfers WHERE kind = 'bank' AND from_id = ? AND to_id = ?", [$a->id, $b->id]) !== null);
$a->set(['cyber_bank' => 1000]);
Player::act($a->id, BankAccount::addInterest(...));
check('rente', (int) $a->stat('bank') === 408 && (int) $a->stat('cyber_bank') === 1070);
check('cyberbank kost 15%', $a->post('/cyberbank/storten', ['amount' => '1000'])->stat('cyber_bank') == 1920, $a->flash());
check('rente heeft een maximum', BankAccount::Bank->interest(10 ** 12) === 5000000);
check('kost heeft een maximum', BankAccount::Bank->fee(10 ** 9) === 10000 && BankAccount::Cyber->fee(10 ** 9) === 1500000);
check('bank met inhoud laadt', $a->get('/bank')->status === 200 && $a->get('/cyberbank')->status === 200);

// Geld en kristallen sturen
$a->set(['cash' => 500, 'crystals' => 10]);
$b->set(['cash' => 0, 'crystals' => 0]);
$a->post('/overmaken/WerkTwee', ['kind' => 'cash', 'amount' => '200']);
check('geld gestuurd', (int) $a->stat('cash') === 300 && (int) $b->stat('cash') === 200, $a->flash());
$a->post('/overmaken/WerkTwee', ['kind' => 'crystals', 'amount' => '3']);
check('kristallen gestuurd', (int) $a->stat('crystals') === 7 && (int) $b->stat('crystals') === 3, $a->flash());
foreach (['-50', '301', '0'] as $wrong) {
    $a->post('/overmaken/WerkTwee', ['kind' => 'cash', 'amount' => $wrong]);
    check("{$wrong} sturen geweigerd", (int) $a->stat('cash') === 300 && (int) $b->stat('cash') === 200);
}
$a->post('/overmaken/WerkTwee', ['kind' => 'bank', 'amount' => '100']);
check('onbekende soort is gewoon geld', (int) $a->stat('cash') === 200 && (int) $a->stat('bank') === 408);
$a->post('/overmaken/WerkEen', ['kind' => 'cash', 'amount' => '100']);
check('niet naar jezelf', (int) $a->stat('cash') === 200 && $has($a->flash(), 'jezelf'), $a->flash());
check('ontvanger krijgt bericht', Db::value("SELECT 1 FROM player_events WHERE user_id = ? AND message LIKE 'WerkEen stuurde je \$200.'", [$b->id]) !== null);
check('met laatste overdrachten', $has($a->get('/overmaken/WerkTwee')->text(), 'Laatst verstuurd'));

// Vastgoed
$house = static fn (string $name): int => (int) Db::value('SELECT id FROM houses WHERE name = ?', [$name]);
$a->set(['cash' => 60000, 'will' => 100]);
check('huis te duur', $has($a->post('/vastgoed/' . $house('Woonwagen'))->flash(), 'tekort') && (int) $a->stat('house_id') === 1);
$a->post('/vastgoed/' . $house('Hut'));
check('hut gekocht', (int) $a->stat('house_id') === $house('Hut') && (int) $a->stat('cash') === 10000 && (int) $a->stat('will_max') === 125 && (int) $a->stat('will') === 100, $a->flash());
$a->post('/vastgoed/' . $house('Hut'));
check('niet twee keer hetzelfde huis', (int) $a->stat('cash') === 10000);
$a->set(['cash' => 50000, 'will' => 125]);
$a->post('/vastgoed/' . $house('Woonwagen'));
check('oud huis ingeruild', (int) $a->stat('house_id') === $house('Woonwagen') && (int) $a->stat('cash') === 0, $a->flash());
$a->post('/vastgoed/' . $house('Hut'));
check('niet achteruit', (int) $a->stat('house_id') === $house('Woonwagen'));
$a->post('/vastgoed/verkopen', ['house' => (string) $house('Kasteel')]);
check('andermans huis verkopen', (int) $a->stat('cash') === 0);
$a->post('/vastgoed/verkopen', ['house' => (string) $house('Woonwagen')]);
check('verkocht, wil zakt', (int) $a->stat('house_id') === 1 && (int) $a->stat('cash') === 100000 && (int) $a->stat('will') === 100 && (int) $a->stat('will_max') === 100, $a->flash());
$a->post('/vastgoed/verkopen', ['house' => (string) $house('Woonwagen')]);
$a->post('/vastgoed/verkopen', ['house' => '1']);
check('niet twee keer verkopen', (int) $a->stat('cash') === 100000);

// Reizen
$city = static fn (string $name): int => (int) Db::value('SELECT id FROM cities WHERE name = ?', [$name]);
$a->set(['cash' => 2999]);
check('ticket te duur', $has($a->post('/reisbureau/' . $city('Spanje'), ['way' => 'car'])->flash(), 'tekort'));
$a->set(['cash' => 50000]);
check('te laag level', $has($a->post('/reisbureau/' . $city('Las Vegas'), ['way' => 'plane'])->flash(), 'level 10') && (int) $a->stat('city_id') === 1);
check('onbekende manier', $has($a->post('/reisbureau/' . $city('Spanje'), ['way' => 'fiets'])->flash(), 'Kies') && (int) $a->stat('cash') === 50000);
check('al in de stad', $has($a->post('/reisbureau/1', ['way' => 'car'])->flash(), 'al in'));
$a->post('/reisbureau/' . $city('Spanje'), ['way' => 'train']);
check('vertrokken', (int) $a->stat('city_id') === $city('Spanje') && (int) $a->stat('cash') === 35000 && strtotime($a->stat('travel_until')) - time() > 200, $a->flash());
check('onderweg', $has($a->get('/reisbureau')->text(), 'Je bent op reis'));
$a->post('/reisbureau/1', ['way' => 'plane']);
check('niet opnieuw vertrekken', (int) $a->stat('city_id') === $city('Spanje') && (int) $a->stat('cash') === 35000);
$a->set(['travel_until' => null]);
$a->post('/reisbureau/1', ['way' => 'plane']);
check('terug duurt even lang', (int) $a->stat('city_id') === 1 && strtotime($a->stat('travel_until')) - time() > 90, $a->flash());
$a->set(['travel_until' => null, 'jail_until' => date('Y-m-d H:i:s', time() + 100), 'jail_reason' => 'Test', 'cash' => 90000]);
$a->post('/reisbureau/' . $city('Spanje'), ['way' => 'car']);
check('niet reizen vanuit de cel', (int) $a->stat('city_id') === 1);
$a->set(['jail_until' => null]);

// Bedrijf oprichten
$type = (int) Db::value("SELECT id FROM company_types WHERE name = 'Bloemenwinkel'");
$a->set(['cash' => 150000, 'level' => 4]);
check('te laag level', $has($a->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV'])->flash(), 'level 5'));
$a->set(['level' => 5, 'cash' => 99999]);
check('te weinig geld', $has($a->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV'])->flash(), 'tekort'));
$a->set(['cash' => 150000]);
check('lege naam', $has($a->post('/bedrijf/oprichten', ['type' => $type, 'name' => '<b>'])->flash(), 'naam'));
$a->set(['job_rank_id' => $rank('Schoonmaker')]);
check('niet met een baan', $has($a->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV'])->flash(), 'al een baan'));
$a->set(['job_rank_id' => null]);
$a->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV']);
check('bedrijf opgericht', $company($a->id, 'name') === 'Werk Test BV' && (int) $a->stat('cash') === 50000, $a->flash());
check('geen tweede bedrijf', $has($a->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Nieuw BV'])->flash() . $a->text(), 'Werk Test BV') && (int) $a->stat('cash') === 50000);
check('directeur neemt geen baan', $has($a->post('/baan/' . $job('McDaniels'))->flash(), 'werkt al bij'));
$id = (int) $company($a->id, 'id');
foreach (['/bedrijf', '/bedrijf/personeel', '/bedrijf/beheer', '/bedrijf/punten', "/bedrijf/{$id}", '/bedrijven'] as $path) {
    check("{$path} laadt voor de directeur", $a->get($path)->status === 200);
}

// Solliciteren
check('sollicitatie zonder brief', $has($b->post("/bedrijf/{$id}/solliciteren", ['message' => ''])->flash(), 'Schrijf'));
$b->post("/bedrijf/{$id}/solliciteren", ['message' => "Ik werk hard <script>alert(1)</script>"]);
check('gesolliciteerd', Db::value('SELECT 1 FROM company_applications WHERE user_id = ?', [$b->id]) !== null, $b->flash());
check('niet twee keer', $has($b->post("/bedrijf/{$id}/solliciteren", ['message' => 'Nog eens'])->flash(), 'ligt bij'));
check('brief is veilig', !str_contains($a->get('/bedrijf/personeel')->html, '<script>alert(1)') && $has($a->text(), 'Ik werk hard'));
$b->post("/bedrijf/{$id}/intrekken");
check('ingetrokken', Db::value('SELECT 1 FROM company_applications WHERE user_id = ?', [$b->id]) === null);
$b->post("/bedrijf/{$id}/solliciteren", ['message' => 'Toch wel']);
$c->post("/bedrijf/{$id}/solliciteren", ['message' => 'Ik ook']);
$app = static fn (int $player): int => (int) Db::value('SELECT id FROM company_applications WHERE user_id = ?', [$player]);
$appB = $app($b->id);
$b->post('/bedrijf/personeel/aannemen', ['application' => $appB]);
check('jezelf aannemen mag niet', Db::value('SELECT 1 FROM company_members WHERE user_id = ?', [$b->id]) === null);
$a->post('/bedrijf/personeel/aannemen', ['application' => $appB]);
check('aangenomen in het bedrijf', (int) Db::value('SELECT company_id FROM company_members WHERE user_id = ?', [$b->id]) === $id, $a->flash());
check('sollicitatie is weg', $has($a->post('/bedrijf/personeel/aannemen', ['application' => $appB])->flash(), 'niet meer'));
$a->post('/bedrijf/personeel/weigeren', ['application' => $app($c->id)]);
check('geweigerd', Db::value('SELECT 1 FROM company_applications WHERE user_id = ?', [$c->id]) === null && Db::value('SELECT 1 FROM company_members WHERE user_id = ?', [$c->id]) === null);
check('werknemer ziet het bedrijf', $has($b->get('/bedrijf')->text(), 'Jouw plek') && $has($b->text(), 'Bloemist'));
check('werknemer mag niet in het beheer', $has($b->get('/bedrijf/beheer')->flash(), 'alleen de directeur'));
check('werknemer mag geen tweede baan', $has($b->post('/baan/' . $job('McDaniels'))->flash(), 'werkt al bij'));

// Kas
$a->post('/bedrijf/storten', ['amount' => '20.000']);
check('in de kas', (int) $company($a->id, 'cash') === 20000 && (int) $a->stat('cash') === 30000, $a->flash());
$a->post('/bedrijf/storten', ['amount' => '-5000']);
$a->post('/bedrijf/beheer/opnemen', ['amount' => '-5000']);
$a->post('/bedrijf/beheer/opnemen', ['amount' => '20001']);
check('kas niet misbruikt', (int) $company($a->id, 'cash') === 20000 && (int) $a->stat('cash') === 30000);
$cashB = (int) $b->stat('cash');
$b->post('/bedrijf/beheer/opnemen', ['amount' => '5000']);
$c->post('/bedrijf/beheer/opnemen', ['amount' => '5000']);
check('kas leeghalen zonder rechten', (int) $company($a->id, 'cash') === 20000 && (int) $b->stat('cash') === $cashB);
$a->post('/bedrijf/beheer/opnemen', ['amount' => '1000']);
check('directeur neemt op', (int) $company($a->id, 'cash') === 19000 && (int) $a->stat('cash') === 31000);

// Personeel
$member = static fn (string $column): mixed => Db::value("SELECT {$column} FROM company_members WHERE user_id = ?", [$b->id]);
$cleaner = (int) Db::value("SELECT id FROM company_ranks WHERE type_id = ? AND name = 'Schoonmaker'", [$type]);
$a->post('/bedrijf/personeel/rang', ['member' => $b->id, 'rank' => $cleaner]);
check('rang gegeven', (int) $member('rank_id') === $cleaner && (int) $member('wage') === 750, $a->flash());
$a->post('/bedrijf/personeel/rang', ['member' => $b->id, 'rank' => (int) Db::value("SELECT id FROM company_ranks WHERE name = 'Speler'")]);
check('rang van een ander soort bedrijf', (int) $member('rank_id') === $cleaner);
$a->post('/bedrijf/personeel/loon', ['member' => $b->id, 'wage' => '2.000']);
check('loon aangepast', (int) $member('wage') === 2000, $a->flash());
$a->post('/bedrijf/personeel/loon', ['member' => $b->id, 'wage' => '1000000']);
check('loon heeft een maximum', (int) $member('wage') === 2000);
$a->post('/bedrijf/personeel/bonus', ['member' => $b->id, 'amount' => '500']);
check('bonus', (int) $b->stat('cash') === $cashB + 500 && (int) $company($a->id, 'cash') === 18500, $a->flash());
$a->post('/bedrijf/personeel/bonus', ['member' => $c->id, 'amount' => '500']);
check('geen bonus voor een vreemde', (int) $company($a->id, 'cash') === 18500);
$a->post('/bedrijf/personeel/ontslaan', ['member' => $a->id]);
check('directeur ontslaat zichzelf niet', (int) $company($a->id, 'id') === $id);
$a->post('/bedrijf/ontslag');
check('directeur stapt niet op', (int) $company($a->id, 'id') === $id && $has($a->flash(), 'directeur'));

// Nacht
$a->set(['labour' => 100, 'company_points' => 0]);
$b->set(['labour' => 100, 'company_points' => 0, 'cash' => 0]);
CompanyNight::one($id);
$profit = (int) $company($a->id, 'profit');
check('omzet klopt', $profit >= 5110 && $profit <= 10990, (string) $profit);
check('loon gaat uit de kas', (int) $company($a->id, 'cash') === 18500 + $profit - 2000);
check('werknemer is betaald', (int) $b->stat('cash') === 2000 && (float) $b->stat('labour') === 120.0 && (int) $b->stat('company_points') === 1);
check('directeur leert bij', (float) $a->stat('labour') === 150.0 && (int) $a->stat('company_points') === 1);
check('bedrijf krijgt naam', (int) $company($a->id, 'rating') === 10, (string) $company($a->id, 'rating'));

// Te weinig geld voor de lonen
Db::run('UPDATE companies SET cash = 0 WHERE id = ?', [$id]);
Db::run('UPDATE company_members SET wage = 50000 WHERE user_id = ?', [$b->id]);
CompanyNight::one($id);
$owed = (int) $member('owed');
check('loon tegoed', $owed > 30000 && (int) $company($a->id, 'cash') === 0, (string) $owed);
Db::run('UPDATE companies SET cash = ? WHERE id = ?', [$owed + 100, $id]);
$a->post('/bedrijf/beheer/opnemen', ['amount' => '50']);
check('eerst het loon betalen', (int) $company($a->id, 'cash') === $owed + 100 && $has($a->flash(), 'achterstallige'), $a->flash());
check('waarschuwing op de pagina', $has($a->get('/bedrijf')->text(), 'Loon tegoed'));
$before = (int) $b->stat('cash');
$a->post('/bedrijf/beheer/loon');
check('achterstallig loon betaald', (int) $b->stat('cash') === $before + $owed && (int) $company($a->id, 'cash') === 100 && (int) $member('owed') === 0, $a->flash());

// Uitbreiden en beveiligen
$a->post('/bedrijf/beheer/uitbreiden');
check('uitbreiden kost te veel', (int) $company($a->id, 'spots') === 4);
Db::run('UPDATE companies SET cash = 7000000, security = 5 WHERE id = ?', [$id]);
$a->post('/bedrijf/beheer/uitbreiden');
check('uitgebreid', (int) $company($a->id, 'spots') === 9 && (int) $company($a->id, 'cash') === 1000000, $a->flash());
Db::run('UPDATE companies SET cash = 2000000 WHERE id = ?', [$id]);
$a->post('/bedrijf/beheer/beveiligen');
check('beveiligd', (int) $company($a->id, 'security') === 15 && (int) $company($a->id, 'cash') === 200000, $a->flash());
$a->post('/bedrijf/beheer/gegevens', ['name' => 'Werk Nieuw BV', 'description' => 'Wij zoeken <b>volk</b>']);
check('gegevens bewaard', $company($a->id, 'name') === 'Werk Nieuw BV' && (int) $company($a->id, 'is_hiring') === 0, $a->flash());
check('omschrijving is veilig', !str_contains($c->get("/bedrijf/{$id}")->html, '<b>volk</b>'));
check('geen sollicitaties meer', $has($c->post("/bedrijf/{$id}/solliciteren", ['message' => 'Hallo'])->flash(), 'zoekt nu niemand'));

// Overvallen
$c->set(['rob_skill' => 15, 'cash' => 0]);
$c->post("/bedrijf/{$id}/overvallen");
check('overval mislukt', $c->stat('jail_until') !== null && (int) $company($a->id, 'security') === 16 && (int) $c->stat('cash') === 0, $c->flash());
check('niet vanuit de cel', $has($c->post("/bedrijf/{$id}/overvallen")->flash(), 'cel'));
$c->set(['jail_until' => null, 'rob_skill' => 50]);
check('een keer per dag', $has($c->post("/bedrijf/{$id}/overvallen")->flash(), 'vandaag al'));
Db::run('UPDATE company_robberies SET created_at = NOW() - INTERVAL 1 DAY WHERE user_id = ?', [$c->id]);
$c->post("/bedrijf/{$id}/overvallen");
$loot = (int) $c->stat('cash');
check('overval gelukt', $loot >= 8000 && $loot <= 20000 && (int) $company($a->id, 'cash') === 200000 - $loot && (int) $company($a->id, 'security') === 15, $c->flash());
check('niet je eigen bedrijf', $has($b->post("/bedrijf/{$id}/overvallen")->flash(), 'eigen bedrijf'));

// Punten
$b->set(['company_points' => 9, 'labour' => 100]);
check('te weinig punten', $has($b->post('/bedrijf/punten', ['perk' => 'labour'])->flash(), 'tekort') && (int) $b->stat('company_points') === 9);
$b->set(['company_points' => 10]);
$b->post('/bedrijf/punten', ['perk' => 'labour']);
check('punten ingewisseld', (int) $b->stat('company_points') === 0 && (float) $b->stat('labour') === 200.0, $b->flash());
check('onbekend voordeel', $has($b->post('/bedrijf/punten', ['perk' => 'x'])->flash(), 'bestaat niet'));
$c->set(['company_points' => 10]);
check('punten alleen met werk', $has($c->post('/bedrijf/punten', ['perk' => 'labour'])->flash(), 'bedrijf werken'));
check('pagina met punten', $b->get('/bedrijf/punten')->status === 200);

// Doorgeven, ontslaan en sluiten
$a->post('/bedrijf/personeel/directeur', ['member' => $b->id]);
check('nieuwe directeur', (int) $company($b->id, 'id') === $id && (int) Db::value('SELECT company_id FROM company_members WHERE user_id = ?', [$a->id]) === $id, $a->flash());
$a->post('/bedrijf/beheer/sluiten');
check('oude directeur kan niet sluiten', (int) $company($b->id, 'id') === $id);
$b->post('/bedrijf/personeel/ontslaan', ['member' => $a->id]);
check('ontslagen', Db::value('SELECT 1 FROM company_members WHERE user_id = ?', [$a->id]) === null, $b->flash());
check('ontslagen speler ziet geen bedrijf', $has($a->get('/bedrijf')->text(), 'Word directeur'));
$cash = (int) $b->stat('cash');
$rest = (int) $company($b->id, 'cash');
$b->post('/bedrijf/beheer/sluiten');
check('gesloten met de rest van de kas', $company($b->id, 'id') === null && (int) $b->stat('cash') === $cash + $rest, $b->flash());

// Failliet
$b->set(['cash' => 100000, 'level' => 5]);
$b->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV']);
$id = (int) $company($b->id, 'id');
$c->post("/bedrijf/{$id}/solliciteren", ['message' => 'Hallo']);
$b->post('/bedrijf/personeel/aannemen', ['application' => $app($c->id)]);
$c->post('/bedrijf/ontslag');
check('zelf ontslag nemen', Db::value('SELECT 1 FROM company_members WHERE user_id = ?', [$c->id]) === null, $c->flash());
$c->post("/bedrijf/{$id}/solliciteren", ['message' => 'Hallo']);
$b->post('/bedrijf/personeel/aannemen', ['application' => $app($c->id)]);
Db::run('UPDATE company_members SET wage = 999999 WHERE user_id = ?', [$c->id]);
CompanyNight::one($id);
check('failliet', $company($b->id, 'id') === null && Db::value("SELECT 1 FROM player_events WHERE user_id = ? AND message LIKE '%failliet%'", [$c->id]) !== null);

// Alle plaatsen bezet
$b->set(['cash' => 100000]);
$b->post('/bedrijf/oprichten', ['type' => $type, 'name' => 'Werk Test BV']);
$id = (int) $company($b->id, 'id');
$c->post("/bedrijf/{$id}/solliciteren", ['message' => 'Hallo']);
Db::run('UPDATE companies SET spots = 0 WHERE id = ?', [$id]);
$b->post('/bedrijf/personeel/aannemen', ['application' => $app($c->id)]);
check('geen plaats', $has($b->flash(), 'bezet') && $app($c->id) > 0, $b->flash());
Db::run('UPDATE companies SET spots = 4 WHERE id = ?', [$id]);
$c->set(['job_rank_id' => $rank('Schoonmaker')]);
$b->post('/bedrijf/personeel/aannemen', ['application' => $app($c->id)]);
check('kandidaat heeft intussen werk', $has($b->flash(), 'ander werk'), $b->flash());

// Taken per nacht en het cronbestand
$ran = 0;
Work::nightly('werktest', static function () use (&$ran): void { $ran++; });
Work::nightly('werktest', static function () use (&$ran): void { $ran++; });
check('nachttaak maar een keer', $ran === 1);
Db::run("DELETE FROM work_nights WHERE task = 'werktest'");
check('cronbestand klopt', array_all(require ROOT . '/app/cron/werk.php', static fn (array $task): bool => is_int($task[0]) && is_callable($task[1])));

Db::run('DELETE FROM transfers WHERE from_id IN (?, ?, ?) OR to_id IN (?, ?, ?)', [$a->id, $b->id, $c->id, $a->id, $b->id, $c->id]);
