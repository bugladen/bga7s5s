<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01049;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01114;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Snek;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Snek;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Snek_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Snek';
    }

    /**
     * @return array{0:_05Snek,1:Reaction_05Snek,2:GenericCharacter,3:GenericCharacter}
     */
    private function scene(TestWorld $world): array
    {
        $host = $world->placeCharacter(new GenericCharacter('Host'), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $snek = $world->placeCard(new _05Snek(), Game::LOCATION_CITY_DOCKS, 1);
        $snek->AttachedToId = $host->Id;
        $world->theah->duelActor = $foe;
        $world->theah->duelOpponent = $host;
        $world->game->globals->set(Game::IN_DUEL, true);
        $world->game->globals->set(Game::CHOSEN_TECHNIQUE_IS_MAIN, true);
        /** @var Reaction_05Snek $reaction */
        $reaction = $snek->getReactions()[0];
        return [$snek, $reaction, $host, $foe];
    }

    private function activatedTechnique(TestWorld $world, string $techniqueId): EventTechniqueActivated
    {
        $event = new EventTechniqueActivated();
        $event->theah = $world->theah;
        $event->playerId = 2;
        $event->techniqueId = $techniqueId;
        return $event;
    }

    public function tests(): array
    {
        return [
            'constructs Vodacce FactionAttachment with cancel Reaction' => function () {
                $snek = new _05Snek();
                Assert::instanceOf(FactionAttachment::class, $snek, 'FactionAttachment');
                Assert::instanceOf(IHasReactions::class, $snek, 'reactions');
                Assert::same('Miasma', $snek->Name, 'name');
                Assert::same(1, $snek->WealthCost, 'cost');
                Assert::same(1, $snek->ResolveModifier, 'resolve');
                Assert::same(1, $snek->Riposte, 'riposte');
                Assert::same(-1, $snek->Parry, 'parry');
                Assert::same(1, $snek->Thrust, 'thrust');
                Assert::true($snek->hasTrait('Sorcery'), 'Sorcery');
                Assert::true($snek->hasTrait('Animal'), 'Animal');
                Assert::true($snek->hasTrait('Serpent'), 'Serpent');
                Assert::true($snek->hasTrait('Familiar'), 'Familiar');
                Assert::true($snek->hasTrait('Unique'), 'Unique');
                Assert::instanceOf(Reaction_05Snek::class, $snek->getReactions()[0], 'reaction');
            },

            // WHY: Activated + HIGH_PRIORITY + correct adversary id gates (03044), not 01047's compare.
            'offers HIGH_PRIORITY when adversary Technique activates in duel' => function () {
                $world = new TestWorld();
                [$snek, $reaction] = $this->scene($world);

                $reaction->handleEvent($this->activatedTechnique($world, 'tech-1'));

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offered');
                Assert::same(Event::HIGH_PRIORITY, $transitions[0]->priority, 'high');
                Assert::same($snek->Id, $transitions[0]->sourceId, 'source');
                Assert::same($snek->ControllerId, $transitions[0]->playerId, 'controller');
                Assert::same('tech-1', $reaction->TechniqueId, 'stored');
                Assert::same('', $reaction->ManeuverId, 'cleared maneuver');
            },

            'offers HIGH_PRIORITY when adversary Maneuver activates in duel' => function () {
                $world = new TestWorld();
                [, $reaction] = $this->scene($world);

                $event = new EventManeuverActivated();
                $event->theah = $world->theah;
                $event->playerId = 2;
                $event->maneuverId = 'man-1';
                $reaction->handleEvent($event);

                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offered');
                Assert::same('man-1', $reaction->ManeuverId, 'stored');
                Assert::same('', $reaction->TechniqueId, 'cleared technique');
            },

            'does not offer outside a duel, for own Technique, when detached, or once used' => function () {
                $world = new TestWorld();
                [$snek, $reaction, $host, $foe] = $this->scene($world);

                $world->game->globals->set(Game::IN_DUEL, false);
                $reaction->handleEvent($this->activatedTechnique($world, 'tech-x'));
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'not in duel');

                $world->game->globals->set(Game::IN_DUEL, true);
                // Host is the actor — attachment is on actor, not adversary
                $world->theah->duelActor = $host;
                $world->theah->duelOpponent = $foe;
                $own = $this->activatedTechnique($world, 'tech-own');
                $own->playerId = 1;
                $reaction->handleEvent($own);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'not on adversary');

                $world->theah->duelActor = $foe;
                $world->theah->duelOpponent = $host;

                $snek->AttachedToId = 0;
                $reaction->handleEvent($this->activatedTechnique($world, 'tech-y'));
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'detached');

                $snek->AttachedToId = $host->Id;
                $reaction->Used = true;
                $reaction->handleEvent($this->activatedTechnique($world, 'tech-z'));
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'used');
            },

            // WHY: Cost left of • = wound host; effect = hard cancel. Pass spends nothing.
            'cancel wounds equipped character and cancels Technique with countsAsMain' => function () {
                $world = new TestWorld();
                [$snek, $reaction, $host, $foe] = $this->scene($world);
                $flint = $world->placeCard(new _01049(), Game::LOCATION_CITY_DOCKS, 2);
                $flint->AttachedToId = $foe->Id;
                $foe->Attachments[] = $flint->Id;
                $techniqueId = $flint->getTechniques()[0]->Id;

                $reaction->TechniqueId = $techniqueId;
                $reaction->ManeuverId = '';
                $world->game->globals->set(Game::CHOSEN_TECHNIQUE, $techniqueId);
                $world->game->globals->set(Game::CHOSEN_TECHNIQUE_IS_MAIN, true);

                $pending = new EventResolveTechnique();
                $pending->techniqueId = $techniqueId;
                $world->theah->queueEvent($pending);

                $reaction->performReaction($world->game, 0, $reaction->Id, 'cancel');

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound');
                Assert::same($host->Id, $wounds[0]->characterId, 'host wounded');
                Assert::same($snek->Id, $wounds[0]->sourceId, 'attachment source');

                Assert::count(0, $world->theah->queuedOfType(EventResolveTechnique::class), 'cleared');
                $canceled = $world->theah->queuedOfType(EventTechniqueCanceled::class);
                Assert::count(1, $canceled, 'canceled');
                Assert::true($canceled[0]->countsAsMainTechnique, 'consumes main slot');
                Assert::same('', $reaction->TechniqueId, 'cleared id');
                Assert::true($reaction->Used, 'used');
                Assert::same(null, $world->game->globals->get(Game::CHOSEN_TECHNIQUE), 'global cleared');
            },

            'cancel Maneuver wounds host and queues ManeuverCanceled' => function () {
                $world = new TestWorld();
                [$snek, $reaction, $host] = $this->scene($world);
                $risk = $world->placeCard(new _01114(), Game::LOCATION_HAND, 2);
                $maneuverId = $risk->getManeuvers()[0]->Id;

                $reaction->ManeuverId = $maneuverId;
                $reaction->TechniqueId = '';
                $world->game->globals->set(Game::CHOSEN_MANEUVER, $maneuverId);

                $pending = new EventResolveManeuver();
                $pending->maneuverId = $maneuverId;
                $world->theah->queueEvent($pending);

                $reaction->performReaction($world->game, 0, $reaction->Id, 'cancel');

                Assert::same($host->Id, $world->theah->queuedOfType(EventCharacterBeingWounded::class)[0]->characterId, 'host');
                Assert::same($snek->Id, $world->theah->queuedOfType(EventCharacterBeingWounded::class)[0]->sourceId, 'source');
                Assert::count(0, $world->theah->queuedOfType(EventResolveManeuver::class), 'cleared');
                Assert::count(1, $world->theah->queuedOfType(EventManeuverCanceled::class), 'canceled');
                Assert::true($reaction->Used, 'used');
            },

            'pass clears stored ids without marking Used or wounding' => function () {
                $world = new TestWorld();
                [, $reaction] = $this->scene($world);
                $reaction->TechniqueId = 't';
                $reaction->ManeuverId = 'm';

                $reaction->performReaction($world->game, 0, $reaction->Id, 'pass');

                Assert::same('', $reaction->TechniqueId, 'technique cleared');
                Assert::same('', $reaction->ManeuverId, 'maneuver cleared');
                Assert::false($reaction->Used, 'not used');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no wound');
                Assert::count(0, $world->theah->queuedOfType(EventTechniqueCanceled::class), 'no cancel');
            },
        ];
    }
}
