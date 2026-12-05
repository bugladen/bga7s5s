<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Monsignor;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;

class Card_05Monsignor_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Monsignor';
    }

    public function tests(): array
    {
        return [
            'is a villain priest zealot spy castille with Covert Action' => function () {
                $card = new _05Monsignor();
                Assert::instanceOf(Character::class, $card, 'Character');
                Assert::instanceOf(IHasActions::class, $card, 'actions');
                Assert::same(5, $card->Resolve, 'resolve');
                Assert::same(2, $card->Combat, 'combat');
                Assert::same(1, $card->Finesse, 'finesse');
                Assert::same(2, $card->Influence, 'influence');
                Assert::true($card->hasTrait('Villain'), 'Villain');
                Assert::true($card->hasTrait('Priest'), 'Priest');
                Assert::true($card->hasTrait('Zealot'), 'Zealot');
                Assert::true($card->hasTrait('Spy'), 'Spy');
                Assert::true($card->hasTrait('Castille'), 'Castille');
                Assert::count(1, $card->getActions(), 'action');
            },

            // WHY: Opposing (= co-located enemy) characters cannot have ModifiedInfluence
            // above printed Influence. Excess is tracked and restored on leave. Flat −1
            // (Giacinto) would under/over-restore a +2 attachment bump.
            'caps opposing Influence at printed base and restores on leave' => function () {
                $world = new TestWorld();
                $monsignor = $world->placeCharacter(new _05Monsignor(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);
                $foe->Influence = 1;
                $foe->ModifiedInfluence = 3;

                $enter = new EventCardMoved();
                $enter->cardId = $foe->Id;
                $enter->fromLocation = Game::LOCATION_CITY_FORUM;
                $enter->toLocation = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($monsignor, $enter);
                Assert::true($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'stamped');
                Assert::same(2, $monsignor->CappedAmounts[$foe->Id] ?? 0, 'excess 2');
                $reduced = $world->theah->queuedOfType(EventCharacterInfluenceModified::class)[0];
                Assert::same(1, $reduced->NewInfluence, 'clamped to base');

                $world->theah->takeQueuedEvents();
                $world->fireOn($monsignor, $enter);
                Assert::count(0, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'idempotent');

                $leave = new EventCardMoved();
                $leave->cardId = $monsignor->Id;
                $leave->fromLocation = Game::LOCATION_CITY_DOCKS;
                $leave->toLocation = Game::LOCATION_CITY_FORUM;
                $foe->Location = Game::LOCATION_CITY_DOCKS;
                $foe->ModifiedInfluence = 1;
                $world->fireOn($monsignor, $leave);
                Assert::false($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'cleared on leave');
                Assert::same(3, $world->theah->queuedOfType(EventCharacterInfluenceModified::class)[0]->NewInfluence, '+2 back');
                Assert::same([], $monsignor->CappedAmounts, 'amounts cleared');
            },

            'does not stamp when Influence is already at or below base' => function () {
                $world = new TestWorld();
                $monsignor = $world->placeCharacter(new _05Monsignor(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);
                $foe->Influence = 2;
                $foe->ModifiedInfluence = 2;

                $enter = new EventCardMoved();
                $enter->cardId = $foe->Id;
                $enter->fromLocation = Game::LOCATION_CITY_FORUM;
                $enter->toLocation = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($monsignor, $enter);
                Assert::false($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'no excess');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'no event');
            },

            'blanking and destruction clear every stamp' => function () {
                $world = new TestWorld();
                $monsignor = $world->placeCharacter(new _05Monsignor(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $foe->Influence = 1;
                $foe->ModifiedInfluence = 2;
                $monsignor->CappedAmounts[$foe->Id] = 1;
                $foe->addCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);

                $monsignor->onAbilitiesBlanked($world->theah);
                Assert::false($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'blank clears');
                Assert::same(3, $world->theah->queuedOfType(EventCharacterInfluenceModified::class)[0]->NewInfluence, '+1 restored');

                $foe->ModifiedInfluence = 2;
                $monsignor->CappedAmounts[$foe->Id] = 1;
                $foe->addCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);
                $world->theah->takeQueuedEvents();
                $destroyed = new EventCharacterDestroyed();
                $destroyed->characterId = $monsignor->Id;
                $world->fireOn($monsignor, $destroyed);
                Assert::false($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'death clears');
            },

            'home never counts and re-absorbs mid-aura Influence gains' => function () {
                $world = new TestWorld();
                $monsignor = $world->placeCharacter(new _05Monsignor(), Game::LOCATION_PLAYER_HOME, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $foe->Influence = 1;
                $foe->ModifiedInfluence = 3;

                $home = new EventCardMoved();
                $home->cardId = $foe->Id;
                $home->fromLocation = Game::LOCATION_CITY_FORUM;
                $home->toLocation = Game::LOCATION_PLAYER_HOME;
                $world->fireOn($monsignor, $home);
                Assert::false($foe->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION), 'home never counts');

                $monsignor->Location = Game::LOCATION_CITY_DOCKS;
                $foe->Location = Game::LOCATION_CITY_DOCKS;
                $foe->ModifiedInfluence = 1;
                $monsignor->CappedAmounts[$foe->Id] = 2;
                $foe->addCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);

                // External +1 while capped — true was 3, New=2 → must re-absorb to base.
                $foe->ModifiedInfluence = 2;
                $gain = new EventCharacterInfluenceModified();
                $gain->CharacterId = $foe->Id;
                $gain->OldInfluence = 1;
                $gain->NewInfluence = 2;
                $gain->Reason = 'Crystal Eye';
                $world->fireOn($monsignor, $gain);
                Assert::same(3, $monsignor->CappedAmounts[$foe->Id] ?? 0, 'excess grew');
                Assert::same(1, $world->theah->queuedOfType(EventCharacterInfluenceModified::class)[0]->NewInfluence, 're-clamped');
            },
        ];
    }
}
