# Monsignor Bascalle (_05Monsignor) implementation

## Ask
Finish `_05Monsignor` from Text. Test class — no `clienttranslate` / `_()` on translatable strings.

## Printed text → patterns
1. **Passive:** Opposing characters' [Influence] cannot exceed their base [Influence]. → Pattern A (variable Influence cap)
2. **Covert Action:** Target an enemy Sorcerer, Academic, or Zealot • Move them to this location. → Pattern C

## Design notes / WHY
### Influence cap (not flat −1)
Giacinto/Seadog stamp a fixed −1 with `hasCondition` early-return. Monsignor must clamp `ModifiedInfluence` to printed `Influence` for opposing (= co-located enemy) characters. Track `$CappedAmounts[id => amount]` so leaving restores the exact excess.

**Optimistic ModifiedInfluence write:** after queuing InfluenceModified, also set `ModifiedInfluence = NewInfluence` immediately. WHY: the invariant `true = Modified + CappedAmounts` only holds after hub flush; without the write, a second sync (or test `takeQueuedEvents`) treats the still-high chip as fresh excess on top of the pending stamp and double-caps.

**Re-sync hooks:** `EventCharacterInfluenceModified` (skip own inject Reason) + `EventAttachmentEquipped`/`Unequipped` — addAttachment mutates Influence without emitting InfluenceModified (Dandy Crystal Eye trap).

Home empty; Destroy+Locker clear; Silence blank/unblank.

### Covert Action
- **enemy** = different controller (Wardog), not co-located opposing. Exclude already-at-this-location.
- Trait OR: Sorcerer / Academic / Zealot. Home enemies legal (no city-only gate on target).
- Covert = `cardInCity` + uncontrolled (recheck at resolve).
- No Engage → Back legal.
- Target before `•` → gate availability; CharacterTargeted then move on survive.

### State ID collision
CardNumber 5 shares with Forsythe (`405005`). Sit past: `HIGH_DRAMA_PLAYER_TURN_05MONSIGNOR = 405051`.

## Shipped
- `_05Monsignor` Influence-cap passive + `Action_05Monsignor` Covert pull
- State `State_highDramaPhase05Monsignor` + EVENTS `"05Monsignor"` + JS Entering/Leaving/UpdateActionButtons
- `MONSIGNOR_INFLUENCE_CAP_CONDITION` in Game / FakeGame / seventhseacityoffivesails.js + Notifications
- Regression: `Card_05Monsignor_Test` / `Action_05Monsignor_Test` — 8 pass
- Skill: SKILL shape rows + pattern-a section + references + checklist 89a2 / 103 Monsignor note

## Unfinished
None for this card.
