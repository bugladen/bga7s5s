<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01046;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01055;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01060;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04cd01;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04cd04;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05DabneyUS01;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Gasp;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Refuge;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03032;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03066;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02058;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipping;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventHighDramaPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;

class Card_03066_Test extends TestCase
{
    public function name(): string
    {
        return '_03066 Shackles';
    }

    public function tests(): array
    {
        return [
            'constructs a neutral restraint that can equip to opponents' => function () {
                $card = new _03066();
                Assert::instanceOf(FactionAttachment::class, $card, 'attachment');
                Assert::true($card->CanEquipToOpponents, 'opponents');
                Assert::same(0, $card->WealthCost, 'wealth');
                Assert::same(0, $card->Riposte, 'riposte');
                Assert::same(1, $card->Parry, 'parry');
                Assert::same(2, $card->Thrust, 'thrust');
                Assert::true($card->hasFaction('Neutral'), 'Neutral');
                Assert::true($card->hasTrait('Chains'), 'Chains');
                Assert::true($card->hasTrait('Restraint'), 'Restraint');
            },

            // WHY: The equip target is not "your performer". You need your own character at
            // that City location with strictly higher Finesse. Same controller is rejected
            // first. Home is rejected even when a higher-Finesse ally shares LOCATION_PLAYER_HOME
            // (shared string across players). Equipping stamps the cannot-move condition.
            // End of High Drama destroys it.
            'equips only to an opposing character with less finesse' => function () {
                $world = new TestWorld();
                $shackles = $world->placeCard(new _03066(), Game::LOCATION_HAND, 1);
                $target = $world->placeCharacter(new GenericCharacter('Target'), Game::LOCATION_CITY_DOCKS, 2);
                $ally = $world->placeCharacter(new GenericCharacter('Ally'), Game::LOCATION_CITY_DOCKS, 1);
                $homeTarget = $world->placeCharacter(new GenericCharacter('Home Target'), Game::LOCATION_PLAYER_HOME, 2);
                $homeAlly = $world->placeCharacter(new GenericCharacter('Home Ally'), Game::LOCATION_PLAYER_HOME, 1);
                $equipping = new EventAttachmentEquipping();
                $equipping->theah = $world->theah;
                $equipping->attachmentId = $shackles->Id;
                $equipping->characterId = $target->Id;
                $equipping->playerId = 1;

                $ally->ModifiedFinesse = 1;
                $target->ModifiedFinesse = 1;
                $threw = false;
                try {
                    $shackles->eventCheck($equipping);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'not less finesse');

                $ally->ModifiedFinesse = 3;
                $shackles->eventCheck($equipping);

                $equipping->playerId = 2;
                $threw = false;
                try {
                    $shackles->eventCheck($equipping);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'same controller');

                $equipping->playerId = 1;
                $equipping->characterId = $homeTarget->Id;
                $homeAlly->ModifiedFinesse = 5;
                $homeTarget->ModifiedFinesse = 1;
                $threw = false;
                try {
                    $shackles->eventCheck($equipping);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'Home rejected despite higher-Finesse Home ally');

                Assert::false($shackles->canAttachTo($ally), 'ally controller matches shackles');
                Assert::true($shackles->canAttachTo($target), 'opposing city');
                Assert::false($shackles->canAttachTo($homeTarget), 'opposing Home');

                $shackles->AttachedToId = $target->Id;
                $equipped = new EventAttachmentEquipped();
                $equipped->attachmentId = $shackles->Id;
                $equipped->characterId = $target->Id;
                $world->fireOn($shackles, $equipped);
                Assert::true($target->hasCondition(Game::SHACKLES_CONDITION), 'stamped');

                $end = new EventHighDramaPhaseEnd();
                $world->fireOn($shackles, $end);
                Assert::same($shackles->Id, $world->theah->queuedOfType(EventAttachmentUnequipped::class)[0]->attachmentId, 'unequip');
                $discard = $world->theah->queuedOfType(EventCardDiscardedFromPlay::class)[0];
                Assert::same($shackles->Id, $discard->cardId, 'discard');
                Assert::true($discard->asEffect, 'effect');

                $unequipped = new EventAttachmentUnequipped();
                $unequipped->attachmentId = $shackles->Id;
                $unequipped->characterId = $target->Id;
                $world->fireOn($shackles, $unequipped);
                Assert::false($target->hasCondition(Game::SHACKLES_CONDITION), 'cleared');

                $shackles->AttachedToId = 0;
                $world->theah->queuedEvents = [];
                $world->fireOn($shackles, $end);
                Assert::count(0, $world->theah->queuedOfType(EventAttachmentUnequipped::class), 'not attached');
            },

            'blocks basic move and pure-move actions for shackled characters' => function () {
                $world = new TestWorld();

                $shackled = $world->placeCharacter(new GenericCharacter('Shackled'), Game::LOCATION_CITY_DOCKS, 1);
                $shackled->Traits[] = 'Academic';
                $shackled->addCondition(Game::SHACKLES_CONDITION);

                Assert::true($shackled->cannotMove(), 'cannotMove reflects SHACKLES_CONDITION');
                Assert::false($world->theah->characterCanMove($shackled), 'characterCanMove false when shackled');
                Assert::false($world->theah->playerCanMove(1), 'playerCanMove false when only character is shackled');

                // Pure-move RiskAction (01060) unavailable when only character in play is shackled
                $risk01060 = $world->placeCard(new _01060(), Game::LOCATION_HAND, 1);
                Assert::false($risk01060->getActions()[0]->isAvailableToPlayer(1, $world->theah), '01060 unavailable when only ally shackled');

                // Pure-move AttachmentAction (04cd01) unavailable when equipped host is shackled
                $att04cd01 = $world->placeCard(new _04cd01(), Game::LOCATION_CITY_DOCKS, 1);
                $att04cd01->AttachedToId = $shackled->Id;
                $shackled->Attachments[] = $att04cd01->Id;
                Assert::false($att04cd01->getActions()[0]->isAvailableToPlayer(1, $world->theah), '04cd01 unavailable when host shackled');

                // Pure-move RiskAction (05Refuge) excludes shackled Academic performer
                $refuge = $world->placeCard(new _05Refuge(), Game::LOCATION_HAND, 1);
                Assert::false($refuge->getActions()[0]->isAvailableToPlayer(1, $world->theah), '05Refuge unavailable when Academic shackled');

                // Pure-move opposing target (01055 / 05Gasp) excludes shackled enemy
                $shackledEnemy = $world->placeCharacter(new GenericCharacter('Shackled Enemy'), Game::LOCATION_CITY_DOCKS, 2);
                $shackledEnemy->Wounds = 1;
                $shackledEnemy->addCondition(Game::SHACKLES_CONDITION);

                $card01055 = $world->placeCard(new _01055(), Game::LOCATION_HAND, 1);
                Assert::false($card01055->getActions()[0]->isAvailableToPlayer(1, $world->theah), '01055 unavailable when only opposing target shackled');

                $gasp = $world->placeCard(new _05Gasp(), Game::LOCATION_HAND, 1);
                Assert::false($gasp->getActions()[0]->isAvailableToPlayer(1, $world->theah), '05Gasp unavailable when only wounded opposing target shackled');

                // Move-then-challenge (05DabneyUS01) unavailable when Valeri is shackled
                $valeri = $world->placeCharacter(new _05DabneyUS01(), Game::LOCATION_CITY_DOCKS, 1);
                $adjEnemy = $world->placeCharacter(new GenericCharacter('Adj Enemy'), Game::LOCATION_CITY_FORUM, 2);
                Assert::true($valeri->getActions()[0]->isAvailableToPlayer(1, $world->theah), '05DabneyUS01 available before shackles');
                $valeri->addCondition(Game::SHACKLES_CONDITION);
                Assert::false($valeri->getActions()[0]->isAvailableToPlayer(1, $world->theah), '05DabneyUS01 unavailable when shackled');

                // Intervene-via-move reaction (02058) excludes shackled performer (only decline button remains)
                $r02058 = $world->placeCard(new _02058(), Game::LOCATION_HAND, 1);
                $homeAlly = $world->placeCharacter(new GenericCharacter('Ally at Forum'), Game::LOCATION_CITY_FORUM, 1);
                $homeAlly->addCondition(Game::SHACKLES_CONDITION);
                $world->game->globals->set(Game::CHOSEN_TARGET, $shackled->Id);
                $buttons02058 = $r02058->getReactions()[0]->getReactionButtonProperties($world->theah);
                Assert::count(1, $buttons02058, '02058 offers only decline when adjacent ally is shackled');
                Assert::same('pass', $buttons02058[0]['reaction'], 'only button is pass');
            },

            'multi-effect actions resolve non-move effects under do-as-much-as-possible when shackled' => function () {
                // 01046a: Engage • Wound + Move — when shackled, skips location picker and still engages + wounds
                $world = new TestWorld();
                $host01046 = $world->placeCharacter(new GenericCharacter('Host 01046'), Game::LOCATION_CITY_DOCKS, 1);
                $host01046->addCondition(Game::SHACKLES_CONDITION);
                $att01046 = $world->placeCard(new _01046(), Game::LOCATION_CITY_DOCKS, 1);
                $att01046->AttachedToId = $host01046->Id;
                $host01046->Attachments[] = $att01046->Id;
                $action01046a = $att01046->getActions()[0];
                Assert::true($action01046a->isAvailableToPlayer(1, $world->theah), '01046a remains available when shackled');

                $trigger = new EventActionTriggered();
                $trigger->playerId = 1;
                $trigger->actionId = $action01046a->Id;
                $world->fireOn($att01046, $trigger);
                Assert::count(1, $world->theah->queuedOfType(EventCardEngaged::class), '01046a engages');
                Assert::count(1, $world->theah->queuedOfType(EventCharacterBeingWounded::class), '01046a wounds');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), '01046a skips move');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), '01046a resolves');

                // 03032: RiskAction Wound + Move + Extra Action — when shackled, skips location picker and still wounds
                $world2 = new TestWorld();
                $host03032 = $world2->placeCharacter(new GenericCharacter('Host 03032'), Game::LOCATION_CITY_DOCKS, 1);
                $host03032->Traits[] = 'Sorcerer';
                $host03032->addCondition(Game::SHACKLES_CONDITION);
                $risk03032 = $world2->placeCard(new _03032(), Game::LOCATION_HAND, 1);
                $action03032 = $risk03032->getActions()[0];
                Assert::true($action03032->isAvailableToPlayer(1, $world2->theah), '03032 remains available when shackled');
                $world2->game->globals->set(Game::CHOSEN_PERFORMER, $host03032->Id);

                $trigger2 = new EventActionTriggered();
                $trigger2->playerId = 1;
                $trigger2->actionId = $action03032->Id;
                $world2->fireOn($risk03032, $trigger2);
                Assert::count(1, $world2->theah->queuedOfType(EventCharacterBeingWounded::class), '03032 wounds');
                Assert::count(0, $world2->theah->queuedOfType(EventCardMoving::class), '03032 skips move');
                Assert::count(1, $world2->theah->queuedOfType(EventActionResolved::class), '03032 resolves');

                // 04cd04: Engage • Make adjacent location uncontrolled + Move there — uncontrols without throwing
                $world3 = new TestWorld();
                $astrid = $world3->placeCharacter(new _04cd04(), Game::LOCATION_CITY_DOCKS, 1);
                $astrid->addCondition(Game::SHACKLES_CONDITION);
                $world3->theah->getCityLocation(Game::LOCATION_CITY_FORUM)->Controller = 2;
                $action04cd04 = $astrid->getActions()[0];
                Assert::true($action04cd04->isAvailableToPlayer(1, $world3->theah), '04cd04 remains available when shackled');
                $action04cd04->actFromActionWithIds($world3->game, States::HIGH_DRAMA_PLAYER_TURN_04CD04, 'highDramaPlayerTurn_04cd04', [Game::LOCATION_CITY_FORUM]);
                Assert::count(1, $world3->theah->queuedOfType(EventCardEngaged::class), '04cd04 engages');
                Assert::count(1, $world3->theah->queuedOfType(EventLocationBecomesUncontrolled::class), '04cd04 uncontrols adjacent location');
                Assert::count(1, $world3->theah->queuedOfType(EventActionResolved::class), '04cd04 resolves');

                // 05Retainer: moves Diplomat even if Retainer is shackled; unavailable if both shackled
                $world4 = new TestWorld();
                $retainer = $world4->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_DOCKS, 1);
                $diplomat = $world4->placeCharacter(new GenericCharacter('Diplomat'), Game::LOCATION_CITY_DOCKS, 1);
                $diplomat->Traits[] = 'Diplomat';
                $retainer->addCondition(Game::SHACKLES_CONDITION);
                $actionRetainer = $retainer->getActions()[0];
                Assert::true($actionRetainer->isAvailableToPlayer(1, $world4->theah), '05Retainer available when Diplomat can still move');
                $world4->game->globals->set(Game::CHOSEN_CARD, $diplomat->Id);
                $actionRetainer->actFromActionWithIds($world4->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2, 'highDramaPlayerTurn_05Retainer_2', [Game::LOCATION_CITY_FORUM]);
                $moves = $world4->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, '05Retainer queues only Diplomat move when Retainer shackled');
                Assert::same($diplomat->Id, $moves[0]->cardId, 'Diplomat is the mover');

                $diplomat->addCondition(Game::SHACKLES_CONDITION);
                Assert::false($actionRetainer->isAvailableToPlayer(1, $world4->theah), '05Retainer unavailable when both shackled');
            },
        ];
    }
}
