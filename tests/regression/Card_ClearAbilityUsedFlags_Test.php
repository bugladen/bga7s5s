<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\DeckTraitHost;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01015;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01049;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01109;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01131;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01187;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventReactionUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueUsed;

class Card_ClearAbilityUsedFlags_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_ClearAbilityUsedFlags';
    }

    public function tests(): array
    {
        return [
            // WHY: Played Risk Action left Used=true; mid-day discard recycle must
            // clear it so a redrawn copy is usable before dusk.
            'clears used Action on Iron and Velvet' => function () {
                $world = new TestWorld();
                /** @var _01131 $risk */
                $risk = $world->placeCard(new _01131(), $world->game->getPlayerDiscardDeckName(1), 1);
                $action = $risk->getActions()[0];
                $action->Used = true;

                Assert::true($risk->clearAbilityUsedFlags(), 'reported clear');
                Assert::false($action->Used, 'Action Used cleared');
            },

            'clears used Reaction on Night of Drinking' => function () {
                $world = new TestWorld();
                /** @var _01109 $risk */
                $risk = $world->placeCard(new _01109(), $world->game->getPlayerDiscardDeckName(1), 1);
                $reaction = $risk->getReactions()[0];
                $reaction->Used = true;

                Assert::true($risk->clearAbilityUsedFlags(), 'reported clear');
                Assert::false($reaction->Used, 'Reaction Used cleared');
            },

            'clears used Maneuver without touching unused Action' => function () {
                $world = new TestWorld();
                /** @var _01131 $risk */
                $risk = $world->placeCard(new _01131(), Game::LOCATION_HAND, 1);
                $action = $risk->getActions()[0];
                $maneuver = $risk->getManeuvers()[0];
                $action->Used = false;
                $maneuver->Used = true;

                Assert::true($risk->clearAbilityUsedFlags(), 'reported clear');
                Assert::false($maneuver->Used, 'Maneuver Used cleared');
                Assert::false($action->Used, 'Action stayed unused');
            },

            'returns false when nothing was used' => function () {
                $world = new TestWorld();
                /** @var _01109 $risk */
                $risk = $world->placeCard(new _01109(), Game::LOCATION_HAND, 1);

                Assert::false($risk->clearAbilityUsedFlags(), 'no-op');
            },

            'EventCardDiscardedFromHand clears Used and queues ActionUsed(false)' => function () {
                $world = new TestWorld();
                /** @var _01131 $risk */
                $risk = $world->placeCard(new _01131(), Game::LOCATION_HAND, 1);
                $action = $risk->getActions()[0];
                $action->Used = true;

                $world->applyHub(EventFactory::createCardDiscardedFromHandEvent(1, $risk->Id, 0));

                Assert::false($action->Used, 'Action Used cleared on discard from hand');
                $events = $world->theah->queuedOfType(EventActionUsed::class);
                Assert::same(1, count($events), 'EventActionUsed queued');
                Assert::false($events[0]->used, 'EventActionUsed reports used=false');
            },

            'EventCardDiscardedFromPlay clears Used on non-Character Attachment' => function () {
                $world = new TestWorld();
                /** @var _01049 $attachment */
                $attachment = $world->placeCard(new _01049(), Game::LOCATION_CITY_DOCKS, 1);
                $action = $attachment->getActions()[0];
                $technique = $attachment->getTechniques()[0];
                $action->Used = true;
                $technique->Used = true;

                $world->applyHub(EventFactory::createCardDiscardedFromPlayEvent(1, $attachment->Id, Game::LOCATION_CITY_DOCKS));

                Assert::false($action->Used, 'Attachment Action Used cleared on discard from play');
                Assert::false($technique->Used, 'Attachment Technique Used cleared on discard from play');
                Assert::same(1, count($world->theah->queuedOfType(EventActionUsed::class)), 'EventActionUsed queued');
                Assert::same(1, count($world->theah->queuedOfType(EventTechniqueUsed::class)), 'EventTechniqueUsed queued');
            },

            'EventCardAddedToCityDiscardPile clears Used on City Attachment' => function () {
                $world = new TestWorld();
                /** @var _01187 $cityAttachment */
                $cityAttachment = $world->placeCard(new _01187(), Game::LOCATION_CITY_DOCKS, 1);
                $action = $cityAttachment->getActions()[0];
                $action->Used = true;

                $world->applyHub(EventFactory::createCardAddedToCityDiscardPileEvent(1, $cityAttachment->Id, Game::LOCATION_CITY_DOCKS));

                Assert::false($action->Used, 'City Attachment Action Used cleared on city discard');
                $events = $world->theah->queuedOfType(EventActionUsed::class);
                Assert::same(1, count($events), 'EventActionUsed queued');
                Assert::false($events[0]->used, 'EventActionUsed reports used=false');
            },

            'EventCardSentToLocker clears Used on Scheme' => function () {
                $world = new TestWorld();
                /** @var _01015 $scheme */
                $scheme = $world->placeCard(new _01015(), Game::LOCATION_PLAYER_HOME, 1);
                $action = $scheme->getActions()[0];
                $reaction = $scheme->getReactions()[0];
                $action->Used = true;
                $reaction->Used = true;

                $world->applyHub(EventFactory::createCardSentToLockerEvent(1, $scheme->Id));

                Assert::false($action->Used, 'Scheme Action Used cleared on send to locker');
                Assert::false($reaction->Used, 'Scheme Reaction Used cleared on send to locker');
                Assert::same(1, count($world->theah->queuedOfType(EventActionUsed::class)), 'EventActionUsed queued');
                Assert::same(1, count($world->theah->queuedOfType(EventReactionUsed::class)), 'EventReactionUsed queued');
            },

            'DeckTrait::moveCard clears Used only for discard and locker destinations' => function () {
                $host = new DeckTraitHost();
                /** @var _01131 $risk */
                $risk = $host->place(new _01131(), Game::LOCATION_HAND, 1);
                $action = $risk->getActions()[0];
                $action->Used = true;

                $host->moveCard($risk->Id, Game::LOCATION_PURGATORY, 0, $risk);
                Assert::true($action->Used, 'Moving to Purgatory does not clear Used');

                $host->moveCard($risk->Id, $host->getPlayerDiscardDeckName(1), 0, $risk);
                Assert::false($action->Used, 'Moving to player discard clears Used');

                $action->Used = true;
                $host->moveCard($risk->Id, $host->getPlayerLockerName(1), 0, $risk);
                Assert::false($action->Used, 'Moving to player locker clears Used');

                $action->Used = true;
                $host->moveCard($risk->Id, Game::LOCATION_CITY_DISCARD, 0, $risk);
                Assert::false($action->Used, 'Moving to city discard clears Used');
            },
        ];
    }
}
