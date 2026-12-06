<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericLeader;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskCityAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Gasp;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Gasp;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRiskThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Gasp_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Gasp';
    }

    /**
     * Risk in hand (player 1), performer + wounded foe (player 2) at the Docks.
     *
     * @return array{world: TestWorld, risk: Risk, action: Action_05Gasp, performer: GenericCharacter, foe: GenericCharacter}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $risk = $world->placeCard(new _05Gasp(), Game::LOCATION_HAND, 1);
        $performer = $world->placeCharacter(new GenericCharacter('Thug'), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $foe->Wounds = 1;
        /** @var Action_05Gasp $action */
        $action = $risk->getActions()[0];
        $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

        return compact('world', 'risk', 'action', 'performer', 'foe');
    }

    public function tests(): array
    {
        return [
            'is a Vodacce Risk City Action with Demoralize/Duress that targets characters' => function () {
                $card = new _05Gasp();
                Assert::instanceOf(Risk::class, $card, 'Risk');
                Assert::instanceOf(IRiskThatTargetsCharacters::class, $card, 'Cesca');
                Assert::same(0, $card->WealthCost, 'cost');
                Assert::same(0, $card->Riposte, 'riposte');
                Assert::same(3, $card->Parry, 'parry');
                Assert::same(2, $card->Thrust, 'thrust');
                Assert::true(in_array('Demoralize', $card->Traits, true), 'Demoralize');
                Assert::true(in_array('Duress', $card->Traits, true), 'Duress');
                Assert::count(1, $card->getActions(), 'one action');
                Assert::instanceOf(RiskCityAction::class, $card->getActions()[0], 'RiskCityAction');
                Assert::same(405100, States::HIGH_DRAMA_PLAYER_TURN_05GASP, 'state id avoids William 405010');
            },

            // WHY: Target is cost left of • — grey without an opposing wounded non-Leader
            // at the performer's City location. Home performers are not City Action eligible.
            'is only offered when a City performer faces an opposing wounded non-Leader' => function () {
                ['world' => $world, 'action' => $action, 'performer' => $performer, 'foe' => $foe] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $foe->Wounds = 0;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'unwounded');
                $foe->Wounds = 1;

                $leader = $world->placeCharacter(new GenericLeader('Boss'), Game::LOCATION_CITY_DOCKS, 2);
                $leader->Wounds = 1;
                $foe->Location = Game::LOCATION_CITY_FORUM;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Leader-only pool');
                $foe->Location = Game::LOCATION_CITY_DOCKS;

                $performer->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'home performer');
                $performer->Location = Game::LOCATION_CITY_DOCKS;

                $foe->Location = Game::LOCATION_CITY_FORUM;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'foe must share location');
                $foe->Location = Game::LOCATION_CITY_DOCKS;

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'restored');
            },

            'trigger queues transition 05Gasp' => function () {
                ['world' => $world, 'risk' => $risk, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($risk, $triggered);
                Assert::same('05Gasp', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'picker');
            },

            // WHY: Confirm only queues CharacterTargeted. Move Home runs from handleEvent when
            // that hook is not canceled — same seat as Commanding 03020 / Bleed Out 01160.
            'queues CharacterTargeted on confirm; moves Home only if targeting survives' => function () {
                ['world' => $world, 'risk' => $risk, 'action' => $action, 'performer' => $performer, 'foe' => $foe] = $this->scene();

                $args = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05GASP, 'highDramaPhase05Gasp');
                Assert::same([$foe->Id], $args['ids'], 'foe');
                Assert::same($performer->Id, $args['performerId'], 'performer');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05GASP, '', $foe->Id);
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'hook only');
                Assert::same($foe->Id, $targeted[0]->targetId, 'foe');
                Assert::same($action->Id, $targeted[0]->abilityId, 'ability');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'no move beside pick');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'no resolved beside pick');
                Assert::same('targetChosen', $world->game->gamestate->transitions[0], 'next');

                $hook = $targeted[0];
                $hook->canceled = true;
                $world->theah->takeQueuedEvents();
                $world->fireOn($risk, $hook);
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'cancel stops move');

                $hook->canceled = false;
                $world->fireOn($risk, $hook);
                $move = $world->theah->queuedOfType(EventCardMoving::class)[0];
                Assert::same($foe->Id, $move->cardId, 'foe');
                Assert::same(Game::LOCATION_PLAYER_HOME, $move->toLocation, 'home');
                Assert::false($move->engage, 'does not engage');
                Assert::same($risk->Id, $move->sourceId, 'risk');
                Assert::same($hook->batchId, $move->batchId, 'move shares batch');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');

                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05GASP, '', $performer->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'own character');
            },
        ];
    }
}
