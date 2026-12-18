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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03025;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques\Technique_03025b;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Technique_03025b_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_03025b';
    }

    /**
     * @return array{0:_03025,1:Technique_03025b,2:GenericCharacter}
     */
    private function scene(TestWorld $world): array
    {
        $angeline = $world->placeCharacter(new _03025(), Game::LOCATION_CITY_DOCKS, 1);
        $adversary = $world->placeCharacter(new GenericCharacter('Adversary'), Game::LOCATION_CITY_DOCKS, 2);
        $world->theah->duelActor = $angeline;
        $world->theah->duelOpponent = $adversary;
        $world->game->globals->set(Game::IN_DUEL, true);
        $world->game->globals->set(Game::DUEL_GAMBLED, true);
        /** @var Technique_03025b $technique */
        $technique = $angeline->getTechniques()[1];
        return [$angeline, $technique, $adversary];
    }

    public function tests(): array
    {
        return [
            // WHY: Gambling, she is the actor, and the adversary is still in play.
            // Destinations are city locations only. Both moves share a batchId so
            // Cornered's intercept extractEventBatch strips them together.
            'moves both participants to a city location on one batch' => function () {
                $world = new TestWorld();
                [$angeline, $technique, $adversary] = $this->scene($world);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'available');
                $world->game->globals->set(Game::DUEL_GAMBLED, false);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not gambled');
                $world->game->globals->set(Game::DUEL_GAMBLED, true);

                $world->game->discardOrLockerByCardId[$adversary->Id] = true;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'adversary gone');
                $world->game->discardOrLockerByCardId[$adversary->Id] = false;

                $resolve = new EventResolveTechnique();
                $resolve->theah = $world->theah;
                $resolve->techniqueId = $technique->Id;
                $resolve->playerId = 1;
                $technique->handleEvent($resolve);
                Assert::true($technique->Used, 'spent on resolve');
                Assert::same('03025b', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'picker');

                $args = $technique->getArgsFromTechnique($world->game, States::DUEL_CHOOSE_TECHNIQUE_03025B, 'x');
                Assert::true(in_array(Game::LOCATION_CITY_FORUM, $args['locationIds'], true), 'forum');
                Assert::false(in_array(Game::LOCATION_PLAYER_HOME, $args['locationIds'], true), 'home is not a city location');

                $threw = false;
                try {
                    $technique->actFromTechniqueWithIds($world->game, States::DUEL_CHOOSE_TECHNIQUE_03025B, 'x', [Game::LOCATION_PLAYER_HOME]);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'home rejected');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'nothing queued');

                $technique->actFromTechniqueWithIds($world->game, States::DUEL_CHOOSE_TECHNIQUE_03025B, 'x', [Game::LOCATION_CITY_BAZAAR]);
                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::same($adversary->Id, $moves[0]->cardId, 'adversary first');
                Assert::same($angeline->Id, $moves[1]->cardId, 'then Angeline');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $moves[0]->toLocation, 'destination');
                Assert::false($moves[0]->engage, 'adversary unengaged');
                Assert::false($moves[1]->engage, 'she unengaged');
                Assert::true($moves[0]->batchId !== null, 'adversary batched');
                Assert::same($moves[0]->batchId, $moves[1]->batchId, 'same batch');
                Assert::same([null], $world->game->gamestate->transitions, 'bare nextState');
            },

            // WHY: Dame of Swords (_02055) can copy 03025b on an accepted Challenge
            // (inDuel=false). Resolve must not queue a transition on 4550; instead
            // EventGenerateChallengeThreat + CHALLENGE_ACCEPTED queues "03025b" on
            // GENERATE_THREAT_EVENTS (4580), and actFromTechniqueWithIds uses CHOSEN_TARGET.
            'challenge copy defers picker to accepted GenerateChallengeThreat and moves via CHOSEN_TARGET' => function () {
                $world = new TestWorld();
                $angeline = $world->placeCharacter(new _03025(), Game::LOCATION_CITY_DOCKS, 1);
                $adversary = $world->placeCharacter(new GenericCharacter('Adversary'), Game::LOCATION_CITY_DOCKS, 2);
                $world->game->globals->set(Game::IN_DUEL, false);
                $world->game->globals->set(Game::CHOSEN_TARGET, $adversary->Id);
                /** @var Technique_03025b $technique */
                $technique = $angeline->getTechniques()[1];

                // EventResolveTechnique with inDuel=false must not queue a transition
                $resolve = new EventResolveTechnique();
                $resolve->theah = $world->theah;
                $resolve->techniqueId = $technique->Id;
                $resolve->playerId = 1;
                $resolve->inDuel = false;
                $technique->handleEvent($resolve);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no transition on challenge resolve');

                // Preview or unaccepted GenerateChallengeThreat must not queue a transition
                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, false);
                $threat = new EventGenerateChallengeThreat();
                $threat->theah = $world->theah;
                $threat->techniqueId = $technique->Id;
                $threat->preview = false;
                $technique->handleEvent($threat);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no transition when not accepted');

                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $threat->preview = true;
                $technique->handleEvent($threat);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no transition on preview');

                // Accepted, non-preview GenerateChallengeThreat queues "03025b"
                $threat->preview = false;
                $technique->handleEvent($threat);
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'picker queued on accepted challenge');
                Assert::same('03025b', $transitions[0]->transition, 'transition key');

                $args = $technique->getArgsFromTechnique($world->game, States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B, 'x');
                Assert::true(in_array(Game::LOCATION_CITY_FORUM, $args['locationIds'], true), 'challenge args include city locations');

                $technique->actFromTechniqueWithIds(
                    $world->game,
                    States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B,
                    'x',
                    [Game::LOCATION_CITY_BAZAAR]
                );
                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(2, $moves, 'both participants moved');
                Assert::same($adversary->Id, $moves[0]->cardId, 'CHOSEN_TARGET first');
                Assert::same($angeline->Id, $moves[1]->cardId, 'then actor');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $moves[0]->toLocation, 'destination');
                Assert::same($moves[0]->batchId, $moves[1]->batchId, 'shared batch');
                Assert::same([null], $world->game->gamestate->transitions, 'bare nextState');
            },

            'Harpoon on either participant blocks activation in a duel' => function () {
                $world = new TestWorld();
                [$angeline, $technique, $adversary] = $this->scene($world);
                $world->game->globals->set(Game::IN_DUEL, true);

                $activate = new EventTechniqueActivated();
                $activate->theah = $world->theah;
                $activate->techniqueId = $technique->Id;

                $angeline->addCondition(Game::HARPOON_CONDITION);
                $threwActor = false;
                try {
                    $technique->eventCheck($activate);
                } catch (UserException $e) {
                    $threwActor = true;
                }
                Assert::true($threwActor, 'blocked when actor is Harpooned');

                $angeline->removeCondition(Game::HARPOON_CONDITION);
                $adversary->addCondition(Game::HARPOON_CONDITION);
                $threwAdversary = false;
                try {
                    $technique->eventCheck($activate);
                } catch (UserException $e) {
                    $threwAdversary = true;
                }
                Assert::true($threwAdversary, 'blocked when adversary is Harpooned');
            },
        ];
    }
}
