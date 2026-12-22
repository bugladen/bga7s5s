<?php

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

 namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01040;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01178;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01188;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04cd09;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03050;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03013;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasManeuvers;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;

trait ArgumentsTrait
{
    /**
     * Game state arguments, example content.
     *
     * This method returns some additional information that is very specific to the `playerTurn` game state.
     *
     * @return array
     * @see ./states.inc.php
     */

    public function argsEmpty(): array
    {
        return [];
    }    

    public function argAvailableDecks(): array
    {
        $starter_decks = json_decode(StarterDecks::$decksJson);
        $starter_decks = array_filter($starter_decks->decks, fn($deck) => $deck->set == "Core");
        $decks = array_map(function($deck) {
            return [
                "id" => $deck->id,
                "name" => $deck->name
            ];
        }, $starter_decks);

        $playerCount = $this->getPlayersNumber();
        $opponent_message = $playerCount === 2
            ? clienttranslate('Your opponent is selecting a deck to play with.')
            : clienttranslate('Your opponents are selecting a deck to play with.');

        return [
            "availableDecks" => $decks,
            "opponent_message" => $opponent_message,
        ];
    }

    public function argsPlanningPhaseResolveSchemes_01016_3(): array
    {
        $id = $this->globals->get(GAME::CHOSEN_CARD);
        $card = $this->getCardObjectFromDb($id);
        return [
            "card" => $card->getPropertyArray($this)
        ];
    }

    public function argPlayerTurn(): array
    {
        $this->theah->buildCity();
        $playerId = (int)$this->getActivePlayerId();
        $lockedPerformerId = $this->getExtraActionPerformerId();

        if ($lockedPerformerId !== null)
        {
            $performer = $this->theah->getCharacterById($lockedPerformerId);

            // WHY: lock restricts which character can act; Pass remains available
            // (Pattern A.2 / Bloody Entrance — "may perform another action").
            return [
                '_private' => [
                    'active' => [
                        'lockedPerformerId' => $lockedPerformerId,
                        'canChallenge' => $performer !== null && $this->theah->characterCanBasicChallenge($performer),
                        'canClaim' => $performer !== null && $this->theah->characterCanBasicClaim($performer),
                        'canEquip' => $performer !== null && $this->theah->characterCanEquip($performer),
                        'canMove' => $performer !== null && $this->theah->characterCanMove($performer),
                        'canRecruit' => $performer !== null && $this->theah->characterCanRecruit($performer),
                        'hasInPlayActions' => $this->theah->playerHasInPlayActionsForPerformer($playerId, $lockedPerformerId),
                        'hasInHandActions' => $this->theah->playerHasInHandActionsForPerformer($playerId, $lockedPerformerId),
                        'hasBrutes' => false,
                    ]
                ]
            ];
        }

        return [
            '_private' => [
                'active' => [
                    "canChallenge" => $this->theah->playerCanBasicChallenge($playerId),
                    "canClaim" => $this->theah->playerCanBasicClaim($playerId),
                    "canEquip" => $this->theah->playerCanEquip($playerId),
                    "canMove" => $this->theah->playerCanMove($playerId),
                    "canRecruit" => $this->theah->playerCanRecruit($playerId),
                    "hasInPlayActions" => $this->theah->playerHasInPlayActions($playerId),
                    "hasInHandActions" => $this->theah->playerHasInHandActions($playerId),
                    "hasBrutes" => $this->theah->playerHasBrutes($playerId),
                ]
            ]
        ];
    }

    public function argsHighDramaMoveActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $characters = $this->theah->getCharactersInPlayByPlayerId($playerId);
        
        //Filter out those characters that are engaged or cannot move (e.g. Shackled)
        $characters = array_values(array_filter($characters, function($character) {
            return $character->Engaged == false && ! $character->cannotMove();
        }));

        //Select only the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $characters);
        $characterIds = $this->filterPerformerIdsForExtraAction($characterIds);

        return [
            "ids" => $characterIds
        ];
    }

    public function argsHighDramaMoveActionChooseLocation(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $performerId = $this->globals->get(GAME::CHOSEN_CARD);
        $performer = $this->theah->getCharacterById($performerId);
        $currentLocation = $performer->Location;

        $locations = $this->theah->getAdjacentCityLocations($currentLocation);

        return [
            "performerId" => $performerId,
            "locations" => $locations            
        ];
    }

    public function argsHighDramaRecruitActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $characters = $this->theah->getCharactersInCityByPlayerId($playerId);

        $charactersThatCanReruit = [];
        foreach ($characters as $character) {
            $charactersAtLocation = $this->theah->getCharactersAtLocation($character->Location, $includeUncontrolled = true);
            $mercenariesAtLocation = array_filter($charactersAtLocation, fn($character) => ! $character->isControlled() && $character->hasTrait("Mercenary"));
            if (count($mercenariesAtLocation) > 0) {
                $charactersThatCanReruit[] = $character;
            }
        }

        return [
            "ids" => $this->filterPerformerIdsForExtraAction(array_map(fn($character) => $character->Id, $charactersThatCanReruit))
        ];

    }

    public function argsHighDramaRecruitActionParley(): array
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);

        return [
            "performerId" => $performerId,
            // WHY: Silver Tongue hides Back (Risk already paid; Back would hit basic Recruit performer choose).
            "recruitType" => $this->globals->get(Game::RECRUIT_TYPE),
        ];
    }    

    public function argsHighDramaRecruitActionChooseMercenary(): array
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $discount = $this->globals->get(GAME::DISCOUNT);

        $args = [];
        $args["performerId"] = $performerId;
        $args["discount"] = $discount;
        $args["recruitType"] = $this->globals->get(Game::RECRUIT_TYPE);

        $characters = $this->theah->getCharactersAtLocation($performer->Location, $includeUncontrolled = true);
        $characters = array_values(array_filter($characters, fn($character) => ! $character->isControlled() && $character->hasTrait("Mercenary")));

        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);
        // WHY: SILVER_TONGUE uses the same Parley-before-target order as NORMAL.
        if ($performerParleyed
            && ($args["recruitType"] == Game::NORMAL_RECRUIT_TYPE
                || $args["recruitType"] == Game::SILVER_TONGUE_RECRUIT_TYPE))
        {
            $characters = array_values(array_filter(
                $characters,
                fn($character) => $character instanceof CityCharacter && $character->Negotiable
            ));
        }

        $args["characterIds"] = array_map(fn($character) => $character->Id, $characters);

        return $args;
    }

    public function argsHighDramaRecruitActionPayForMercenary(): array
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $recruitId = $this->globals->get(GAME::CHOSEN_CARD);
        $recruit = $this->theah->getCharacterById($recruitId);
        $discount = $this->globals->get(GAME::DISCOUNT);        
        $recruitType = $this->globals->get(Game::RECRUIT_TYPE);

        $cost = $recruit->WealthCost;
        if ($recruitType == Game::CIRILO_RECRUIT_TYPE)
        {
            $cost = 1;
        }

        return [
            "performerId" => $performerId,
            "recruitId" => $recruitId,
            "discount" => $discount,
            "recruitType" => $recruitType,
            "cost" => $cost,
            "negotiable" => $recruit instanceof CityCharacter && $recruit->Negotiable,
        ];
    }

    public function argsHighDramaEquipActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $canEquipToOpponents = $this->theah->playerCanEquipToOpponents($playerId);
        if ($canEquipToOpponents)
        {
            $charactersInCity = $this->theah->getCharactersInPlay();
            $charactersInCity = array_filter($charactersInCity, fn($character) => $this->theah->cardInCity($character));
        }
        else
        {
            $charactersInCity = $this->theah->getCharactersInCityByPlayerId($playerId);
        }

        $handHasAttachments = $this->handHasAttachments($playerId);
        $charactersThatCanEquip = [];
        foreach ($charactersInCity as $character) {
            // WHY: Orel/Volk canReceiveAttachments — do not offer hosts that cannot equip attachments.
            if (! $character->canReceiveAttachments()) {
                continue;
            }
            $attachmentsAtLocation = $this->theah->getAvailableAttachmentsAtLocation($character->Location);
            if (count($attachmentsAtLocation) > 0 || $handHasAttachments) {
                $charactersThatCanEquip[] = $character;
            }
        }

        // WHY: CanEquipToOpponents (Shackles / Legion's Caress) targets City "opposing"
        // characters only. LOCATION_PLAYER_HOME is one shared string for every player —
        // getCharactersAtHome() would offer opposing Home hosts, which both cards reject.
        // Keep own Home so normal hand attachments can still equip there.
        $charactersAtHome = $this->theah->getCharactersAtHomeByPlayerId($playerId);
        foreach($charactersAtHome as $character) {
            if (! $character->canReceiveAttachments()) {
                continue;
            }
            if ($handHasAttachments) {
                $charactersThatCanEquip[] = $character;
            }
        }

        //Select only the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $charactersThatCanEquip);
        $characterIds = $this->filterPerformerIdsForExtraAction($characterIds);

        return [
            "_private" => [
                "active" => [
                    "ids" => $characterIds
                ]
            ],
        ];
    }

    public function argsHighDramaEquipActionChooseAttachmentFromHand(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $attachmentsInHand = $this->getAttachmentsInHand($playerId);

        return [
            "_private" => [
                "active" => [
                    "performerId" => $performerId,
                    "attachmentsInHand" => array_map(function($attachment) { return $attachment->Id; }, $attachmentsInHand),
                ]
            ],
        ];
    }

    public function argsHighDramaEquipActionPayForAttachmentFromHand(): array
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);

        // WHY: CHOSEN_CARD is reused by unrelated duel/actions/reactions during the
        // EnteringPayState reaction window before endOfEvents lands here. Prefer
        // CHOSEN_ATTACHMENT (pinned at select + EventEnteringPayState). Null CHOSEN_CARD
        // alone used to SQL-syntax-error getCardObjectFromDb and softlock page load.
        $attachmentId = (int)$this->globals->get(Game::CHOSEN_ATTACHMENT, $this->globals->get(GAME::CHOSEN_CARD));
        $attachment = $this->getCardObjectFromDb($attachmentId);

        return [
            "_private" => [
                "active" => [
                    "performerId" => $performerId,
                    "chosenAttachmentId" => $attachmentId,
                    "chosenAttachment" => $attachment->getPropertyArray($this),
                    "discount" => $this->globals->get(GAME::DISCOUNT),
                    "cost" => $attachment->WealthCost
                ]
            ],
        ];
    }

    public function argsHighDramaEquipActionChooseAttachmentFromPlay(): array
    {
        $this->theah->buildCity();
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $equipType = $this->globals->get(Game::EQUIP_TYPE);

        $attachmentsInPlay = [];
        if ($equipType == Game::SMUGGLED_ITEM_EQUIP_TYPE)
        {
            $attachmentsInPlay = $this->theah->getAvailableAttachmentsInCity();
        }
        else if ($performer->Location != Game::LOCATION_PLAYER_HOME)
        {
            $attachmentsInPlay = $this->theah->getAvailableAttachmentsAtLocation($performer->Location);
        }

        return [
            "performerId" => $performerId,
            "attachmentsInPlay" => array_map(function($attachment) { return $attachment->Id; }, $attachmentsInPlay),
        ];
    }

    public function argsHighDramaEquipActionPayForAttachmentFromPlay(): array
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        // WHY: Same CHOSEN_CARD reuse hazard as from-hand pay args.
        $attachmentId = (int)$this->globals->get(Game::CHOSEN_ATTACHMENT, $this->globals->get(GAME::CHOSEN_CARD));
        $attachment = $this->getCardObjectFromDb($attachmentId);

        return [
            "_private" => [
                "active" => [
                    "performerId" => $performerId,
                    "chosenAttachmentId" => $attachmentId,
                    "discount" => $this->globals->get(GAME::DISCOUNT),
                    "equipType" => $this->globals->get(Game::EQUIP_TYPE),
                    "cost" => $attachment->WealthCost
                ]
            ],
        ];
    }

    public function argsHighDramaEquipActionChooseAttachmentLocation(): array
    {
        $this->theah->buildCity();
        $playerId = (int)$this->getActivePlayerId();
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        $attachmentsInHand = $this->getAttachmentsInHand($playerId);
        $equipType = $this->globals->get(Game::EQUIP_TYPE);
        $attachmentsInPlay = [];
        if ($equipType == Game::SMUGGLED_ITEM_EQUIP_TYPE)
        {
            $attachmentsInPlay = $this->theah->getAvailableAttachmentsInCity();
        }
        else if ($performer->Location != Game::LOCATION_PLAYER_HOME)
        {
            $attachmentsInPlay = $this->theah->getAvailableAttachmentsAtLocation($performer->Location);
        }
        
        return [
            "_private" => [
                "active" => [
                    "equipType" => $equipType,
                    "performerId" => $performerId,
                    "attachmentsInHand" => array_map(function($attachment) { return $attachment->Id; }, $attachmentsInHand),
                    "attachmentsInPlay" => array_map(function($attachment) { return $attachment->Id; }, $attachmentsInPlay),
                ]
            ],
        ];
    }

    public function argsHighDramaClaimActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $characters = $this->theah->getCharactersInCityByPlayerId($playerId);
        
        //Filter out those characters that are engaged
        $characters = array_values(array_filter($characters, fn($character) => !$character->Engaged ));

        //Filter out those characters that have a dashed Influence
        $characters = array_values(array_filter($characters, fn($character) => !$character->DashedInfluence));

        //Select the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $characters);
        $characterIds = $this->filterPerformerIdsForExtraAction($characterIds);

        return [
            "ids" => $characterIds
        ];
    }

    public function argsHighDramaInPlayActionChooseAction(): array
    {
        $this->theah->buildCity();
        $playerId = (int) $this->getActivePlayerId();
        $actions = $this->theah->getInPlayActionsAvailableToPlayer($playerId);
        $lockedPerformerId = $this->getExtraActionPerformerId();

        if ($lockedPerformerId !== null)
        {
            $actions = array_values(array_filter(
                $actions,
                function (array $actionItem) use ($playerId, $lockedPerformerId) {
                    $action = $this->theah->getInPlayActionById($actionItem['id']);

                    return $action !== null
                        && $this->theah->actionAvailableToPerformer($action, $playerId, $lockedPerformerId);
                }
            ));
        }

        return [
            "_private" => [
                "active" => [
                    "actions" => $actions
                ]
            ]
        ];

    }

    public function argsHighDramaInPlayActionConfirm(): array
    {
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION);
        $action = $this->theah->getInPlayActionById($actionId);

        $owner = null;
        if ($action instanceof CardAction)
            $owner = $action->getOwningCard($this->theah);

        return [
            "i18n" => ["actionName"],
            "actionName" => $action?->Name,
            "actionCardId" => $owner?->Id,
        ];
    }

    public function argsHighDramaInPlayActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION);
        $action = $this->theah->getInPlayActionById($actionId);

        $owner = null;
        if ($action instanceof CardAction)
            $owner = $action->getOwningCard($this->theah);
        
        $performers = array_values($action->getPerformersForAction($playerId, $this->theah));
        // WHY: Scheme Actions that build their own performer lists bypass SchemeAction/
        // RiskAction filters — drop hosts that cannot perform Risk/Scheme abilities (Orel).
        if ($owner instanceof Risk || $owner instanceof Scheme)
        {
            $performers = array_values(array_filter(
                $performers,
                fn($performer) => $performer->canPerformRiskAndSchemeAbilities()
            ));
        }
        
        //Select the Ids of the performers
        $performerIds = array_map(function($performer) { return $performer->Id; }, $performers);
        $performerIds = $this->filterPerformerIdsForExtraAction($performerIds);

        return [
            "ids" => $performerIds,
            "actionCardId" => $owner?->Id
        ];
    }

    public function argsHighDramaInHandActionChooseAction(): array
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        $actions = $this->theah->getInHandActionIdsAvailableToPlayer($playerId);
        $cardIds = $this->theah->getInHandActionCardIdsAvailableToPlayer($playerId);
        $lockedPerformerId = $this->getExtraActionPerformerId();

        if ($lockedPerformerId !== null)
        {
            $actions = array_values(array_filter(
                $actions,
                function (array $actionItem) use ($playerId, $lockedPerformerId) {
                    $action = $this->theah->getInHandActionById($actionItem['id']);

                    return $action !== null
                        && $this->theah->actionAvailableToPerformer($action, $playerId, $lockedPerformerId);
                }
            ));
            $cardIds = [];
            foreach ($actions as $actionItem)
            {
                $action = $this->theah->getInHandActionById($actionItem['id']);
                if ($action !== null)
                {
                    $cardIds[] = $action->getOwningCard($this->theah)->Id;
                }
            }
            $cardIds = array_values(array_unique($cardIds));
        }

        return [
            "_private" => [
                "active" => [
                    "actions" => $actions,
                    "ids" => $cardIds,
                ]
            ]
        ];
    }

    public function argsHighDramaInHandActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION);
        $action = $this->theah->getInHandActionById($actionId);

        $owner = $action->getOwningCard($this->theah);
        $performers = array_values($action->getPerformersForAction($playerId, $this->theah));
        // WHY: Same Orel Risk/Scheme performer gate as in-play choose (Scheme subclasses
        // that rebuild lists without parent filter).
        if ($owner instanceof Risk || $owner instanceof Scheme)
        {
            $performers = array_values(array_filter(
                $performers,
                fn($performer) => $performer->canPerformRiskAndSchemeAbilities()
            ));
        }
        
        //Select the Ids of the performers
        $performerIds = array_map(fn($performer) => $performer->Id, $performers);
        $performerIds = $this->filterPerformerIdsForExtraAction($performerIds);

        $abnormalFlow = $this->globals->get(Game::ABNORMAL_FLOW, false);

        return [
            "_private" => [
                "active" => [
                    "ids" => $performerIds,
                    "actionCardId" => $owner->Id,
                    "abnormalFlow" => $abnormalFlow,
                ]
            ]
        ];
    }

    public function argsHighDramaInHandActionPay(): array
    {
        // WHY: Same stale-active failure mode as stHighDramaInPlayActionDispatch.
        // Reaction Pass during IN_HAND_ACTION_EVENTS can leave the reactor active;
        // getInHandActionById would search the wrong hand. However, abnormal-flow
        // copies (e.g. Cesca Reaction_01008 copying a Risk on an opponent's turn)
        // legitimately enter inHandActionPay with activePlayer != CURRENT_PLAYER.
        // Check the active player's hand first; only fall back to CURRENT_PLAYER
        // (and re-seat) when the action isn't in the active player's hand.
        $this->theah->buildCity();

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $actionId = $this->globals->get(Game::CHOSEN_ACTION);
        $activePlayerId = (int)$this->getActivePlayerId();
        $action = $this->theah->getInHandActionById($actionId, $activePlayerId);
        if ($action === null)
        {
            $currentPlayerId = (int)$this->globals->get(Game::CURRENT_PLAYER, $activePlayerId);
            if ($currentPlayerId !== $activePlayerId)
            {
                $this->gamestate->changeActivePlayer($currentPlayerId);
                $action = $this->theah->getInHandActionById($actionId, $currentPlayerId);
            }
        }
        $owningCard = $action->getOwningCard($this->theah);
        $cardCost = $owningCard->WealthCost;

        $owner = $action->getOwningCard($this->theah);
        $abnormalFlow = $this->globals->get(Game::ABNORMAL_FLOW, false);

        return [
            "_private" => [
                "active" => [
                    "performerId" => $performerId,
                    "chosenActionId" => $actionId,
                    "choseActionCardId" => $owner->Id,
                    "requiresPerformerSelected" => $action->RequiresPerformerSelected,
                    "cost" => $cardCost,
                    "discount" => $this->globals->get(GAME::DISCOUNT),
                    "abnormalFlow" => $abnormalFlow,
                ]
            ],
        ];
    }

    public function argsHighDramaBruteActionChooseBrute(): array
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        return [
            "_private" => [
                "active" => [
                    "ids" => $this->theah->getBrutesAvailableToPlayer($playerId),
                ]
            ]
        ];
    }

    public function argsHighDramaBruteActionPayForBrute(): array
    {
        $bruteId = $this->globals->get(GAME::CHOSEN_CARD);
        $brute = $this->getCardObjectFromDb($bruteId);

        return [
            "_private" => [
                "active" => [
                    "bruteId" => $bruteId,
                    "brute" => $brute->getPropertyArray($this),
                    "cost" => $brute->WealthCost,
                    "discount" => $this->globals->get(GAME::DISCOUNT)
                ]
            ],
        ];
    }

    public function argsHighDramaChallengeActionChoosePerformer(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $characters = $this->theah->getCharactersInCityByPlayerId($playerId);
        
        $charactersThatCanChallenge = [];
        foreach ($characters as $character)
        {
            // WHY: Basic Challenge always uses Combat. Exclude dashed Combat performers
            // here so the UI never offers them (same shape as Claim's DashedInfluence filter).
            if ($character->DashedCombat) continue;

            //Special case for Carmella Vanessa Slavaggi
            if ($character instanceof _01178 && ! $character->abilitiesAreBlanked())
            {
                if (! $character->canChallenge($this->theah)) continue;
            }
            else
            {
                if (! $character->canChallenge($this->theah) || $character->Engaged) continue;
            }

            $opponents = $this->theah->getCharactersAtLocation($character->Location);
            $opponents = array_filter($opponents, fn($opponent) => $opponent->isNotControlledByPlayer($playerId));
            if (count($opponents) > 0)
            {
                $charactersThatCanChallenge[] = $character;
            }
        }
        
        //Select the Ids of the characters
        $characterIds = array_map(fn($character) => $character->Id, $charactersThatCanChallenge);
        $characterIds = $this->filterPerformerIdsForExtraAction($characterIds);

        return [
            "ids" => $characterIds
        ];
    }

    public function argsHighDramaChallengeActionChooseTarget(): array
    {
        $this->theah->buildCity();
        $performerId = $this->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        // WHY: Opponents of the challenger, not of whoever happens to be active.
        // After Unyielding Loyalty the defender can still be active on this picker
        // (see stTechniqueAvailable). Filtering on that id hides their own character
        // and Justice Served Cold then rejects the challenger's characters too.
        $chooserId = (int) ($performer->ControllerId ?? 0);
        if ($chooserId === 0)
        {
            $chooserId = (int) $this->getActivePlayerId();
        }

        $charactersAtLocation = $this->theah->getCharactersAtLocation($performer->Location);
        $charactersAtLocation = array_values(array_filter($charactersAtLocation, fn($character) => $character->ControllerId && $character->ControllerId != $chooserId));

        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        // WHY: Defending Honor validates the enemy performer at step 1; step 2 picks a
        // friendly to be challenged. Other challenge Actions filter via isValidTargetForAbility
        // (e.g. Justice Served Cold — Mercenary/Thug only).
        if ($challengeType != Game::DEFENDING_HONOR_CHALLENGE_TYPE)
        {
            $action = $this->theah->getInPlayActionById($this->globals->get(Game::CHOSEN_ACTION));
            if ($action instanceof IAbilityThatTargetsCharacters)
            {
                $charactersAtLocation = array_values(array_filter(
                    $charactersAtLocation,
                    function ($character) use ($action) {
                        [$isValid, ] = $action->isValidTargetForAbility($this, $character);
                        return $isValid;
                    }
                ));
            }
        }

        $ids = array_map(fn($character) => $character->Id, $charactersAtLocation);

        return [
            "challengeType" => $challengeType,
            "performerId" => $performerId,
            "ids" => $ids
        ];
    }

    public function argsHighDramaChallengeActionActivateTechnique(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();
        $performerId = $this->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        $targetId = $this->globals->get(Game::CHOSEN_TARGET);
        $target = $this->theah->getCharacterById($targetId);

        return [
            "performerId" => $performerId,
            "targetId" => $targetId,
            "challengeType" => $this->globals->get(Game::CHALLENGE_TYPE),
            "techniques" => $this->theah->getAvailableCharacterTechniques($performer)
        ];
    }

    public function argsHighDramaChallengeActionAcceptChallenge(): array
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();
        $performerId = $this->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $targetId = $this->globals->get(Game::CHOSEN_TARGET);
        $target = $this->theah->getCharacterById($targetId);

        // WHY: Fallback if locker load missed (or id missing) — never fatal the Accept UI.
        if ($performer === null)
        {
            $fromDb = $this->getCardObjectFromDb($performerId);
            $performer = $fromDb instanceof Character ? $fromDb : null;
        }
        if ($target === null)
        {
            $fromDb = $this->getCardObjectFromDb($targetId);
            $target = $fromDb instanceof Character ? $fromDb : null;
        }

        $challengeStat = $this->globals->get(Game::CHALLENGE_STAT);
        // WHY: Dry-run GenerateChallengeThreat (preview) so Technique +1 Thrust / Lethal
        // / scheme challenge modifiers appear in the Accept status bar. Handlers skip
        // side effects when preview=true; locker-challenger base Threat is included.
        $techniqueId = (string) $this->globals->get(Game::CHOSEN_TECHNIQUE, '');
        $threatPreview = $this->theah->previewChallengeThreat(
            (int) $performerId,
            (int) $targetId,
            $techniqueId,
            (string) $challengeStat
        );
        $defenderThreat = $threatPreview['adversaryThreat'];

        // WHY: Use challenge city site (set in stSetupChallenge before Stiletto), not
        // $target->Location — a destroyed challenged character is in Locker-*.
        $challengeLocation = $this->globals->get(Game::CHOSEN_LOCATION, $target !== null ? $target->Location : '');
        $charactersAtLocation = $challengeLocation !== '' && $challengeLocation !== null
            ? $this->theah->getCharactersAtLocation($challengeLocation)
            : [];
        //Characters must be controlled by the player and not be the target
        $charactersAtLocation = array_filter($charactersAtLocation, 
            fn($character) => $character->ControllerId && $character->ControllerId == $playerId && $character->Id != $targetId);
        
        //Get characters that can intervene
        $charactersCanIntervene = [];
        foreach ($charactersAtLocation as $character)
        {
            //Special case for Carmella Vanessa Slavaggi
            if ($character instanceof _01178 && ! $character->abilitiesAreBlanked())
            {
                if (! $character->canIntervene()) continue;
            }
            //Special case for Rena Klingenhalter: can intervene while engaged if she has a ready Weapon equipped
            else if ($character instanceof _01040 && ! $character->abilitiesAreBlanked() && $character->hasEngardeWeaponEquipped($this->theah))
            {
                if (! $character->canIntervene()) continue;
            }
            else if ($character instanceof _01188 && ! $character->abilitiesAreBlanked())
            {
                // Vladislav can intervene while engaged
            }
            else
            {
                if (! $character->canIntervene() || $character->Engaged) continue;
            }

            $charactersCanIntervene[] = $character;
        }

        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        if ($challengeType == Game::AJA_CHALLENGE_TYPE || $challengeType == Game::CELERITY_CHALLENGE_TYPE)
        {
            $charactersCanIntervene = array_filter($charactersCanIntervene, fn($character) => $character->ModifiedFinesse >= 3);
        }
        else if ($challengeType == Game::SWORN_SWORDS_CHALLENGE_TYPE)
        {
            $charactersCanIntervene = array_filter($charactersCanIntervene, fn($character) => $character->hasTrait("Duelist"));
        }
        // WHY: Raven/Valeri/Torvo — no intervene. Empty the picker (UX); interventionCheck enforces.
        else if ($challengeType == Game::RAVEN_CHALLENGE_TYPE
            || $challengeType == Game::VALERI_MIKHAILOV_CHALLENGE_TYPE
            || $challengeType == Game::TORVO_ESPADA_CHALLENGE_TYPE)
        {
            $charactersCanIntervene = [];
        }

        $mustDiscardToRefuse = $challengeType == Game::WHEN_LEAST_EXPECTED_CHALLENGE_TYPE
            && $performer !== null
            && $performer->hasTrait("Duelist");
        $defenderControllerId = $target !== null ? $target->ControllerId : $playerId;
        $defenderHand = $this->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $defenderControllerId);

        $daichiChallenger = $performer;
        if ($performer !== null && $this->characterIsInDiscardOrLocker($performer))
        {
            $lastKnown = $this->getChallengeLastKnownCharacter($performerId);
            if ($lastKnown !== null)
            {
                $daichiChallenger = $lastKnown;
            }
        }
        $daichiDefender = $target;
        $defenderFinesse = $target !== null ? $target->ModifiedFinesse : 0;
        if ($target !== null && $this->characterIsInDiscardOrLocker($target))
        {
            $lastKnown = $this->getChallengeLastKnownCharacter($targetId);
            if ($lastKnown !== null)
            {
                $daichiDefender = $lastKnown;
                $defenderFinesse = $lastKnown->ModifiedFinesse;
            }
        }

        $cannotRefuseDueToDaichi = false;
        if ($daichiChallenger !== null && $daichiDefender !== null)
        {
            $cannotRefuseDueToDaichi = _03050::challengeRefusalBlocked($daichiChallenger, $daichiDefender);
        }

        return [
            "performerId" => $performerId,
            "targetId" => $targetId,
            "ids" => array_values(array_map(fn($character) => $character->Id, $charactersCanIntervene)),
            "challengeType" => $challengeType,
            "defenderThreat" => $defenderThreat,
            "defenderFinesse" => $defenderFinesse,
            "mustDiscardToRefuse" => $mustDiscardToRefuse,
            "defenderHandCount" => count($defenderHand),
            // WHY: Mōri Daichi Combat-gate — client disables Refuse; not a CHALLENGE_TYPE flag.
            // Use last-known challenger/defender when a participant is already destroyed.
            "cannotRefuseDueToDaichi" => $cannotRefuseDueToDaichi,
            // WHY: Knives Out location gate — same Daichi-style client disable path.
            // Pass live $target (not last-known): destroyed defenders are out of city → gate off.
            "cannotRefuseDueToKnivesOut" => $target !== null && _04cd09::challengeRefusalBlocked($this->theah, $target),
        ];

    }

    public function argsChooseDuelAction(): array
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);
        
        //How many times has the player gambled this duel?
        $sql = "SELECT count(gambled) FROM duel_round where duel_id = $duelId and player_id = {$playerId}";
        $gamblesCount = $this->getUniqueValueFromDB($sql);

        $sql = "SELECT count(*) FROM duel_round_combat_card where duel_id = $duelId AND round = $round";
        $combatCardsCount = $this->getUniqueValueFromDB($sql);

        $sql = "SELECT count(*) FROM duel_round_technique where duel_id = $duelId AND round = $round and technique_is_main = 1";
        $playedTechniquesCount = $this->getUniqueValueFromDB($sql);

        $sql = "SELECT * FROM duel_round where duel_id = $duelId AND round = $round";
        $round = $this->getObjectListFromDB($sql)[0];

        $actor = $this->theah->getCharacterById($round['actor_id']);
        $gamblesLeft = $actor->ModifiedFinesse - $gamblesCount;

        $gambleProbe = EventFactory::createDuelAttemptGambleEvent($actor->Id);
        try {
            $this->theah->eventCheck($gambleProbe);
            $gambleAllowedByCardEffects = true;
        } catch (\BgaUserException|UserException $e) {
            $gambleAllowedByCardEffects = false;
        }

        // WHY: Mirror actDuelDoneRound — a 0-card reveal is not a useful gamble (Gallegos
        // Blade / stacked -1 effects). Hide the button so End Round is the escape hatch.
        [$revealCount] = $this->theah->getNumberOfGambleCardsToReveal($actor);

        $techniques = $this->theah->getAvailableCharacterTechniques($actor);

        $pendingManeuverCardId = (int) $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD, 0);
        $maneuversAvailable = false;
        if ($pendingManeuverCardId > 0)
        {
            $pendingCard = $this->theah->getCardById($pendingManeuverCardId);
            if ($pendingCard !== null)
            {
                $maneuversAvailable = $pendingCard->hasManeuversAvailableToPlayer($playerId, $this->theah);
            }
        }

        // WHY: Daniella (_03013) Continuous — opt-in at the duel hub so the adversary
        // can be tagged Sorcerer before Technique/Maneuver choice (Reaction is too late).
        // Looks at Daniella at the actor's location, not only when she is the actor.
        $considerAdversarySorcererAvailable = Action_03013::findAvailableDuelAction($this->theah) !== null;

        $duelType = $this->globals->get(Game::DUEL_TYPE);
        if ($duelType == Game::VLADISLAV_DUEL_TYPE)
        {
            return [
                "_private" => [
                    "active" => [
                        "maneuversAvailable" => false,
                        "techniquesAvailable" => false,
                        "gambleAvailable" => false,
                        "gamblesLeft" => 0,
                        "combatCardAvailable" => false,
                        "considerAdversarySorcererAvailable" => false,
                        "endDuelAvailable" => true
                    ]
                ],
            ];
            }
        else
        {
            return [
                "_private" => [
                    "active" => [
                        "maneuversAvailable" => $maneuversAvailable,
                        "techniquesAvailable" => $combatCardsCount > 0 && count($techniques) > 0 && $playedTechniquesCount == 0,
                        "gambleAvailable" => $gamblesLeft > 0 && $round['gambled'] == null && $combatCardsCount == 0 && $gambleAllowedByCardEffects && $revealCount > 0,
                        "gamblesLeft" => $gamblesLeft,
                        "combatCardAvailable" => $combatCardsCount == 0,
                        "considerAdversarySorcererAvailable" => $considerAdversarySorcererAvailable,
                        "endDuelAvailable" => false
                    ]
                ],
            ];
            }

    }

    public function argsChooseDuelTechnique(): array
    {
        $this->theah->buildCity();

        $actor = $this->theah->getDuelRoundActor();
        $techniques = $this->theah->getAvailableCharacterTechniques($actor);
        return [
            "techniques" => $techniques
        ];

    }

    public function argsDuelUseManeuverFromCombatCard(): array
    {
        // WHY: Maneuver isAvailableToPlayer often needs Theah (e.g. characters at the
        // duel location). Without buildCity, $theah->cards is empty and location gates
        // return false — empty maneuver buttons. First entry often "works" only because
        // actDuelActionChooseManeuver built the city in the same request; Back (actBack)
        // and page refresh do not, so the list goes empty.
        $this->theah->buildCity();

        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD);
        $round = $this->globals->get(Game::DUEL_ROUND);

        $maneuvers = [];
        $card = $this->getCardObjectFromDb($cardId);
        $playerId = $this->getActivePlayerId();
        if ($card instanceof IHasManeuvers)
        {
            foreach ($card->getManeuversAvailableToPlayer($this, $playerId) as $maneuver)
            {
                $maneuvers[] = $maneuver->getPropertyArray($this);
            }
        }

        // WHY no gambled/abnormalFlow: Back is always shown; those flags only mattered
        // for the old hide-Back gate. Pay still exposes them for its Back branch.
        return [
            "_private" => [
                "active" => [
                    "cardId" => $cardId,
                    "maneuvers" => $maneuvers,
                    "card" => $card->getPropertyArray($this),
                    "round" => $round
                ]
            ]
        ];

    }

    public function argsDuelPayForManeuverFromCombatCard(): array     
    {
        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD);
        $gambled = $this->globals->get(Game::DUEL_GAMBLED, false);
        $card = $this->getCardObjectFromDb($cardId);
        $abnormalFlow = $this->globals->get(Game::ABNORMAL_FLOW, false);
        $round = $this->globals->get(Game::DUEL_ROUND);
        return [
            "_private" => [
                "active" => [
                    "combatCardId" => $cardId,
                    "cost" => $this->globals->get(Game::CHOSEN_CARD_COST),
                    "discount" => $this->globals->get(Game::DISCOUNT),
                    "gambled" => $gambled,
                    "card" => $card->getPropertyArray($this),
                    "abnormalFlow" => $abnormalFlow,
                    "round" => $round
                ]
            ]
        ];
    }

    public function argsDuelChooseGambleCard(): array
    {
        $this->theah->buildCity();
        // WHY: Deck is always the duel-round actor's. Active player can differ when
        // Proper Drama (03047a) steals the gamble chooser seat for the opponent.
        $playerId = $this->theah->getDuelRoundActor()->ControllerId;
        $count = $this->globals->get(Game::GAMBLE_REVEAL_COUNT, 2);
        $fromBottom = $this->globals->get(Game::GAMBLE_REVEAL_FROM_BOTTOM, false);
        $deckCards = $fromBottom
            ? $this->getCardsOnBottomOfPlayerFactionDeck($playerId, $count)
            : $this->getCardsOnTopOfPlayerFactionDeck($playerId, $count);
        $cards = [];
        foreach ($deckCards as $deckCard) {
            $card = $this->getCardObjectFromDb($deckCard['id']);
            $cards[] = $card->getPropertyArray($this);
        }

        return [
            "_private" => [
                "active" => [
                    "cards" => $cards
                ]
            ]
        ];
    }

    public function argsForState(): array
    {
        $this->theah->buildCity();

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $internalId = $this->globals->get(Game::TRANSITION_INTERNAL_ID);

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($internalId, 0, strpos($internalId, "_"));

            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        $state = $this->gamestate->getCurrentMainStateId();
        $stateName = $this->gamestate->getCurrentMainState()->name;

        if ($sourceId === null)
        {
            return ["args" => []];
        }

        if ($sourceId == Game::THEAH_ID)
        {
            $args = $this->theah->argsFromReaction($state, $stateName, $internalId);
        }
        else
        {
            $card = $this->theah->getCardById($sourceId);
            if ($card === null)
            {
                return ["args" => []];
            }
            $args = $card->argsFromCard($this, $state, $stateName, $internalId);
        }        

        return [
            "args" => $args
        ];       
        
    }

    public function argsForStatePrivate(): array
    {
        $this->theah->buildCity();

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $internalId = $this->globals->get(Game::TRANSITION_INTERNAL_ID);

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($internalId, 0, strpos($internalId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        $state = $this->gamestate->getCurrentMainStateId();
        $stateName = $this->gamestate->getCurrentMainState()->name;

        if ($sourceId === null)
        {
            return ["_private" => ["active" => ["args" => []]]];
        }

        if ($sourceId == Game::THEAH_ID)
        {
            $args = $this->theah->argsFromReaction($state, $stateName, $internalId);
        }
        else
        {
            $card = $this->theah->getCardById($sourceId);
            if ($card === null)
            {
                return ["_private" => ["active" => ["args" => []]]];
            }
            $args = $card->argsFromCard($this, $state, $stateName, $internalId);
        }        

        return [
            "_private" => [
                "active" => [
                    "args" => $args
                ]
            ]
        ];

    }

    public function argsPlanningPhaseResolveWhenRevealedCardsChooseOrder(): array
    {
        $this->theah->buildCity();

        $remainingJson = $this->globals->get(Game::WHEN_REVEALED_REMAINING_CARDS);
        $remaining = $remainingJson ? json_decode($remainingJson, true) : [];

        $whenRevealedCards = [];
        foreach ($remaining as $entry)
        {
            $card = $this->theah->getCardById($entry['cardId']);
            $playerName = $this->getPlayerNameById($entry['playerId']);
            $whenRevealedCards[] = [
                'playerId' => $entry['playerId'],
                'cardId' => $entry['cardId'],
                'playerName' => $playerName,
                'cardName' => $card ? $card->Name : '',
            ];
        }

        return [
            "whenRevealedCards" => $whenRevealedCards,
        ];
    }

    /**
     * Labels/buttons for First Player reaction-order choose.
     *
     * @param bool $fogAllRiskNames WHY: public log must hide every Risk card name
     *   (including FP's). Buttons keep FP's own Risk names so they can tell multiples
     *   apart; opponent Risks stay fogged on buttons either way.
     * @return array<int, array{eventIds: int[], label: string}>
     */
    public function buildChooseNextReactionChoices(bool $fogAllRiskNames = false): array
    {
        $firstPlayerId = (int)$this->globals->get(Game::FIRST_PLAYER, 0);
        // WHY: Only offer reactions at the current highest priority tier — deferred
        // siblings (after a prior choose) must not appear until that tier drains.
        $highestPriority = $this->theah->getHighestQueuedEventPriority();
        $queued = $highestPriority === null
            ? []
            : $this->theah->getQueuedReactionTransitionEvents($highestPriority);

        // First pass: group RiskReaction event ids by player for consolidation.
        $riskEventIdsByPlayer = [];
        $resolved = [];
        foreach ($queued as $entry)
        {
            $event = $entry['event'];
            $playerId = (int)$event->playerId;
            $ability = null;
            $owningCard = null;

            if ($event->sourceId == Game::THEAH_ID)
            {
                $ability = $this->theah->getTheahReactionById($event->internalId);
            }
            else
            {
                $card = $this->theah->getCardById($event->sourceId);
                if ($card instanceof IHasReactions)
                {
                    $ability = $card->getReactionById($event->internalId);
                    $owningCard = $card;
                }
            }

            $resolved[] = [
                'eventId' => (int)$entry['eventId'],
                'playerId' => $playerId,
                'playerName' => $this->getPlayerNameById($playerId),
                'ability' => $ability,
                'owningCard' => $owningCard,
                'isRisk' => $ability instanceof RiskReaction,
                'contextId' => (int)($event->contextId ?? 0),
            ];

            if ($ability instanceof RiskReaction)
            {
                $riskEventIdsByPlayer[$playerId][] = (int)$entry['eventId'];
            }
        }

        $reactions = [];
        $emittedRiskPlayers = [];
        foreach ($resolved as $item)
        {
            $playerId = $item['playerId'];
            $playerName = $item['playerName'];
            $ability = $item['ability'];
            $owningCard = $item['owningCard'];

            // WHY: Only consolidate non-FP RiskReactions — First Player can see and
            // order their own hand Risks individually; opponents stay fogged as one button.
            $consolidateRisks = $item['isRisk']
                && $playerId !== $firstPlayerId
                && count($riskEventIdsByPlayer[$playerId]) > 1;

            if ($consolidateRisks)
            {
                if (isset($emittedRiskPlayers[$playerId]))
                {
                    continue;
                }
                $emittedRiskPlayers[$playerId] = true;
                $reactions[] = [
                    'eventIds' => $riskEventIdsByPlayer[$playerId],
                    'label' => sprintf($this->translate('%s - Risk Reaction'), $playerName),
                ];
                continue;
            }

            // Fog opponent Risks on buttons; fog ALL Risks when building the public log.
            $fogRiskName = $item['isRisk'] && (
                $fogAllRiskNames
                || ($owningCard && (int)$owningCard->ControllerId !== $firstPlayerId)
            );

            if ($fogRiskName)
            {
                $label = sprintf($this->translate('%s - Risk Reaction'), $playerName);
            }
            else
            {
                $abilityName = (is_object($ability) && property_exists($ability, 'Name') && $ability->Name !== '')
                    ? $ability->Name
                    : $this->translate('Reaction');
                if ($owningCard)
                {
                    $where = $owningCard->Location === Game::LOCATION_HAND
                        ? $this->translate('In-Hand')
                        : $this->translate('In-Play');
                    $label = sprintf('%s - %s - %s - %s', $playerName, $owningCard->Name, $where, $abilityName);
                }
                else
                {
                    $label = sprintf('%s - %s', $playerName, $abilityName);
                }

                // WHY: several triggers of one reaction (Eko vs 3 leavers at Dusk) otherwise
                // render identical buttons, so the First Player cannot order them.
                if ($item['contextId'] > 0 && $ability instanceof \Bga\Games\SeventhSeaCityOfFiveSails\theah\Reaction)
                {
                    $detail = $ability->getChooseNextLabelDetail($this->theah, $item['contextId']);
                    if ($detail !== '')
                    {
                        $label .= ' - ' . $detail;
                    }
                }
            }

            $reactions[] = [
                'eventIds' => [$item['eventId']],
                'label' => $label,
            ];
        }

        return $reactions;
    }

    public function argsChooseNextReaction(): array
    {
        $this->theah->buildCity();

        return [
            'reactions' => $this->buildChooseNextReactionChoices(),
        ];
    }

    // WHY: Log at divert (not in args) — args re-fire on refresh and would spam the log.
    public function notifyAvailableReactionsForChooseNext(): void
    {
        $this->theah->buildCity();
        // WHY fogAllRiskNames: public log must never reveal a Risk card name, even FP's.
        $reactions = $this->buildChooseNextReactionChoices(fogAllRiskNames: true);
        if (count($reactions) === 0)
        {
            return;
        }

        $labels = [];
        foreach ($reactions as $reaction)
        {
            $labels[] = '&bull; ' . $reaction['label'];
        }

        $this->notify->all("message", clienttranslate('The First Player is choosing the order of reactions:<br>${reactions_list}'), [
            'reactions_list' => implode('<br>', $labels),
        ]);
    }
}