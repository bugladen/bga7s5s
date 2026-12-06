> Part of **create-faction-attachment**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## When the attachment carries multiple shapes

Combine the interfaces:

```php
class _NNNNN extends FactionAttachment implements IHasActions, IHasReactions, IHasTechniques
{
    use ActionTrait;
    use ReactionTrait;
    use TechniqueTrait;

    public function __construct()
    {
        parent::__construct();
        // ...
        $this->Actions    = [new Action_NNNNN()]; // or Action_NNNNNa + Action_NNNNNb
        $this->Reactions  = [new Reaction_NNNNN()];
        $this->Techniques = [new Technique_NNNNN()];
    }
}
```

The framework hydrates each ability separately. No cross-talk needed between them inside the card class.

**Condition + Action on the same card:** `_03065` (Lodestone) stamps a while-equipped condition in the attachment's `handleEvent` (B'') and hosts `Action_03065` for the City Action (C). The Action does not re-implement the restriction — `Character::eventCheck` does. When the City Action sinks self, unequip clears the condition before the (own-ability) move Home fires; that ordering is intentional.

**Opponent-equip + condition + Forced destroy:** `_03066` (Shackles) combines Pattern A (`CanEquipToOpponents` + Finesse-vs-ally gate), Pattern B'' (`SHACKLES_CONDITION` cannot-move), and Forced `EventHighDramaPhaseEnd` destroy. No Action/Reaction class — all on the attachment `handleEvent` / `eventCheck`. Forced unequip clears the condition.

**Multi-trait equip + duel-scoped conditional (no keyword class):** `_04006` (Assassin's Garb) combines Pattern A (Duelist **or** Spy **or** Assassin) with Pattern B''' (+1 Finesse flag + `getNumberOfGambleCardsToReveal` under the same wounded-adversary gate). Both B''' halves live on the attachment `handleEvent` / override — do not split into a Technique just because the effect is duel-related.

**Self-equip Reaction + Gambling EndOfRound Technique (no equip restriction):** `_04016` (Drachenblut) hosts `Reaction_04016` (Hunter/Berserker trigger on `EventAttachmentEquipped` for self — trait gate is *not* Pattern A) and `Technique_04016` (Gambling + deferred `createThreatModifiedEvent(1, 1)`). No cross-talk between the two ability classes.

**Always-on gamble + normal Technique (Resolve-time trait clause):** `_04017` (Jägerarmbrust) overrides `getNumberOfGambleCardsToReveal` on the attachment (B''') and hosts `Technique_04017` (engage + +1 Thrust + Academic/Hunter adversary discard). The Technique is **not** Gambling — do not conflate the passive gamble paragraph with the Technique keyword. The Academic/Hunter check is Resolve-only so non-matching hosts still get engage/Thrust.

**Diplomat equip + pressure-fail Reaction + engage +1 Parry Technique:** `_04026` (Pompon) hosts Pattern A Diplomat dual-gate, `Reaction_04026` (Objection pressure math + engage cost + "at this location"), and `Technique_04026` (engage + Parry — same availability as `04017` engage half, no picker). No cross-talk; no GameState.

**Academic equip + two City Actions:** `_04036` (Ciphered Tome) hosts Pattern A Academic dual-gate, `Action_04036a` (renown relocate from host location — dest picker, `_04034` batch), and `Action_04036b` (move performer to a slot with strictly more Renown). No cross-talk. Separate GameStates because dest filters and resolve differ. Both "Engage this card" — `$attachment->Engaged` is the only shared gate. Home omitted on b: no Renown track, filter cannot match.

**Passive Covert gamble +1 + combat-card-trait Technique (no equip restriction):** `_05Robin` — attachment class holds the Covert-gated `getNumberOfGambleCardsToReveal` override (Pattern B) and registers `Technique_05Robin` (Pattern E, availability gate on `getCombatCardsForCurrentRound()` traits). The two halves are independent — the Covert gate must **not** leak into the Technique, and the Technique's duel/combat-card gate must not leak into the gamble override. No GameState / JS.

**Academic equip + Covert Action (adjacent Renown in):** `_05Forsythe` (Syrneth Morosometer) hosts Pattern A Academic dual-gate and `Action_05Forsythe` — Covert uncontrolled gate + Engage this card on resolve + from-adjacent Renown picker to host location. Direction inverted from `Action_04036a`. No pressure/claim (unlike Character Overcoat). Prototype CAD plain strings; one HD GameState.

**Leader-force + permanence + Forced −Parry (no ability class):** `_05TimebombFlipped` (Porcelain Heart) combines Pattern A Leader redirect (`getRequiredAttachTargetId`, no `canAttachTo`), Pattern B permanence (`canBeMoved` + unequip dying-host + locker veto), and Forced adversary combat-card −1 Parry on Calculate. All on the attachment `eventCheck` / `handleEvent`. Flip-from-Character is A-side create-character work — do not reimplement destroy→flip on the B-side.

**Issue-challenge Reaction + free +1 Riposte (no equip restriction):** `_05Excalibur` (Dietrich Blade) hosts `Reaction_05Excalibur` (Pattern D — equipped performer issues challenge; self-wound + opposing picker at location, not Stiletto / not defender-only / not Combat-gated after PTv0.4.3) and `Technique_05Excalibur` (Pattern E free +1 Riposte, CAD plain strings). No cross-talk; no engage; no GameState.

**Two Covert Reactions (enemy adjacent wound + adjacent pressure +1):** `_05Wardog` (Smuggled Long Rifle) hosts `Reaction_05Wardoga` (`EventCardMoved` enemy → adjacent City → wound; **no** Kaiser `fromLocation` gate — "enemy" ≠ "opposing") and `Reaction_05Wardogb` (`EventPressureOccuring` at adjacent City → Loyal-style `WARDOG_PRESSURE_TYPE` +1). Both gate Covert on host uncontrolled City. Independent `Used` per reaction. No engage / GameState / JS. Prototype CAD plain strings.

**Self Academic equip −1 + Covert cancel-on-targeted:** `_05Terraria` (Cloud Bottle) overrides `getEquipDiscount` on the attachment (gate `$attachment->Id == $this->Id` + `!$this->isAttached()`) and hosts `Reaction_05Terraria` — Covert + UL cancel-first on CharacterTargeted / ChallengeIssued defender; destroy cost (not wealth). No cross-talk; no GameState.

**Covert Technique + Gambling Maneuver:** `_05Pocketknife` hosts `Technique_05Pocketknife` (Covert uncontrolled + equipped + IN_DUEL; Dame sink `onTop=true`; Maya discard) and `Maneuver_05Pocketknife` (Gambling; Henry wound; dueling-line→hand). No cross-talk — Technique requires equipped host; Maneuver is combat-card-in-line. Prototype CAD plain strings; state ids `52105242` / `52505242`.

**Leave-play → hand + Covert dual-wound Technique:** `_05Clap` (Gutter Cutter) hosts Forced leave-play redirect on the attachment class (Pattern B two-path stash — IsDying discard vs Destroy/Locker; not attachment-only discard) and `Technique_05Clap` (Covert + IN_DUEL; Resolve self-wound then adversary). No cross-talk; Technique does not touch leave-play flags. No GameState / JS. Prototype CAD plain strings.

**Finesse-threshold equip + ignore-wound Reaction:** `_04053` (Leather Spaulders) hosts Pattern A `ModifiedFinesse >= 2` dual-gate and `Reaction_04053` (Cascade ignore-wound gates + engage cost). No Technique/Action; no GameState. Same Risk→Attachment cost swap shape as Pompon vs Objection.

**Two Techniques (free PlusOne* + engage +stat):** `_04054` (Sabre) hosts `Technique_PlusOneThrust` with `setId('Technique_04054a')` and `Technique_04054b` (engage +1 Riposte, Pompon availability/Resolve, Calculate `riposte += 1`). No equip restriction. `setId` only works because PlusOneThrust already has the right (non-Gambling) gates.

**Offhand + Combat-threshold + engage Parry + Gambling Parry:** `_04055` (Sturdy Shield) sets `OffHand = true`, Pattern A `ModifiedCombat >= 2`, `Technique_04055a` (Pompon engage +1 Parry), and `Technique_04055b` (Gambling +1 Parry). No cross-talk beyond both being Techniques on the same attachment. **Footgun:** do not reuse `Technique_PlusOneParry` for b — missing `DUEL_GAMBLED`. Do not put the gamble gate on a. Added `Shield` to TraitNames.
