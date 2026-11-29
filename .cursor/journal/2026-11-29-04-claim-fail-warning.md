# Basic Claim fail soft warning

## Ask
Eddie: warn new players (like Crew Cap recruit) when they are about to basic-Claim a location where pressure will not succeed.

## Approach
Client-only, same shape as `withCrewCapWarning` / equip type-limit warning.

### When
On Confirm of `highDramaClaimActionChoosePerformer` (performer chosen → location known). Not on the Claim menu button — location depends on who they pick.

### How we know they will fail
Use standing `gamedatas.locationInfluenceTotals` (same chips as the Parley-style overlay from `getLocationInfluenceTotalsData`). Basic Claim uses Influence; success needs strict highest total (ties fail). Warn when the active player's Influence at the performer's location is not strictly greater than every other player's.

### Cache
`displayLocationInfluenceTotals` already runs on setup + `locationInfluenceTotalsUpdated`. Store the payload on `this.gamedatas.locationInfluenceTotals` there so the notif path keeps the check in sync (setup already had it on gamedatas; notif previously only redrew DOM).

### WHY soft warn not block
Claiming into a lose is legal (engage still happens; reactions like Loyal / Pack Tactics / Meeting of Minds can flip mid-pressure). Same WHY as crew-cap / type-limit: educate, then proceed.

### Intentionally approximate
Standing totals omit reaction-chosen mid-pressure modifiers (Loyal, Pack Tactics, Vantage Point, Claude filter, Overcoat hard-fail, Orel win-ties). False warn possible when a reaction would save them; false silence possible for Overcoat / win-ties / etc. Acceptable for new-player UX; chips are the same number they already see.

## Files
- `Utilities.js` — `basicClaimWouldSucceedAtLocation` + `withBasicClaimFailWarning`; cache in `displayLocationInfluenceTotals`
- `PlayerActions.js` — wrap claim confirm in `onChooseInPlayCardConfirmed`

## Done
Implemented. No PHP / no regression suite (client UX only, same as equip type-limit warning).
