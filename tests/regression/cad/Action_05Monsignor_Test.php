<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Monsignor;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Monsignor;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Monsignor_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Monsignor';
    }

    /**
     * @return array{0:_05Monsignor,1:Action_05Monsignor,2:GenericCharacter}
     */
    private function scene(TestWorld $world): array
    {
        $monsignor = $world->placeCharacter(new _05Monsignor(), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Scholar', ['Academic']), Game::LOCATION_CITY_FORUM, 2);
        /** @var Action_05Monsignor $action */
        $action = $monsignor->getActions()[0];
        return [$monsignor, $action, $foe];
    }

    public function tests(): array
    {
        return [
            'is a CharacterAction that targets characters' => function () {
                $action = new Action_05Monsignor();
                Assert::instanceOf(CharacterAction::class, $action, 'CharacterAction');
                Assert::instanceOf(IAbilityThatTargetsCharacters::class, $action, 'targets characters');
            },

            // WHY: Covert = uncontrolled City. Target left of • = enemy Sorcerer/Academic/Zealot
            // not already here. No Engage — engaged Monsignor remains eligible.
            'available for enemy Academic at uncontrolled City' => function () {
                $world = new TestWorld();
                [$monsignor, $action, $foe] = $this->scene($world);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'available');

                $monsignor->Engaged = true;
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'engaged still legal');
                $monsignor->Engaged = false;

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'controlled site');
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);

                $monsignor->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'not in the city');
                $monsignor->Location = Game::LOCATION_CITY_DOCKS;

                // WHY: hasTrait reads ModifiedTraits (copied from Traits at resetCard).
                $foe->Traits = [];
                $foe->ModifiedTraits = [];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'no trait');
                $foe->Traits = ['Academic'];
                $foe->ModifiedTraits = ['Academic'];

                $foe->Location = Game::LOCATION_CITY_DOCKS;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'already here');
                $foe->Location = Game::LOCATION_CITY_FORUM;

                $ally = $world->placeCharacter(new GenericCharacter('Ally', ['Sorcerer']), Game::LOCATION_CITY_BAZAAR, 1);
                [$allyOk] = $action->isValidTargetForAbility($world->game, $ally);
                Assert::false($allyOk, 'ally rejected');

                $zealot = $world->placeCharacter(new GenericCharacter('Zealot', ['Zealot']), Game::LOCATION_CITY_BAZAAR, 2);
                [$zealotOk] = $action->isValidTargetForAbility($world->game, $zealot);
                Assert::true($zealotOk, 'Zealot ok');

                $sorcerer = $world->placeCharacter(new GenericCharacter('Mage', ['Sorcerer']), Game::LOCATION_PLAYER_HOME, 2);
                [$sorcererOk] = $action->isValidTargetForAbility($world->game, $sorcerer);
                Assert::true($sorcererOk, 'Home Sorcerer ok');
            },

            'queues target step then moves on surviving CharacterTargeted' => function () {
                $world = new TestWorld();
                [$monsignor, $action, $foe] = $this->scene($world);

                $triggered = new EventActionTriggered();
                $triggered->theah = $world->theah;
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->theah->takeQueuedEvents();
                $action->handleEvent($triggered);
                Assert::same('05Monsignor', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'target step');

                $args = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05MONSIGNOR, 'x');
                Assert::same([$foe->Id], $args['ids'], 'the Academic');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05MONSIGNOR, 'x', $foe->Id);
                Assert::same($foe->Id, $world->game->globals->get(Game::CHOSEN_TARGET), 'target');
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'CharacterTargeted hook');
                Assert::same($foe->Id, $targeted[0]->targetId, 'foe targeted');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'no move yet');
                Assert::same(['targetChosen'], array_slice($world->game->gamestate->transitions, -1), 'target chosen');

                $world->theah->takeQueuedEvents();
                $survived = new EventCharacterTargeted();
                $survived->theah = $world->theah;
                $survived->abilityId = $action->Id;
                $survived->targetId = $foe->Id;
                $survived->sourceId = $monsignor->Id;
                $survived->playerId = 1;
                $action->handleEvent($survived);

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, 'move queued');
                Assert::same($foe->Id, $moves[0]->cardId, 'foe moves');
                Assert::same(Game::LOCATION_CITY_FORUM, $moves[0]->fromLocation, 'from Forum');
                Assert::same(Game::LOCATION_CITY_DOCKS, $moves[0]->toLocation, 'to Docks');
                Assert::false($moves[0]->engage, 'no engage');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },
        ];
    }
}
