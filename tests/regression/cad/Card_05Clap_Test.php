<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Clap;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Clap;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;

class Card_05Clap_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Clap';
    }

    /** @return array{0:GenericCharacter,1:_05Clap,2:Technique_05Clap} */
    private function attach(TestWorld $world, string $location = Game::LOCATION_CITY_DOCKS): array
    {
        $host = $world->placeCharacter(new GenericCharacter('Host'), $location, 1);
        $clap = $world->placeCard(new _05Clap(), $location, 1);
        $clap->AttachedToId = $host->Id;
        /** @var Technique_05Clap $technique */
        $technique = $clap->getTechniques()[0];
        return [$host, $clap, $technique];
    }

    public function tests(): array
    {
        return [
            'constructs Vodacce FactionAttachment with Covert Technique' => function () {
                $clap = new _05Clap();
                Assert::instanceOf(FactionAttachment::class, $clap, 'FactionAttachment');
                Assert::instanceOf(IHasTechniques::class, $clap, 'techniques');
                Assert::same(0, $clap->WealthCost, 'cost');
                Assert::same(1, $clap->Riposte, 'riposte');
                Assert::same(0, $clap->Parry, 'parry');
                Assert::true($clap->DashedParry, 'dashed parry');
                Assert::same(3, $clap->Thrust, 'thrust');
                Assert::true($clap->hasTrait('Weapon'), 'Weapon');
                Assert::true($clap->hasTrait('Melee'), 'Melee');
                Assert::true($clap->hasTrait('Dagger'), 'Dagger');
                Assert::instanceOf(Technique_05Clap::class, $clap->getTechniques()[0], 'technique');
            },

            // WHY: Covert Technique — duel + actor + equipped + uncontrolled City (Pocketknife).
            'Covert Technique is only offered in a duel at an uncontrolled city when host is actor' => function () {
                $world = new TestWorld();
                [$host, , $technique] = $this->attach($world);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);

                $world->game->globals->set(Game::IN_DUEL, true);
                $world->theah->duelActor = $host;
                $world->theah->duelOpponent = $foe;

                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'baseline');

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'controlled');
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);

                $host->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'Home');
                $host->Location = Game::LOCATION_CITY_DOCKS;

                $world->theah->duelActor = $foe;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not actor');
                $world->theah->duelActor = $host;

                // WHY: Group 2 — available on challenge (outside duel). Covert gates still apply.
                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'challenge OK (Covert city)');

                // Controlled location still blocked on challenge.
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'challenge controlled');
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
            },

            'Covert Technique wounds equipped character then adversary' => function () {
                $world = new TestWorld();
                [$host, $clap, $technique] = $this->attach($world);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);

                $world->game->globals->set(Game::IN_DUEL, true);
                $world->theah->duelActor = $host;
                $world->theah->duelOpponent = $foe;

                $resolve = new EventResolveTechnique();
                $resolve->techniqueId = $technique->Id;
                $resolve->theah = $world->theah;
                $technique->handleEvent($resolve);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(2, $wounds, 'two wounds');
                Assert::same($host->Id, $wounds[0]->characterId, 'self first');
                Assert::same($clap->Id, $wounds[0]->sourceId, 'attachment source');
                Assert::same($foe->Id, $wounds[1]->characterId, 'adversary second');
                Assert::same($clap->Id, $wounds[1]->sourceId, 'attachment source adversary');
            },

            // WHY: Death path — IsDying on unequip → redirect on DiscardedFromPlay.
            'dying host discard returns Clap to hand' => function () {
                $world = new TestWorld();
                [$host, $clap] = $this->attach($world);
                $host->IsDying = true;
                $discard = $world->game->getPlayerDiscardDeckName(1);

                $unequip = new EventAttachmentUnequipped();
                $unequip->attachmentId = $clap->Id;
                $unequip->characterId = $host->Id;
                $unequip->theah = $world->theah;
                $clap->handleEvent($unequip);

                Assert::true($clap->returnOnNextDiscard, 'armed');
                Assert::same($host->Id, $clap->leavePlayHostId, 'host stashed');

                $discarded = new EventCardDiscardedFromPlay();
                $discarded->cardId = $clap->Id;
                $discarded->ownerId = 1;
                $discarded->fromLocation = Game::LOCATION_CITY_DOCKS;
                $discarded->theah = $world->theah;
                $clap->Location = $discard;
                $clap->handleEvent($discarded);

                Assert::false($clap->returnOnNextDiscard, 'cleared');
                Assert::same(0, $clap->leavePlayHostId, 'host cleared');
                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                $adds = $world->theah->queuedOfType(EventCardAddedToHand::class);
                Assert::count(1, $adds, 'hand');
                Assert::same($clap->Id, $adds[0]->cardId, 'this card');
                Assert::same(1, $adds[0]->playerId, 'owner hand');
            },

            // WHY: Ability destroy / NameGate — no IsDying; CharacterDestroyed after unequip.
            'CharacterDestroyed of former host returns Clap to hand' => function () {
                $world = new TestWorld();
                [$host, $clap] = $this->attach($world);
                $discard = $world->game->getPlayerDiscardDeckName(1);

                $unequip = new EventAttachmentUnequipped();
                $unequip->attachmentId = $clap->Id;
                $unequip->characterId = $host->Id;
                $unequip->theah = $world->theah;
                $clap->handleEvent($unequip);

                Assert::false($clap->returnOnNextDiscard, 'not dying');
                Assert::same($host->Id, $clap->leavePlayHostId, 'host stashed');

                $clap->Location = $discard;
                $clap->AttachedToId = 0;

                $destroy = new EventCharacterDestroyed();
                $destroy->characterId = $host->Id;
                $destroy->playerId = 1;
                $destroy->reason = 'test';
                $destroy->theah = $world->theah;
                $clap->handleEvent($destroy);

                Assert::same(0, $clap->leavePlayHostId, 'cleared');
                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardAddedToHand::class), 'hand');
            },

            // WHY: Crew-cap / Deal-with-the-Devil — Locker without Destroy.
            'CardSentToLocker of former host returns Clap to hand' => function () {
                $world = new TestWorld();
                [$host, $clap] = $this->attach($world);
                $discard = $world->game->getPlayerDiscardDeckName(1);

                $unequip = new EventAttachmentUnequipped();
                $unequip->attachmentId = $clap->Id;
                $unequip->characterId = $host->Id;
                $unequip->theah = $world->theah;
                $clap->handleEvent($unequip);

                $clap->Location = $discard;
                $clap->AttachedToId = 0;

                $locker = new EventCardSentToLocker();
                $locker->cardId = $host->Id;
                $locker->playerId = 1;
                $locker->theah = $world->theah;
                $clap->handleEvent($locker);

                Assert::same(0, $clap->leavePlayHostId, 'cleared');
                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardAddedToHand::class), 'hand');
            },

            // WHY: Attachment-only discard must not return to hand (type limit / destroy attachment).
            'plain unequip discard without leave-play does not return to hand' => function () {
                $world = new TestWorld();
                [$host, $clap] = $this->attach($world);

                $unequip = new EventAttachmentUnequipped();
                $unequip->attachmentId = $clap->Id;
                $unequip->characterId = $host->Id;
                $unequip->theah = $world->theah;
                $clap->handleEvent($unequip);

                $discarded = new EventCardDiscardedFromPlay();
                $discarded->cardId = $clap->Id;
                $discarded->ownerId = 1;
                $discarded->fromLocation = Game::LOCATION_CITY_DOCKS;
                $discarded->theah = $world->theah;
                $clap->handleEvent($discarded);

                Assert::count(0, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'no remove');
                Assert::count(0, $world->theah->queuedOfType(EventCardAddedToHand::class), 'no hand');
                Assert::same($host->Id, $clap->leavePlayHostId, 'stash remains until Destroy/Locker/dusk');
            },
        ];
    }
}
