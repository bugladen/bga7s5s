---
name: create-faction-attachment
description: Implement or finish a Faction Attachment (modules/php/cards/<expansion>/_NNNNN.php where the class extends FactionAttachment). Use this skill whenever the user asks you to implement, finish, scaffold, or wire up a Faction Attachment, or when they reference a faction-deck attachment whose class extends FactionAttachment and has unimplemented Text. Triggers on phrases like "implement this faction attachment", "finish _NNNNN" (when it extends FactionAttachment), "wire up the equip restriction", "equip to an opposing character", "add the City Reaction to this weapon", "the equipped Strega does X", "opponents cannot move Home", "equipped character cannot move", "destroy this attachment at the end of High Drama", "sink this card", "use a condition for the restriction", "during a duel while their adversary is wounded", "reveals an additional card when they gamble", "gains +1 Finesse during a duel", "after a Hunter or Berserker equips this card", "heal a wound", "Gambling Technique", "Gambling Technique +1 Parry", "at the end of your round each participant gains a threat", "Engage this card • +1 Thrust", "Engage this card • +1 Parry", "Engage this card • +1 Riposte", "If your participant is an Academic or Hunter", "the adversary discards a card", "pressure at this location would succeed", "pressure fails instead", "difference of 1 or less", "Ignore that wound", "opponent's ability would wound", "2[Finesse] or more", "2[Combat] or more", "Leather Spaulders", "Sabre", "Sturdy Shield", "Offhand", "Shield", "Crossbow", "Pompon", "Diplomat pet", "Ciphered Tome", "May only equip to your Academic", "Move a Renown from this location", "Move an adjacent Renown to this location", "Covert Action", "another location with more Renown", "two City Actions", "Alquimia", "Codex", "Armor", "Syrneth", "Artifact", "Syrneth Morosometer", "Forsythe", "Covert - reveals an additional card when they gamble", "If your combat card is a Flourish or Stealth card", "If your combat card is a <Trait> • +1 Thrust", "Rogue's Cowl", "Robin", "This card cannot be moved", "cannot be destroyed", "cannot be sent to The Locker", "equips it to their Leader", "always equips to your Leader", "adversary announces a combat card", "-1 Parry", "Porcelain Heart", "TimebombFlipped", "When the equipped performer issues a challenge", "wound them", "Wound target opposing character", "Dietrich Blade", "Excalibur", "Covert Reaction", "After an enemy moves to an adjacent City location", "When a pressure occurs at an adjacent City location", "Add +1 to your total for that pressure", "Smuggled Long Rifle", "Wardog", "Cloud Bottle", "Terraria", "This card has -1 cost while you control an Academic", "When the equipped character is targeted", "destroy this card • Cancel the effects", "When the equipped character would leave play", "return this card to your hand", "Gutter Cutter", "Clap", "Covert Technique: Wound the equipped character", "Wound the adversary", or natural-language descriptions of a faction-deck attachment (Weapon / Attire / Hat / Mantel / Tabbard / Talisman / Trinket / Compass / Chains / Unguent / Crossbow / Animal / Pet / Dog / Codex / Armor / Shield / Dagger that lives in a player's faction deck and equips onto one of their characters).
---

# Creating a Faction Attachment

Faction attachments are *player-deck cards* that equip onto one of the controller's own characters from hand (paying `WealthCost`), modifying that character's stats and granting Forced abilities, Actions, Reactions, Techniques, or Maneuvers. They live in the player's faction deck and discard pile — unlike `CityAttachment`s, they are *not* drawn from the city deck. Most belong to a named faction; **Neutral** faction attachments also exist (`initializeFaction('Neutral')` — e.g. Harpoon `_03064`, Lodestone `_03065`, Shackles `_03066`, Main Gauche `_02056`, Leather Spaulders `_04053`, Sabre `_04054`, Sturdy Shield `_04055`) and still use `FactionAttachment` + `CardNumber` (not city-deck numbering). A few (`CanEquipToOpponents`) equip onto **opposing** characters instead — see Pattern A.


## How to use this skill (progressive disclosure)

1. Confirm `extends FactionAttachment`. Parse cost vs effects with **Ability grammar (`•` / left-to-right)**, then classify each printed Text clause with the **Pick the Right Ability Shape** table below.
2. **Read only the companion files that match** - do not load every pattern file.
3. Mirror a code exemplar from [references.md](references.md) rather than inventing.
4. Before finishing, run the deep checklist in [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-a.md](pattern-a.md) | Equip restriction / force-equip to Leader (`getRequiredAttachTargetId`) |
| [pattern-b.md](pattern-b.md) | Passive trait grant / while-equipped condition / permanence (cannot move/destroy/locker) / Forced combat-card −Parry / Forced leave-play → hand / duel-scoped conditional stat or gamble reveal |
| [pattern-c.md](pattern-c.md) | AttachmentAction |
| [pattern-d.md](pattern-d.md) | AttachmentReaction |
| [pattern-e.md](pattern-e.md) | Technique / Maneuver |
| [compose.md](compose.md) | multiple shapes on one attachment |
| [helpers.md](helpers.md) | cross-cutting helpers |
| [wiring.md](wiring.md) | pre-commit + style |
| [references.md](references.md) | exemplars |
| [checklist.md](checklist.md) | full finish checklist |

When in doubt, mirror a reference rather than invent.

> **Sibling skills:** `create-city-attachment` (city-deck attachments), `create-character` (the Strega/Mercenary/etc. that the attachment equips to), `create-scheme` (overlapping multi-stage Reaction patterns). A lot of runtime semantics overlap — read the sibling skill alongside this one when the attachment has a Reaction or Action shape that closely matches a non-attachment card.

## Base Anatomy

Faction attachments live under `modules/php/cards/<expansion>/` (e.g. `faf/`, `_7s5s/`, `tac/`) and extend `FactionAttachment`. `FactionAttachment` extends `Attachment`, implements `IFactionCard` + `IWealthCost`, and mixes in `FactionCardTrait` and `WealthCostTrait`.

```php
namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;

class _0300N extends FactionAttachment
{
    public function __construct()
    {
        parent::__construct();

        $this->Name            = clienttranslate('...');
        $this->Image           = '0300N.jpg';
        $this->ExpansionName   = 'faf';     // or _7s5s / tac
        $this->ExpansionNumber = 3;
        $this->CardNumber      = N;

        $this->initializeFaction('Vodacce');  // mandatory — faction attachments belong to a faction deck

        $this->WealthCost = 1;                // mandatory — the equip cost

        // Stat buffs applied to the equipped character while equipped. Default 0.
        $this->ResolveModifier   = 0;
        $this->CombatModifier    = 1;
        $this->FinesseModifier   = 0;
        $this->InfluenceModifier = 0;

        // Combat-card stats (when used in a duel as a weapon/parry tool)
        $this->Riposte      = 0;
        $this->Parry        = 0;
        $this->Thrust       = 2;
        // Optional "dashed" markers — the stat exists only conditionally
        // $this->DashedParry  = true;
        // $this->DashedThrust = true;

        $this->Traits = [
            clienttranslate('Weapon'),
            clienttranslate('Melee'),
            clienttranslate('Unique'),
        ];

        $this->Text = clienttranslate("<p>...</p>");

        $this->resetCard();
    }
}
```

Field notes:
- **`initializeFaction(<Faction>)` is mandatory** — Castille / Eisen / Montaigne / Ussura / Vodacce / Vesten / Vendel / **Neutral** / etc. Without it, the card has no home deck. Neutral still lives in a player's faction deck as a Neutral card.
- **`CardNumber` matches the `NNNNN` in the filename.** Unlike `CityAttachment` (where `CardNumber = 0` and `CityCardNumber` carries the visible number), faction attachments use `CardNumber` directly.
- **`WealthCost` is the equip cost** — the controller pays this from their hand of wealth-spending cards when equipping.
- **`ResolveModifier` / `CombatModifier` / `FinesseModifier` / `InfluenceModifier`** apply to the equipped character's printed stat while attached. These are *additive*, summed across all equipped attachments.
- **`Riposte` / `Parry` / `Thrust`** are combat-card values — used when this attachment is played as a combat card during duels (only weapons typically have non-zero Thrust). `DashedParry` / `DashedThrust` flags mark stats that exist only conditionally.
- **`Traits`** must exist in `TraitNames::$TraitsJson` (`modules/php/TraitNames.php`). Add missing ones in alphabetical order. (Memory feedback.) Common traits: `Weapon`, `Melee`, `Ranged`, `Attire`, `Hat`, `Mantel`, `Tabbard`, `Talisman`, `Boon`, `Stealth`, `Unique`, `Alquimia`, `Codex`, `Armor`, `Shield`, plus the faction-themed traits (`Dar Matushki`, `Oathsworn`, `Red Hand`, ...). `_04036` required adding `Codex`; `_04055` required adding `Shield`.
- **`CanEquipToOpponents = false`** by default on `FactionAttachment`. Set `true` only when the card text explicitly equips to an opposing character (rare — `_01021` Legion's Caress, `_03066` Shackles; most curses live as `CityAttachment`). See Pattern A — opponent-equip collapses `CHOSEN_PERFORMER` to the **target**.
- **`OffHand = true`** when printed text says **Offhand** — does not count against the one-Armor / one-Weapon limit; still limited to one Offhand per character (enforced in `UtilitiesTrait::characterHasAttachmentOfType` / `Reaction_AttachmentTypeLimit`). See `_03044`, `_01047`, `_02056`, `_04055` (Armor/Shield Offhand).

Key state-on-the-instance (inherited from `Attachment`):
- `$this->Id` — the attachment's card id.
- `$this->AttachedToId` — the character id it's equipped to (0 if not equipped).
- `$this->ControllerId` — after equip, **the equipping player** (`EventHub` sets `$attachment->ControllerId = $event->playerId`). This is **not** always the equipped character's controller — for `CanEquipToOpponents` cards the attachment stays under the equipper while attached to an opponent. Use `$attachedCharacter->ControllerId` when you need the victim's player.
- `$this->Location` — the location of the equipped character (mirrored from the character on equip).
- `$this->Engaged` — engagement is a property of the attachment itself; many Reactions and Actions cost "Engage this card."
- `$this->OffHand` — Offhand attachments bypass Armor/Weapon uniqueness (but not Offhand uniqueness).

Helpers from `Attachment`:
- `$this->isAttached(): bool` — true when `AttachedToId > 0`. Always gate "equipped character" effects on this.
- `$this->attachedTo(Theah $theah): ?Card` — returns the character, or null when not equipped.
- `$this->canAttachTo(Character $c): bool` — override if the card text restricts targets ("equip to your Strega"). Default `true`.


## Ability grammar (`•` / left-to-right)

Parse every printed ability with these rules **before** picking a pattern:

1. **Cost is left of the `•` (dot).** Costs/conditions gate availability and must succeed for the ability to be used. No `•` → no cost (every clause is an effect).
2. **Effects are right of the `•`.** When there is no `•`, the whole line after the keyword is effects.
3. **Effects resolve left to right if possible.** If an effect cannot resolve (no legal target, condition false, etc.), skip it and continue with the next effect. Do **not** gate the whole ability's availability on a later effect that might fail — earlier effects still happen.

Examples: Yepikhodov `Action_03051` (move always; En Garde only if applicable). When the printed line puts a target **before** the `•`, that target is a cost — gate availability on it (CAD Valeri `Action_05DabneyUS01` PTv0.5.1).


## Pick the Right Ability Shape

Read each clause of the printed Text and classify it before writing code. The first paragraph of an attachment's text is usually an **equip restriction** ("May only equip to your X") or a **passive grant** ("...and they gain Trait"). Subsequent paragraphs are typed keywords (Forced / Action / Reaction / Technique / Maneuver).

| Card phrase | Pattern |
|---|---|
| **Stat modifier** (`+1 [Combat]`, `+2 [Influence]`) — always while equipped | Set `CombatModifier` / `FinesseModifier` / etc. in the constructor. No further code. |
| **"This card has -1 cost while you control an \<Trait\>"** / Academic (self equip discount) | Override `getEquipDiscount` on the **attachment**. Gate `$attachment->Id == $this->Id` **and** `!$this->isAttached()` (hand cards are in `$theah->cards`). Academic via `getCharactersInPlayByPlayerId` + `hasTrait`. **WHY !isAttached:** `Character::getEquipDiscount` shadows `$attachment` with each equipped attachment — without the gate, an already-equipped Cloud Bottle would +1 every later equip on that host. Not Risk Pattern E.2 (`getActionFromHandDiscount`). See `_05Terraria`. |
| **"May only equip to your X"** / **"… your X, Y, or Z"** | Pattern A — equip restriction. Implement BOTH `eventCheck(EventAttachmentEquipping)` (throws UserException on mismatch) AND `canAttachTo(Character)` (returns false on mismatch). Multi-trait OR: any listed trait passes (`_04006`). |
| **"When equipping this card • It always equips to your Leader"** / **"equips it to their Leader"** / force-equip to Leader | Pattern A — **Leader redirect**, NOT trait dual-gate. Override `getRequiredAttachTargetId` to return the owner's Leader + `eventCheck(EventAttachmentEquipping)` for Leader-in-play / must-be-Leader. Object of Wonder `_01202` omits `canAttachTo` (redirect rewrites the target). CAD `_05TimebombFlipped` same shape. See Pattern A "Force-equip to Leader". |
| **"May only equip to your character with N[Stat] or more"** / **"2[Finesse] or more"** / **"2[Combat] or more"** | Pattern A — **stat-threshold equip**. Dual-gate on `ModifiedFinesse >= N` / `ModifiedCombat >= N` / `ModifiedInfluence >= N`. Printed `[Stat]` means current modified value, not the printed base. No trait check. See Pattern A / `_04053` (Finesse) / `_04055` (Combat). |
| **"This card cannot be moved"** / **"cannot be destroyed"** / **"cannot be sent to The Locker"** | Pattern B — **permanence**. `canBeMoved() = false` (steal chooser gate) + `eventCheck(EventAttachmentUnequipped)` veto unless host `IsDying` (Syrneth Hand `_01204`). If text names The Locker, also veto `EventCardSentToLocker`. **WHY dying exception:** blocking unequip on host death softlocks `unEquipAllAttachments` → destroy. See Pattern B "Permanence". |
| **"After a \<Trait\> equips this card"** / **"After a Hunter or Berserker equips this card • …"** | Pattern D — **Reaction trigger trait gate**, NOT Pattern A. Anyone may equip; the Reaction only offers when the host has the listed trait(s). Do **not** implement `canAttachTo` / `eventCheck(Equipping)` unless text also says "May only equip…". See Pattern D / `_04016`. |
| **"May only equip to an opposing character"** / **`CanEquipToOpponents`** | Pattern A + set `$this->CanEquipToOpponents = true`. HD Equip sets `CHOSEN_PERFORMER` to the **target** (including City opponents). **"Opposing"** = different controller **and** same **City** location (not Home — shared `LOCATION_PLAYER_HOME`). See Pattern A / `_01021` / `_03066`. |
| **"... less [Stat] than your performer"** (with opponent-equip) | Pattern A — BGA has no separate performer picker. Resolve as: you control a character at the target's location with greater `Modified*` than the target. See Pattern A / `_03066`. |
| **"...and they gain Trait"** | Pattern B — passive trait grant. Pair `EventAttachmentEquipped` (addTrait) with `EventAttachmentUnequipped` (removeTrait). |
| **"(If they lose their Weapon, destroy this card.)"** | Pattern B' — conditional auto-destroy. Watch `EventAttachmentUnequipped` on the *other* attachment and queue unequip + discard for self. See `_01050`. |
| **"Opponent's abilities cannot …"** / **"Equipped character cannot move"** / while-equipped lasting restriction (not duel-scoped) | Pattern B'' — **while-equipped condition**. Stamp `Game::*_CONDITION` on equip, clear on unequip; enforce in `Character::eventCheck` (not Attachment-only). Scope the gate to printed text (Home-only + opponent-ability vs all moves). See Pattern B / `_03065` (Lodestone) / `_03066` (Shackles). |
| **"When the equipped character gambles, reveal an additional card"** (no "while …" condition) | Pattern B''' gamble half only — always-on `getNumberOfGambleCardsToReveal` (Gallegos `_01101` / `_04017`). **Not** a Gambling Technique. A separate `<b>Technique:</b>` on the same card is still a normal Technique unless the keyword literally says Gambling. |
| **"During a duel, while …"** / **"gains +N [Stat]"** (conditional) / **"reveals an additional card when they gamble"** (conditional) | Pattern B''' — **duel-scoped conditional**. Do **not** use constructor `*Modifier`. Stat: Benci-style applied flag + `createCharacter*ModifiedEvent`; recompute on DuelStarted / Wounded / Healed / Swapped / Equipped; clear on DuelEnd / Unequipped. Gamble +1: override `getNumberOfGambleCardsToReveal` with the **same** condition (`_04006`). No Action/Reaction class unless a keyword is also printed. See Pattern B. |
| **`<b>Forced:</b>`** — auto-triggers, no choice | Override `handleEvent` directly. No Action/Reaction class. See `_01021` (wound on en garde), `_03066` (destroy at end of High Drama via `EventHighDramaPhaseEnd`), `_05TimebombFlipped` (adversary combat-card −1 Parry), `_05Clap` (leave play → hand). |
| **`<b>Forced:</b> At the end of High Drama • Destroy this attachment`** | `EventHighDramaPhaseEnd` + `isAttached()` → notify → unequip → `createAttachmentDiscardedFromPlayEvent(..., asEffect=true)`. Trigger mirror `_01025_Burden`; destroy chain mirror `_01153` / `_01050`. Unequip clears any while-equipped condition. |
| **`<b>Forced:</b> When the equipped character's adversary announces a combat card • it has -N[Parry]`** | Always-on while attached. Apply on `EventDuelCalculateCombatCardStats` when `$event->adversaryId == $this->AttachedToId` via `$event->removeParry(N)` (allows negatives — later +Parry must net). Maneuver-column duel note (Combat Card column stores ids only); skip when `dashedParry`. **Not** `EventCombatCardAnnounced` (BoyBand Reaction picker). **Not** deferred next-round arm (`Technique_01204`). See Pattern B "Forced adversary combat-card −Parry" / `_05TimebombFlipped`. |
| **"When the equipped character would leave play, return this card to your hand"** | Pattern B — **leave-play → hand** (Forced, often unkeyworded). Do **not** `eventCheck`-veto discard (orphans). Do **not** redirect on every unequip+discard (type-limit / steal / destroy-attachment). Two-path: stash host on `EventAttachmentUnequipped`; if host `IsDying` redirect on following `EventCardDiscardedFromPlay`; else wait for `EventCharacterDestroyed` / `EventCardSentToLocker` matching stash. Steal-to-hand staging: remove-from-discard + `createCardAddedToHandEvent(OwnerId)`. Clear stash on dusk. See Pattern B / `_05Clap`. |
| **`<b>Action:</b>` or `<b>City Action:</b>`** | Pattern C — `AttachmentAction` (no `AttachmentCityAction` base). City → `cardInCity` gate. Immediate resolve (no picker): `_03065`. Engage-this-card / choose-location move: `_03055`. **"Sink this card"** cost: unequip → removeFromPlay → faction-deck bottom (`Technique_02055` / `Action_03065`). Two printed Actions → `Action_NNNNNa` / `Action_NNNNNb` + separate GameStates when filters/effects differ (`_04036`). |
| **`<i>Covert</i> - …`** passive (no keyword) — e.g. "Covert - the equipped character reveals an additional card when they gamble" | Pattern B + **Covert uncontrolled gate**, passive form. Same `getNumberOfGambleCardsToReveal` override as Gallegos `_01101`, plus `$theah->cardInCity($actor)` and `!getCityLocation($actor->Location)->isControlled()` **inside the override** (evaluated at gamble time; no flag, no event). Home never qualifies. No Action/Reaction class. See Pattern B "Covert passive" / `_05Robin`. |
| **`<b>Technique:</b> If your combat card is a <Trait> or <Trait> card • +N [Thrust]`** (no engage, not Gambling) | Pattern E + **combat-card trait availability gate**. The "If …" is *before* the bullet, so it gates `isAvailableToPlayer`: `IN_DUEL` + actor == owning character + one of `getCombatCardsForCurrentRound()` controlled by the owner's player has the trait. Own class (not `Technique_PlusOneThrust` + `setId` — that has no combat-card gate). No engage. See Pattern E "If your combat card is…" / `Technique_05Robin` / `Technique_03050`. |
| **`<b>Covert Action:</b>`** | Pattern C + **Covert uncontrolled gate**. Covert abilities only at City locations that are **not controlled** (`!$cityLocation->isControlled()`), even when Reminder text is omitted — "Covert Action" is still Covert (Valeri parenthetical / create-character Overcoat). Still `extends AttachmentAction` (no Covert base). Pair with printed engage / effect shape. See Pattern C / `_05Forsythe` (engage + adjacent Renown) and create-character `Action_05Overcoat` (Character-hosted pressure → claim-or-move). |
| **`<b>Covert Technique:</b>`** | Pattern E + **Covert uncontrolled gate** on the equipped host (`cardInCity` + `!isControlled()`). Still `extends Technique`. Pair with printed effect (unequip-to-deck + adversary discard = `_05Pocketknife`; wound self • wound adversary = `_05Clap`; +1 Parry = Character `Technique_05Corncob`). Duel-only when the effect names "adversary" in a way that needs a duel round. See Pattern E "Covert Technique". |
| **"Wound the equipped character • Wound the adversary"** (Covert/Technique) | Pattern E — cost left of • = self-wound first on `EventResolveTechnique`; effect = adversary via `getDuelRoundOpponent()` (skip if null, L→R). `createCharacterBeingWoundedEvent` with attachment `sourceId`. No survivability gate (Daniella `03013`). No GameState. Covert + `IN_DUEL` when adversary needs a duel round. See `Technique_05Clap`. |
| **"Move a Renown from this location to another City location"** | Pattern C + **renown relocate out** — source is the host's location (not a source picker). Dest = other City slots. `Moving` + `Removed` + `Added(..., isMove=true)` with one `batchId`. Gate current `Renown > 0`. Do **not** copy `Action_01007`'s "pick the from-location" UI. See `_04036` / `Action_04036a`. |
| **"Move an adjacent Renown to this location"** | Pattern C + **renown relocate in** — **inverted** from Ciphered Tome a. Dest is fixed (`$owner->Location`); picker is adjacent City sources with `Renown > 0` (`getAdjacentCityLocations(..., false)`). Same `_04034` batch. Do **not** copy `Action_04036a`'s dest-picker. See `_05Forsythe` / Guillén `Action_01064` / Overcoat renown half. |
| **"Move … to another location with more Renown"** | Pattern C choose-location. Dest filter is **strictly greater** `$location->Renown` than the host's current slot. Home has **no Renown track** (treated as 0) so it never qualifies — omit Home even if the text is not City-only; JS stays city-only (`04cd01`), not Home-capable `03055`. See `Action_04036b`. |
| **`<b>Reaction:</b>` or `<b>City Reaction:</b>`** | Pattern D — `AttachmentReaction`. Implement `IHasReactions`, `use ReactionTrait`, create `reactions/Reaction_NNNNN.php`. |
| **`<b>Covert Reaction:</b>`** | Pattern D + **Covert uncontrolled gate** on the equipped host (`cardInCity` + `!isControlled()`). Still `AttachmentReaction`. Pair with the printed trigger (move / pressure / …). Reminder may be omitted — keyword still Covert. See Pattern D / `_05Wardog` / Seadog. |
| **"When the equipped character is targeted, destroy this card • Cancel the effects"** | Pattern D + **cancel-on-targeted** + Covert. Cancel-first on `EventCharacterTargeted` (host only) + `EventChallengeIssued` defender fallback (hub-exit challenges skip CharacterTargeted). Opposing initiator gate (UL). Cost = destroy this card (unequip + `createAttachmentDiscardedFromPlayEvent` asEffect) — **not** wealth / `ICancelReaction`. `HIGH_PRIORITY` stack; Pass re-queues + `skipNextEvent` + `declinedBatchId`. `CHALLENGE_CANCELLED` only for in-flight challenge target pick (UL clearEvents). See Pattern D / `_05Terraria` / UL `Reaction_01032`. |
| **"After an enemy moves to an adjacent City location • Wound them"** | Pattern D + **enemy adjacent arrival** — `EventCardMoved`; different controller; `toLocation` adjacent City to host. **No** `fromLocation == host` gate ("enemy" ≠ "opposing"). Covert gate on host. No engage unless printed. See `_05Wardog` a / contrast Kaiser `_03019`. |
| **"When a pressure occurs at an adjacent City location • Add +1 to your total"** | Pattern D + **Loyal-flag +1** — `EventPressureOccuring` + adjacent City to host; Covert gate on host; on accept `setGlobalFlag(WARDOG_PRESSURE_TYPE)` + player id; `pressureLocation` applies +1. Not a standing aura (Valeri/Orel). No "you must initiate" gate unless printed. See `_05Wardog` b / Loyal `_03035` / Meeting `_04035`. |
| **"Cancel … Maneuver/Technique unless they discard"** / **"would resolve a Maneuver or Technique"** | Pattern D + **cancel-unless-discard** — listen `EventTechniqueActivated` / `EventManeuverActivated` (not `EventResolve*`), cancel-first on Engage, adversary discard restores. See `_03044`. |
| **"wound the equipped character • Cancel the effects"** (adversary Maneuver/Technique) | Pattern D + **hard cancel with wound cost** — same Activated / adversary-id / `HIGH_PRIORITY` / `delete*Events` as `01047`/`01146b`; cost = wound host (`createCharacterBeingWoundedEvent`, attachment `sourceId`) before cancel. No engage. No "unless discard". See `_05Snek` / Pattern D. |
| **"When a pressure … would succeed by one or fewer"** / **"succeeds with a difference of 1 or less • … fails instead"** / **"at this location"** (pressure fail) | Pattern D + **pressure-fail** — `EventLocationPressured` (`success` + `difference <= 1`); `"at this location"` → `$event->location == owningCharacter->Location`; engage cost → apply fail in `performReaction` (not Risk pay / `ICancelReaction`). `deletePressureResultEvents` + `createLocationPressureResultEvent(..., success=false)`. `HIGH_PRIORITY` offer. Mirror Objection `Reaction_01027` (Risk) → attachment `Reaction_04026`. Do **not** copy Objection's wealth-pay / `EventRiskReactionTriggered` path. |
| **"When an opponent's ability would wound the equipped character"** / **"Ignore that wound"** / **"(The wound is not taken.)"** | Pattern D + **ignore-wound** — cancel-first on `EventCharacterBeingWounded`; clone + re-queue on Pass (`skipNextEvent`); Ignore + engage clears the clone (wound never applied). Opponent-ability gate: non-empty `abilityId` + `getAbilityById` + ability owner `ControllerId !=` attachment controller. Target = equipped character only. Engage cost (not wealth pay). Mirror Cascade `Reaction_02059` (Risk) → attachment `Reaction_04053`. Do **not** copy Cascade's hand / `EventRiskReactionTriggered` pay path. No `HIGH_PRIORITY` needed (wound canceled immediately). See Pattern D. |
| **"When the equipped performer issues a challenge, wound them • Wound target opposing character"** | Pattern D + **issue-challenge self+opposing wound**. Trigger `EventChallengeIssued` with `challengerId == owningCharacter->Id` — **not** Stiletto `_01022` ("challenge at this location"). Wound target = **any** opposing character at the performer's location (not locked to the challenge defender — bystander still choosable). PTv0.4.3 dropped the Combat filter — do not re-add `ModifiedCombat >= performer`. Offer only when ≥1 opposing at location. Sniper `wound-{id}` buttons; recompute list at button/perform time via `getOpposingCharactersAtLocation`; stash `PerformerId` only. No engage unless printed. Wound order: performer then chosen target. CAD free co-printed `Technique: +1 [Riposte]` → own plain-string class (not `PlusOneRiposte` + `setId` — translate wrappers). See Pattern D / `_05Excalibur`. |
| **`<b>Offhand</b>`** | Set `$this->OffHand = true` in the constructor. No further ability class. |
| **`<b>Technique:</b>`** | Pattern E — `Technique`. Implement `IHasTechniques`, `use TechniqueTrait`, create `techniques/Technique_NNNNN.php`. Used during duels — `Thrust`/`Parry` modifiers are common. |
| **`<b>Gambling Technique:</b>`** / **`<b>Gambling Maneuver:</b>`** | Pattern E + **Gambling gate** — NOT a trait gate. Always gate **both** `Game::IN_DUEL` and `Game::DUEL_GAMBLED` (actor gambled this round). See Pattern E and `_03043` / `Technique_03002` / `Maneuver_03008` / `_03064` / `_04016` / `_04055` / `_05Pocketknife`. |
| **"Put a card from your dueling line into your hand"** | Pattern E Maneuver picker — `LOCATION_DUELING_LINE` for controller; `createCardAddedToHandEvent`; button-per-card JS (`02043b` shape) or chooseList. Empty line → notify + skip (checklist 9). Combat cards come from hand → line, so Maneuver usually fires while the card itself is on the line (not equipped). See `_05Pocketknife`. |
| **"Unequip this card and put it on top of your deck"** | Pattern E Technique — Dame/Lodestone sink chain (`unequip` → `removeFromPlay` → `createCardAddedToFactionDeckEvent(OwnerId, id, onTop=true)`). Contrast sink-to-bottom (`onTop=false`). See `_05Pocketknife` / `Technique_02055`. |
| **`<b>Gambling Technique:</b> +N [Parry]`** / **"+N [Thrust]"** / **"+N [Riposte]"** (no engage) | Pattern E + Gambling gate + Calculate `+= N`. **Do not** `new Technique_PlusOneParry()` / `PlusOneThrust` / `PlusOneRiposte` + `setId` — those only gate `IN_DUEL`, so the ability would offer every duel round without gambling. Own class (`Technique_04055b`). `setId` on PlusOne* is only for plain non-Gambling free Techniques (Sabre `_04054` Thrust / Pavel `_01120`). |
| **"Engage this card • +N [Thrust]"** / **"Engage this card • +N [Parry]"** / **"Engage this card • +N [Riposte]"** (no Gambling keyword) | Pattern E — gate `! $attachment->Engaged` + actor identity; engage on Resolve; `EventDuelCalculateTechniqueValues` `thrust += N` / `parry += N` / `riposte += N`. Mirror `Technique_04017` (Thrust) / `Technique_04026` / `Technique_04055a` (Parry) / `Technique_04054b` (Riposte) / `Technique_03018`. Do **not** add `DUEL_GAMBLED` just because the card also has a Gambling Technique or a passive gamble-reveal clause — keep gates per printed keyword. |
| **"If your participant is a \<Trait\> or \<Trait\>, …"** (inside Technique/Action text) | **Resolve-time effect gate**, NOT availability and NOT Pattern A. Pay costs / apply unconditional halves first; only the "If …" clause is trait-gated. See Pattern E / `_04017` (Academic **or** Hunter → adversary discards). |
| **"the adversary discards a card"** (Technique) | Pattern E + **adversary hand picker** — Maya `Technique_01093` / Íñigo `Technique_03039` / `_04017`. `createTechniqueTransitionEvent($adversary->ControllerId, $attachment->Id, …)` when hand non-empty; empty hand → notify + skip (checklist 9). Attachment-hosted `sourceId` = attachment. |
| **"At the end of your round, each participant gains a threat"** | Pattern E + **deferred EndOfRound** — `IsActive` on `EventResolveTechnique`; on `EventDuelEndOfRound` when `actorId == owningCharacter->Id`, queue `createThreatModifiedEvent(1, 1)`. Clear `IsActive` on fire / `EventTechniqueCanceled` / `EventDuelEnd`. No GameState. See Pattern E / `_04016` / `Reaction_02039` (threat factory sibling). |
| **"Engage this card • … for the remainder of the duel"** / **"-1 [Stat], cannot be swapped, cannot move"** | Pattern E + **remainder-of-duel condition** — stamp a `Game::*_CONDITION` on the affected character; enforce move/swap via condition checks; clear on `EventDuelEnd` / `*Canceled`. See Pattern E subsection and `_03064` (Harpoon). |
| **`<b>Maneuver:</b>`** | Pattern E' — `Maneuver`. Implement `IHasManeuvers`, `use ManeuverTrait`, create `maneuvers/Maneuver_NNNNN.php`. |
| **`<b>Sorcerer Action:</b>` / `<b>Sorcerer Reaction:</b>` / `<b>Sorcerer City Reaction:</b>`** | The Action / Reaction class additionally `implements ISorcererAbility` and emits `createSorcererAbilityStartEvent()` + `createSorcererAbilityPlayedEvent()` (pre-commit hook enforces both literal calls). Often combined with a trait gate ("Strega" performer restriction). |
| **`<b>Strega Reaction:</b>`** / **`<b>Diplomat Action:</b>`** / **`<b>Musketeer …:</b>`** / etc. | Trait-prefixed keywords are **performer-trait gates**, NOT Sorcerer abilities. The chosen performer (= attached character) must have that trait. Enforce via `$performer->hasTrait("Strega")`. Do NOT `implement ISorcererAbility` unless the literal word "Sorcerer" is also there. (Memory feedback.) |

A single attachment commonly combines several — `_01075` mixes an equip restriction, a passive trait grant, AND a City Action. `_03007` mixes an equip restriction with a Sorcerer City Reaction. `_03043` mixes a passive trait grant with a Gambling Technique. `_03064` is a single Gambling Technique that stamps a remainder-of-duel condition (no equip restriction). `_03065` mixes a while-equipped condition restriction (B'') with an immediate-resolve sink + move-Home City Action (C). `_03066` mixes opponent-equip + performer-Finesse gate (A), while-equipped cannot-move (B''), and Forced end-of-HD destroy. `_04006` mixes multi-trait equip (A) with duel-scoped wounded-adversary +1 Finesse **and** +1 gamble reveal (B''') — no keyword ability class. `_04016` (Drachenblut) mixes a self-equip heal Reaction (Hunter/Berserker trigger gate, not equip restriction) with a Gambling Technique that defers +1/+1 threat to EndOfRound. `_04017` (Jägerarmbrust) mixes always-on gamble +1 reveal (B''', Gallegos) with a **normal** Technique (engage + +1 Thrust + Resolve-time Academic/Hunter adversary discard) — passive gamble text does **not** make the Technique a Gambling Technique. `_04026` (Pompon) mixes Diplomat equip (A) with a pressure-fail AttachmentReaction (Objection `_01027` adapted to engage cost + location gate) and a normal engage +1 Parry Technique — no GameState. `_04036` (Ciphered Tome) mixes Academic equip (A) with two City Actions (`Action_04036a` renown relocate + `Action_04036b` move-to-more-Renown). Both cost "Engage this card" (using one disables the other that turn). Separate HD GameStates — dest filters and resolve differ. No cross-talk. `_04053` (Leather Spaulders) mixes Finesse-threshold equip (A) with an ignore-wound AttachmentReaction (Cascade `_02059` adapted to engage cost) — no GameState. `_04054` (Sabre) mixes free `Technique_PlusOneThrust` (`setId`) with engage +1 Riposte (`Technique_04054b`). `_04055` (Sturdy Shield) mixes Offhand + Combat-threshold equip (A) with engage +1 Parry (`Technique_04055a`) and Gambling +1 Parry (`Technique_04055b`) — separate classes; do not put `DUEL_GAMBLED` on the engage half or reuse `Technique_PlusOneParry` for the Gambling half. `_05Forsythe` (Syrneth Morosometer, CAD) mixes Academic equip (A) with a **Covert Action** that engages this card and moves adjacent Renown here — uncontrolled City gate + from-adjacent picker (inverted from `Action_04036a`); no pressure/claim (contrast Character `Action_05Overcoat`). `_05Robin` (Rogue's Cowl, CAD) mixes a **passive Covert** gamble +1 reveal (B + uncontrolled gate inside `getNumberOfGambleCardsToReveal`) with a free Technique gated on "your combat card is a Flourish or Stealth card" (E) — no equip restriction, no GameState, no JS. `_05TimebombFlipped` (The Porcelain Heart, CAD B-side) mixes Leader-force equip (A redirect, Object of Wonder), permanence (`canBeMoved` + unequip dying-host + locker veto), and Forced adversary combat-card −1 Parry — no Action/Reaction/Technique class; Character→Attachment flip lives on A-side `_05Timebomb` (create-character). `_05Excalibur` (Dietrich Blade, CAD) mixes an issue-challenge AttachmentReaction (self-wound + pick any Combat-gated opposing at location — not Stiletto location-challenge, not defender-only) with a free +1 Riposte Technique (own CAD plain-string class); no equip restriction, no engage, no GameState. `_05Wardog` (Smuggled Long Rifle, CAD) mixes two Covert Reactions — enemy adjacent arrival wound (`Reaction_05Wardoga`, no Kaiser fromLocation gate) and Loyal-flag adjacent pressure +1 (`Reaction_05Wardogb` / `WARDOG_PRESSURE_TYPE`); Covert uncontrolled gate on host for both; no equip restriction / engage / GameState. `_05Pocketknife` (El Estoque Oculto, CAD) mixes a **Covert Technique** (unequip→top of deck + Maya adversary discard) with a **Gambling Maneuver** (wound + dueling-line→hand); Technique needs equipped/Covert, Maneuver fires from combat-card-in-line — no cross-talk; state ids avoid CardNumber-24 collision. `_05Clap` (Gutter Cutter, CAD) mixes Forced **leave-play → hand** (two-path stash: IsDying discard redirect + Destroy/Locker; not attachment-only discard) with a **Covert Technique** wound-self • wound-adversary on Resolve (no GameState).


## Finish (short)

1. Walk each printed Text clause to exactly one pattern (see shape table).
2. Match constructor fields / Traits / CardNumber to the printed card.
3. Put abilities in the correct subdirectory files; wire states + JS when needed - see companions.
4. Satisfy pre-commit literals; run `php -l` on touched PHP.
5. FactionAttachment: initializeFaction, WealthCost, always set Riposte (pre-commit).

**Deep checklist:** [checklist.md](checklist.md)
