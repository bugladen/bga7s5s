# Adversary Technique inventory (challenge vs duel gate)

## Ask
Parent: inventory ALL Technique classes under `modules/php/cards/**/techniques/` whose ability text mentions "adversary" (Technique `$this->Name` AND owning card `$this->Text` Technique paragraph). Classify Group 1 (adversary left of cost·effect) vs Group 2; current `IN_DUEL` gate; Group 2 challenge support; recommend fixes.

## Rule (from Pattern E / journal 2026-09-18-01)
- **Group 1**: "adversary" in cost/condition before `•` (or "If … adversary … :" preface) → hard `IN_DUEL` in `isAvailableToPlayer`.
- **Group 2**: adversary only in effect after `•` / whole-line effect → do **not** hard-gate `IN_DUEL` solely for that word.
- **Gambling** always `IN_DUEL` + `DUEL_GAMBLED` regardless.
- Deferred "During the adversary's next round" **can** be challenge-activated (01193 / 02017 / 01186).
- Independent duel-only costs (combat-card Thrust/Riposte/Sorcery mins) still force duel even when Group 2.

## Scope method
- Grepped Technique Names + card `$this->Text` Technique paragraphs for adversary.
- Excluded: Reactions/Maneuvers that say adversary; Technique code vars without printed "adversary"; `_04050` (not a Technique class); `_01047` Technique line has no adversary (only Reaction does).

## Count
37 Technique classes (02026a+b counted separately).

## Highest-priority mismatches (Group 2 hard-`IN_DUEL` without independent duel cost)
| Id | Fix |
|---|---|
| `01101` | Allow challenge; arm deferred gamble-reveal cut with `adversaryId`/`CHOSEN_TARGET` like 01186. `-1 Parry` stays calc-only. |
| `03014` | Soft actor gate; wound on Accept-gated Resolve/`GenerateChallengeThreat` via CHOSEN_TARGET (not `getDuelRoundOpponent` alone). |
| `02054` | Soft/remove hard duel; challenge path for wound choice (Parry noop on challenge). |
| `05Serenissima` | Parent `PlusOneParry` hard-duels; override availability for challenge; Accept-gated discard + random adversary discard; Parry calc-only. |
| `05Clap` / `05Pocketknife` | Group 2 but comments say challenge out of scope — either wire Accept-gated effects or keep intentional deferral documented. |
| `01010` | Already *allows* challenge (base) but args/act use `getDuelRoundOpponent` only + duel hub only → softlock/fatal risk. Wire CHOSEN_TARGET + challenge Resolve hub like 01090. |

## Correctly duel-only Group 2 (other cost, not adversary word)
`01050` (-1 Thrust min), `01093` (-1 Riposte min), `03004` (combat card Sorcery left of •), `03039` (-2 Thrust min), `01063` (card reminder: challenge ≠ round), all Gambling.

## Group 1 — all correctly hard-`IN_DUEL`
01013, 01039, 01066, 01196, 02021, 02023, 03002(+G), 03018, 03043(+G), 04cd29(+G), 05Bogeyman.
Note: `01196` has dead `EventGenerateChallengeThreat` while hard-dueling — cleanup optional.

## Group 2 already challenge-OK
01123 (+threat), 01090, 01096, 01186, 01193, 01204, 02017, 02026a/b, 02037, 04017, 04033.

---

## 2026-12-15 — Batch fix: 7 Group 2 adversary techniques wired for challenge

### What was done
All 7 highest-priority mismatches fixed. Each technique now:
- Passes `isAvailableToPlayer` on challenge (soft actor gate when IN_DUEL, no gate outside)
- Uses `getAdversary()` helper (duel opponent OR CHOSEN_TARGET) instead of raw `getDuelRoundOpponent()`
- Has correct challenge resolve wiring so effects don't softlock

### Per-technique decisions & WHY

**01101 (Gallegos Blade)** — No new state needed (gamble reveal is passive, not interactive).
- Added AdversaryId + AwaitingAdversaryRound fields (01186 pattern) so the -1 gamble reveal
  targets only the captured adversary and doesn't clear prematurely on challenger's round-1.
- getNumberOfGambleCardsToReveal now gates on `actorId == AdversaryId && !AwaitingAdversaryRound`
  (not merely `!= owner`). WHY: Old logic would have fired for any non-owner gambler; new logic
  is adversary-specific and survives Intervene retarget.
- Added EventChallengeRejected + EventCharacterIntervened handlers (01204 shape).

**03014 (Kaspar/Eisenfaust)** — No new state needed (wound is non-interactive).
- Soft actor gate in duel; challenge allows equipped Eisenfaust only (no dueling line yet).
  WHY: Dueling line doesn't exist before the duel starts.
- Duel wound stays on EventDuelCalculateTechniqueValues.
- Challenge wound fires from EventGenerateChallengeThreat (!preview). Fires on both Accept
  and Refuse — wound IS the technique's effect (like +Thrust), not an Accept-gated discard.
  WHY: Wounds from technique effects convert to threat on refuse, same as +Thrust adds threat.

**02054 (Concealed Flintlock)** — NEW challenge state: `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02054`.
- Soft availability: in-duel checks colocation with opponent; challenge checks CHOSEN_TARGET colocation.
- Duel wound choice stays on Resolve transition "02054".
- Challenge wound choice Accept-gated via GenerateChallengeThreat + CHALLENGE_ACCEPTED (04017 shape).
  WHY: Refuse must not prompt the adversary "suffer a wound?" — that's an interactive effect.
- +1 Parry stays EventDuelCalculateTechniqueValues only (noop on challenge — OK per spec).
- actFromTechniqueWithId includes both DUEL and CHALLENGE state ids.

**05Serenissima (Patricia)** — NEW challenge state: `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_05SERENISSIMA`.
- Overrides isAvailableToPlayer completely — does NOT call parent PlusOneParry (which hard-gates IN_DUEL).
  WHY: Parent's IN_DUEL gate would block challenge; we need the base Technique blanked check only.
- Duel discard stays on Resolve transition "05Serenissima".
- Challenge discard cost + adversary random discard Accept-gated via GenerateChallengeThreat + CHALLENGE_ACCEPTED.
  WHY: Refuse must not force any discards — both the cost and effect are deferred to Accept.
- +1 Parry stays EventDuelCalculateTechniqueValues only (noop on challenge).
- getAdversary helper for actFromTechniqueWithId (replaces getDuelRoundOpponent).

**05Clap** — No new state needed (wounds are non-interactive).
- Soft actor gate + Covert location gates preserved.
- Self-wound (cost left of •) fires on Resolve always (cost must be paid, GaryFlipped shape).
- Adversary wound (effect right of •) fires in-duel on Resolve, challenge Accept-gated via
  GenerateChallengeThreat + CHALLENGE_ACCEPTED.
  WHY: Refuse should not wound the adversary (effect), but self-wound cost is already paid.

**05Pocketknife** — NEW challenge state: `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_05POCKETKNIFE`.
- Soft actor gate + Covert location gates preserved.
- Entire effect (unequip + adversary discard) Accept-gated via GenerateChallengeThreat + CHALLENGE_ACCEPTED.
  WHY: Unequip-to-deck is the technique body — no cost/effect split with adversary. Refuse should
  not unequip the attachment (01090 shape — Accept gate the whole thing).
- Extracted shared duelResolveEffect() method to avoid duplicating unequip + discard logic.
- actFromTechniqueWithId includes both DUEL and CHALLENGE state ids.

**01010 (Sarafina)** — NEW challenge state: `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_01010`.
- Already allowed challenge from base Technique, but getDuelRoundOpponent fatals on null.
- Added getAdversary helper (duel opponent OR CHOSEN_TARGET).
- Duel sink stays on Resolve transition "01010".
- Challenge sink Accept-gated via GenerateChallengeThreat + CHALLENGE_ACCEPTED.
  WHY: Refuse must not peek at the adversary's faction deck.
- getArgsFromTechnique + actFromTechniqueWithIds both include the new challenge state id.

### Files changed
- `modules/php/cards/_7s5s/techniques/Technique_01101.php` — soft gate + deferred state + ChallengeRejected/Intervened
- `modules/php/cards/faf/techniques/Technique_03014.php` — soft gate + GenerateChallengeThreat wound
- `modules/php/cards/tac/techniques/Technique_02054.php` — soft gate + challenge getAdversary + GenerateChallengeThreat
- `modules/php/cards/cad/techniques/Technique_05Serenissima.php` — override availability + challenge defer
- `modules/php/cards/cad/techniques/Technique_05Clap.php` — soft gate + split cost/effect for challenge
- `modules/php/cards/cad/techniques/Technique_05Pocketknife.php` — soft gate + challenge defer
- `modules/php/cards/_7s5s/techniques/Technique_01010.php` — getAdversary + challenge defer
- `modules/php/States.php` — 6 new state constants
- `states.inc.php` — 6 new GENERATE_THREAT_EVENTS transition entries
- `modules/php/States/_7s5s/State_highDramaChallengeActionResolveTechnique_01010.php` — NEW
- `modules/php/States/tac/State_highDramaChallengeActionResolveTechnique02054.php` — NEW
- `modules/php/States/cad/State_highDramaChallengeActionResolveTechnique_05Serenissima.php` — NEW
- `modules/php/States/cad/State_highDramaChallengeActionResolveTechnique_05Pocketknife.php` — NEW
- JS: OnEnteringState/OnUpdateActionButtons/OnLeavingState/EventHandlers for all 4 new challenge states
- Tests: Technique_01101_Test, Technique_03014_Test, Technique_02054_Test, Technique_01010_Test,
  Technique_05Serenissima_Test, Card_05Clap_Test, Card_05Pocketknife_Test
- Deleted: `tmp_adversary_techniques.php`

### Test results
6539 passed, 0 failed, 0 errors.

---

## 2026-12-15 — User asked to ensure 02026 challenge availability

Verified only — no code change. Both `Technique_02026a` and `Technique_02026b` were already Group 2 challenge-wired (journal 2026-09-18-03): no hard `IN_DUEL` gate, `getAdversary` via `CHOSEN_TARGET`, Accept-gated chooser on `GENERATE_THREAT_EVENTS`, challenge states + JS. Suites `Technique_02026a` / `02026b` / `Card_02026` still green (26 pass).

Still requires at challenge pick time: host has **Duelist**, and the challenged target has an unengaged attach (a) or engaged attach (b).

---

## 2026-12-15 — Cursor rule for future Techniques

User asked for a durable note from the initial Group 1/2 prompt. Added:

`.cursor/rules/technique-challenge-availability.mdc`

Globs: `**/cards/**/techniques/Technique_*.php` and card `_*.php` files. Captures adversary left-of-• → duel-only; else challenge-available; Gambling / combat-card costs / Bastien-style exceptions; CHOSEN_TARGET + Accept-gate wiring checklist.
