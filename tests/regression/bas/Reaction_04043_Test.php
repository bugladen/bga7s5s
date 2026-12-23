<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04043;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04043;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventHighDramaPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_04043_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_04043';
    }

    public function tests(): array
    {
        return [
            // WHY: En Garde at High Drama end, and the city location must be uncontrolled
            // on the Control_ global and still claimable. Claim spends. A location that
            // became controlled before the click throws so the window stays open.
            'claims her uncontrolled location at the end of high drama' => function () {
                $world = new TestWorld();
                $sango = $world->placeCharacter(new _04043(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_04043 $reaction */
                $reaction = $sango->getReactions()[0];
                $end = new EventHighDramaPhaseEnd();

                $world->fireOn($sango, $end);
                Assert::same('reaction', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'offered');

                $reaction->performReaction($world->game, 0, '', 'claim');
                Assert::true($reaction->Used, 'spent');
                Assert::same(Game::LOCATION_CITY_DOCKS, $world->theah->queuedOfType(EventLocationClaimed::class)[0]->location, 'docks');

                $reaction->Used = false;
                $world->theah->takeQueuedEvents();
                $world->fireOn($sango, $end);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_DOCKS, 2);
                $threw = false;
                try {
                    $reaction->performReaction($world->game, 0, '', 'claim');
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'already claimed');
                Assert::false($reaction->Used, 'throw does not spend');

                $world->game->setControllerForLocation(Game::LOCATION_CITY_DOCKS, 0);
                $world->theah->takeQueuedEvents();
                $sango->Engaged = true;
                $world->fireOn($sango, $end);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'engaged');

                $sango->Engaged = false;
                $sango->Location = Game::LOCATION_PLAYER_HOME;
                $world->fireOn($sango, $end);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'home');

                $sango->Location = Game::LOCATION_CITY_DOCKS;
                $world->theah->setLocationCanBeClaimed(Game::LOCATION_CITY_DOCKS, false);
                $world->fireOn($sango, $end);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'cannot be claimed');
            },

            // WHY: Equal Claim (_03cd12) queues EventLocationBecomesUncontrolled during
            // EventHighDramaPhaseEnd, so Sango's location is still controlled on PhaseEnd
            // and only becomes uncontrolled when that event drains in HIGH_DRAMA_END_EVENTS.
            'offers reaction when location becomes uncontrolled during high drama end' => function () {
                $world = new TestWorld();
                $sango = $world->placeCharacter(new _04043(), Game::LOCATION_CITY_BAZAAR, 1);
                /** @var Reaction_04043 $reaction */
                $reaction = $sango->getReactions()[0];

                $world->game->setControllerForLocation(Game::LOCATION_CITY_BAZAAR, 2);
                $world->game->gamestate->currentMainStateId = States::HIGH_DRAMA_END_EVENTS;

                // Still controlled on EventHighDramaPhaseEnd — not offered yet.
                $world->fireOn($sango, new EventHighDramaPhaseEnd());
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'controlled on phase end');

                // Different location becoming uncontrolled does not trigger Sango.
                $otherUncontrolled = new EventLocationBecomesUncontrolled();
                $otherUncontrolled->location = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($sango, $otherUncontrolled);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'other location');

                // Outside HIGH_DRAMA_END_EVENTS does not trigger Sango.
                $world->game->setControllerForLocation(Game::LOCATION_CITY_BAZAAR, 0);
                $world->game->gamestate->currentMainStateId = States::HIGH_DRAMA_PLAYER_TURN_EVENTS;
                $bazaarUncontrolled = new EventLocationBecomesUncontrolled();
                $bazaarUncontrolled->location = Game::LOCATION_CITY_BAZAAR;
                $world->fireOn($sango, $bazaarUncontrolled);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'outside high drama end');

                // In HIGH_DRAMA_END_EVENTS after EventHub clears controller -> offered and claimable.
                $world->game->gamestate->currentMainStateId = States::HIGH_DRAMA_END_EVENTS;
                $world->fireOn($sango, $bazaarUncontrolled);
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offered after Equal Claim');
                Assert::same('reaction', $transitions[0]->transition, 'reaction transition');

                $reaction->performReaction($world->game, 0, '', 'claim');
                Assert::true($reaction->Used, 'spent');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $world->theah->queuedOfType(EventLocationClaimed::class)[0]->location, 'bazaar claimed');
            },
        ];
    }
}
