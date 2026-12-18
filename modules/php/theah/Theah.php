<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01040;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01126;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01178;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01188;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01129;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05SnowWhite;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02003;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\Action;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\DB;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasManeuvers;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IManeuverActivationCostWaiver;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\reactions\Reaction_AttachmentTypeLimit;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\reactions\Reaction_CrewCapLimit;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\reactions\Reaction_NameGate;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\actions\BasicChallengeAction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\actions\GovernorsGardenAction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\actions\OlesInnAction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChangeActivePlayer;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Theah
{
    public Game $game;
    private array $cards;
    private array $cityLocations;
    private DB $db;
    private bool $cityBuilt;

    private Array $Reactions;
    private Array $Actions;
    private ?array $zombiePlayerIds = null;

    use EventHub;

    public function __construct($game)
    {
        $this->game = $game;
        $this->cards = [];
        $this->cityLocations = [];
        $this->db = new DB($game);
        $this->cityBuilt = false;
        $this->Actions = [];
        $this->Reactions = [];
    }

    public function addCardToWorld(Card $card)
    {
        $this->cards[$card->Id] = $card;
    }

    public function argsFromReaction(int $state, string $stateName, string $internalId): array 
    {
        $args = [];

        $reaction = $this->getTheahReactionById($internalId);
        $args['buttons'] = $reaction->getReactionButtonProperties($this);
        $args['descriptionmyturn'] = $reaction->getReactionDescription($this);

        return $args; 
    }


    public function getDBObject()
    {
        return $this->db;
    }

    public function getActions(): array
    {
        return $this->Actions;
    }

    public function buildCity()
    {
        if ($this->cityBuilt) return;

        $this->cards = [];

        if ($this->game->getPlayerCount() >= 3) 
        {
            $playersThatUsedOlesInn = $this->game->globals->get(Game::PLAYERS_THAT_USED_OLES_INN, []);
            $this->Actions[] = new OlesInnAction($playersThatUsedOlesInn, $this->game);
        }

        if ($this->game->getPlayerCount() >= 4) 
        {   
            $playersThatUsedGovernorsGarden = $this->game->globals->get(Game::PLAYERS_THAT_USED_GOVERNORS_GARDEN, []);
            $this->Actions[] = new GovernorsGardenAction($playersThatUsedGovernorsGarden, $this->game);
        }

        $this->Actions[] = new BasicChallengeAction();

        $this->Reactions = [
            new Reaction_CrewCapLimit(),
            new Reaction_NameGate(),
            new Reaction_AttachmentTypeLimit(),
        ];

        $this->buildCityLocations();

        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_PLAYER_HOME);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_CITY_OLES_INN);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_CITY_DOCKS);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_CITY_FORUM);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_CITY_BAZAAR);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_CITY_GOVERNORS_GARDEN);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_PURGATORY);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_DUELING_LINE);
        $this->cards += $this->db->getCardObjectsAtLocation(Game::LOCATION_HAND);

        $playerIds = $this->db->getPlayerIds();
        foreach ($playerIds as $playerId)
        {
            $discardDeckName = $this->game->getPlayerDiscardDeckName($playerId["id"]);
            $discardCards = $this->db->getCardObjectsAtLocation($discardDeckName);
            $this->repairDiscardPileLocations($discardCards, $discardDeckName);
            $this->cards += $discardCards;
            // WHY deliberately NOT loading Locker-* here: runEvents walks $this->cards
            // and calls handleEvent on every card. Cards in The Locker must stay out of
            // that loop (schemes/auras/reactions would keep firing after sink). Stiletto
            // dead-participant challenge uses getCardById's DB fallback + Accept-args
            // getCardObjectFromDb + CHALLENGE_LAST_KNOWN_* / CHOSEN_LOCATION instead.
        }

        $this->backfillLeshiyeOfTheWoodFlags();

        $this->cityBuilt = true;
    }

    // WHY: card_location is the authority for which pile a card sits in — the UI and
    // every getCardObjectsAtLocation() query read that column. The serialized Card
    // carries its own Location property that has to be kept in step by hand, and any
    // code path that moves a row with the deck component alone leaves it stale. A card
    // milled straight from a faction deck into a discard pile then still reports
    // "Faction-<id>", so the many abilities that validate Card->Location against the
    // discard pile name reject a card the player can plainly see in the discard pile,
    // stranding the game in that state. Repair the drift here, where the true pile is
    // known: a card in a discard pile always belongs to that discard pile.
    private function repairDiscardPileLocations(array $cards, string $discardPileName): void
    {
        foreach ($cards as $card) {
            if ($card->Location === $discardPileName) continue;

            $card->Location = $discardPileName;
            $this->game->updateCardObjectInDb($card);
        }
    }

    // STOPGAP: Games with an active Leshiye of the Wood from before its claim
    // protection used CityLocation->CanBeClaimed won't have the flag written.
    // Idempotent, cheap; remove once those in-flight games have completed.
    private function backfillLeshiyeOfTheWoodFlags(): void
    {
        foreach ($this->cards as $card) {
            if ( ! $card instanceof _01126) continue;
            if ($card->ChosenLocation === '' || $card->Location !== $card->ChosenLocation) continue;
            if ( ! array_key_exists($card->ChosenLocation, $this->cityLocations)) continue;

            $cityLocation = $this->cityLocations[$card->ChosenLocation];
            if ($cityLocation->CanBeClaimed) {
                $this->setLocationCanBeClaimed($card->ChosenLocation, false);
            }
        }
    }

    private function buildCityLocations()
    {
        $players = $this->game->loadPlayersBasicInfos();
        $game = $this->game;

        $this->cityLocations[Game::LOCATION_CITY_DOCKS] = $this->buildCityLocation(Game::LOCATION_CITY_DOCKS);
        $this->cityLocations[Game::LOCATION_CITY_FORUM] = $this->buildCityLocation(Game::LOCATION_CITY_FORUM);
        $this->cityLocations[Game::LOCATION_CITY_BAZAAR] = $this->buildCityLocation(Game::LOCATION_CITY_BAZAAR);

        if (count($players) > 2) {
            $this->cityLocations[Game::LOCATION_CITY_OLES_INN] = $this->buildCityLocation(Game::LOCATION_CITY_OLES_INN);
        }

        if (count($players) > 3) {
            $this->cityLocations[Game::LOCATION_CITY_GOVERNORS_GARDEN] = $this->buildCityLocation(Game::LOCATION_CITY_GOVERNORS_GARDEN);
        }
    }

    private function buildCityLocation(string $name): CityLocation
    {
        $location = new CityLocation($name);
        $location->Renown = $this->game->getRenownForLocation($name);
        $location->Controller = $this->game->getControllerForLocation($name);
        $location->CanBeClaimed = $this->game->getCanBeClaimedForLocation($name);
        $location->CanBecomeUncontrolled = $this->game->getCanBecomeUncontrolledForLocation($name);
        return $location;
    }

    public function createEvent(string $eventName) : Event
    {
        $className = "\Bga\Games\SeventhSeaCityOfFiveSails\\theah\\events\\$eventName";
        $event = new $className();
        return $event;
    }

    /// <summary>
    /// Run through the cards in the city to see if an event can be run.
    /// A card should throw an exception if it cannot allow the event.
    ///
    /// Call this directly only when you need to queue up several events in one method.
    /// In that case call this for each event before queueing them up.
    /// See examples in FrameworkActionsTrait.php
    ///
    /// Otherwise, if you have only one event, call queueEvent() to queue up the event intead, 
    /// which will call this method.
    /// </summary>
    public function eventCheck(Event $event)
    {
        $this->buildCity();

        // WHY: Borets (01129) rest-of-duel Maneuver/Technique ban. Risk may be in The
        // Locker (Miyato/Ota) — not in $this->cards — so instance eventCheck never runs.
        // Global armed on Resolve; checked here before the card walk.
        $event->theah = $this;
        Maneuver_01129::assertNotLocked($event);
        unset($event->theah);

        $this->eventCheckCards($event);
    }

    /**
     * Walk in-play cards for eventCheck vetoes.
     *
     * WHY extracted: challengeCanBeIssued dry-runs this without going through eventCheck().
     * TestTheah stubs eventCheck (records permission asks, skips the walk) — legality
     * still needs Envoy / Patricia / Solomonia bans from seeded RAM cards.
     */
    protected function eventCheckCards(Event $event): void
    {
        foreach ($this->cards as $card) {
            // WHY: A zombie player's cards must not react to events — the zombie
            // handler can't make the interactive choices their reactions/abilities
            // would require, so we skip event checks for cards they control.
            if ($card->ControllerId !== 0 && $this->isPlayerZombie($card->ControllerId)) {
                continue;
            }
            $event->theah = $this;
            // WHY: Fate's Silence blanks text box — run attachment condition gates
            // (Harpoon/Shackles/Lodestone) without subclass Forced eventChecks.
            if ($card instanceof Character && $card->abilitiesAreBlanked())
            {
                $card->eventCheckCore($event);
            }
            else
            {
                $card->eventCheck($event);
            }
            unset($event->theah);
        }
    }

    public function isPlayerZombie(int $playerId): bool
    {
        if ($this->zombiePlayerIds === null) {
            $this->zombiePlayerIds = [];
            foreach ($this->game->loadPlayersBasicInfos() as $pid => $player) {
                if (!empty($player['player_zombie'])) {
                    $this->zombiePlayerIds[(int)$pid] = true;
                }
            }
        }
        return isset($this->zombiePlayerIds[$playerId]);
    }

    /**
     * Dry-run EventGenerateChallengeThreat for Accept UI.
     * WHY: Technique (and scheme/risk challenge modifiers) add threat only on that
     * event, which fires after Accept. Preview walks the same handlers with
     * $event->preview so side effects (destroy, choosers, globals) stay off.
     *
     * @return array{actorThreat: int, adversaryThreat: int, adversaryThreatIsLethal: bool}
     */
    public function previewChallengeThreat(int $actorId, int $adversaryId, string $techniqueId, string $statUsed): array
    {
        $this->buildCity();

        $event = new EventGenerateChallengeThreat();
        $event->theah = $this;
        $event->actorId = $actorId;
        $event->adversaryId = $adversaryId;
        $event->techniqueId = $techniqueId;
        $event->statUsed = $statUsed;
        $event->preview = true;

        foreach ($this->cards as $card) {
            if ($card->ControllerId !== 0 && $this->isPlayerZombie($card->ControllerId)) {
                continue;
            }
            if ($card instanceof Character && $card->abilitiesAreBlanked()) {
                $card->handleCoreCharacterEvent($event);
                continue;
            }
            $card->handleEvent($event);
        }

        foreach ($this->Actions as $action) {
            $action->handleEvent($event);
        }
        foreach ($this->Reactions as $reaction) {
            $reaction->handleEvent($event);
        }

        $this->applyAbsentActorBaseChallengeThreat($event);

        // WHY: Handlers must not persist IsUpdated during preview; clear any dirtied flags.
        foreach ($this->cards as $card) {
            $card->IsUpdated = false;
        }

        return [
            'actorThreat' => $event->actorThreat,
            'adversaryThreat' => $event->adversaryThreat,
            'adversaryThreatIsLethal' => $event->adversaryThreatIsLethal,
        ];
    }

    // WHY: Locker is not in buildCity. Stiletto-killed challenger never ran
    // Character::handleCoreCharacterEvent — apply ChallengeIssued snapshot here.
    public function applyAbsentActorBaseChallengeThreat(EventGenerateChallengeThreat $event): void
    {
        if ($event->skipBaseStatThreat || array_key_exists($event->actorId, $this->cards))
        {
            return;
        }

        $statSource = $this->game->getChallengeLastKnownCharacter($event->actorId);
        if ($statSource === null)
        {
            $fromDb = $this->getCardById($event->actorId);
            if ($fromDb instanceof Character)
            {
                $statSource = $fromDb;
            }
        }
        if ($statSource === null)
        {
            return;
        }

        switch ($event->statUsed)
        {
            case Game::STAT_COMBAT:
                $event->adversaryThreat += $statSource->ModifiedCombat;
                $event->explanations[] = sprintf(
                    $this->game->translate("%s adds %d Threat from their Combat Stat."),
                    $statSource->Name,
                    $statSource->ModifiedCombat
                );
                break;
            case Game::STAT_FINESSE:
                $event->adversaryThreat += $statSource->ModifiedFinesse;
                $event->explanations[] = sprintf(
                    $this->game->translate("%s adds %d Threat from their Finesse Stat."),
                    $statSource->Name,
                    $statSource->ModifiedFinesse
                );
                break;
            case Game::STAT_INFLUENCE:
                $event->adversaryThreat += $statSource->ModifiedInfluence;
                $event->explanations[] = sprintf(
                    $this->game->translate("%s adds %d Threat from their Influence Stat."),
                    $statSource->Name,
                    $statSource->ModifiedInfluence
                );
                break;
        }
    }

    public function queueEvent(Event $event)
    {    
        $this->buildCity();
        try {
            $this->eventCheck($event);
            $this->db->queueEvent($event);
        } catch (\Exception $e) {
            $this->game->notify->all("message", clienttranslate($e->getMessage()), []);
        }
    }

    public function stackEvent(Event $event)
    {
        $this->buildCity();
        try {
            $this->eventCheck($event);
            $this->db->stackEvent($event);
        } catch (\Exception $e) {
            $this->game->notify->all("message", clienttranslate($e->getMessage()), []);
        }
    }

    public function runEvents(bool $skipTransitions = false)
    {
        // WHY: Coalesce locationInfluenceTotalsUpdated to one notify per drain.
        // Per-event notify was fine for single moves, but the last High Drama Pass
        // auto-chains HD end → Plunder → Dusk cleanup in one request. Dusk alone
        // queues a CardMoved (home) + CardEngaged per character/attachment — each
        // used to re-send the full locationInfluenceTotals map and push the BGA
        // 128k notification packet over the limit (game stuck on Pass).
        $influenceTotalsDirty = false;
        $flushInfluenceTotals = function () use (&$influenceTotalsDirty): void {
            if (! $influenceTotalsDirty) {
                return;
            }
            $influenceTotalsDirty = false;
            $this->game->notifyLocationInfluenceTotals();
        };

        while (true) 
        {
            // WHY: First — promote First Player's chosen reaction (runImmediately) ahead of
            // FIFO siblings and ahead of the multi-reaction chooseNext divert below.
            $event = $this->db->getNextEventByRunImmediately();
            if (!$event)
            {
            // WHY: Only divert when the *next* priority tier has ≥2 reaction transitions.
            // Deferred siblings (DEFERRED_REACTION_PRIORITY) must not re-open chooseNext
            // while pay / higher-priority work still drains.
            if (!$skipTransitions)
            {
                $highestPriority = $this->db->getHighestQueuedEventPriority();
                if ($highestPriority !== null)
                {
                    $reactions = $this->db->getQueuedReactionTransitionEvents($highestPriority);
                    $firstPlayerId = (int)$this->game->globals->get(Game::FIRST_PLAYER, 0);
                    if (count($reactions) > 1 && $firstPlayerId)
                    {
                        // WHY: Every reaction is in one player's hand, so the choose
                        // screen would be a single combined button. Release them in
                        // queue order and keep draining instead of asking First Player.
                        if ($this->releaseHandReactionsFromOnePlayer($reactions))
                        {
                            continue;
                        }

                        $flushInfluenceTotals();
                        $this->game->gamestate->changeActivePlayer($firstPlayerId);
                        // WHY: Opponents only see the status bar; log the same fogged
                        // button labels so everyone knows what is on the table.
                        $this->game->notifyAvailableReactionsForChooseNext();
                        $this->game->gamestate->nextState('chooseNext');
                        return;
                    }
                }
            }

            $event = $this->db->getNextEvent();
            if (!$event) break;
            }

            $event->theah = $this;

            if ( ! $event->runEventHubAfterCards)
                $this->handleEvent($event);

            //Run the event for all cards in play, including hands
            foreach ($this->cards as $card) {
                // WHY: Skip zombie-controlled cards — their reactions would
                // queue interactive states the zombie handler can't resolve.
                if ($card->ControllerId !== 0 && $this->isPlayerZombie($card->ControllerId)) {
                    continue;
                }
                // WHY: Fate's Silence blanks the character's text box. Skip polymorphic
                // handleEvent (subclass Forced/passives + Card ability objects) and run
                // only core wound/heal/destroy/threat. Attachment cards are unaffected.
                if ($card instanceof Character && $card->abilitiesAreBlanked()) {
                    $card->handleCoreCharacterEvent($event);
                    continue;
                }
                $card->handleEvent($event);
            }

            // WHY: Faction decks are deliberately omitted from buildCity() (locker-style:
            // keep out-of-play piles out of the general handleEvent loop). CardAction /
            // CardReaction reset Used on EventDuskEndOfDay, so a sunk card (Lodestone
            // Action_03065, Action_04010, etc.) would keep Used=true forever and look
            // "already used" when redrawn/re-equipped. Deliver dusk only to that pile.
            if ($event instanceof EventDuskPhaseEnd)
            {
                // WHY: Bloodbond End-of-Dusk Reaction — schemes already in Locker by cleanup.
                $this->deliverDuskPhaseEndToBloodbondSchemes($event);
            }

            if ($event instanceof EventDuskEndOfDay)
            {
                $this->deliverDuskEndOfDayToFactionDecks($event);
                // WHY: Cap buff + arming clear when scheme is locker'd (not in buildCity).
                $this->deliverDuskEndOfDayToBloodbondSchemes($event);
            }

            //Run the event for theah actions
            foreach ($this->Actions as $action) 
                $action->handleEvent($event);

            //Run the event for theah reactions
            foreach ($this->Reactions as $reaction) 
                $reaction->handleEvent($event);
            
            // Run the event handler for Theah for cleanup
            if ($event->runEventHubAfterCards)
                $this->handleEvent($event);

            // WHY: After hub+cards so Location/Engaged/Controller are final. Mark dirty
            // instead of notifying immediately — see $flushInfluenceTotals above.
            if ($this->game->eventAffectsLocationInfluenceTotals($event)) {
                $influenceTotalsDirty = true;
            }

            foreach ($this->cards as $card) {
            // If any cards were updated, update them in the database
                if ($card->IsUpdated) {
                    $card->IsUpdated = false;
                    $this->db->updateCardObject($card);
                }
            }

            if (! $skipTransitions && $event instanceof EventChangeActivePlayer) {
                $this->game->gamestate->changeActivePlayer($event->playerId);
            }

            if (! $skipTransitions && $event instanceof EventTransition) {              
                
                // If a card reaction transition, require a live available reaction.
                // WHY fail-closed (vs old fail-open when card/reaction missing): orphaned
                // transitions after a scheme hits The Locker (dusk cleanup) were still
                // offered — Great Game draw with no destroy / scheme already sunk.
                // Game-framework reactions (Crew Cap / Name Gate) use THEAH_ID and skip this.
                if ($event->transition == "reaction" && $event->sourceId != Game::THEAH_ID)
                {
                    $card = $this->getCardById($event->sourceId);
                    if (! $card || ! ($card instanceof IHasReactions))
                    {
                        continue;
                    }

                    $reaction = $card->getReactionById($event->internalId);
                    if (! $reaction || ! $reaction->isAvailable())
                    {
                        continue;
                    }

                    // WHY Locker only (not Discard): dusk scheme→locker left orphaned
                    // reaction transitions (Great Game). Played Risks live in Discard-*
                    // during post-pay stages — Unyielding Loyalty cost choice, Vantage
                    // Point opponent pick, etc. — and must still open playerReaction.
                    // Bloodbond exception: End-of-Dusk Reaction is printed on the scheme
                    // but fires after cleanup lockered it. Leader BLOODBOND_ACTIVE arms
                    // the intentional offer; Great Game orphans lack that condition.
                    if (strpos($card->Location, 'Locker-') !== false)
                    {
                        $allowBloodbond = $card instanceof \Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bloodbond
                            && ($leader = $this->getLeaderByPlayerId($card->ControllerId))
                            && $leader->hasCondition(Game::BLOODBOND_ACTIVE);
                        if (! $allowBloodbond)
                        {
                            continue;
                        }
                    }
                }

                if ($event->getPlayerId()) 
                {
                    $this->game->gamestate->changeActivePlayer($event->getPlayerId());
                }

                $this->game->globals->set(Game::TRANSITION_SOURCE_ID, $event->sourceId);
                $this->game->globals->set(Game::TRANSITION_INTERNAL_ID, $event->internalId);
                $this->game->globals->set(Game::TRANSITION_CONTEXT_ID, $event->contextId);

                // WHY: In-play actions that need a performer open their UI from this
                // events state. Remember that transition so Back + a new performer
                // can return here. Framework hops (reaction, pay, endOfEvents) are
                // not action UIs and must not replace the remembered one.
                $state = $this->game->gamestate->getCurrentMainState();
                $stateName = $state->name ?? '';
                $frameworkTransitions = [
                    'reaction', 'pay', 'chooseNext', 'endOfEvents', 'endOfGame',
                    'pressureLocation', 'inHandActionChoosePerformer', 'inHandActionPay',
                ];
                if ($stateName === 'highDramaPlayerTurnEvents'
                    && ! in_array($event->transition, $frameworkTransitions, true))
                {
                    $this->game->globals->set(Game::IN_PLAY_ACTION_ENTRY_TRANSITION, $event->transition);
                    $this->game->globals->set(Game::IN_PLAY_ACTION_ENTRY_PLAYER_ID, $event->playerId);
                }

                // WHY: Assassination (sole Leader-holder, 2p or multiplayer) ends via
                // EventTransition from Leader.php, not goToEndOfGame().
                if ($event->transition === 'endOfGame') {
                    $this->game->recordEndOfGameStats(Game::VICTORY_ASSASSINATION);
                }

                $flushInfluenceTotals();
                $this->game->gamestate->nextState($event->transition);
                return;
            }
        }

        //After all the events are run, we need to reset the wounds healed incoming for all characters
        foreach ($this->cards as $card)
        {
            if ($card instanceof Character)
            {
                $card->WoundsHealedIncoming = 0;
            }
        }

        $this->restoreCanonicalActivePlayer($skipTransitions);

        $flushInfluenceTotals();

        if ($skipTransitions) return;

        $this->game->gamestate->nextState('endOfEvents');
    }

    // WHY public: regression suites assert Pass→endOfEvents re-seats without
    // draining the real events DB (TestTheah stubs runEvents).
    // WHY unconditional (not gated on state.type == ACTIVE_PLAYER):
    // stRunEvents always runs from a type=game *EVENTS hub. A reaction
    // transition changeActivePlayer'd the reactor; Pass → done returns with
    // the queue empty. The old ACTIVE_PLAYER gate skipped the restore, so
    // endOfEvents handed the next activeplayer state (e.g. in-hand pay) to
    // the reactor — getInHandActionById searched the wrong hand and
    // argsHighDramaInHandActionPay fatal'd on null (Reaction_02030a Pass).
    // Mid-flight EventTransition / EventChangeActivePlayer already returned
    // from runEvents; reaching the drain-complete path means the hub is done
    // and the turn player owns the destination. Duel path already restored
    // unconditionally — match it for non-duel.
    public function restoreCanonicalActivePlayer(bool $skipTransitions = false): void
    {
        if ($skipTransitions)
        {
            return;
        }

        $inDuel = $this->game->globals->get(Game::IN_DUEL);
        $currentPlayerId = $inDuel
            ? $this->game->globals->get(Game::DUEL_CURRENT_PLAYER)
            : $this->game->globals->get(Game::CURRENT_PLAYER);
        if ($currentPlayerId)
        {
            $this->game->gamestate->changeActivePlayer($currentPlayerId);
        }
    }

    // WHY: See runEvents EventDuskEndOfDay call site. Pin each deck card into the world
    // before handleEvent so setUsed→getCardById persists the same instance (_04010
    // faction-deck lesson), then remove it so later events in this run do not treat
    // deck cards as in play.
    private function deliverDuskEndOfDayToFactionDecks(EventDuskEndOfDay $event): void
    {
        $playerIds = $this->db->getPlayerIds();
        foreach ($playerIds as $playerIdRow)
        {
            $playerId = (int)$playerIdRow['id'];
            $deckName = $this->game->getPlayerFactionDeckName($playerId);
            $deckCards = $this->db->getCardObjectsAtLocation($deckName);
            foreach ($deckCards as $card)
            {
                $this->addCardToWorld($card);
                $card->handleEvent($event);
                unset($this->cards[$card->Id]);

                if ($card->IsUpdated)
                {
                    $card->IsUpdated = false;
                    $this->db->updateCardObject($card);
                }
            }
        }
    }

    /**
     * Pin today's Bloodbond schemes from The Locker so their End-of-Dusk Reaction can fire.
     * Keep pinned for the rest of this request so the reaction transition finds them in world.
     */
    private function deliverDuskPhaseEndToBloodbondSchemes(EventDuskPhaseEnd $event): void
    {
        $playerIds = $this->db->getPlayerIds();
        foreach ($playerIds as $playerIdRow)
        {
            $playerId = (int)$playerIdRow['id'];
            $leader = $this->getLeaderByPlayerId($playerId);
            if ($leader === null || ! $leader->hasCondition(Game::BLOODBOND_ACTIVE))
            {
                continue;
            }

            $lockerName = $this->game->getPlayerLockerName($playerId);
            foreach ($this->db->getCardObjectsAtLocation($lockerName) as $card)
            {
                if (! ($card instanceof \Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bloodbond))
                {
                    continue;
                }

                // WHY: CardSentToLocker updates Location but does not unset from $this->cards.
                // When dusk Cleanup→Discard→PhaseEnd chains in one request, cityBuilt stays
                // true so buildCity is a no-op — the lockered scheme is still in the world
                // map and the main foreach already delivered PhaseEnd. Delivering again
                // from the locker DB double-queues the Reaction (chooseNext shows two).
                if (array_key_exists($card->Id, $this->cards))
                {
                    continue;
                }

                $this->addCardToWorld($card);
                $card->handleEvent($event);

                if ($card->IsUpdated)
                {
                    $card->IsUpdated = false;
                    $this->db->updateCardObject($card);
                }
            }
        }
    }

    /**
     * Deliver EndOfDay to locker Bloodbonds so arming/Cap safety clears on the Reaction can run.
     * Also clear Leader Cap buff here (scheme may already have been processed).
     * Brute restore lives on Character (BLOODBOND_LOST_BRUTE_CONDITION) so in-play targets
     * always see EventDuskEndOfDay without depending on locker scheme delivery.
     */
    private function deliverDuskEndOfDayToBloodbondSchemes(EventDuskEndOfDay $event): void
    {
        $playerIds = $this->db->getPlayerIds();
        foreach ($playerIds as $playerIdRow)
        {
            $playerId = (int)$playerIdRow['id'];
            $leader = $this->getLeaderByPlayerId($playerId);
            if ($leader !== null && $leader->hasCondition(Game::BLOODBOND_CREW_CAP_CONDITION))
            {
                $leader->ModifiedCrewCap = max($leader->CrewCap, $leader->ModifiedCrewCap - 1);
                $leader->removeCondition(Game::BLOODBOND_CREW_CAP_CONDITION);
                $leader->IsUpdated = true;
                $this->game->notify->all('bloodbondCrewCapConditionEnded', '${leader_inject_code}: +1 Crew Cap from Il Taglio che Lega ends.', [
                    'leader_inject_code' => $leader->getInjectCode(),
                    'cardId' => $leader->Id,
                    'playerId' => $leader->ControllerId,
                    'leader' => $leader->getPropertyArray($this->game),
                ]);
                $this->game->updateCardObjectInDb($leader);
            }

            if ($leader !== null && $leader->hasCondition(Game::BLOODBOND_ACTIVE))
            {
                $leader->removeCondition(Game::BLOODBOND_ACTIVE);
                $leader->IsUpdated = true;
                $this->game->updateCardObjectInDb($leader);
            }

            $lockerName = $this->game->getPlayerLockerName($playerId);
            foreach ($this->db->getCardObjectsAtLocation($lockerName) as $card)
            {
                if (! ($card instanceof \Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bloodbond))
                {
                    continue;
                }

                $this->addCardToWorld($card);
                $card->handleEvent($event);
                unset($this->cards[$card->Id]);

                if ($card->IsUpdated)
                {
                    $card->IsUpdated = false;
                    $this->db->updateCardObject($card);
                }
            }
        }
    }

    function getAdjacentCityLocations(string $location, bool $includeHome = true): array
    {
        $playerCount = $this->game->globals->get(Game::PLAYER_COUNT);
        $locations = [];
        switch ($location) {
            case Game::LOCATION_PLAYER_HOME:
                $locations = [Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM, Game::LOCATION_CITY_BAZAAR];
                if ($playerCount > 2) {
                    $locations[] = Game::LOCATION_CITY_OLES_INN;
                }
                if ($playerCount > 3) {
                    $locations[] = Game::LOCATION_CITY_GOVERNORS_GARDEN;
                }
                break;

            case Game::LOCATION_CITY_DOCKS:
                $locations = [Game::LOCATION_CITY_FORUM];
                if ($playerCount > 2) {
                    $locations[] = Game::LOCATION_CITY_OLES_INN;
                }
                break;

            case Game::LOCATION_CITY_FORUM:
                $locations = [Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_BAZAAR];
                break;

            case Game::LOCATION_CITY_BAZAAR:
                $locations = [Game::LOCATION_CITY_FORUM];
                if ($playerCount > 3) {
                    $locations[] = Game::LOCATION_CITY_GOVERNORS_GARDEN;
                }
                break;

            case Game::LOCATION_CITY_OLES_INN:
                $locations = [Game::LOCATION_CITY_DOCKS];
                break;

            case Game::LOCATION_CITY_GOVERNORS_GARDEN:
                $locations = [Game::LOCATION_CITY_BAZAAR];
                break;
        }

        if ($includeHome && $location != Game::LOCATION_PLAYER_HOME) {
            $locations[] = Game::LOCATION_PLAYER_HOME;
        }

        return $locations;
    }

    function getOuterCityLocations(): array
    {
        $playerCount = $this->game->getPlayerCount();
        switch ($playerCount) {
            case 1:
            case 2:
                return [Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_BAZAAR];
            case 3:
                return [Game::LOCATION_CITY_OLES_INN, Game::LOCATION_CITY_BAZAAR];
            case 4:
                return [Game::LOCATION_CITY_OLES_INN, Game::LOCATION_CITY_GOVERNORS_GARDEN];
        }
        return [];
    }

    function getNonAdjacentCityLocations(string $location): array
    {
        $locations = $this->getCityLocations();
        $locations = array_filter($locations, fn($loc) => $loc->Name != $location);
        $adjacentLocations = $this->getAdjacentCityLocations($location);
        
        foreach ($adjacentLocations as $adjacentLocation)
        {
            $locations = array_filter($locations, fn($loc) => $loc->Name != $adjacentLocation);
        }

        return array_map(fn($loc) => $loc->Name, array_values($locations));
    }

    function getActionFromHandDiscount(?Character $performer, CardAction $action): Array
    {
        $cards = $this->cards;
        $discount = 0;
        $explanations = [];
        foreach ($cards as $card) {
            $discount += $card->getActionFromHandDiscount($this, $performer, $action, $explanations);
        }

        $explanations = implode("<br>", $explanations);
            
        return [$discount, $explanations];
    }

    function getManeuverFromCombatCardDiscount(Card $combatCard): Array
    {
        $cards = $this->cards;
        $discount = 0;
        $explanations = [];
        foreach ($cards as $card) {
            $discount += $card->getManeuverFromCombatCardDiscount($this, $combatCard, $explanations);
        }

        $explanations = implode("<br>", $explanations);
        return [$discount, $explanations];
    }

    /**
     * Optimistic: any in-play IManeuverActivationCostWaiver could waive this Maneuver's
     * left-of-• activation costs (so the Maneuver can appear before the Reaction fires).
     */
    public function canWaiveManeuverActivationCosts(Maneuver $maneuver, int $playerId): bool
    {
        foreach ($this->cards as $card)
        {
            if (! ($card instanceof IHasReactions))
            {
                continue;
            }
            foreach ($card->getReactions() as $reaction)
            {
                if ($reaction instanceof IManeuverActivationCostWaiver
                    && $reaction->canWaiveManeuverActivationCosts($this, $maneuver, $playerId))
                {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Pay-time: activation costs are currently waived for this Maneuver.
     */
    public function areManeuverActivationCostsWaived(Maneuver $maneuver, int $playerId): bool
    {
        foreach ($this->cards as $card)
        {
            if (! ($card instanceof IHasReactions))
            {
                continue;
            }
            foreach ($card->getReactions() as $reaction)
            {
                if ($reaction instanceof IManeuverActivationCostWaiver
                    && $reaction->areManeuverActivationCostsWaived($this, $maneuver, $playerId))
                {
                    return true;
                }
            }
        }

        return false;
    }

    function getAvailableAttachmentsAtLocation($location)
    {
        $attachments = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Attachment && $card->Location == $location && ! $card->isAttached()) {
                $attachments[] = $card;
            }
        }
        return $attachments;
    }

    function getAvailableAttachmentsInCity(): array
    {
        $attachments = [];
        foreach ($this->getCityLocations() as $location) {
            $attachments = array_merge($attachments, $this->getAvailableAttachmentsAtLocation($location->Name));
        }
        return $attachments;
    }

    function getAvailableCharacterTechniques($character)
    {
        $techniques = [];

        if ($character instanceof IHasTechniques) 
            $techniques = array_merge($techniques, $character->getTechniquesArray($this->game, $mustBeAvailable = true));

        foreach($character->Attachments as $attachment) 
        {
            $attachmentCard = $this->getCardById($attachment);
            if ($attachmentCard instanceof IHasTechniques) {
                $techniques = array_merge($techniques, $attachmentCard->getTechniquesArray($this->game, $mustBeAvailable = true));
            }
        }

        return $techniques;
    }

    function getAvailableCharacterManeuvers($character)
    {
        $maneuvers = [];

        if ( ! $character instanceof IHasManeuvers) {
            return $maneuvers;
        }

        $maneuvers += $character->getManeuversArray($this->game, $mustBeAvailable = true);

        foreach($character->Attachments as $attachment) {
            $attachmentCard = $this->getCardById($attachment);
            if ($attachmentCard instanceof IHasManeuvers) {
                $maneuvers += $attachmentCard->getManeuversArray($this->game, $mustBeAvailable = true);
            }
        }

        return $maneuvers;
    }

    public function getAllCards(): array
    {
        return $this->cards;
    }

    public function getCardsInPlay(): array
    {
        $cards = array_filter($this->cards, fn($card) => $card->isControlled() && ($this->cardInCity($card) || $card->Location == Game::LOCATION_PLAYER_HOME));
        
        return $cards;
    }

    // WHY: Indomitable Will (and similar) must clear Action state on every in-world
    // copy — including discarded Risks — when the stamped character leaves. Private
    // $cards is otherwise unreachable from Action_01130::endEffect.
    /** @return array<int, Card> */
    public function getWorldCards(): array
    {
        return $this->cards;
    }

    public function getCardPropertiesAtLocation($location, $playerId = null)
    {
        $cards = [];
        foreach ($this->cards as $card) {
            if ($card->Location == $location) {
                if ($playerId !== null && $card->ControllerId != $playerId) {
                    continue;
                }
                $cards[] = $card->getPropertyArray($this->game);
                unset($card);
            }
        }
        return $cards;
    }

    public function getCardObjectsAtLocation($location, $playerId = null): array
    {
        return $this->db->getCardObjectsAtLocation($location, $playerId);
    }

    public function getCardById($cardId) : ?Card
    {
        if ($cardId == 0) {
            return null;
        }

        if (array_key_exists($cardId, $this->cards)) {
            return $this->cards[$cardId];
        }

        $card = $this->db->getCardObject($cardId);
        if ($card) {
            return $card;
        }

        return null;
    }

    public function getCardByName($name) : ?Card
    {
        foreach ($this->cards as $card) {
            if ($card->Name == $name) {
                return $card;
            }
        }

        return null;
    }

    public function getCardByType($type) : ?Card
    {
        foreach ($this->cards as $card) {
            if ($card instanceof $type) {
                return $card;
            }
        }

        return null;
    }

    public function getCityLocation(string $name): CityLocation
    {
        if ( ! array_key_exists($name, $this->cityLocations))
        {
            throw new \Exception("City location $name not found");
        }
        
        return $this->cityLocations[$name];
    }

    public function getCityLocations(): array
    {
        return $this->cityLocations;
    }

    public function getCityLocationReknown()
    {
        $reknown = [];
        foreach ($this->cityLocations as $location) {
            $reknown[$location->Name] = $location->Renown;
        }
        return $reknown;
    }

    public function getCityLocationControllers()
    {
        $controllers = [];
        foreach ($this->cityLocations as $location) {
            $controllers[$location->Name] = $location->Controller;
        }
        return $controllers;
    }

    function getCharacterCountByPlayerId(int $playerId, bool $includeBrutes = false): int
    {
        $count = 0;
        foreach ($this->cards as $card) {
            if (! ($card instanceof Character)
                || ! $this->cardInPlay($card)
                || $card->ControllerId != $playerId)
            {
                continue;
            }

            if (! $this->characterCountsAgainstCrewCap($card, $playerId, $includeBrutes))
            {
                continue;
            }

            $count++;
        }
        return $count;
    }

    /**
     * Characters that contribute to Crew Cap for $playerId.
     * Brutes never count (unless $includeBrutes). Animals skip while Wildcall
     * (_05SnowWhite) is the chosen scheme at Home ("Until the end of the day.").
     */
    public function characterCountsAgainstCrewCap(Character $character, int $playerId, bool $includeBrutes = false): bool
    {
        if ($character->hasTrait("Brute") && ! $includeBrutes)
        {
            return false;
        }

        if ($character->hasTrait("Animal") && $this->playerAnimalsExemptFromCrewCap($playerId))
        {
            return false;
        }

        return true;
    }

    /**
     * Wildcall passive: Animals do not count toward Crew Cap while the scheme is at Home.
     */
    public function playerAnimalsExemptFromCrewCap(int $playerId): bool
    {
        foreach ($this->cards as $card)
        {
            if ($card instanceof _05SnowWhite
                && $card->ControllerId == $playerId
                && $card->isAnimalsExemptFromCrewCap())
            {
                return true;
            }
        }

        return false;
    }

    function getCharacterById($id): ?Character
    {
        $character = $this->getCardById($id);
        if ($character instanceof Character) {
            return $character;
        }

        return null;
    }

    function getAttachmentById($id): ?Attachment
    {
        $attachment = $this->getCardById($id);
        if ($attachment instanceof Attachment) {
            return $attachment;
        }

        return null;
    }

    function getRiskById($id): ?Risk
    {
        $risk = $this->getCardById($id);
        if ($risk instanceof Risk) {
            return $risk;
        }

        return null;
    }

    function getSchemeById($id): ?Scheme
    {
        $scheme = $this->getCardById($id);
        if ($scheme instanceof Scheme) {
            return $scheme;
        }

        return null;
    }

    function getCharactersInPlay(): array
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->isControlled() && ($this->cardInCity($card) || $card->Location == Game::LOCATION_PLAYER_HOME)) {
                $characters[] = $card;
            }
        }
        return $characters;
    }   

    
    function getCharactersInPlayByPlayerId($playerId): array
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->ControllerId == $playerId && ($this->cardInCity($card) || $card->Location == Game::LOCATION_PLAYER_HOME)) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getCharactersInCityByPlayerId($playerId): array
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->ControllerId == $playerId && $this->cardInCity($card)) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getCharactersAtHome(): array
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->Location == Game::LOCATION_PLAYER_HOME) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getCharactersAtHomeByPlayerId(int $playerId): array
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->Location == Game::LOCATION_PLAYER_HOME && $card->ControllerId == $playerId) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getCharactersAtLocation(string $location, bool $includeUncontrolled = false)
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && ($card->isControlled() || $includeUncontrolled) && $card->Location == $location) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getCharactersAtLocationByPlayerId(string $location, int $playerId, bool $includeUncontrolled = false)
    {
        $characters = [];
        foreach ($this->cards as $card) {
            if ($card instanceof Character && $card->Location == $location && $card->ControllerId == $playerId) {
                $characters[] = $card;
            }
        }
        return $characters;
    }

    function getEquipDiscount(Character $performer, Attachment $attachment): Array
    {
        //Smuggled Item cost is free
        if ($this->game->globals->get(Game::EQUIP_TYPE) == Game::SMUGGLED_ITEM_EQUIP_TYPE) {
            return [$attachment->WealthCost, $this->game->translate("Smuggled Item: Cost is free")];
        }
        
        $discount = 0;
        $explanations = [];
        foreach ($this->cards as $card) {
            $discount += $card->getEquipDiscount($this, $performer, $attachment, $explanations);
        }
        $explanations = implode("<br>", $explanations);
        return [$discount, $explanations];
    }

    function getParleyDiscount(Character $performer, bool $parleying): Array
    {
        $discount = 0;
        $explanations = [];
        foreach ($this->cards as $card) {
            $discount += $card->getParleyDiscount($this,$performer, $parleying, $explanations);
        }

        $explanations = implode("<br>", $explanations);
        return [$discount, $explanations];
    }

    function getPlayBruteDiscount(Character $brute): int
    {
        $discount = 0;
        foreach ($this->cards as $card) 
        {
            $discount += $card->getPlayBruteDiscount($this, $brute);
        }

        return $discount;
    }

    function getInPlayActionsAvailableToPlayer($playerId)
    {
        $actionsArray = [];

        foreach ($this->Actions as $action)
        {
            if ($action->isAvailableToPlayer($playerId, $this))
            {
                $actionsArray[] = $action->getPropertyArray($this->game);
            }
        }

        foreach ($this->cards as $card)
        {
            if ($card instanceof IHasActions && $card->Location != Game::LOCATION_HAND)
            {
                $actions = $card->getActionsArray($this->game);
                foreach ($actions as $actionItem)
                {
                    $action = $card->getActionById($actionItem['id']);
                    if ($action->isAvailableToPlayer($playerId, $this))
                    {
                        $actionsArray[] = $actionItem;
                    }
                }
            }
        }

        return $actionsArray;
    }

    function getInHandActionIdsAvailableToPlayer($playerId): array
    {
        $actionsArray = [];
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card)
        {
            if ($card instanceof IHasActions)
            {
                $actions = $card->getActionsArray($this->game);
                foreach ($actions as $actionItem)
                {
                    $action = $card->getActionById($actionItem['id']);
                    if ($action->isAvailableToPlayer($playerId, $this))
                    {
                        $actionsArray[] = $actionItem;
                    }
                }
            }
        }

        return $actionsArray;
    }

    function getInHandActionCardIdsAvailableToPlayer($playerId): array
    {
        $actionsArray = [];
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card)
        {
            if ($card instanceof IHasActions)
            {
                $actions = $card->getActions();
                foreach ($actions as $action)
                {
                    if ($action->isAvailableToPlayer($playerId, $this))
                    {
                        $actionsArray[] = $card->Id;
                    }
                }
            }
        }

        //Filter out any duplicates
        $actionsArray = array_unique($actionsArray, SORT_REGULAR);

        return array_values($actionsArray);
    }

    function getBrutesAvailableToPlayer($playerId): array
    {
        $brutes = [];
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card)
        {
            if ($card instanceof Character
                && $card->hasTrait("Brute")
                && $card->canBePlayedAsBruteFromHand())
            {
                $brutes[] = $card->Id;
            }
        }

        return $brutes;
    }


    function getLeaderByPlayerId($playerId) : ?Leader
    {
        $sql = "SELECT leader_card_id as leaderId FROM player WHERE player_id = $playerId";
        $leaderId = $this->db->getUniqueValue($sql);
        if ($leaderId) 
        {
            $leader = $this->getCardById($leaderId);
            if ($leader instanceof Leader) 
            {
                return $leader;
            }
        }

        return null;
    }

    function getInPlayActionById($id): ?Action
    {
        foreach ($this->Actions as $action)
        {
            if ($action->Id == $id)
            {
                return $action;
            }
        }

        foreach ($this->cards as $card) 
        {
            if ($card instanceof IHasActions) {
                $action = $card->getActionById($id);
                if ($action) {
                    return $action;
                }
            }
            
            if ($card instanceof Character) 
                foreach ($card->Attachments as $attachmentId) 
                {
                    $attachment = $this->getCardById($attachmentId);
                    if ($attachment instanceof IHasActions)
                    {
                        $action = $attachment->getActionById($id);
                        if ($action)
                            return $action;
                    }
                }
        }
        return null;
    }

    // WHY optional $playerId: after a reaction Pass the active player can still be
    // the reactor while CURRENT_PLAYER owns the in-hand Risk. Callers that know the
    // turn player (pay args) pass it explicitly so a stale active id cannot miss
    // the card. Default stays getActivePlayerId() for choose/pay act methods.
    function getInHandActionById($id, ?int $playerId = null): ?CardAction
    {
        $playerId = $playerId ?? (int)$this->game->getActivePlayerId();
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card) {
            if ($card instanceof IHasActions) {
                $action = $card->getActionById($id);
                if ($action) {
                    return $action;
                }
            }
        }
        return null;
    }

    public function getCharactersInCityWithOpposingCharacters(int $playerId): array
    {
        $characters = $this->getCharactersInCityByPlayerId($playerId);
        $performers = [];
        foreach ($characters as $character)
        {
            $opposingCharacters = $this->getCharactersAtLocation($character->Location);
            $opposingCharacters = array_filter($opposingCharacters, fn($character) => $character->isNotControlledByPlayer($playerId));
            if (count($opposingCharacters) > 0)
            {
                $performers[] = $character;
            }
        }

        return $performers;
    }

    public function getCharactersInCityWithOpposingMercenaries(int $playerId): array
    {
        $characters = $this->getCharactersInCityByPlayerId($playerId);
        $performers = [];
        foreach ($characters as $character)
        {
            $opposingCharacters = $this->getCharactersAtLocation($character->Location);
            $opposingCharacters = array_filter($opposingCharacters, fn($character) => $character->isNotControlledByPlayer($playerId) && $character->hasTrait("Mercenary"));
            if (count($opposingCharacters) > 0)
            {
                $performers[] = $character;
            }
        }

        return $performers;
    }

    public function getNumberOfGambleCardsToReveal(Character $actor): Array
    {
        $count = 2;
        $explanations = [];
        foreach ($this->cards as $card) {
            $count += $card->getNumberOfGambleCardsToReveal($this, $actor, $explanations);
        }
        $count = $count < 0 ? 0 : $count;
        $explanations = implode("<br>", $explanations);
            
        return [$count, $explanations];

    }

    public function getOpposingCharactersAtLocation(string $location, int $playerId): array
    {
        $characters = $this->getCharactersAtLocation($location);
        $characters = array_values(array_filter($characters, fn($character) => $character->isNotControlledByPlayer($playerId)));
        return $characters;
    }

    public function getOpposingMercenariesAtLocation(string $location, int $playerId): array
    {
        $characters = $this->getCharactersAtLocation($location);
        $characters = array_values(array_filter($characters, fn($character) => $character->isNotControlledByPlayer($playerId) && $character->hasTrait("Mercenary")));
        return $characters;
    }

    function getPressureStats(?Character $performer, string $location, string $startingStatType): Array
    {        
        $pressureTypes = [$startingStatType];
        $cardsInPlay = array_filter($this->cards, fn($card) => $this->cardInCity($card) || $card->Location == Game::LOCATION_PLAYER_HOME);
        foreach ($cardsInPlay as $card) {
            $card->getPressureStats($this, $performer, $location, $pressureTypes);
        }
        $pressureTypes = array_unique($pressureTypes);
        return array_values($pressureTypes);
    }

    function getReactionFromHandDiscount(CardReaction $reaction): Array
    {
        $discount = 0;
        $explanations = [];

        foreach ($this->cards as $card) {
            $discount += $card->getReactionFromHandDiscount($this, $reaction, $explanations);
        }

        $explanations = implode("<br>", $explanations);
        return [$discount, $explanations];
    }

    function getTechniqueById($id): ?Technique
    {
        foreach ($this->cards as $card) {

            if ($card instanceof IHasTechniques)
            {
                $technique = $card->getTechniqueById($id);
                if ($technique)
                    return $technique;
            }

            if ($card instanceof Character) 
                foreach ($card->Attachments as $attachmentId) 
                {
                    $attachment = $this->getCardById($attachmentId);
                    if ($attachment instanceof IHasTechniques)
                    {
                        $technique = $attachment->getTechniqueById($id);
                        if ($technique)
                            return $technique;
                    }
                }
        }

        return null;
    }

    public function getTheahReactionById($id): ?Reaction
    {
        foreach ($this->Reactions as $reaction)
        {
            if ($reaction->Id == $id)
            {
                return $reaction;
            }
        }
        
        return null;
    }

    function getTotalPlayerInfluence($playerId): int
    {
        $influence = 0;
        $characters = $this->getCharactersInPlayByPlayerId($playerId);
        foreach ($characters as $character) {
            $influence += $character->ModifiedInfluence;
        }
        return $influence;
    }

    function isTechniqueOwnedByCharacter($technique, $character): bool
    {
        if ($character instanceof IHasTechniques)
        {
            if ($character->getTechniqueById($technique->Id))
                return true;
        }

        foreach ($character->Attachments as $attachmentId) 
        {
            $attachment = $this->getCardById($attachmentId);
            if ($attachment instanceof IHasTechniques)
            {
                if ($attachment->getTechniqueById($technique->Id))
                    return true;
            }
        }

        return false;
    }

    function getManeuverById($id): ?Maneuver
    {
        foreach ($this->cards as $card) {

            if ($card instanceof IHasManeuvers)
            {
                $maneuver = $card->getManeuverById($id);
                if ($maneuver)
                    return $maneuver;
            }

            if ($card instanceof Character) 
                foreach ($card->Attachments as $attachmentId) 
                {
                    $attachment = $this->getCardById($attachmentId);
                    if ($attachment instanceof IHasManeuvers)
                    {
                        $maneuver = $attachment->getManeuverById($id);
                        if ($maneuver)
                            return $maneuver;
                    }
                }
        }

        return null;
    }

    function isManeuverOwnedByCharacter(Maneuver $maenuver, Character $character): bool
    {
        if ($character instanceof IHasManeuvers)
        {
            if ($character->getManeuverById($maenuver->Id))
                return true;
        }

        foreach ($character->Attachments as $attachmentId) 
        {
            $attachment = $this->getCardById($attachmentId);
            if ($attachment instanceof IHasManeuvers)
            {
                if ($attachment->getManeuverById($maenuver->Id))
                    return true;
            }
        }

        return false;
    }

    function cardInPlay(Card $card): bool
    {
        return $this->cardInCity($card) || $card->Location == Game::LOCATION_PLAYER_HOME;
    }

    function cardInCity(Card $card): bool
    {
        // WHY: card_location is authority (see repairDiscardPileLocations). parkCard /
        // moveCardInDeck can leave Card->Location stale at a city site while the
        // row sits in City Deck / Discard / Purgatory. City-site Forceds (Festival
        // of Fools, Equal Claim) must not fire from those ghosts.
        $deck = $this->game->getGameDeckObject();
        if ($deck !== null && is_callable([$deck, 'getCard']))
        {
            $row = $deck->getCard($card->Id);
            if (is_array($row) && isset($row['location']) && $row['location'] !== '')
            {
                return $this->locationInCity((string) $row['location']);
            }
        }

        return $this->locationInCity($card->Location);
    }

    function locationInCity(string $location): bool
    {
        return 
         $location == Game::LOCATION_CITY_OLES_INN ||
         $location == Game::LOCATION_CITY_DOCKS ||
         $location == Game::LOCATION_CITY_FORUM ||
         $location == Game::LOCATION_CITY_BAZAAR ||
         $location == Game::LOCATION_CITY_GOVERNORS_GARDEN;
    }

    /**
     * City site a pressure resolution should total and claim.
     *
     * WHY: Basic Claim snapshots the site, then engages. Engage Forced (Blood in
     * the Water) can destroy the performer into Discard before pressure math runs.
     * Their Location is then Discard-N, and claiming that pile is not the action.
     * Other pressure keeps the performer's current location, including a move to
     * another city site. No performer means the caller already stored the site.
     */
    public function resolvePressureLocation(?Card $performer, bool $basicClaim, string $capturedLocation): string
    {
        if ($performer === null)
        {
            return $capturedLocation;
        }

        if ($basicClaim
            && $performer instanceof Character
            && $this->game->characterIsInDiscardOrLocker($performer)
            && $this->locationInCity($capturedLocation))
        {
            return $capturedLocation;
        }

        return $performer->Location;
    }

    public function playerCanMove($playerId): bool
    {
        $characters = $this->getCharactersInPlayByPlayerId($playerId);
        $enGardeCharacters = array_filter($characters, function($character) {
            return $character->Engaged == false && ! $character->cannotMove();
        });
        return count($enGardeCharacters) > 0;
    }

    public function playerCanRecruit($playerId): bool
    {
        //Get all characters that are in the city that have mercenaries at their location
        $charactersThatCanReruit = [];
        $charactersInCity = $this->getCharactersInCityByPlayerId($playerId);

        foreach ($charactersInCity as $character) {
            $charactersAtLocation = $this->getCharactersAtLocation($character->Location, $includeUncontrolled = true);
            $mercenariesAtLocation = array_filter($charactersAtLocation, fn($character) => ! $character->ControllerId && $character->hasTrait("Mercenary"));
            if (count($mercenariesAtLocation) > 0) {
                $charactersThatCanReruit[] = $character;
            }
        }

        return count($charactersThatCanReruit) > 0;        
    }

    public function playerCanEquip($playerId): bool
    {
        $charactersInCity = $this->getCharactersInCityByPlayerId($playerId);
        $charactersThatCanEquipInCity = [];

        foreach ($charactersInCity as $character) {
            $attachmentsAtLocation = $this->getAvailableAttachmentsAtLocation($character->Location);
            if (count($attachmentsAtLocation) > 0) {
                $charactersThatCanEquipInCity[] = $character;
            }
        }

        return count($charactersThatCanEquipInCity) > 0 || $this->game->handHasAttachments($playerId);        
    }

    public function playerCanEquipToOpponents($playerId): bool
    {
        $handAttachments = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        $handAttachments = array_filter($handAttachments, fn($attachment) => $attachment instanceof FactionAttachment && $attachment->CanEquipToOpponents);

        return count($handAttachments) > 0;
    }

    public function playerCanBasicChallenge($playerId): bool
    {
        $characters = $this->getCharactersInCityByPlayerId($playerId);
        $charactersThatCanChallenge = [];
        foreach ($characters as $character) 
        {
            // WHY: Basic Challenge always uses Combat. Dashed Combat cannot issue that
            // challenge — same rule shape as DashedInfluence vs basic Claim.
            if ($character->DashedCombat) continue;

            if ($character instanceof _01178 && ! $character->abilitiesAreBlanked())
            {
                if (! $character->canChallenge($this)) continue;
            }
            else
            {
                if ( ! $character->canChallenge($this) || $character->Engaged) continue;
            }

            $otherCharacters = $this->getCharactersAtLocation($character->Location);
            $otherCharacters = array_filter($otherCharacters, fn($otherCharacter) => $otherCharacter->isNotControlledByPlayer($playerId));

            if (count($otherCharacters) > 0)
                $charactersThatCanChallenge[] = $character;
        }
        
        return count($charactersThatCanChallenge) > 0;
    }

    // WHY: Central rule for "can a player claim this location right now". Looks only at the
    // CityLocation->CanBeClaimed flag — cards that want to forbid a claim (e.g. Action_01130
    // / Indomitable Will) toggle the flag rather than encoding their own card-specific check
    // in this method. $playerId is currently unused but reserved for future per-player rules.
    // WHY: Guard locationInCity first — callers sometimes pass Discard-/Locker- after a
    // character died mid-flow; getCityLocation would throw a fatal Exception.
    public function canLocationBeClaimedBy(int $playerId, string $location): bool
    {
        if (! $this->locationInCity($location))
        {
            return false;
        }

        return $this->getCityLocation($location)->CanBeClaimed;
    }

    // WHY: Central writer for CanBeClaimed. Persist via globals AND update the in-memory
    // CityLocation property. Readers (canLocationBeClaimedBy / emit-site guards) use the
    // property; globals alone leave same-request checks looking at a stale value.
    // Game::setCanBeClaimedForLocation remains persistence-only (hydration / low-level).
    public function setLocationCanBeClaimed(string $location, bool $canBeClaimed): void
    {
        $this->game->setCanBeClaimedForLocation($location, $canBeClaimed);
        $this->getCityLocation($location)->CanBeClaimed = $canBeClaimed;
    }

    // WHY: Central rule for "can this location be uncontrolled right now". Parallel to
    // canLocationBeClaimedBy — Indomitable Will (Action_01130) also prevents un-control,
    // and toggles CanBecomeUncontrolled on the location. $playerId reserved for future use.
    // WHY locationInCity guard: same as canLocationBeClaimedBy — Locker-/Discard- must
    // return false, not throw (Maneuver_01110 tournoi crash when adversary died first).
    public function canLocationBecomeUncontrolledBy(int $playerId, string $location): bool
    {
        if (! $this->locationInCity($location))
        {
            return false;
        }

        return $this->getCityLocation($location)->CanBecomeUncontrolled;
    }

    // WHY: Parallel to setLocationCanBeClaimed — same dual-write requirement for
    // CanBecomeUncontrolled so same-request guards see the update immediately.
    public function setLocationCanBecomeUncontrolled(string $location, bool $canBecomeUncontrolled): void
    {
        $this->game->setCanBecomeUncontrolledForLocation($location, $canBecomeUncontrolled);
        $this->getCityLocation($location)->CanBecomeUncontrolled = $canBecomeUncontrolled;
    }

    public function playerCanBasicClaim($playerId): bool
    {
        $characters = $this->getCharactersInCityByPlayerId($playerId);
        $charactersThatCanClaim = [];
        foreach ($characters as $character) {
            if ($character->Engaged)
                continue;
            if ($character->DashedInfluence)
                continue;
            
            $charactersThatCanClaim[] = $character;
        }
        
        return count($charactersThatCanClaim) > 0;
    }

    public function characterCanMove(Character $character): bool
    {
        return ! $character->Engaged && ! $character->cannotMove();
    }

    public function characterCanRecruit(Character $character): bool
    {
        if (! $this->cardInCity($character))
        {
            return false;
        }

        $charactersAtLocation = $this->getCharactersAtLocation($character->Location, true);
        $mercenariesAtLocation = array_filter(
            $charactersAtLocation,
            fn($c) => ! $c->isControlled() && $c->hasTrait("Mercenary")
        );

        return count($mercenariesAtLocation) > 0;
    }

    public function characterCanEquip(Character $character): bool
    {
        // WHY: Orel/Volk canReceiveAttachments — Equip menu must stay off for hosts that
        // cannot equip attachments (locked Extra Action performer path uses this).
        if (! $character->canReceiveAttachments())
        {
            return false;
        }

        if ($this->cardInCity($character))
        {
            $attachmentsAtLocation = $this->getAvailableAttachmentsAtLocation($character->Location);
            if (count($attachmentsAtLocation) > 0)
            {
                return true;
            }
        }

        return $this->game->handHasAttachments($character->ControllerId);
    }

    public function characterCanBasicChallenge(Character $character): bool
    {
        if (! $this->cardInCity($character))
        {
            return false;
        }

        // WHY: Basic Challenge always uses Combat — dashed Combat cannot initiate it
        // (parallel to characterCanBasicClaim's DashedInfluence gate).
        if ($character->DashedCombat)
        {
            return false;
        }

        if ($character instanceof _01178 && ! $character->abilitiesAreBlanked())
        {
            if (! $character->canChallenge($this))
            {
                return false;
            }
        }
        else
        {
            if (! $character->canChallenge($this) || $character->Engaged)
            {
                return false;
            }
        }

        $otherCharacters = $this->getCharactersAtLocation($character->Location);
        $otherCharacters = array_filter(
            $otherCharacters,
            fn($otherCharacter) => $otherCharacter->isNotControlledByPlayer($character->ControllerId)
        );

        return count($otherCharacters) > 0;
    }

    /**
     * Dry-run EventChallengeIssued through eventCheck (Diplomatic Envoy, Patricia, Solomonia, …).
     *
     * WHY: Move-then-challenge Actions (CAD Valeri, Andriana) can land on ActivateTechnique
     * with Back locked after the move. If ChallengeIssued would throw, Pass/technique still
     * call stIssueChallenge and soft-lock. Callers re-check here before offering Technique
     * (and at target pick so illegal Combat targets are not offered).
     *
     * @param string|int|null $challengeStat Temporary CHALLENGE_STAT override for pre-issue
     *        checks (Combat for Valeri/Andriana). Null keeps the current global. Typed loosely
     *        because Game::STAT_* constants are strings.
     */
    public function challengeCanBeIssued(int $challengerId, int $defenderId, string|int|null $challengeStat = null): bool
    {
        $hadStat = $this->game->globals->has(Game::CHALLENGE_STAT);
        $savedStat = $hadStat ? $this->game->globals->get(Game::CHALLENGE_STAT) : null;
        if ($challengeStat !== null)
        {
            $this->game->globals->set(Game::CHALLENGE_STAT, $challengeStat);
        }

        try
        {
            $this->buildCity();
            $challengeEvent = $this->createEvent(Events::ChallengeIssued);
            if ($challengeEvent instanceof EventChallengeIssued)
            {
                $challenger = $this->getCharacterById($challengerId);
                $challengeEvent->playerId = $challenger?->ControllerId ?? 0;
                $challengeEvent->challengerId = $challengerId;
                $challengeEvent->defenderId = $defenderId;
                $challengeEvent->activatedTechniqueId = '';
            }
            $challengeEvent->theah = $this;
            Maneuver_01129::assertNotLocked($challengeEvent);
            unset($challengeEvent->theah);
            // WHY not eventCheck(): TestTheah stubs it and skips the card walk.
            $this->eventCheckCards($challengeEvent);
            return true;
        }
        catch (\Exception)
        {
            // WHY: eventCheck bans throw UserException / BgaUserException — both are Exception.
            return false;
        }
        finally
        {
            if ($challengeStat !== null)
            {
                if ($hadStat)
                {
                    $this->game->globals->set(Game::CHALLENGE_STAT, $savedStat);
                }
                else
                {
                    $this->game->globals->delete(Game::CHALLENGE_STAT);
                }
            }
        }
    }

    public function characterCanBasicClaim(Character $character): bool
    {
        return $this->cardInCity($character)
            && ! $character->Engaged
            && ! $character->DashedInfluence;
    }

    public function actionAvailableToPerformer($action, int $playerId, int $performerId): bool
    {
        if (! $action->isAvailableToPlayer($playerId, $this))
        {
            return false;
        }

        if ($action instanceof CharacterAction)
        {
            return (int) $action->OwnerId === $performerId;
        }

        // WHY: Orel — cannot perform Risk/Scheme abilities. Catch Scheme subclasses that
        // build performer lists without filtering via parent::getPerformersForAction.
        if ($action instanceof CardAction)
        {
            $owner = $action->getOwningCard($this);
            if ($owner instanceof Risk || $owner instanceof Scheme)
            {
                $performer = $this->getCharacterById($performerId);
                if ($performer !== null && ! $performer->canPerformRiskAndSchemeAbilities())
                {
                    return false;
                }
            }
        }

        if (method_exists($action, 'getPerformersForAction'))
        {
            foreach ($action->getPerformersForAction($playerId, $this) as $performer)
            {
                if ($performer->Id === $performerId)
                {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    public function playerHasInPlayActionsForPerformer(int $playerId, int $performerId): bool
    {
        foreach ($this->getInPlayActionsAvailableToPlayer($playerId) as $actionItem)
        {
            $action = $this->getInPlayActionById($actionItem['id']);
            if ($action !== null && $this->actionAvailableToPerformer($action, $playerId, $performerId))
            {
                return true;
            }
        }

        return false;
    }

    public function playerHasInHandActionsForPerformer(int $playerId, int $performerId): bool
    {
        foreach ($this->getInHandActionIdsAvailableToPlayer($playerId) as $actionItem)
        {
            $action = $this->getInHandActionById($actionItem['id']);
            if ($action !== null && $this->actionAvailableToPerformer($action, $playerId, $performerId))
            {
                return true;
            }
        }

        return false;
    }

    public function playerHasInPlayActions($playerId): bool
    {
        $actionAvailable = [];

        foreach ($this->Actions as $action)
        {
            if ($action->isAvailableToPlayer($playerId, $this))
            {
                $actionAvailable[] = $action;
            }
        }

        foreach ($this->cards as $card)
        {
            if ($card instanceof IHasActions && $card->Location != Game::LOCATION_HAND)            
            {
                $actions = $card->getActions();
                foreach ($actions as $action)
                {
                    if ($action->isAvailableToPlayer($playerId, $this))
                    {
                        $actionAvailable[] = $action;
                    }
                }
            }
        }

        return count($actionAvailable) > 0;
    }

    public function playerHasInHandActions($playerId): bool
    {
        $actionCards = [];
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card)
        {
            if ($card instanceof IHasActions)
            {
                $actions = $card->getActions();
                foreach ($actions as $action)
                {
                    if ($action->isAvailableToPlayer($playerId, $this))
                    {
                        $actionCards[] = $card;
                    }
                }
            }
        }

        return count($actionCards) > 0;
    }

    public function playerHasBrutes($playerId): bool
    {
        $bruteCards = [];
        $cards = $this->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        foreach ($cards as $card)
        {
            if ($card instanceof Character
                && $card->hasTrait("Brute")
                && $card->canBePlayedAsBruteFromHand())
            {
                $bruteCards[] = $card;
            }
        }

        return count($bruteCards) > 0;
    }

    public function deleteEventBatch(int $batchId)
    {
        $this->db->deleteEventBatch($batchId);
    }

    /**
     * @return list<\Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event>
     */
    public function extractEventBatch(int $batchId): array
    {
        return $this->db->extractEventBatch($batchId);
    }

    public function deleteQueuedTransitionsNamed(string $transitionName): void
    {
        $this->db->deleteQueuedTransitionsNamed($transitionName);
    }

    public function deleteRenownAddedToLocationEventsByBatchId(int $batchId)
    {
        $this->db->deleteRenownAddedToLocationEventsByBatchId($batchId);
    }

    public function deleteRenownRemovedFromLocationEventsByBatchId(int $batchId)
    {
        $this->db->deleteRenownRemovedFromLocationEventsByBatchId($batchId);
    }

    public function decrementFirstQueuedPlayerGainsReknown(int $playerId, int $delta = 1): bool
    {
        return $this->db->decrementFirstQueuedPlayerGainsReknown($playerId, $delta);
    }

    public function decrementFirstQueuedRenownRemovedFromLocation(string $location, int $delta = 1): bool
    {
        return $this->db->decrementFirstQueuedRenownRemovedFromLocation($location, $delta);
    }

    public function hasQueuedPlayerGainsReknownForPlayer(int $playerId): bool
    {
        return $this->db->hasQueuedPlayerGainsReknownForPlayer($playerId);
    }

    public function deleteManeuverEvents(string $maneuverId)
    {
        $this->db->deleteManeuverEvents($maneuverId);
    }

    public function deleteTechniqueEvents(string $techniqueId)
    {
        $this->db->deleteTechniqueEvents($techniqueId);
    }

    // WHY: Cancel reactions (01146b / 01047 / 03044) delete Resolve before it INSERTs
    // the ability name into duel_round_*. Record a canceled marker so the duel table
    // still shows what was announced.
    // WHY technique_is_main from $countsAsMainTechnique (not always 0): canceling
    // *effects* still counts as performing the Technique — argsChooseDuelAction gates
    // Technique on count(technique_is_main=1)==0. Opponent cancel of a main Technique
    // must not re-offer the slot (Eddie: Valeri + LTSSD). Player abort (Bastien Back)
    // passes false so the slot stays open. Non-main copies (I Know That Trick) also
    // pass false. Only runs in-duel — cancel events outside a duel have no round row.
    public function recordCanceledAbilityInDuelTable(string $mode, string $abilityId, bool $countsAsMainTechnique = false): void
    {
        if (! $this->game->globals->get(Game::IN_DUEL, false))
        {
            return;
        }

        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        if (! $duelId || ! $round)
        {
            return;
        }

        if ($mode === 'technique')
        {
            $ability = $this->getTechniqueById($abilityId);
        }
        else if ($mode === 'maneuver')
        {
            $ability = $this->getManeuverById($abilityId);
        }
        else
        {
            return;
        }

        if ($ability === null)
        {
            return;
        }

        $owningCard = $ability->getOwningCard($this);
        if ($owningCard === null)
        {
            return;
        }

        $canceledLabel = clienttranslate('(Canceled)');
        $displayName = $owningCard->Name . ': ' . $ability->Name . ' ' . $canceledLabel;
        $name = substr(addslashes($displayName), 0, 500);

        if ($mode === 'technique')
        {
            $isMain = $countsAsMainTechnique ? 1 : 0;
            $sql = "INSERT INTO duel_round_technique (duel_id, round, technique_id, technique_name, technique_is_main)
                    VALUES ($duelId, $round, '{$abilityId}', '$name', $isMain)";
        }
        else
        {
            $sql = "INSERT INTO duel_round_maneuver (duel_id, round, maneuver_id, maneuver_name)
                    VALUES ($duelId, $round, '{$abilityId}', '$name')";
        }
        $this->game->DbQuery($sql);

        $this->game->notify->all('duelAbilityCanceled', '', [
            'i18n' => ['cardName', 'effectName', 'canceled_label'],
            'round' => $round,
            'mode' => $mode,
            'cardName' => $owningCard->Name,
            'effectName' => $ability->Name,
            'canceled_label' => $canceledLabel,
        ]);
    }

    // WHY: Passive combat-card modifiers (So It Begins) have nowhere in the Combat
    // Card column to store a reload-safe label without a new table. Maneuver/Technique
    // already persist display names (same path as recordCanceledAbilityInDuelTable).
    // Put the note in the Maneuver column so F5 keeps it. sourceId is opaque (e.g.
    // "note_{cardId}") — not a real maneuver. Only in-duel.
    public function recordDuelRoundColumnNote(string $mode, string $sourceId, string $displayName): void
    {
        if (! $this->game->globals->get(Game::IN_DUEL, false))
        {
            return;
        }

        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        if (! $duelId || ! $round)
        {
            return;
        }

        if ($mode !== 'maneuver' && $mode !== 'technique')
        {
            return;
        }

        $escapedId = addslashes($sourceId);
        $name = substr(addslashes($displayName), 0, 500);

        if ($mode === 'technique')
        {
            $sql = "INSERT INTO duel_round_technique (duel_id, round, technique_id, technique_name, technique_is_main)
                    VALUES ($duelId, $round, '{$escapedId}', '$name', 0)";
        }
        else
        {
            $sql = "INSERT INTO duel_round_maneuver (duel_id, round, maneuver_id, maneuver_name)
                    VALUES ($duelId, $round, '{$escapedId}', '$name')";
        }
        $this->game->DbQuery($sql);

        $this->game->notify->all('duelRoundColumnNote', '', [
            'i18n' => ['note'],
            'round' => $round,
            'mode' => $mode,
            'note' => $displayName,
        ]);
    }

    public function deletePressureResultEvents()
    {
        $this->db->deletePressureResultEvents();
    }

    public function deleteTransitionEvents(string $reactionId)
    {
        $this->db->deleteTransitionEvents($reactionId);
    }

    public function deleteTransitionEventsBySourceId(int $sourceId)
    {
        $this->db->deleteTransitionEventsBySourceId($sourceId);
    }

    /**
     * @return array<int, array{eventId: int, event: \Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition}>
     */
    public function getQueuedReactionTransitionEvents(?int $priority = null): array
    {
        return $this->db->getQueuedReactionTransitionEvents($priority);
    }

    public function getHighestQueuedEventPriority(): ?int
    {
        return $this->db->getHighestQueuedEventPriority();
    }

    public function setEventRunImmediately(int $eventId): void
    {
        $this->db->setEventRunImmediately($eventId);
    }

    /**
     * One player's hand reactions have no order for First Player to pick.
     * Mark every transition runImmediately so they resolve in queue order.
     *
     * WHY this lives on Theah: runEvents decides it before any choose-next args
     * are built, using the same queue helpers as the rest of reaction ordering.
     *
     * @param array<int, array{eventId: int, event: \Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition}> $reactions
     */
    public function releaseHandReactionsFromOnePlayer(array $reactions): bool
    {
        if (count($reactions) < 2)
        {
            return false;
        }

        $playerId = null;
        foreach ($reactions as $entry)
        {
            $event = $entry['event'];
            $eventPlayerId = (int)$event->playerId;
            if ($playerId === null)
            {
                $playerId = $eventPlayerId;
            }
            elseif ($eventPlayerId !== $playerId)
            {
                return false;
            }

            // Framework reactions and anything no longer in hand still need an order.
            if ((int)$event->sourceId === Game::THEAH_ID)
            {
                return false;
            }

            $card = $this->getCardById($event->sourceId);
            if ($card === null || $card->Location !== Game::LOCATION_HAND)
            {
                return false;
            }
        }

        foreach ($reactions as $entry)
        {
            $this->setEventRunImmediately((int)$entry['eventId']);
        }
        return true;
    }

    public function deferOtherQueuedReactionTransitions(array $exceptEventIds): void
    {
        $this->db->deferOtherQueuedReactionTransitions($exceptEventIds);
    }

    public function deleteEventsTargetingCard(int $cardId)
    {
        $this->db->deleteEventsTargetingCard($cardId);
    }

    public function areTransitionEventsOfTypeForPlayerQueued(int $playerId, string $reactionType): bool
    {
        return $this->db->areTransitionEventsOfTypeForPlayerQueued($playerId, $reactionType);
    }

    public function hasQueuedCardMoveToLocation(int $cardId, string $toLocation): bool
    {
        return $this->db->hasQueuedCardMoveToLocation($cardId, $toLocation);
    }

    public function getQueuedCardMoveDestination(int $cardId): ?string
    {
        return $this->db->getQueuedCardMoveDestination($cardId);
    }

    public function deleteActionTriggeredEvents(string $actionId)
    {
        $this->db->deleteActionTriggeredEvents($actionId);
    }

    public function deleteRiskReactionTriggeredEvents(string $reactionId)
    {
        $this->db->deleteRiskReactionTriggeredEvents($reactionId);
    }

    public function areRiskReactionTriggeredEventsQueuedForSource(int $sourceId): bool
    {
        return $this->db->areRiskReactionTriggeredEventsQueuedForSource($sourceId);
    }

    public function deleteRiskPlayedEvents(int $riskId)
    {
        $this->db->deleteRiskPlayedEvents($riskId);
    }

    public function swapParticipantsInDuel(int $duelId, int $round, int $oldParticipantId, int $newParticipantId)
    {
        $sql = "SELECT challenging_player_id, challenger_id, defending_player_id, defender_id FROM duel where duel_id = $duelId";
        $duelValues = $this->db->getObjectList($sql)[0];
        $challengerId = $duelValues['challenger_id'];
        $defenderId = $duelValues['defender_id'];

        $oldParticipant = $this->getCharacterById($oldParticipantId);
        $newParticipant = $this->getCharacterById($newParticipantId);

        // WHY: Must gate BEFORE mutating duel rows / conditions. ChallengerSwapped /
        // DefenderSwapped only queue after the swap is already applied, so eventCheck
        // on those events is too late. Harpoon (_03064) stamps HARPOON_CONDITION.
        if ($oldParticipant->hasCondition(Game::HARPOON_CONDITION))
        {
            throw new UserException(sprintf($this->game->translate("%s is Harpooned and cannot be swapped for the remainder of the duel."), $oldParticipant->Name));
        }

        if ($oldParticipantId == $challengerId)
        {
            $sql = "UPDATE duel SET challenger_id = $newParticipantId WHERE duel_id = $duelId";
            $this->db->executeSql($sql);

            $sql = "UPDATE duel_round SET challenger_id = $newParticipantId WHERE duel_id = $duelId AND round = $round";
            $this->db->executeSql($sql);

            //Reset the conditions for challenger
            $oldParticipant->removeCondition(Game::DUEL_CHALLENGER);
            $oldParticipant->IsUpdated = true;

            $newParticipant->addCondition(Game::DUEL_CHALLENGER);
            $newParticipant->IsUpdated = true;

            $this->game->globals->set(Game::CHOSEN_PERFORMER, $newParticipant->Id);

            $challengerSwappedEvent = EventFactory::createChallengerSwappedEvent($oldParticipant->ControllerId, $oldParticipant->Id, $newParticipant->Id);
            $this->queueEvent($challengerSwappedEvent);
        }
        else
        {
            $sql = "UPDATE duel SET defender_id = $newParticipantId WHERE duel_id = $duelId";
            $this->db->executeSql($sql);

            $sql = "UPDATE duel_round SET defender_id = $newParticipantId WHERE duel_id = $duelId AND round = $round";
            $this->db->executeSql($sql);

            //Reset the conditions for defender
            $oldParticipant->removeCondition(Game::DUEL_DEFENDER);
            $oldParticipant->IsUpdated = true;

            $newParticipant->addCondition(Game::DUEL_DEFENDER);
            $newParticipant->IsUpdated = true;

            $defenderSwappedEvent = EventFactory::createDefenderSwappedEvent($oldParticipant->ControllerId, $oldParticipant->Id, $newParticipant->Id);
            $this->queueEvent($defenderSwappedEvent);
        }

        //Update the actor in the round
        $sql = "SELECT actor_id FROM duel_round where duel_id = $duelId AND round = $round";
        $actorId = $this->db->getUniqueValue($sql);
        if ($actorId == $oldParticipantId)
        {
            $serialized = addslashes(serialize($newParticipant));
            $sql = "UPDATE duel_round SET actor_id = $newParticipantId, actor_serialized = '$serialized' WHERE duel_id = $duelId AND round = $round";
            $this->db->executeSql($sql);

            $this->game->notify->all("duelActorSwapped", '', [
                'round' => $round,
                'actor' => $newParticipant->getPropertyArray($this->game),
            ]);
        }
    }

    public function getDuelChallengerId() : ?int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $sql = "SELECT challenger_id FROM duel WHERE duel_id = $duelId";
        $result = $this->db->getUniqueValue($sql);
        return $result;
    }

    public function getDuelDefenderId() : int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $sql = "SELECT defender_id FROM duel WHERE duel_id = $duelId";
        $result = $this->db->getUniqueValue($sql);
        return $result;
    }

    public function getDuelRoundActor(): ?Character
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        // WHY: Callers outside an active duel (challenge TechniqueActivated, etc.) must
        // get null — not a broken `duel_id = AND round =` query. Return type is ?Character.
        if ($duelId === null || $duelId === '' || $round === null || $round === '')
        {
            return null;
        }
        $sql = "SELECT actor_id FROM duel_round where duel_id = $duelId AND round = $round";
        $actorId = $this->db->getUniqueValue($sql);
        return $this->getCharacterById($actorId);
    }

    function getDuelOpponentId($actorId) : int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $sql = "SELECT challenger_id, defender_id FROM duel WHERE duel_id = $duelId";
        $duel = $this->db->getObjectList($sql)[0];
        if ($duel['challenger_id'] == $actorId) {
            return $duel['defender_id'];
        }
        return $duel['challenger_id'];
    }

    public function getDuelRoundOpponent() : ?Character
    {
        $actor = $this->getDuelRoundActor();
        // WHY: getDuelRoundActor() returns null outside an active duel (challenge
        // TechniqueAvailable, etc.). Callers must get null — not a fatal on Id.
        if ($actor === null)
        {
            return null;
        }
        $opponentId = $this->getDuelOpponentId($actor->Id);
        $opponent = $this->getCharacterById($opponentId);

        // Last Known Information (rulebook): destroyed opponent's duel stats use the
        // value last known when they were last in play — not the recreated printed card.
        if ($opponent === null || $this->game->characterIsInDiscardOrLocker($opponent))
        {
            $lastKnown = $this->game->getLastKnownDuelCharacter($opponentId);
            if ($lastKnown !== null)
            {
                return $lastKnown;
            }
        }

        return $opponent;
    }

    /**
     * Get all combat cards played in the current duel round.
     * @return Card[] Array of Card objects
     */
    public function getCombatCardsForCurrentRound(): array
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        
        $sql = "SELECT combat_card_id FROM duel_round_combat_card WHERE duel_id = $duelId AND round = $round";
        $combatCardIds = $this->db->getCollection($sql);
        
        $combatCards = [];
        foreach ($combatCardIds as $row)
        {
            $combatCards[] = $this->getCardById($row['combat_card_id']);
        }
        
        return $combatCards;
    }

    /**
     * True when every combat card this round has DashedRiposte (EventHub Technique
     * Riposte strip). No combat cards → false (Riposte still meaningful).
     */
    public function currentRoundCombatCardsHaveDashedRiposte(): bool
    {
        $combatCards = $this->getCombatCardsForCurrentRound();
        if (count($combatCards) === 0)
        {
            return false;
        }

        foreach ($combatCards as $combatCard)
        {
            if (! $combatCard->DashedRiposte)
            {
                return false;
            }
        }

        return true;
    }

    /**
     * True when every combat card this round has DashedParry (EventHub Technique
     * Parry strip). No combat cards → false (Parry still meaningful).
     */
    public function currentRoundCombatCardsHaveDashedParry(): bool
    {
        $combatCards = $this->getCombatCardsForCurrentRound();
        if (count($combatCards) === 0)
        {
            return false;
        }

        foreach ($combatCards as $combatCard)
        {
            if (! $combatCard->DashedParry)
            {
                return false;
            }
        }

        return true;
    }

    public function getCurrentDuelThreat($characterId) : int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $sql = "SELECT challenger_id, defender_id, ending_challenger_threat, ending_defender_threat FROM duel_round where duel_id = $duelId AND round = $round";
        $result = $this->db->getObjectList($sql)[0];
        if ($characterId == $result['challenger_id'])
        {
            return $result['ending_challenger_threat'];
        }
        else if ($characterId == $result['defender_id'])
        {
            return $result['ending_defender_threat'];
        }

        return 0;
    }

    // WHY: Comforting (Pattern C.6 excess) discards against round-start baseline, not
    // ending_* (which already includes Technique/combat R/P). Same starting_* channel
    // as Leja ThreatModified — maneuver/technique calcs rebuild ending from it.
    public function getStartingDuelThreat(int $characterId): int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $sql = "SELECT challenger_id, defender_id, starting_challenger_threat, starting_defender_threat
                FROM duel_round WHERE duel_id = $duelId AND round = $round";
        $result = $this->db->getObjectList($sql)[0];
        if ($characterId == $result['challenger_id'])
        {
            return (int)$result['starting_challenger_threat'];
        }
        if ($characterId == $result['defender_id'])
        {
            return (int)$result['starting_defender_threat'];
        }

        return 0;
    }

    // WHY: After Comforting shrinks starting_*, ending must be reapplied from stored
    // technique/combat/maneuver R/P/T (combat mode is incremental and will not redo
    // itself). Zero-delta maneuver rebuild reuses updateRoundWithCombatStats without
    // inventing a second application path.
    public function rebuildDuelRoundEndingThreats(): void
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $this->db->updateRoundWithCombatStats($duelId, $round, 'maneuver', 0, 0, 0);
    }

    public function getCurrentRoundThrust(): int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $sql = "SELECT COALESCE(technique_thrust, 0) + COALESCE(maneuver_thrust, 0) + COALESCE(combat_thrust, 0) as total_thrust 
                FROM duel_round 
                WHERE duel_id = $duelId AND round = $round";
        return (int) $this->db->getUniqueValue($sql);
    }

    public function getCurrentRoundRiposte(): int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $sql = "SELECT COALESCE(technique_riposte, 0) + COALESCE(maneuver_riposte, 0) + COALESCE(combat_riposte, 0) as total_riposte 
                FROM duel_round 
                WHERE duel_id = $duelId AND round = $round";
        return (int) $this->db->getUniqueValue($sql);
    }

    public function duelParticipantWoundsTaken(int $participantId) : int
    {
        $duelId = $this->game->globals->get(Game::DUEL_ID);
        $round = $this->game->globals->get(Game::DUEL_ROUND);
        $sql = "SELECT COALESCE(sum(wounds_taken), 0) as wounds FROM duel_round WHERE duel_id = $duelId AND round <> $round AND actor_id = $participantId";
        return (int) $this->db->getUniqueValue($sql);
    }

    public function attachmentsAvailableFromOpponentDiscardPile(int $opponentId, Character $performer, int $wealthAdjustment = 0): array
    {
        $handWealth = $this->game->handWealthCount($performer->ControllerId) + $wealthAdjustment;

        $discardPileName = $this->game->getPlayerDiscardDeckName($opponentId);
        $cards = $this->getCardObjectsAtLocation($discardPileName);
        $cards = array_filter($cards, fn($card) => $card instanceof Attachment);
        $availableAttachments = [];
        foreach ($cards as $card)
        {
            [$discount, $explanations] = $this->getEquipDiscount($performer, $card);
            $cost = $card->WealthCost - $discount;
            if ($handWealth >= $cost)
            {
                [$hasRestrictions, $restrictionExplanation] = $this->game->hasEquipRestrictions($performer, $card);                
                if ($hasRestrictions || ! $card->canAttachTo($performer))
                {
                    continue;
                }

                $availableAttachments[] = $card;
            }
        }
        return $availableAttachments;
    }

    public function risksAvailableFromDiscardPile(Character $performer): array
    {
        $handWealth = $this->game->handWealthCount($performer->ControllerId);

        $discardPileName = $this->game->getPlayerDiscardDeckName($performer->ControllerId);
        $cards = $this->getCardObjectsAtLocation($discardPileName);
        $cards = array_filter($cards, fn($card) => $card instanceof Risk);

        $availableRisks = [];
        foreach ($cards as $card)
        {
            if ($card instanceof IHasActions)
            {
                $actions = $card->getActions();
                foreach ($actions as $action)
                {
                    if ($action->isAvailableToPlayer($performer->ControllerId, $this, $overrideInHandCheck = true))
                    {
                        [$discount, $explanations] = $this->getActionFromHandDiscount($performer, $action);
                        $cost = $card->WealthCost - $discount;
                        if ($handWealth >= $cost)
                        {
                            $availableRisks[$card->Id] = $card;
                        }
                    }
                }
            }
        }

        return array_values($availableRisks);
    }

    public function calculateInHandPayDiscount(int $playerId, int $payStateType, int $cardId, string $internalId)
    {
        $discount = 0;
        $explanations = '';

        if ($payStateType == Game::PAY_STATE_IN_HAND_ACTION)
        {
            $actionId = $this->game->globals->get(GAME::CHOSEN_ACTION);
            $action = $this->getInHandActionById($actionId);
            $performer = null;
            if ($action->RequiresPerformerSelected)
            {
                $performerId = $this->game->globals->get(Game::CHOSEN_PERFORMER);
                $performer = $this->getCharacterById($performerId);
            }

            [$discount, $explanations] = $this->getActionFromHandDiscount($performer, $action);           
        }

        if ($payStateType == Game::PAY_STATE_IN_HAND_REACTION)
        {
            $card = $this->getCardById($cardId);
            if ($card instanceof IHasReactions)
                $reaction = $card->getReactionById($internalId);
            else
                throw new UserException(sprintf($this->game->translate("Card %d - %s does not have reactions"), $cardId, $card->Name));
            
            [$discount, $explanations] = $this->getReactionFromHandDiscount($reaction);
        }

        if ($payStateType == Game::PAY_STATE_EQUIP_ATTACHMENT)
        {
            $performerId = $this->game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $this->getCharacterById($performerId);
            $attachment = $this->getAttachmentById($cardId);

            [$discount, $explanations] = $this->getEquipDiscount($performer, $attachment);
        }

        if ($payStateType == Game::PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD)
        {
            $combatCard = $this->getCardById($cardId);
            [$discount, $explanations] = $this->getManeuverFromCombatCardDiscount($combatCard);
        }

        if ($payStateType == Game::PAY_STATE_RECRUIT_MERCENARY || $payStateType == Game::PAY_STATE_PLAY_BRUTE)
        {
            $discount = $this->game->globals->get(Game::DISCOUNT, 0);
            $explanations = $this->game->globals->get(Game::DISCOUNT_EXPLAINATIONS, '');
        }

        if ($discount != 0)
        $this->game->notify->player($playerId, "message", clienttranslate('Private: Explanations for discount:<br>${explanations}'), [
            "explanations" => $explanations,
        ]);

        $this->game->globals->set(Game::DISCOUNT, $discount);
        $this->game->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);

        return [$discount, $explanations];
    }

    public function interventionCheck(Character $character): void
    {
        $target = $this->getCardById($this->game->globals->get(GAME::CHOSEN_TARGET));
        // WHY: Challenged may already be in Locker after Stiletto (and Locker is not in
        // buildCity). Challenge city site is CHOSEN_LOCATION from stSetupChallenge.
        // getCardById's DB fallback still finds the corpse for ControllerId etc.; do not
        // dereference $target->Location when preferring CHOSEN_LOCATION.
        $challengeLocation = $this->game->globals->get(
            Game::CHOSEN_LOCATION,
            $target !== null ? $target->Location : ''
        );
        if ($challengeLocation != $character->Location) {
            throw new UserException($this->game->translate("Character is not at the same location"));
        }    

        //Special case for Carmella Vanessa Slavaggi, Mourad, and Rena Klingenhalter (with ready Weapon)
        if (
            ! $character->abilitiesAreBlanked()
            && ($character instanceof _01178 || $character instanceof _02003 || $character instanceof _01188 || ($character instanceof _01040 && $character->hasEngardeWeaponEquipped($this)))
        )
        {
            if (! $character->canIntervene())
            {
                throw new UserException($this->game->translate("Character cannot Intervene."));
            }
        }
        else
        {
            if (! $character->canIntervene() || $character->Engaged)
            {
                throw new UserException($this->game->translate("Character cannot Intervene."));
            }
        }

        $challengeType = $this->game->globals->get(Game::CHALLENGE_TYPE);
        if ($challengeType == Game::LEGENDARY_REPUTATION_CHALLENGE_TYPE && ! $character instanceof Leader) {
            throw new UserException($this->game->translate("Legendary Reputation: Only Leaders can Intervene"));
        }
        else if ($challengeType == Game::SWORN_SWORDS_CHALLENGE_TYPE && ! $character->hasTrait("Duelist"))
        {
            throw new UserException($this->game->translate("Sworn Swords: Only Duelists can Intervene"));
        }
        else if ($challengeType == Game::VALERI_MIKHAILOV_CHALLENGE_TYPE)
        {
            throw new UserException($this->game->translate("Valeri Mikhailov: No Characters can Intervene."));
        }
        else if ($challengeType == Game::TORVO_ESPADA_CHALLENGE_TYPE)
        {
            throw new UserException($this->game->translate("Torvo Espada: No characters can intervene in this challenge."));
        }
        else if ($challengeType == Game::RAVEN_CHALLENGE_TYPE)
        {
            throw new UserException($this->game->translate("Raven: No characters can intervene in this challenge."));
        }
        else if ($challengeType == Game::AJA_CHALLENGE_TYPE && $character->ModifiedFinesse < 3)
        {
            throw new UserException($this->game->translate("Aja: Only characters with 3 Finesse or more may intervene in this challenge."));
        }
        else if ($challengeType == Game::CELERITY_CHALLENGE_TYPE && $character->ModifiedFinesse < 3)
        {
            throw new UserException($this->game->translate("Celerity: Only characters with 3 Finesse or more may intervene in this challenge."));
        }
    }
}

