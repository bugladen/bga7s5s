# Il Ragno (_05Bogeyman) implementation

## Ask
Finish `_05Bogeyman` from Text. Test class — no `clienttranslate` / `_()` on translatable strings.

## Printed text → patterns
1. **City Action:** Il Ragno issues a [Combat] challenge to target opposing wounded character. → Pattern F
2. **Technique:** If the adversary is wounded • +1 [Thrust] or +1 [Riposte]. → Pattern E choice (adversary-wounded cost → `IN_DUEL`)

## Engagement trichotomy
No Engage printed. Same seat as CAD Valeri / Sanjay / Keelhaul: **never engages** (case c). Mint `BOGEYMAN_CHALLENGE_TYPE` kept OFF `stIssueChallenge` auto-engage. Do **not** emit `createCardEngagedEvent`. Engaged Il Ragno remains eligible.

## Technique notes
- Adversary before `•` → duel-only (`IN_DUEL` + actor-is-owner + adversary `Wounds > 0`).
- Thrust/Riposte choice via `createTechniqueTransitionEvent` (Iago/Valeri CAD shape). Default `$UseThrust = false` → Riposte (zombie default).
- Hide Riposte when `currentRoundCombatCardsHaveDashedRiposte()` (EventHub zeroes it).
- No challenge Resolve Technique state — technique cannot fire outside duel.

## State IDs
- CardNumber 4 → `HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN = 405004`, `DUEL_CHOOSE_TECHNIQUE_05BOGEYMAN = 52105004`
- EVENTS: `"05Bogeyman"` + `"05Bogeyman_2"` → TECHNIQUE_AVAILABLE

## Shipped
- `_05Bogeyman` + `Action_05Bogeyman` (CharacterTargeted → BOGEYMAN_CHALLENGE_TYPE=38) + `Technique_05Bogeyman` (Thrust/Riposte choice; hide dashed Riposte)
- States + JS (Entering/Leaving/UpdateActionButtons) + Game/JS/FakeGame type constant
- Regression: `Action_05Bogeyman_Test` / `Technique_05Bogeyman_Test` — 11 pass

## Unfinished
None for this card.

## Skill update (same day)
Folded into create-character:
- SKILL shape: opposing-wounded never-engages City Action; adversary-wounded • Thrust/Riposte Technique; modern EventCharacterTargeted hub-exit note on Pattern F row
- pattern-f: EventCharacterTargeted hub-exit section; "Opposing wounded challenge"; Bogeyman in trichotomy (c) + Examples
- pattern-e: new "+1 Thrust or +1 Riposte (adversary wounded)" — skip challenge Resolve state WHY
- references + checklist 12/14/93b/103 (CardNumber 4 vs Henry Brute collision note)
