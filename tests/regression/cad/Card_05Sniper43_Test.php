<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01049;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01074;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01055;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01055;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Sniper43;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Sniper43a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Sniper43b;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Sniper43;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDrawn;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventThreatModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Sniper43_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Sniper43';
    }

    /** @return array{0:_05Sniper43,1:Reaction_05Sniper43a,2:Reaction_05Sniper43b,3:Technique_05Sniper43} */
    private function place(TestWorld $world, string $location, int $controllerId = 1): array
    {
        $eleanor = $world->placeCharacter(new _05Sniper43(), $location, $controllerId);
        /** @var Reaction_05Sniper43a $equipDraw */
        $equipDraw = $eleanor->getReactions()[0];
        /** @var Reaction_05Sniper43b $challengeWound */
        $challengeWound = $eleanor->getReactions()[1];
        /** @var Technique_05Sniper43 $technique */
        $technique = $eleanor->getTechniques()[0];
        return [$eleanor, $equipDraw, $challengeWound, $technique];
    }

    private function issued(TestWorld $world, int $challengerId, int $defenderId): EventChallengeIssued
    {
        $event = new EventChallengeIssued();
        $event->challengerId = $challengerId;
        $event->defenderId = $defenderId;
        $event->playerId = 2;
        $event->theah = $world->theah;
        return $event;
    }

    private function equipped(TestWorld $world, int $characterId, int $attachmentId): EventAttachmentEquipped
    {
        $event = new EventAttachmentEquipped();
        $event->theah = $world->theah;
        $event->characterId = $characterId;
        $event->attachmentId = $attachmentId;
        return $event;
    }

    public function tests(): array
    {
        return [
            // WHY: v4.3 dropped the Ranged Weapon fiction — Long Shot needs a real gun now.
            'no longer counts as equipped with a Ranged Weapon without one' => function () {
                $world = new TestWorld();
                [$eleanor] = $this->place($world, Game::LOCATION_CITY_FORUM);

                Assert::false($eleanor->countsAsEquippedWithRangedWeapon($world->theah, 1), 'no fiction');

                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);
                $risk = $world->placeCard(new _01055(), Game::LOCATION_HAND, 1);
                $world->theah->duelActor = $eleanor;
                $world->theah->duelOpponent = $foe;

                /** @var Maneuver_01055 $maneuver */
                $maneuver = $risk->getManeuvers()[0];
                Assert::false($maneuver->isAvailableToPlayer(1, $world->theah), 'Long Shot needs a real gun');
            },

            'offers draw when she equips a Ranged Weapon; melee or fake or other host do not' => function () {
                $world = new TestWorld();
                [$eleanor, $equipDraw] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $flint = $world->placeCard(new _01049(), Game::LOCATION_CITY_FORUM, 1);

                $equipDraw->handleEvent($this->equipped($world, $eleanor->Id, $flint->Id));
                $buttons = array_column($equipDraw->getReactionButtonProperties($world->theah), 'reaction');
                Assert::same(['drawCard', 'pass'], $buttons, 'draw or pass');
                Assert::count(1, $world->theah->takeQueuedEvents(), 'offered');

                $rapier = $world->placeCard(new _01074(), Game::LOCATION_CITY_FORUM, 1);
                $equipDraw->handleEvent($this->equipped($world, $eleanor->Id, $rapier->Id));
                Assert::count(0, $world->theah->queuedEvents, 'melee Weapon');

                $flint->FakeAttachment = true;
                $equipDraw->handleEvent($this->equipped($world, $eleanor->Id, $flint->Id));
                Assert::count(0, $world->theah->queuedEvents, 'fake');

                $flint->FakeAttachment = false;
                $other = $world->placeCharacter(new GenericCharacter('Other'), Game::LOCATION_CITY_FORUM, 1);
                $equipDraw->handleEvent($this->equipped($world, $other->Id, $flint->Id));
                Assert::count(0, $world->theah->queuedEvents, 'not Eleanor');
            },

            'draw spends the equip reaction; pass does not' => function () {
                $world = new TestWorld();
                [$eleanor, $equipDraw] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $flint = $world->placeCard(new _01049(), Game::LOCATION_CITY_FORUM, 1);
                $equipDraw->handleEvent($this->equipped($world, $eleanor->Id, $flint->Id));

                $equipDraw->performReaction($world->game, 0, $equipDraw->Id, 'pass');
                Assert::false($equipDraw->Used, 'pass keeps it');
                Assert::count(0, $world->theah->queuedOfType(EventCardDrawn::class), 'no draw');

                $equipDraw->performReaction($world->game, 0, $equipDraw->Id, 'drawCard');
                $draws = $world->theah->queuedOfType(EventCardDrawn::class);
                Assert::count(1, $draws, 'draw');
                Assert::same($eleanor->ControllerId, $draws[0]->playerId, 'her controller');
                Assert::true($equipDraw->Used, 'spent');
            },

            // WHY: Covert Reaction — Eleanor must sit at an uncontrolled City location.
            'offers when a challenge is issued at her uncontrolled location' => function () {
                $world = new TestWorld();
                [$eleanor, , $challengeWound] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $world->theah->setLocationController(Game::LOCATION_CITY_FORUM, 0);
                $challenger = $world->placeCharacter(new GenericCharacter('Challenger'), Game::LOCATION_CITY_FORUM, 2);
                $defender = $world->placeCharacter(new GenericCharacter('Defender'), Game::LOCATION_CITY_FORUM, 1);

                $challengeWound->handleEvent($this->issued($world, $challenger->Id, $defender->Id));

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offered');
                Assert::same($eleanor->Id, $transitions[0]->sourceId, 'source');
            },

            'offers for an adjacent city, not for a far city, Home, or claimed seat' => function () {
                $world = new TestWorld();
                [, , $atDocks] = $this->place($world, Game::LOCATION_CITY_DOCKS);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                $forumChallenger = $world->placeCharacter(new GenericCharacter('Forum'), Game::LOCATION_CITY_FORUM, 2);
                $forumDefender = $world->placeCharacter(new GenericCharacter('ForumDef'), Game::LOCATION_CITY_FORUM, 1);
                $atDocks->handleEvent($this->issued($world, $forumChallenger->Id, $forumDefender->Id));
                Assert::count(1, $world->theah->takeQueuedEvents(), 'docks sees forum');

                $bazaarChallenger = $world->placeCharacter(new GenericCharacter('Bazaar'), Game::LOCATION_CITY_BAZAAR, 2);
                $bazaarDefender = $world->placeCharacter(new GenericCharacter('BazaarDef'), Game::LOCATION_CITY_BAZAAR, 1);
                $atDocks->handleEvent($this->issued($world, $bazaarChallenger->Id, $bazaarDefender->Id));
                Assert::count(0, $world->theah->queuedEvents, 'docks does not see bazaar');

                $homeChallenger = $world->placeCharacter(new GenericCharacter('HomeC'), Game::LOCATION_PLAYER_HOME, 2);
                $homeDefender = $world->placeCharacter(new GenericCharacter('HomeD'), Game::LOCATION_PLAYER_HOME, 1);
                $atDocks->handleEvent($this->issued($world, $homeChallenger->Id, $homeDefender->Id));
                Assert::count(0, $world->theah->queuedEvents, 'city does not see home');

                [, , $atHome] = $this->place($world, Game::LOCATION_PLAYER_HOME);
                $atHome->handleEvent($this->issued($world, $forumChallenger->Id, $forumDefender->Id));
                Assert::count(0, $world->theah->queuedEvents, 'Covert not from Home');

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                $atDocks->handleEvent($this->issued($world, $forumChallenger->Id, $forumDefender->Id));
                Assert::count(0, $world->theah->queuedEvents, 'not Covert when claimed');
            },

            'wound choice wounds that character and pass does not spend the reaction' => function () {
                $world = new TestWorld();
                [$eleanor, , $challengeWound] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $world->theah->setLocationController(Game::LOCATION_CITY_FORUM, 0);
                $challenger = $world->placeCharacter(new GenericCharacter('Challenger'), Game::LOCATION_CITY_FORUM, 2);
                $defender = $world->placeCharacter(new GenericCharacter('Defender'), Game::LOCATION_CITY_FORUM, 1);
                $challengeWound->handleEvent($this->issued($world, $challenger->Id, $defender->Id));

                $challengeWound->performReaction($world->game, 0, $challengeWound->Id, 'pass');
                Assert::false($challengeWound->Used, 'pass keeps it');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no wound');

                $challengeWound->performReaction($world->game, 0, $challengeWound->Id, "wound-{$challenger->Id}");
                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound');
                Assert::same($challenger->Id, $wounds[0]->characterId, 'challenger');
                Assert::same($eleanor->Id, $wounds[0]->sourceId, 'source');
                Assert::same($challengeWound->Id, $wounds[0]->abilityId, 'ability');
                Assert::true($challengeWound->Used, 'spent');
            },

            'does not offer again after the challenge reaction is used' => function () {
                $world = new TestWorld();
                [, , $challengeWound] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $world->theah->setLocationController(Game::LOCATION_CITY_FORUM, 0);
                $challenger = $world->placeCharacter(new GenericCharacter('Challenger'), Game::LOCATION_CITY_FORUM, 2);
                $defender = $world->placeCharacter(new GenericCharacter('Defender'), Game::LOCATION_CITY_FORUM, 1);
                $challengeWound->Used = true;

                $challengeWound->handleEvent($this->issued($world, $challenger->Id, $defender->Id));
                Assert::count(0, $world->theah->queuedEvents, 'spent');
            },

            'technique grants lethal in a challenge and in her duel round' => function () {
                $world = new TestWorld();
                [$eleanor, , , $technique] = $this->place($world, Game::LOCATION_CITY_FORUM);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);

                $threat = new EventGenerateChallengeThreat();
                $threat->techniqueId = $technique->Id;
                $threat->actorId = $eleanor->Id;
                $threat->theah = $world->theah;
                $technique->handleEvent($threat);
                Assert::true($threat->adversaryThreatIsLethal, 'challenge lethal');

                $world->theah->duelActor = $eleanor;
                $world->theah->duelOpponent = $foe;
                $world->game->globals->set(Game::IN_DUEL, true);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'her round');

                $world->theah->duelActor = $foe;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not her round');

                $world->theah->duelActor = $eleanor;
                $calc = new EventDuelCalculateTechniqueValues();
                $calc->techniqueId = $technique->Id;
                $calc->actorId = $eleanor->Id;
                $calc->theah = $world->theah;
                $technique->handleEvent($calc);
                $modified = $world->theah->queuedOfType(EventThreatModified::class);
                Assert::count(1, $modified, 'duel lethal');
                Assert::true($modified[0]->defenderThreatIsLethal, 'adversary lethal');
                Assert::same(null, $modified[0]->challengerThreatIsLethal, 'her threat unchanged');
            },
        ];
    }
}
