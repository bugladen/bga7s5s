<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Aurora;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Auroraa;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Aurorab;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Aurora_Test extends TestCase
{
    public function name(): string
    {
        return '_05Aurora Aurora';
    }

    /**
     * @return array{
     *   world: TestWorld,
     *   scheme: _05Aurora,
     *   a: Reaction_05Auroraa,
     *   b: Reaction_05Aurorab,
     *   attachment: GenericAttachment,
     *   performer: GenericCharacter
     * }
     */
    private function equipPayScene(bool $controlDocks = true): array
    {
        $world = new TestWorld();
        /** @var _05Aurora $scheme */
        $scheme = $world->placeCard(new _05Aurora(), Game::LOCATION_PLAYER_HOME, 1);
        $performer = $world->placeCharacter(new GenericCharacter('Buyer'), Game::LOCATION_CITY_FORUM, 1);
        $attachment = new GenericAttachment('Trinket');
        $attachment->WealthCost = 2;
        $attachment = $world->placeCard($attachment, Game::LOCATION_HAND, 1);
        if ($controlDocks)
        {
            $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
        }

        /** @var Reaction_05Auroraa $a */
        $a = $scheme->getReactions()[0];
        /** @var Reaction_05Aurorab $b */
        $b = $scheme->getReactions()[1];

        return compact('world', 'scheme', 'a', 'b', 'attachment', 'performer');
    }

    private function enteringEquipPay(TestWorld $world, int $playerId, int $cardId): EventEnteringPayState
    {
        $event = new EventEnteringPayState();
        $event->playerId = $playerId;
        $event->cardId = $cardId;
        $event->payStateType = Game::PAY_STATE_EQUIP_ATTACHMENT;
        $event->internalId = '';
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'constructs Bargain Market scheme with two equip Reactions' => function () {
                $world = new TestWorld();
                /** @var _05Aurora $scheme */
                $scheme = $world->placeCard(new _05Aurora(), Game::LOCATION_PLAYER_HOME, 1);
                Assert::same('Aurora', $scheme->Name, 'name');
                Assert::same(18, $scheme->Initiative, 'initiative');
                Assert::same(0, $scheme->PanacheModifier, 'panache');
                Assert::true($scheme->hasTrait('Bargain'), 'Bargain');
                Assert::true($scheme->hasTrait('Market'), 'Market');
                Assert::count(2, $scheme->getReactions(), 'two reactions');
                Assert::instanceOf(Reaction_05Auroraa::class, $scheme->getReactions()[0], 'a');
                Assert::instanceOf(Reaction_05Aurorab::class, $scheme->getReactions()[1], 'b');
                Assert::true($scheme->getReactions()[0]->Id !== $scheme->getReactions()[1]->Id, 'distinct ids');
            },

            'resolve adds Renown to Bazaar and Forum' => function () {
                $world = new TestWorld();
                /** @var _05Aurora $scheme */
                $scheme = $world->placeCard(new _05Aurora(), Game::LOCATION_PLAYER_HOME, 1);

                $event = new EventResolveScheme();
                $event->playerId = 1;
                $event->scheme = $scheme;
                $world->fireOn($scheme, $event);

                $renown = $world->theah->queuedOfType(EventRenownAddedToLocation::class);
                Assert::count(2, $renown, 'both locations');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $renown[0]->location, 'Bazaar');
                Assert::same(Game::LOCATION_CITY_FORUM, $renown[1]->location, 'Forum');
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no pick');
            },

            // WHY: Unequipped enemies at Docks get -1 Influence while scheme is at Home.
            'stamps unequipped enemy at Docks on resolve and clears on locker' => function () {
                $world = new TestWorld();
                /** @var _05Aurora $scheme */
                $scheme = $world->placeCard(new _05Aurora(), Game::LOCATION_PLAYER_HOME, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $ally = $world->placeCharacter(new GenericCharacter('Ally'), Game::LOCATION_CITY_DOCKS, 1);
                $equippedFoe = $world->placeCharacter(new GenericCharacter('Geared'), Game::LOCATION_CITY_DOCKS, 2);
                $gear = $world->placeCard(new GenericAttachment('Sword'), Game::LOCATION_CITY_DOCKS, 2);
                $equippedFoe->Attachments[] = $gear->Id;

                $event = new EventResolveScheme();
                $event->playerId = 1;
                $event->scheme = $scheme;
                $world->fireOn($scheme, $event);

                Assert::true($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'unequipped foe');
                Assert::false($ally->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'ally clean');
                Assert::false($equippedFoe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'equipped foe clean');
                $mods = $world->theah->queuedOfType(EventCharacterInfluenceModified::class);
                Assert::count(1, $mods, 'one stamp');
                Assert::same($foe->ModifiedInfluence - 1, $mods[0]->NewInfluence, '-1');

                $world->theah->takeQueuedEvents();
                $locker = new EventCardSentToLocker();
                $locker->cardId = $scheme->Id;
                $scheme->Location = 'Locker-1';
                $world->fireOn($scheme, $locker);
                Assert::false($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'cleared');
            },

            'applies when unequipped enemy moves to Docks; clears when they leave or equip' => function () {
                $world = new TestWorld();
                /** @var _05Aurora $scheme */
                $scheme = $world->placeCard(new _05Aurora(), Game::LOCATION_PLAYER_HOME, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);

                $enter = new EventCardMoved();
                $enter->cardId = $foe->Id;
                $enter->fromLocation = Game::LOCATION_CITY_FORUM;
                $enter->toLocation = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($scheme, $enter);
                Assert::true($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'stamped on arrive');

                $world->theah->takeQueuedEvents();
                $foe->Location = Game::LOCATION_CITY_DOCKS;
                $leave = new EventCardMoved();
                $leave->cardId = $foe->Id;
                $leave->fromLocation = Game::LOCATION_CITY_DOCKS;
                $leave->toLocation = Game::LOCATION_CITY_FORUM;
                $world->fireOn($scheme, $leave);
                Assert::false($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'cleared on leave');

                $world->theah->takeQueuedEvents();
                $foe->Location = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($scheme, $enter);
                Assert::true($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'restamped');

                $world->theah->takeQueuedEvents();
                $gear = $world->placeCard(new GenericAttachment('Sword'), Game::LOCATION_CITY_DOCKS, 2);
                $foe->Attachments[] = $gear->Id;
                $equip = new EventAttachmentEquipped();
                $equip->characterId = $foe->Id;
                $equip->attachmentId = $gear->Id;
                $world->fireOn($scheme, $equip);
                Assert::false($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'cleared on equip');

                $world->theah->takeQueuedEvents();
                $foe->Attachments = [];
                $unequip = new EventAttachmentUnequipped();
                $unequip->characterId = $foe->Id;
                $unequip->attachmentId = $gear->Id;
                $world->fireOn($scheme, $unequip);
                Assert::true($foe->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION), 'restored on unequip');
            },

            'offers both Reactions when equipping while controlling Docks' => function () {
                ['world' => $world, 'scheme' => $scheme, 'a' => $a, 'b' => $b, 'attachment' => $attachment] =
                    $this->equipPayScene(true);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'a offered');
                Assert::same($a->Id, $world->theah->queuedEvents[0]->internalId, 'a id');

                $world->theah->takeQueuedEvents();
                $b->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'b offered');
                Assert::same($b->Id, $world->theah->queuedEvents[0]->internalId, 'b id');
                Assert::true($a->Id !== $b->Id, 'distinct reaction ids');
            },

            'does not offer when you do not control Docks' => function () {
                ['world' => $world, 'a' => $a, 'attachment' => $attachment] = $this->equipPayScene(false);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(0, $world->theah->queuedEvents, 'no docks control');
            },

            // WHY: WealthCost 0 — nothing to discount; mirror Yevgeni / Daniella / Cooper.
            'does not offer when attachment WealthCost is 0' => function () {
                ['world' => $world, 'a' => $a, 'b' => $b, 'attachment' => $attachment] =
                    $this->equipPayScene(true);
                $attachment->WealthCost = 0;
                $world->game->updateCardObjectInDb($attachment);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(0, $world->theah->queuedEvents, 'a zero cost');

                $b->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(0, $world->theah->queuedEvents, 'b zero cost');
            },

            'does not offer for non-equip pay states' => function () {
                ['world' => $world, 'a' => $a, 'attachment' => $attachment] = $this->equipPayScene(true);
                $event = $this->enteringEquipPay($world, 1, $attachment->Id);
                $event->payStateType = Game::PAY_STATE_IN_HAND_ACTION;

                $a->handleEvent($event);
                Assert::count(0, $world->theah->queuedEvents, 'not equip');
            },

            'Activate discounts the attachment by 1; Pass does not set Used' => function () {
                ['world' => $world, 'a' => $a, 'attachment' => $attachment, 'performer' => $performer] =
                    $this->equipPayScene(true);
                // WHY: calculateInHandPayDiscount for PAY_STATE_EQUIP_ATTACHMENT reads CHOSEN_PERFORMER.
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                $world->theah->takeQueuedEvents();
                $a->performReaction($world->game, 0, $a->Id, 'activate');

                Assert::true($a->Used, 'used');
                Assert::true($world->game->globals->get(Game::ABNORMAL_FLOW) === true, 'abnormal');
                $explanations = [];
                Assert::same(1, $a->getEquipDiscount($world->theah, $performer, $attachment, $explanations), '+1');
                Assert::count(1, $explanations, 'explained');

                ['world' => $world2, 'a' => $a2, 'attachment' => $att2, 'performer' => $perf2] =
                    $this->equipPayScene(true);
                $a2->handleEvent($this->enteringEquipPay($world2, 1, $att2->Id));
                $world2->theah->takeQueuedEvents();
                $a2->performReaction($world2->game, 0, $a2->Id, 'pass');
                Assert::false($a2->Used, 'pass unused');
                $explanations2 = [];
                Assert::same(0, $a2->getEquipDiscount($world2->theah, $perf2, $att2, $explanations2), 'no discount');
            },

            // WHY: Both stack on EnteringPayState; Activate that floors cost must drop sibling.
            'Activate that zeros cost clears sibling Aurora prompt' => function () {
                ['world' => $world, 'a' => $a, 'b' => $b, 'attachment' => $attachment, 'performer' => $performer] =
                    $this->equipPayScene(true);
                $attachment->WealthCost = 1;
                $world->game->updateCardObjectInDb($attachment);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                $b->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(2, $world->theah->queuedOfType(EventTransition::class), 'both queued');

                $a->performReaction($world->game, 0, $a->Id, 'activate');

                $remaining = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(0, array_filter($remaining, fn($e) => $e->internalId === $b->Id), 'b cleared');
                Assert::false($b->Used, 'b unused for a later equip');
            },

            'Activate that leaves cost > 0 keeps sibling Aurora prompt' => function () {
                ['world' => $world, 'a' => $a, 'b' => $b, 'attachment' => $attachment, 'performer' => $performer] =
                    $this->equipPayScene(true);
                // WealthCost 2 from equipPayScene — one Activate leaves 1.
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                $a->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                $b->handleEvent($this->enteringEquipPay($world, 1, $attachment->Id));
                Assert::count(2, $world->theah->queuedOfType(EventTransition::class), 'both queued');

                $a->performReaction($world->game, 0, $a->Id, 'activate');

                $remaining = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, array_filter($remaining, fn($e) => $e->internalId === $b->Id), 'b still offered');
                Assert::false($b->Used, 'b unused');
            },
        ];
    }
}
