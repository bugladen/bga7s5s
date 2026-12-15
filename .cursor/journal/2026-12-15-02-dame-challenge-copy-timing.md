# Dame of Swords — copy picker after Accept

## Report
Dame of Swords incorrectly required choosing which Technique to copy on duel initiation. Technique effects must not resolve until after Accept; the copy check ran before Accept.

## Diagnosis
Dec 4 (`2026-12-04-08-dame-challenge-technique.md`) deliberately put the copy picker on pre-Accept `RESOLVE_TECHNIQUE_EVENTS` so `CHOSEN_TECHNIQUE` became the copy for Accept UI threat preview / GENERATE_THREAT. That fixed "Dame missing on challenge" but violated rulebook order: Activate → Accept/Refuse → Resolve → Generate Threat ("Do not resolve the effects until duel is accepted").

Choosing the source Technique + Sink are Dame's **effects**, not activation. Same deferral class as Croc (`02026`) / Benci (`04001`).

## Fix
1. `EventResolveTechnique`: queue picker only when `inDuel` (real duel resolve).
2. `EventGenerateChallengeThreat`: queue picker when `!preview` + `CHALLENGE_ACCEPTED` (Refuse / Accept dry-run never prompt).
3. Move hub key `"02055"` from `RESOLVE_TECHNIQUE_EVENTS` → `GENERATE_THREAT_EVENTS`; state transition returns to GENERATE_THREAT hub (02026 shape).
4. Challenge act after pick: still clone / set CHOSEN_TECHNIQUE / activate / resolve(`inDuel=false`) / sink. **Add** Katain-style re-queued `GenerateChallengeThreat` with `skipBaseStatThreat` + seeded totals so the copy's +Thrust / deferred choosers apply without double-counting Combat.

## WHY not keep early pick for Accept preview
Rules win. Accept preview now shows base challenge-stat threat only for Dame (Dame itself adds no Thrust); copy Thrust lands after Accept when the picker resolves. Same UX tradeoff as other deferred challenge Techniques.

## WHY re-seed instead of leaving CHOSEN_TECHNIQUE for a later GENERATE_THREAT
GENERATE_THREAT already ran with Dame's Id before the picker (that's what opened the chooser). Leaving CHOSEN_TECHNIQUE as the copy alone would miss Thrust unless something re-fires handlers. Katain already owns this pattern for challenge-time technique copies.

## Tests
`Technique_02055` + `Card_02055` — 14 pass. New cases: challenge Resolve does not open chooser; GenerateThreat+Accepted does; Refuse/preview do not; act path reseeds with `skipBaseStatThreat`.

## Files
- `Technique_02055.php`
- `State_highDramaChallengeActionResolveTechnique02055.php`
- `States.php` / `states.inc.php` / `OnUpdateActionButtons.tac.js` comments
- `Technique.php` ChallengeRejected temp-copy WHY (no longer "Dame resolves before Accept")
- `Technique_02055_Test.php`
