<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRiskThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Cornered_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Cornered';
    }

    /**
     * Risk in hand (player 1), Duelist at Forum, wounded enemy at Docks.
     *
     * @return array{world: TestWorld, risk: Risk, action: Action_05Cornered, duelist: GenericCharacter, foe: GenericCharacter}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $risk = $world->placeCard(new _05Cornered(), Game::LOCATION_HAND, 1);
        $duelist = $world->placeCharacter(new GenericCharacter('Duelist', ['Duelist']), Game::LOCATION_CITY_FORUM, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $foe->Wounds = 1;
        /** @var Action_05Cornered $action */
        $action = $risk->getActions()[0];

        return compact('world', 'risk', 'action', 'duelist', 'foe');
    }

    public function tests(): array
    {
        return [
            'is a Vodacce Risk Action with Villainous/Relentless/Hunt that targets characters' => function () {
                $card = new _05Cornered();
                Assert::instanceOf(Risk::class, $card, 'Risk');
                Assert::instanceOf(IRiskThatTargetsCharacters::class, $card, 'Cesca');
                Assert::same(1, $card->WealthCost, 'cost');
                Assert::same(0, $card->Riposte, 'riposte');
                Assert::same(2, $card->Parry, 'parry');
                Assert::same(3, $card->Thrust, 'thrust');
                Assert::true(in_array('Villainous', $card->Traits, true), 'Villainous');
                Assert::true(in_array('Relentless', $card->Traits, true), 'Relentless');
                Assert::true(in_array('Hunt', $card->Traits, true), 'Hunt');
                Assert::count(1, $card->getActions(), 'one action');
                Assert::instanceOf(RiskAction::class, $card->getActions()[0], 'RiskAction');
                Assert::false($card->getActions()[0]->RequiresPerformerSelected, 'no performer');
                Assert::same(405012, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED, 'state id');
                Assert::same(4050122, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED_2, 'state 2');
            },

            // WHY: Grey without a wounded enemy that can move to a Duelist/Thug City location.
            'is only offered when a wounded enemy can move to a Duelist or Thug City location' => function () {
                ['world' => $world, 'action' => $action, 'duelist' => $duelist, 'foe' => $foe] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $foe->Wounds = 0;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'unwounded');
                $foe->Wounds = 1;

                $duelist->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Duelist not in City');
                $duelist->Location = Game::LOCATION_CITY_FORUM;

                $foe->Location = Game::LOCATION_CITY_FORUM;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'already at sole destination');
                $foe->Location = Game::LOCATION_CITY_DOCKS;

                $world->placeCharacter(new GenericCharacter('Thug', ['Thug']), Game::LOCATION_CITY_BAZAAR, 1);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'Thug destination works');
            },

            'trigger queues transition 05Cornered' => function () {
                ['world' => $world, 'risk' => $risk, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($risk, $triggered);
                Assert::same('05Cornered', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'picker');
            },

            // WHY: Character pick goes to _2 with Back. CharacterTargeted + move only at location confirm.
            'character then location; moves only if targeting survives' => function () {
                ['world' => $world, 'risk' => $risk, 'action' => $action, 'foe' => $foe] = $this->scene();

                $args = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED, 'highDramaPhase05Cornered');
                Assert::same([$foe->Id], $args['ids'], 'foe');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED, '', $foe->Id);
                Assert::same($foe->Id, $world->game->globals->get(Game::CHOSEN_TARGET), 'target stashed');
                Assert::same('characterChosen', end($world->game->gamestate->transitions), 'to _2');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterTargeted::class), 'no targeting yet');

                $args2 = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED_2, 'highDramaPhase05Cornered_2');
                Assert::same([Game::LOCATION_CITY_FORUM], $args2['locationIds'], 'Forum');
                Assert::same($foe->Id, $args2['characterId'], 'character');

                $action->actFromActionWithIds($world->game, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED_2, '', [Game::LOCATION_CITY_FORUM]);
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'hook only');
                Assert::same($foe->Id, $targeted[0]->targetId, 'foe');
                Assert::same($action->Id, $targeted[0]->abilityId, 'ability');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'no move beside confirm');
                Assert::same('locationChosen', end($world->game->gamestate->transitions), 'next');

                $hook = $targeted[0];
                $hook->canceled = true;
                $world->theah->takeQueuedEvents();
                $world->fireOn($risk, $hook);
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'cancel stops move');

                $hook->canceled = false;
                $world->fireOn($risk, $hook);
                $move = $world->theah->queuedOfType(EventCardMoving::class)[0];
                Assert::same($foe->Id, $move->cardId, 'foe');
                Assert::same(Game::LOCATION_CITY_FORUM, $move->toLocation, 'Forum');
                Assert::false($move->engage, 'does not engage');
                Assert::same($risk->Id, $move->sourceId, 'risk');
                Assert::same($hook->batchId, $move->batchId, 'move shares batch');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');

                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05CORNERED, '', $world->placeCharacter(new GenericCharacter('Mine'), Game::LOCATION_CITY_DOCKS, 1)->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'own character');
            },
        ];
    }
}
