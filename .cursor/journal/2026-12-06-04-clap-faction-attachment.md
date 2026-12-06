# _05Clap (Gutter Cutter) Faction Attachment

## What

Finished CAD prototype `_05Clap` / Technique_05Clap. Plain strings (no clienttranslate). Regression `Card_05Clap_Test` (7 cases) green.

## Text → patterns

1. **"When the equipped character would leave play, return this card to your hand."** — Forced on the attachment class (no Action/Reaction keyword). Novel in the codebase — no prior attachment does this exact redirect.
2. **`<b>Covert Technique:</b> Wound the equipped character • Wound the adversary.`** — Pattern E Covert Technique. Cost left of • = self-wound; effect = adversary wound.

## Leave-play → hand (WHY this shape)

`Character::unEquipAllAttachments` always queues Unequipped + DiscardedFromPlay. Vetoing discard orphans the card. Steal-to-hand (`Action_04029` / `Maneuver_01113`) is the mirror: discard → remove-from-discard → add-to-hand.

**Gate problem:** plain "on any unequip+discard" would also fire for type-limit / destroy-attachment / steal staging. Text is specifically when the *character* leaves play.

**Two-path stash:**
- On `EventAttachmentUnequipped` for self: stash `leavePlayHostId`. If host `IsDying` (death-by-wounds / EventHub over-wound), also arm `returnOnNextDiscard` and redirect on the following `EventCardDiscardedFromPlay`.
- Non-dying leave-play (NameGate, ability destroy, crew-cap Locker, Deal-with-the-Devil) never sets `IsDying` before unequip — those fire `EventCharacterDestroyed` or `EventCardSentToLocker` *after* unequip+discard are queued. Listen for those with matching `leavePlayHostId` and then remove+addToHand.
- Attachment-only discard: stash remains, no Destroy/Locker → no return. Cleared on dusk.

**Not covered (edge):** Retainer/Steward `placeOutOfPlay` → Purgatory without Destroy/Locker. Acceptable for prototype; document if Rules care.

**OwnerId** for hand/discard — matches `createAttachmentDiscardedFromPlayEvent` faction routing.

## Covert Technique (WHY)

Mirrored `Technique_05Pocketknife` availability: `IN_DUEL` + attached + actor == host + `cardInCity` + `!isControlled()`. IN_DUEL required because adversary wound needs `getDuelRoundOpponent()` (challenge path out of scope).

Resolve on `EventResolveTechnique` (no stat mod → no CalculateValues): self-wound then adversary wound via `createCharacterBeingWoundedEvent`, `sourceId` = attachment. Daniella `Technique_03013` for self-wound-as-cost; no survivability gate. Skip adversary if null (L→R). No GameState/JS.

## Constructor

WealthCost 0 / Riposte 1 / DashedParry / Thrust 3 from art. Traits Weapon/Melee/Dagger (Dagger already in TraitNames). CardNumber 8 left as stub (named CAD file, not CAD-12 print id).

## Alternatives rejected

- **eventCheck veto discard:** orphans card; unequip must still clear Attachments[].
- **IsDying-only:** misses NameGate / ability destroy / crew-cap / Deal.
- **Redirect on every discard after unequip:** wrong for attachment-only leaves.

## Skill update (same day)

Folded into `create-faction-attachment`:
- SKILL shape table + description triggers + compose sentence
- pattern-b "Forced leave-play → return to hand" (two-path stash WHYs, steal staging, permanence contrast)
- pattern-e Covert Technique "Wound equipped • Wound adversary"
- references / checklist 4c3+21n / compose / helpers factories / wiring bullets

WHY capture now: first leave-play→hand attachment; easy to regress into IsDying-only or discard-veto.
