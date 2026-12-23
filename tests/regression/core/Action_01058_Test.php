<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_01058_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_01058';
    }

    private function withCombat(Character $character, int $combat): Character
    {
        $character->Combat = $combat;
        $character->ModifiedCombat = $combat;
        return $character;
    }

    /** @return array{0:\Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk,1:Character,2:Character} */
    private function scenario(TestWorld $world, int $performerCombat = 3, int $foeCombat = 1, array $foeTraits = []): array
    {
        $risk = $world->placeCard(new _01058(), Game::LOCATION_HAND, 1);
        $performer = $this->withCombat(
            $world->placeCharacter(new GenericCharacter('Performer'), Game::LOCATION_CITY_DOCKS, 1),
            $performerCombat
        );
        $foe = $this->withCombat(
            $world->placeCharacter(new GenericCharacter('Foe', $foeTraits), Game::LOCATION_CITY_DOCKS, 2),
            $foeCombat
        );
        return [$risk, $performer, $foe];
    }

    public function tests(): array
    {
        return [
            // WHY: card text says "City Action" but Action_01058 extends RiskAction, not RiskCityAction.
            // Availability is driven by getAvailablePerformers (city performer with weaker opposing
            // non-Leader at same location), not the RiskCityAction "any character in city" gate.
            'extends RiskAction not RiskCityAction' => function () {
                $risk = new _01058();
                $action = $risk->getActions()[0];
                Assert::instanceOf(\Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskAction::class, $action, 'RiskAction');
                Assert::false(
                    $action instanceof \Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskCityAction,
                    'not RiskCityAction'
                );
            },

            'available vs opposing non-Leader with lower Combat' => function () {
                $world = new TestWorld();
                [$risk, $performer] = $this->scenario($world);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'available');
                $performers = $action->getPerformersForAction(1, $world->theah);
                Assert::count(1, $performers, 'one performer');
                Assert::same($performer->Id, $performers[0]->Id, 'performer');
            },

            'unavailable when opposing Combat is equal' => function () {
                $world = new TestWorld();
                [$risk] = $this->scenario($world, 2, 2);
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'equal Combat');
            },

            'unavailable when opposing Combat is higher' => function () {
                $world = new TestWorld();
                [$risk] = $this->scenario($world, 1, 3);
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'higher Combat');
            },

            'unavailable when only opposing character is a Leader' => function () {
                $world = new TestWorld();
                [$risk] = $this->scenario($world, 3, 1, ['Leader']);
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Leader excluded');
            },

            'unavailable when the lower-Combat character is friendly' => function () {
                $world = new TestWorld();
                $risk = $world->placeCard(new _01058(), Game::LOCATION_HAND, 1);
                $this->withCombat($world->placeCharacter(new GenericCharacter('A'), Game::LOCATION_CITY_DOCKS, 1), 3);
                $this->withCombat($world->placeCharacter(new GenericCharacter('B'), Game::LOCATION_CITY_DOCKS, 1), 1);
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'friendly only');
            },

            'unavailable when card is not in hand' => function () {
                $world = new TestWorld();
                [$risk] = $this->scenario($world);
                $risk->Location = Game::LOCATION_CITY_DISCARD;
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'not in hand');
            },

            'trigger queues transition 01058' => function () {
                $world = new TestWorld();
                [$risk] = $this->scenario($world);
                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];

                $event = new EventActionTriggered();
                $event->actionId = $action->Id;
                $event->playerId = 1;
                $event->theah = $world->theah;
                $action->handleEvent($event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'one transition');
                Assert::same('01058', $transitions[0]->transition, 'transition');
            },

            'args list only valid opposing targets' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world);
                $this->withCombat($world->placeCharacter(new GenericCharacter('Strong'), Game::LOCATION_CITY_DOCKS, 2), 5);
                $world->placeCharacter(new GenericCharacter('Boss', ['Leader']), Game::LOCATION_CITY_DOCKS, 2);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                $args = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_01058, 'highDramaPhase01058');
                Assert::same($performer->Id, $args['performerId'], 'performerId');
                Assert::same([$foe->Id], $args['characterIds'], 'only weaker non-Leader');
            },

            // WHY (journal 2026-10-13): act queues ONLY EventCharacterTargeted so Unyielding
            // Loyalty can hold the cancel hook. Engage + Home must not sit beside the hook —
            // UL stores one event and deleteEventBatchs the rest (Sibella still went Home).
            'act queues only CharacterTargeted (UL cancel gate), not engage or Home' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                $action->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01058,
                    'highDramaPhase01058',
                    $foe->Id
                );

                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'one targeting');
                Assert::same($foe->Id, $targeted[0]->targetId, 'foe');
                Assert::same($action->Id, $targeted[0]->abilityId, 'ability');
                Assert::true($targeted[0]->batchId > 0, 'batched');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'no engage yet');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'no move yet');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'not resolved yet');
                Assert::count(1, $world->game->gamestate->transitions, 'nextState called');
            },

            // WHY: Surviving CharacterTargeted (Pass / NoD revert) emits engage then Home
            // with a shared batchId so UL can still sweep if offered again on engage.
            'surviving CharacterTargeted queues engage then Home then ActionResolved' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];

                $targeted = new EventCharacterTargeted();
                $targeted->abilityId = $action->Id;
                $targeted->targetId = $foe->Id;
                $targeted->sourceId = $risk->Id;
                $targeted->batchId = 42;
                $targeted->canceled = false;
                $targeted->theah = $world->theah;
                $action->handleEvent($targeted);

                $engage = $world->theah->queuedOfType(EventCardEngaged::class);
                Assert::count(1, $engage, 'engage');
                Assert::same($foe->Id, $engage[0]->cardId, 'engaged foe');
                Assert::same(42, $engage[0]->batchId, 'shared batch');

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, 'move');
                Assert::same($foe->Id, $moves[0]->cardId, 'moved foe');
                Assert::same(Game::LOCATION_CITY_DOCKS, $moves[0]->fromLocation, 'from');
                Assert::same(Game::LOCATION_PLAYER_HOME, $moves[0]->toLocation, 'Home');
                Assert::false($moves[0]->engage, 'move does not re-engage');
                Assert::same(42, $moves[0]->batchId, 'batched with engage');

                $order = array_map(fn($e) => $e::class, $world->theah->queuedEvents);
                $firstEngage = array_search(EventCardEngaged::class, $order, true);
                $firstMove = array_search(EventCardMoving::class, $order, true);
                Assert::true($firstEngage < $firstMove, 'engage before Home (Lodestone-safe)');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            // WHY: An already-engaged target does not become engaged again (would trigger
            // Blood in the Water _04cd19 and log a bogus engage), but still moves Home.
            'surviving CharacterTargeted on already-engaged target skips engage and still moves Home' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world);
                $foe->Engaged = true;
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];

                $targeted = new EventCharacterTargeted();
                $targeted->abilityId = $action->Id;
                $targeted->targetId = $foe->Id;
                $targeted->sourceId = $risk->Id;
                $targeted->batchId = 42;
                $targeted->canceled = false;
                $targeted->theah = $world->theah;
                $action->handleEvent($targeted);

                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'already engaged: no engage event');
                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, 'still moves Home');
                Assert::same($foe->Id, $moves[0]->cardId, 'moved foe');
                Assert::same(Game::LOCATION_PLAYER_HOME, $moves[0]->toLocation, 'Home');
                Assert::false($moves[0]->engage, 'move does not re-engage');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            // WHY: Successful UL leaves CharacterTargeted canceled — no Press the Advantage effects.
            'canceled CharacterTargeted queues no engage, move, or resolve' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];

                $targeted = new EventCharacterTargeted();
                $targeted->abilityId = $action->Id;
                $targeted->targetId = $foe->Id;
                $targeted->canceled = true;
                $targeted->theah = $world->theah;
                $action->handleEvent($targeted);

                Assert::count(0, $world->theah->queuedEvents, 'UL cancel holds effects');
            },

            'act rejects Leader and equal-Combat targets' => function () {
                $world = new TestWorld();
                [$risk, $performer, $foe] = $this->scenario($world, 3, 3);
                $leader = $this->withCombat(
                    $world->placeCharacter(new GenericCharacter('Boss', ['Leader']), Game::LOCATION_CITY_DOCKS, 2),
                    1
                );
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                /** @var Action_01058 $action */
                $action = $risk->getActions()[0];
                foreach ([$foe, $leader] as $target) {
                    $threw = false;
                    try {
                        $action->actFromActionWithId(
                            $world->game,
                            States::HIGH_DRAMA_PLAYER_TURN_01058,
                            'highDramaPhase01058',
                            $target->Id
                        );
                    } catch (\Throwable $e) {
                        $threw = true;
                    }
                    Assert::true($threw, 'rejects ' . $target->Name);
                }
                Assert::count(0, $world->theah->queuedEvents, 'nothing queued');
            },
        ];
    }
}
