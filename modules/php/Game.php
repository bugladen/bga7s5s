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
declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\GameFramework\Components\Deck;

use Bga\Games\SeventhSeaCityOfFiveSails\theah\actions\LocationAction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Game extends \Bga\GameFramework\Table
{
    // Phases of the day
    final const SETUP_PHASE = 0;
    final const DAWN = 1;
    final const PLANNING = 2;
    final const HIGH_DRAMA = 3;
    final const PLUNDER = 4;
    final const DUSK = 5;

    final const THEAH_ID = 777777;
    final const PLAYERS_THAT_USED_OLES_INN = "playersThatUsedOlesInn";
    final const PLAYERS_THAT_USED_GOVERNORS_GARDEN = "playersThatUsedGovernorsGarden";

    //User preferences
    final const USER_PREFERENCES_CARD_HOVER_TYPE = 100;
    final const USER_PREFERENCES_AUTO_ACKNOWLEDGE_CARD_REVEALS = 110;

    //Game options
    final const OPTIONS_CITY_DECK = 100;
    final const OPTIONS_PLAYER_DECKS = 101;
    final const OPTIONS_PLAYER_DECKS_MANUAL = 0;
    final const OPTIONS_PLAYER_DECKS_RANDOM_CORE = 1;
    final const OPTIONS_PLAYER_DECKS_RANDOM_BALANCED = 2;
    // WHY: Pre-removal table option for random Fate & Fortune starters. Waiting tables may
    // still have this value; State_DeckAssignment maps it (and any other unknown non-manual
    // value) to the Balanced pool. Value 2 was old random TaC and is now RANDOM_BALANCED.
    final const OPTIONS_PLAYER_DECKS_LEGACY_RANDOM_FATE_AND_FORTUNE = 3;

    // WHY: Deploy-time switch for tournament deck locking (BGA Tournament API store/restore).
    // When true, a player's picked (or randomly assigned) deck is locked for the whole
    // tournament. Flip to false to let players choose a new deck each tournament game.
    final const TOURNAMENT_LOCK_DECKS = false;

    // BGA end-of-game statistic keys (must match stats.json)
    //Table stats
    final const STAT_DAY_ENDED = "day_ended";    //The day that ended the game
    final const STAT_VICTORY_TYPE = "victory_type"; //How the game was won
    final const STAT_CITY_DECK = "city_deck"; //Which City Deck table option was chosen
    // Victory type values for STAT_VICTORY_TYPE (must match stats.json value_labels id 18)
    final const VICTORY_NONE = 0;
    final const VICTORY_ASSASSINATION = 1;
    final const VICTORY_DOMINANCE = 2;
    final const VICTORY_ECONOMIC = 3;
    final const VICTORY_FIFTH_DAY = 4;
    // City deck values for STAT_CITY_DECK (must match gameoptions.json option 100 / stats.json value_labels id 22)
    final const CITY_DECK_CORE = 0;
    final const CITY_DECK_UPDATE_2024 = 1;
    final const CITY_DECK_UPDATE_2026 = 2;
    //Player stats
    final const STAT_RENOWN_ENDED = "renown_ended"; //The renown that the player ended the game with
    final const STAT_LEADER = "leader"; //Which Leader the player brought
    // Characters controlled in play at end of each day.
    // Written at Dusk end-of-day, and again from recordEndOfGameStats if that day never reached Dusk.
    final const STAT_CHARACTERS_DAY_1 = "characters_day_1";
    final const STAT_CHARACTERS_DAY_2 = "characters_day_2";
    final const STAT_CHARACTERS_DAY_3 = "characters_day_3";
    final const STAT_CHARACTERS_DAY_4 = "characters_day_4";
    final const STAT_CHARACTERS_DAY_5 = "characters_day_5";
    final const STAT_WOUNDS_RECEIVED = "wounds_received"; // Total wounds applied to the player's characters
    final const STAT_CHARACTERS_SENT_TO_LOCKER = "characters_sent_to_locker"; // Characters sent to The Locker
    final const STAT_CREW_CAP_OVERAGE_LOCKER = "crew_cap_overage_locker"; // Characters sunk for crew cap during Planning
    // Day number already stored by recordCharactersAtEndOfDayStat. A later game-end
    // call on that same day must not replace the Dusk count (Brutes leave after it).
    final const CHARACTERS_END_OF_DAY_RECORDED = "charactersEndOfDayRecorded";
    // WHY: BGA stats are int/float/bool only. Leader names display via value_labels;
    // indices here must stay in lockstep with stats.json value_labels for id 12.
    final const LEADER_STAT_LABELS = [
        0 => 'None',
        1 => 'Don Constanzo Scarpa',
        2 => 'Kaspar Dietrich',
        3 => "Odette Dubois D'Arrent",
        4 => 'Soline el Gato',
        5 => 'Yevgeni',
        6 => 'Cesca del Rosso',
        7 => 'Daniella Dietrich',
        8 => 'Angeline Dèmone',
        9 => 'Sanjay',
        10 => 'Ekaterina Ilyanava',
        11 => 'Valeri Mikhailov',
        12 => 'Don Vissenta Scarpa',
        13 => 'Rena Klingenhalter',
        14 => 'Claude de la Roche',
    ];

    //Card locations
    final const LOCATION_CITY_DECK = 'City Deck';
    final const LOCATION_CITY_DISCARD = 'City Discard';
    final const LOCATION_CITY_LOCKER = 'City Locker';
    final const LOCATION_CITY_DOCKS = 'City Docks';
    final const LOCATION_CITY_FORUM = 'City Forum';
    final const LOCATION_CITY_BAZAAR = 'The Grand Bazaar';
    final const LOCATION_CITY_OLES_INN = "Ole's Inn";
    final const LOCATION_CITY_GOVERNORS_GARDEN = "Governor's Garden";
    final const LOCATION_PLAYER_HOME = 'Player Home';
    final const LOCATION_APPROACH = 'Approach';
    final const LOCATION_HAND = 'hand';
    final const LOCATION_PURGATORY = 'Purgatory';
    final const LOCATION_PERMANENTLY_HIDDEN = 'Permanently Hidden';
    final const LOCATION_DUELING_LINE = 'Dueling Line';

    //Global variable names
    final const EVENT_BATCH_ID = "eventBatchId";
    final const FIRST_PLAYER = "firstPlayer";
    final const CURRENT_PLAYER = "currentPlayer";
    final const DAY = "day";
    final const TURN_PHASE = "turnPhase";
    final const PLAYER_COUNT = "playerCount";
    final const DEBUG_INCLUDE_CITY_CARD = "debugIncludeCityCard";
    final const STAT_COMBAT = "Combat";
    final const STAT_FINESSE = "Finesse";
    final const STAT_INFLUENCE = "Influence";
    final const STAT_RESOLVE = "Resolve";
    final const PASS_COUNT = "passCount";
    final const MULTI_STATE_INITIATING_PLAYER = "multiStateInitiatingPlayer";
    final const EXTRA_ACTIONS = "extraActions";
    final const EXTRA_ACTION_PERFORMER = "extraActionPerformer";
    final const OVERRIDE_AS_NOT_FIRST_PLAYER = "overrideAsNotFirstPlayer";
    final const INVALID_PAY_CARD_IDS = "invalidPayCardIds";
    final const WHEN_REVEALED_REMAINING_CARDS = "whenRevealedRemainingCards";

    //Conditions
    final const HELPED_BY_PENYA = "Helped By Penya";
    final const ADVERSARY_OF_YEVGENI = "Adversary of Yevgeni";
    final const CRYSTAL_EYE_TARGET = "Crystal Eye Target";
    final const CATS_EMBARGO_TARGET = "Cat's Embargo Target";
    final const MARYAM_BENU_PLEROMA_ABILITY_USED = "Maryam Benu Pleroma Ability Used";
    final const CARMELLA_ABILITY_USED = "Carmella Ability Used";
    final const SILVER_SPINE_ABILITY_USED = "Silver Spine Ability Used";
    final const INDOMITABLE_WILL_CONDITION = "Indomitable Will Condition";
    final const UNDER_COVER_OF_THE_NIGHT = "Under Cover of the Night";
    final const LET_BYGONES_BE_BYGONES = "Let Bygones Be Bygones";
    final const CONTEMPT_AND_HATRED_CONDITION = "Influence Reduced by Contempt and Hatred";
    final const GIACINTO_INFLUENCE_REDUCTION_CONDITION = "Influence Reduced by Giacinto";
    // WHY: Mikael Smitski (_05Seadog) −1 Influence on opposing characters when that
    // opponent controls equal or more characters. Tooltip source like Giacinto.
    final const SEADOG_INFLUENCE_REDUCTION_CONDITION = "Influence Reduced by Mikael Smitski";
    // WHY: Aurora (_05Aurora) −1 Influence on unequipped enemies at The City Docks while
    // the scheme is at Home. Tooltip source like Seadog / Contempt.
    final const AURORA_INFLUENCE_REDUCTION_CONDITION = "Influence Reduced by Aurora";
    // WHY: Monsignor Bascalle (_05Monsignor) caps opposing Influence at printed base.
    // Variable excess tracked on the card; condition is the tooltip stamp (Giacinto seat).
    final const MONSIGNOR_INFLUENCE_CAP_CONDITION = "Influence Capped by Monsignor Bascalle";
    final const SOLINE_EL_GATO_CONDITION = "Finesse Modified by Soline el Gato";
    // WHY: Tomoe Sango (_04043) -1 Finesse on her duel adversary. Tooltip source like Soline.
    final const TOMOE_SANGO_CONDITION = "Finesse Modified by Tomoe Sango";
    // WHY: Destroy recreates Sango (wipes AffectedCharacterId). Primary clear is immediate
    // on Destroy/Locker; this global + stDuelEnd clearPendingDebuff is a safety-net flush.
    final const TOMOE_SANGO_PENDING_DEBUFF_CHARACTER_ID = "tomoeSangoPendingDebuffCharacterId";
    final const EPEE_SANGLANTE_CONDITION = "Influence Modified by Épée Sanglante";
    // WHY: Forged for Battle (_04014) +1 Finesse for the duration of a challenge/intervention.
    // Condition surfaces the source on the character tooltip (Soline / Harpoon pattern).
    final const FORGED_FOR_BATTLE_CONDITION = "Finesse Modified by Forged for Battle";
    // WHY: Adrift in the Wind (_04044) +1 Finesse while Leader at uncontrolled location.
    // Condition surfaces the source on the Leader tooltip (Contempt / Forged pattern).
    final const ADRIFT_IN_THE_WIND_CONDITION = "Finesse Modified by Adrift in the Wind";
    final const HARPOON_CONDITION = "Harpooned (-1 Finesse; cannot swap or move)";
    final const LODESTONE_CONDITION = "Lodestone (opponents cannot move Home)";
    final const SHACKLES_CONDITION = "Shackled (cannot move)";
    // WHY: Fate's Silence (_04008) blanks the equipped character's text box while attached.
    // Condition is the source of truth (Harpoon/Shackles pattern) so ability gates survive
    // if the FakeAttachment leaves $theah->cards mid-resolve; tooltip shows the blanking.
    final const FATES_SILENCE_CONDITION = "Fate's Silence (text box blank)";
    // WHY: Stolen Schematics (_05Hacked) same-Id class swap to an opponent's scheme.
    // EventHub reverts to 05Hacked on CardSentToLocker so the player's scheme identity
    // survives Dusk. Not a printed gameplay condition — copy-marker only.
    final const STOLEN_SCHEMATICS_COPY = "Stolen Schematics Copy";
    // WHY: Unravel the Thread (_04010) Sorceries +1 Parry this round. Source Risk often
    // returns to the faction deck after gamble choose and leaves $theah->cards — sticky
    // on the Reaction would miss EventDuelCalculateCombatCardStats. Cleared end of round.
    final const UNRAVEL_THE_THREAD_CONTROLLER_ID = "unravelTheThreadControllerId";
    final const UNRAVEL_THE_THREAD_BONUSES = "unravelTheThreadBonuses";
    // WHY: Mireli's Revision (01135) -2 Thrust next round. Miyato/Ota (02043a) lockers the
    // Risk (buildCity omits locker) and removes the maneuver clone at NewRound — instance
    // handleEvent never sees the adversary's combat-card calc. Global + EventHub apply.
    // Cleared when that adversary's round ends / duel ends / maneuver cancel.
    final const MIRELIS_REVISION_PENDING_THRUST_REDUCTIONS = "mirelisRevisionPendingThrustReductions";
    // WHY: Borets (01129) bans Maneuvers/Techniques for the rest of the duel. Same locker /
    // clone gap as 01135 — instance eventCheck never runs once the Risk leaves buildCity.
    // Global + Theah::eventCheck. Cleared on duel end / maneuver cancel.
    final const BORETS_MANEUVER_TECHNIQUE_LOCK = "boretsManeuverTechniqueLock";
    final const DEAL_WITH_THE_DEVIL = "Deal with the Devil";
    final const DEAL_WITH_THE_DEVIL_GRANTED_MONSTER = "Deal with the Devil Granted Monster";
    // WHY: Il Taglio che Lega (_05Bloodbond). Schemes hit The Locker in dusk cleanup
    // before EventDuskPhaseEnd. BLOODBOND_ACTIVE on the Leader arms the End-of-Dusk
    // Reaction delivery + Locker fail-closed exception. CREW_CAP_CONDITION tracks the
    // temporary +1 ModifiedCrewCap until EventDuskEndOfDay. LOST_BRUTE_CONDITION tracks
    // the temporary Brute strip — rulebook Duration: lasting effects end at End of Day
    // unless otherwise noted (parenthetical applies to both halves of the Reaction).
    final const BLOODBOND_ACTIVE = "Bloodbond End-of-Dusk Armed";
    final const BLOODBOND_CREW_CAP_CONDITION = "Crew Cap Modified by Il Taglio che Lega";
    final const BLOODBOND_LOST_BRUTE_CONDITION = "Brute Removed by Il Taglio che Lega";

    //Equip global variables
    final const SMUGGLED_ITEM_ATTACHMENT_ID = 'smuggledItemId';
    
    final const EQUIP_TYPE = "equipType";
    final const NORMAL_EQUIP_TYPE = 0;
    final const SMUGGLED_ITEM_EQUIP_TYPE = 1;
    final const LETS_HAGGLE_EQUIP_TYPE = 2;
    
    //Recruit global variables
    final const RECRUIT_TYPE = "recruitType";
    final const NORMAL_RECRUIT_TYPE = 0;
    final const KASPAR_RECRUIT_TYPE = 1;
    final const CIRILO_RECRUIT_TYPE = 2;
    // WHY: Silver Tongue (_04059) — Parley Yes/No like NORMAL, but do not Engage on Parley.
    final const SILVER_TONGUE_RECRUIT_TYPE = 3;
    // WHY: Kaspar clone (_01035v2). Same recruit rules as KASPAR_RECRUIT_TYPE, but Back on
    // pay must return to the v2 states, not 01035_3 / 01035_4.
    final const KASPAR_V2_RECRUIT_TYPE = 4;
    // WHY: Signed in Blood (_05Bloodpact). Lose-control + place already committed before pay —
    // hide Back on PAY (Cirilo/Silver Tongue shape); no backBloodpact transitions.
    final const BLOODPACT_RECRUIT_TYPE = 5;

    //Pressure global variables
    final const PRESSURING_PLAYER = "pressuringPlayer";
    final const CLAUD_ID = "claudeId"; //When Claude is in play, this is the ID of the card that caused the claim type
    final const CONSTANZO_ID = "constanzoId"; //When Contanzo is in play, this is the ID of the card that caused the claim type
    final const PRESSURE_STAT = "pressureStat";
    final const PRESSURE_TYPE = "pressureType";
    final const PRESSURE_BONUS = "pressureBonus";
    final const IS_BASIC_CLAIM_ACTION = "isBasicClaimAction";
    final const NORMAL_PRESSURE_TYPE = 0;
    //These must be binary flags
    final const CLAUDE_PRESSURE_TYPE = 1;
    final const CAPTAINS_COAT_PRESSURE_TYPE = 2;
    final const REPUTATION_MERITEE_PRESSURE_TYPE = 4;
    final const TABARD_PRESSURE_TYPE = 8;
    final const CONSTANZO_PRESSURE_TYPE = 16;
    final const CONTEMPT_AND_HATRED_PRESSURE_TYPE = 32;
    final const PACK_TACTICS_PRESSURE_TYPE = 64;
    final const PULL_THE_STRAND_PRESSURE_TYPE = 128;
    final const KASPARS_OCCUPATION_PRESSURE_TYPE = 256;
    final const TRIAL_OF_FAITH_PRESSURE_TYPE = 512;
    final const CASTILLIAN_CAPER_PRESSURE_TYPE = 1024;
    final const SOLOMONIA_PRESSURE_TYPE = 2048;
    final const USSURAN_INTRIGUE_PRESSURE_TYPE = 4096;
    final const LOYAL_PRESSURE_TYPE = 8192;
    final const SOLINE_PRESSURE_TYPE = 16384;
    final const VANTAGE_POINT_PRESSURE_TYPE = 32768;
    final const MEETING_OF_THE_MINDS_PRESSURE_TYPE = 65536;
    final const VALERI_PRESSURE_TYPE = 131072;
    // WHY: Overcoat Covert — Influence pressures at Varvara's uncontrolled location fail.
    final const OVERCOAT_PRESSURE_TYPE = 262144;
    // WHY: Orel — +1 at his location (any pressure type; not Covert / no uncontrolled gate).
    final const OREL_PRESSURE_TYPE = 524288;
    // WHY: Orel — win ties only when his controller initiated (separate bit from +1).
    final const OREL_WIN_TIES_PRESSURE_TYPE = 1048576;
    // WHY: Wardog Covert Reaction — +1 to chosen player's pressure total at adjacent City.
    final const WARDOG_PRESSURE_TYPE = 2097152;
    // WHY: Steward Reaction — +1 at Steward's location (Loyal / Wardog shape; any pressure type).
    final const STEWARD_PRESSURE_TYPE = 4194304;
    // WHY: Measure of a Man — count only characters equipped with Attire (Claude / Meritee filter shape).
    final const MEASURE_OF_A_MAN_PRESSURE_TYPE = 8388608;
    // WHY: Molotov Covert Reaction — win ties when you initiate a pressure at his location.
    final const MOLOTOV_WIN_TIES_PRESSURE_TYPE = 16777216;
    final const SOLOMONIA_ID = "solomoniaId";
    final const LOYAL_PLAYER_ID = "loyalPlayerId";
    final const VANTAGE_POINT_PLAYER_ID = "vantagePointPlayerId";
    // WHY: Map of [playerId => count] so copied Vantage Point (Katain Reaction_02011)
    // stacks -1/-2 on the same opponent and does not overwrite different opponents.
    final const VANTAGE_POINT_PENALTIES = "vantagePointPenalties";
    final const MEETING_OF_THE_MINDS_PLAYER_ID = "meetingOfTheMindsPlayerId";
    final const VALERI_ID = "valeriId";
    final const OREL_ID = "orelId";
    final const WARDOG_PLAYER_ID = "wardogPlayerId";
    // WHY: Map of [playerId => count] so copied Smuggled Long Rifle (Katain Reaction_02011)
    // stacks +1/+2 on pressure totals.
    final const WARDOG_BONUSES = "wardogBonuses";
    final const STEWARD_PLAYER_ID = "stewardPlayerId";

    //Player action global variables
    //Delete these in stNextPlayer
    final const DISCOUNT = "discount";
    final const DISCOUNT_EXPLAINATIONS = "discountExplanations";
    final const CHOSEN_OPPONENT = "chosenOpponent";
    final const CHOSEN_CARD = "chosenCard";
    final const CHOSEN_CARD_COST = "chosenCardCost";
    final const NEXT_COMBAT_CARD = "nextCombatCard";
    // WHY: Combat card commits at play time; Maneuver is chosen later from the hub
    // against this id (CHOSEN_CARD is reused by unrelated duel actions/reactions).
    final const DUEL_PENDING_MANEUVER_CARD = "duelPendingManeuverCard";
    final const CHOSEN_LOCATION = "chosenLocation";
    final const CHOSEN_ACTION = "chosenAction";
    final const CHOSEN_PERFORMER = "chosenPerformer";
    final const PERFORMER_PARLEYED = "performerParleyed";
    final const CHOSEN_ATTACHMENT = "chosenAttachment";
    final const CHOSEN_TARGET = "chosenTarget";
    final const CHOSEN_TECHNIQUE_IS_MAIN = "chosenTechniqueIsMain";
    final const CHOSEN_TECHNIQUE = "chosenTechnique";
    final const CHOSEN_MANEUVER = "chosenManeuver";
    final const CHALLENGER_THREAT = "challengerThreat";
    final const DEFENDER_THREAT = "defenderThreat";
    final const DEFENDER_THREAT_IS_LETHAL = "defenderThreatIsLethal";
    final const CHALLENGE_ACCEPTED = "challengeAccepted";
    final const TRANSITION_SOURCE_ID = "transitionSourceId";
    final const TRANSITION_INTERNAL_ID = "transitionInternalId";
    // WHY: Per-trigger payload of the reaction transition currently being resolved (e.g. which
    // enemy Eko's trigger is for). Several triggers of ONE reaction share TRANSITION_INTERNAL_ID,
    // so without this the prompt/choose-order screen cannot tell them apart.
    final const TRANSITION_CONTEXT_ID = "transitionContextId";
    // WHY: Dispatch queues EventActionTriggered and then waits for a performer.
    // The first Confirm runs that trigger (which opens the action UI). Back and a
    // second Confirm have no trigger left; these remember the UI to reopen.
    final const IN_PLAY_ACTION_TRIGGER_PENDING = "inPlayActionTriggerPending";
    final const IN_PLAY_ACTION_ENTRY_TRANSITION = "inPlayActionEntryTransition";
    final const IN_PLAY_ACTION_ENTRY_PLAYER_ID = "inPlayActionEntryPlayerId";
    final const REACTION_ID = "reactionId";
    final const REVEALED_CARDS = "revealedCards";
    final const ABNORMAL_FLOW = "abnormalFlow";

    //Challenge global variables
    final const CHALLENGE_CANCELLED = "challengeCancelled";
    // WHY: Move Along — set when defender chooses Move Home; CHECK_CANCELLED cancels only
    // if they actually arrived Home (Stubborn / Lodestone etc. leave the challenge live).
    final const MOVE_ALONG_HOME_CHOSEN = "moveAlongHomeChosen";
    // WHY: Full Character serialize at ChallengeIssued — destroy recreates printed stats
    // before Accept/GenerateThreat. Same pattern as duel_round.actor_serialized.
    final const CHALLENGE_LAST_KNOWN_CHALLENGER = "challengeLastKnownChallenger";
    final const CHALLENGE_LAST_KNOWN_DEFENDER = "challengeLastKnownDefender";
    final const CHALLENGE_TYPE = "challengeType";
    final const NORMAL_CHALLENGE_TYPE = 0;
    final const TRISKELION_CHALLENGE_TYPE = 1;
    final const EPEE_SANGLANTE_CHALLENGE_TYPE = 2;
    final const CAVALIER_HAT_CHALLENGE_TYPE = 3;
    final const DEFENDING_HONOR_CHALLENGE_TYPE = 4;
    final const LEGENDARY_REPUTATION_CHALLENGE_TYPE = 5;
    final const DANIELA_DEITRICH_CHALLENGE_TYPE = 6;
    final const MOVE_ALONG_CHALLENGE_TYPE = 7;
    final const SERVO_SCARPA_CHALLENGE_TYPE = 8;
    final const VERONICAS_GUILLE_CHALLENGE_TYPE = 9;
    final const VALERI_MIKHAILOV_CHALLENGE_TYPE = 10;
    final const IRON_AND_VELVET_CHALLENGE_TYPE = 11;
    final const ANDRIANA_DONDOLOS_CHALLENGE_TYPE = 12;
    final const WILHELM_DUNST_CHALLENGE_TYPE = 13;
    final const BATTLE_OF_WITS_CHALLENGE_TYPE = 14;
    final const TORVO_ESPADA_CHALLENGE_TYPE = 15;
    final const JUSTICE_SERVED_COLD_CHALLENGE_TYPE = 16;
    final const UNSANCTIONED_DUEL_CHALLENGE_TYPE = 17;
    final const AJA_CHALLENGE_TYPE = 18;
    // WHY: Don Constanzo (_03003) — Thug issues challenge with no Engage printed;
    // keep off stIssueChallenge auto-engage. Never engages (Sanjay trichotomy c).
    final const DON_CONSTANZO_CHALLENGE_TYPE = 19;
    final const CORNERED_CHALLENGE_TYPE = 20;
    final const SWORN_SWORDS_CHALLENGE_TYPE = 21;
    final const SANJAY_CHALLENGE_TYPE = 22;
    final const WHEN_LEAST_EXPECTED_CHALLENGE_TYPE = 23;
    final const CENSURE_CHALLENGE_TYPE = 24;
    final const DANILO_CHALLENGE_TYPE = 25;
    final const RATTLE_THE_RIGGING_CHALLENGE_TYPE = 26;
    final const RAVEN_CHALLENGE_TYPE = 27;
    final const NO_MORE_WORDS_CHALLENGE_TYPE = 28;
    final const STAND_YOUR_GROUND_CHALLENGE_TYPE = 29;
    final const CELERITY_CHALLENGE_TYPE = 30;
    final const HONORABLE_CHALLENGE_TYPE = 31;
    final const VALERI_CHALLENGE_TYPE = 32;
    // WHY: Courageous (_03058) — no Engage printed; keep off stIssueChallenge auto-engage
    // (NORMAL would engage). Engaged Duelists remain eligible. Sanjay trichotomy (c).
    final const COURAGEOUS_CHALLENGE_TYPE = 33;
    // WHY: Arrogant (_03008) — same never-engage seat as Courageous (no Engage printed).
    final const ARROGANT_CHALLENGE_TYPE = 34;
    // WHY: Rage (_05Hulk) — Engage is paid at announce, so stay off stIssueChallenge
    // auto-engage and off Unsanctioned's stSetupChallenge engage. Refuse is blocked
    // (not Aja/Celerity, which gate Finesse). Must match the JS constant (35).
    final const RAGE_CHALLENGE_TYPE = 35;
    // WHY: Surprise Boarding (_05Keelhaul) Covert Pirate Combat — no Engage printed;
    // keep off stIssueChallenge auto-engage. Engaged Pirates remain eligible.
    // Must match the JS constant (36).
    final const KEELHAUL_PIRATE_CHALLENGE_TYPE = 36;
    // WHY: Surprise Boarding (_05Keelhaul) Covert Finesse (not first player) — same
    // never-engage seat as the Pirate half; separate id so Combat/Finesse correlators
    // cannot collide. Must match the JS constant (37).
    final const KEELHAUL_CHALLENGE_TYPE = 37;
    // WHY: Il Ragno (_05Bogeyman) City Action Combat challenge — no Engage printed;
    // keep off stIssueChallenge auto-engage. Engaged Il Ragno remains eligible.
    // Must match the JS constant (38).
    final const BOGEYMAN_CHALLENGE_TYPE = 38;

    //Duel global variables
    //Duel Names
    //Delete these at the end of the duel
    final const DUEL_TYPE = "duelType";
    final const DUEL_CURRENT_PLAYER = "duelCurrentPlayer";
    final const NORMAL_DUEL_TYPE = 0;
    final const VLADISLAV_DUEL_TYPE = 1;
    final const CHALLENGE_STAT = "ChallengeStat";
    final const DUEL_CHALLENGER = "Challenger";
    final const DUEL_DEFENDER = "Defender";
    final const IN_DUEL = "inDuel";
    final const DUEL_ID = "duelId";
    final const DUEL_ROUND = "duelRound";
    final const DUEL_GAMBLED = "duelGambled";
    final const DUEL_MANUEVER_ID = "duelManeuverId";
    final const GAMBLE_REVEAL_COUNT = "gambleRevealCount";
    final const GAMBLE_REVEAL_EXPLANATIONS = "gambleRevealExplanations";
    final const GAMBLE_REVEAL_FROM_BOTTOM = "gambleRevealFromBottom";

    final const PENDING_CHALLENGER_THREAT = "pendingChallengerThreat";
    final const PENDING_DEFENDER_THREAT = "pendingDefenderThreat";

    final const ROLL_THE_BONES_ACTIVATED = "rollTheBonesActivated";
    final const ROLL_THE_BONES_CARD_ID = "rollTheBonesCardId";
    final const GAMBLE_TYPE = "gambleType";
    final const GAMBLE_TYPE_NORMAL = 0;
    final const GAMBLE_TYPE_ROLL_THE_DICE = 1;
    // WHY: Mireli's Revision (01135) forces a gamble that still plays the chosen
    // card as a combat card. Does not *write* duel_round.gambled (so a hand-play
    // replacement stays free); if the cancelled card was already gambled, that
    // existing 1 is left in place so the replacement still counts.
    final const GAMBLE_TYPE_FREE = 2;

    //Pay state global variables
    final const PAY_STATE_IN_HAND_ACTION = 0;
    final const PAY_STATE_EQUIP_ATTACHMENT = 1;
    final const PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD = 2;
    final const PAY_STATE_IN_HAND_REACTION = 3;
    final const PAY_STATE_RECRUIT_MERCENARY = 4;
    final const PAY_STATE_PLAY_BRUTE = 5;

    use DeckTrait;
    use StatesTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;
    use DebugTrait;
    use UtilitiesTrait;
    use ZombieTrait;

    private Deck $cards;

    public Theah $theah;

    /**
     * Your global variables labels:
     *
     * Here, you can assign labels to global variables you are using for this game. You can use any number of global
     * variables with IDs between 10 and 99. If your game has options (variants), you also have to associate here a
     * label to the corresponding ID in `gameoptions.inc.php`.
     *
     * NOTE: afterward, you can get/set the global variables with `getGameStateValue`, `setGameStateInitialValue` or
     * `setGameStateValue` functions.
     */
    public function __construct()
    {
        parent::__construct();

        $this->initGameStateLabels([
            Game::DAY => 10,
            Game::TURN_PHASE => 11,
        ]);

        $this->cards = $this->deckFactory->createDeck('card');
        $this->theah = new Theah($this);
    }

    /**
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     * @see ./states.inc.php
     */
    public function getGameProgression()
    {
        //Progression will only happen each day.  There are 5 days in the game.
        $day = (int) $this->getGameStateValue(Game::DAY);
        return round(($day - 1) / 5 * 100);
    }

    /**
     * Migrate database.
     *
     * You don't have to care about this until your game has been published on BGA. Once your game is on BGA, this
     * method is called everytime the system detects a game running with your old database scheme. In this case, if you
     * change your database scheme, you just have to apply the needed changes in order to update the game database and
     * allow the game to continue to run with your new version.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
//       if ($from_version <= 1404301345)
//       {
//            // ! important ! Use DBPREFIX_<table_name> for all tables
//
//            $sql = "ALTER TABLE DBPREFIX_xxxxxxx ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
//
//       if ($from_version <= 1405061421)
//       {
//            // ! important ! Use DBPREFIX_<table_name> for all tables
//
//            $sql = "CREATE TABLE DBPREFIX_xxxxxxx ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
    }

    /*
     * Gather all information about current game situation (visible by the current player).
     *
     * The method is called each time the game interface is displayed to a player, i.e.:
     *
     * - when the game starts
     * - when a player refreshes the game page (F5)
     */
    protected function getAllDatas(): array
    {
        $this->theah->buildCity();

        // WARNING: We must only return information visible by the current player.
        $currentPlayerId = $this->getCurrentPlayerId();

        $players = $this->getCollectionFromDb("SELECT player_id, player_score score, leader_card_id, turn_order FROM player");
        
        // Add the leader card into the player array
        foreach ($players as $player_id => $player) 
        {
            $player["id"] = $player_id;

            if ($player['leader_card_id'] != null)
            {
                $leader = $this->theah->getLeaderByPlayerId($player_id);
                $player['leader'] = $leader->getPropertyArray($this);
            }
            $location = $this->getPlayerDiscardDeckName($player_id);
            $player['discard'] = $this->getCardPropertiesInLocation($location);

            $location = $this->getPlayerLockerName($player_id);
            $player['locker'] = $this->getCardPropertiesInLocation($location);

            $player['handCount'] = count($this->cards->getPlayerHand($player_id));
            $player['deckCount'] = (int) $this->cards->countCardsInLocation($this->getPlayerFactionDeckName($player_id));

            //Set updated player data back into the array
            $players[$player_id] = $player;
        }        
        $result["players"] = $players;

        $result["day"] = $this->getGameStateValue(Game::DAY);
        $result["turnPhase"] = (int) $this->getGameStateValue(Game::TURN_PHASE);
        $result["firstPlayer"] = $this->globals->get(Game::FIRST_PLAYER, 0);
        $result["homeCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_PLAYER_HOME);
        $result["oleCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_CITY_OLES_INN);
        $result["dockCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_CITY_DOCKS);
        $result["forumCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_CITY_FORUM);
        $result["bazaarCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_CITY_BAZAAR);
        $result["gardenCards"] = $this->theah->getCardPropertiesAtLocation(Game::LOCATION_CITY_GOVERNORS_GARDEN);

        $result["approachDeck"] = $this->getCardPropertiesInLocation(Game::LOCATION_APPROACH, $currentPlayerId);
        $result["factionHand"] = $this->getCardPropertiesInLocation(Game::LOCATION_HAND, $currentPlayerId);

        $result['cityDiscard'] = $this->getCardPropertiesInLocation(Game::LOCATION_CITY_DISCARD);
        $result['cityLocker'] = $this->getCardPropertiesInLocation(Game::LOCATION_CITY_LOCKER);

        $result["locationReknown"] = $this->theah->getCityLocationReknown();
        $result["locationControllers"] = $this->theah->getCityLocationControllers();
        $result["locationInfluenceTotals"] = $this->getLocationInfluenceTotalsData();

        $result["forumInterveneList"] = [];
        $result["motionToDelayLocation"] = null;
        foreach ($this->theah->getCardsInPlay() as $card) {
            if ($card instanceof cards\_7s5s\_01150) {
                $result["forumInterveneList"] = $card->getInterveneListData($this);
            }
            if ($card instanceof cards\bas\_04052 && $card->ChosenLocation !== '') {
                $result["motionToDelayLocation"] = $card->ChosenLocation;
            }
        }

        $result["locationActionUsedLists"] = [];
        foreach ($this->theah->getActions() as $action) {
            if ($action instanceof LocationAction) {
                $result["locationActionUsedLists"][] = [
                    'actionId' => $action->Id,
                    'locationName' => $action->LocationName,
                    'usedList' => $action->getUsedListData($this),
                ];
            }
        }

        $result["sirensScreamUsedList"] = null;
        $result["crabsInABucketUsedList"] = null;
        $result["earlyMorningArrangementsUsedList"] = null;
        $result["catsEmbargoData"] = null;
        foreach ($this->theah->getAllCards() as $card) {
            if ($card instanceof cards\_7s5s\_01179 && $this->theah->cardInCity($card)) {
                $result["sirensScreamUsedList"] = [
                    'cardId' => $card->Id,
                    'usedList' => $card->getSirensScreamUsedListData($this),
                ];
            }
            if ($card instanceof cards\faf\_03cd13 && $this->theah->cardInCity($card)) {
                $result["crabsInABucketUsedList"] = [
                    'cardId' => $card->Id,
                    'usedList' => $card->getCrabsInABucketUsedListData($this),
                ];
            }
            if ($card instanceof cards\faf\_03cd20 && $this->theah->cardInCity($card)) {
                $result["earlyMorningArrangementsUsedList"] = [
                    'cardId' => $card->Id,
                    'usedList' => $card->getEarlyMorningArrangementsUsedListData($this),
                ];
            }
            if ($card instanceof cards\_7s5s\_01098 && $card->Location == Game::LOCATION_PLAYER_HOME) {
                $result["catsEmbargoData"] = $card->getCatsEmbargoData($this);
            }
        }

        $inDuel = $this->globals->get(Game::IN_DUEL, false);
        $result["inDuel"] = $inDuel;
        // WHY: Challenger/Defender chips (and challenge-type icon) show before IN_DUEL
        // during accept/refuse. Refresh mid-challenge needs the stat even when not in duel.
        $result["challengeStat"] = $this->globals->get(Game::CHALLENGE_STAT);
        if ($inDuel)
        {
            $round = $this->globals->get(Game::DUEL_ROUND);
            $result["duelRound"] = $round;

            $performerId = $this->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $this->getCardObjectFromDb($performerId);
            $result["challengingPlayerId"] = $performer->ControllerId;
            $result["duelChallengerId"] = $performerId;
            $result["duelChallengerName"] = $performer->Name;

            $targetId = $this->globals->get(Game::CHOSEN_TARGET);
            $target = $this->getCardObjectFromDb($targetId);
            $result["defendingPlayerId"] = $target->ControllerId;
            $result["duelDefenderId"] = $targetId;
            $result["duelDefenderName"] = $target->Name;
            $result["duelChallengerThreat"] = $this->globals->get(Game::CHALLENGER_THREAT, 0);
            $result["duelDefenderThreat"] = $this->globals->get(Game::DEFENDER_THREAT, 0);

            $result["duelRounds"] = $this->getDuelRows();
        }

        return $result;
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = [])
    {
        // Set the colors of the players with HTML color code. The default below is red/green/blue/orange/brown. The
        // number of colors defined here must correspond to the maximum number of players allowed for the gams.
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            $query_values[] = vsprintf("('%s', '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO player (player_id, player_color, player_name) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        // Init global values with their initial values.

        $this->setGameStateInitialValue(Game::DAY, 0);
        $this->setGameStateInitialValue(Game::TURN_PHASE, Game::SETUP_PHASE);

        $playerCount = count($players);
        $this->globals->set(Game::PLAYER_COUNT, $playerCount);

        //Setup the reknown for the city locations
        $this->setReknownForLocation(Game::LOCATION_CITY_DOCKS, 0);
        $this->setReknownForLocation(Game::LOCATION_CITY_FORUM, 0);
        $this->setReknownForLocation(Game::LOCATION_CITY_BAZAAR, 0);
        if ($playerCount > 2) {
            $this->setReknownForLocation(Game::LOCATION_CITY_OLES_INN, 0);
        }
        if ($playerCount > 3) {
            $this->setReknownForLocation(Game::LOCATION_CITY_GOVERNORS_GARDEN, 0);
        }

        //Setup the controller for the city locations
        $this->setControllerForLocation(Game::LOCATION_CITY_DOCKS, null);
        $this->setControllerForLocation(Game::LOCATION_CITY_FORUM, null);
        $this->setControllerForLocation(Game::LOCATION_CITY_BAZAAR, null);
        if ($playerCount > 2) {
            $this->setControllerForLocation(Game::LOCATION_CITY_OLES_INN, null);
        }
        if ($playerCount > 3) {
            $this->setControllerForLocation(Game::LOCATION_CITY_GOVERNORS_GARDEN, null);
        }

        //Set the initial duel round number
        $this->globals->set(Game::DUEL_ID, 0);

        //Set the initial event batch id
        $this->globals->set(Game::EVENT_BATCH_ID, 0);

        // Init game statistics (names must match stats.json).
        $this->bga->tableStats->init(Game::STAT_DAY_ENDED, 0);
        $this->bga->tableStats->init(Game::STAT_VICTORY_TYPE, Game::VICTORY_NONE);
        $this->bga->tableStats->init(Game::STAT_CITY_DECK, Game::CITY_DECK_CORE);
        $this->bga->playerStats->init([
            Game::STAT_RENOWN_ENDED,
            Game::STAT_LEADER,
            Game::STAT_CHARACTERS_DAY_1,
            Game::STAT_CHARACTERS_DAY_2,
            Game::STAT_CHARACTERS_DAY_3,
            Game::STAT_CHARACTERS_DAY_4,
            Game::STAT_CHARACTERS_DAY_5,
            Game::STAT_WOUNDS_RECEIVED,
            Game::STAT_CHARACTERS_SENT_TO_LOCKER,
            Game::STAT_CREW_CAP_OVERAGE_LOCKER,
        ], 0);

        // Activate first player once everything has been initialized and ready.
        $this->activeNextPlayer();
    }

    protected function zombieTurn(array $state, int $active_player): void
    {
        $this->doZombieTurn($state, $active_player);
    }

    public function translate(string $text): string 
    {
        return clienttranslate($text);
    }
}
