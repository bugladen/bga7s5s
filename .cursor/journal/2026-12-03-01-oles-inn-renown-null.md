# TypeError: CityLocation::$Renown = null (Ole's Inn)

## Bug

Studio `getAllDatas` → `Theah::buildCity` → `buildCityLocation` TypeError: cannot assign null to typed `int $Renown`. Stack line was the Ole's Inn build call (3p+), not Docks/Forum/Bazaar.

## WHY

Two stacked issues, same site:

1. **`getRenownForLocation` had no default** — siblings (`getControllerForLocation` → `?? 0`, claim/uncontrolled → `?? true`) already coalesced. Renown returned raw `globals->get()` null when missing → typed property fatal. Controller/claim bugs on the same miss were silently papered over.

2. **`addslashes($location)` in the globals key** — BGA `$globals` keys are opaque JSON map names, not SQL. Apostrophe locations (`Ole's Inn`, `Governor's Garden`) became `Reknown_Ole\'s Inn`. Docks/Forum/Bazaar have no apostrophe so addslashes is a no-op — they hydrated fine; Ole's was the first that could miss. Matches stack landing on Ole's, not Docks.

## Fix

`UtilitiesTrait` location globals: read plain key then legacy slashed key; write plain and delete legacy so in-flight tables converge. `getRenownForLocation(): int` defaults to 0.

## Tests

`UtilitiesTrait_Helpers_Test`: default renown assert null→0; new Ole's Inn legacy-key read + plain rewrite case. 20/20 PASS.

## Feel

Classic wrong-layer escaping. The null coalesce alone would unbreak the page (Ole's Renown stuck at 0 / claims looking uncontrolled forever); removing addslashes is what actually restores correct Ole's/Garden persistence.

## Why NOW (user ask) — revise the addslashes story

Typed `int $Renown` + assign-from-`getRenownForLocation` has been there for a long time (getter+addslashes since Claim Action Jan 2025; typed field predates the Mar 2026 Reknown→Renown rename). Controller already had `?? 0`; Renown did not. So the *landmine* is old.

But: if addslashes set/get used the **same** key string, a normal 3p setup that wrote `Reknown_Ole\'s Inn = 0` would also read it back. Years of working 3p games mean Ole's was usually found. A pure "addslashes always asymmetrically broken" theory does **not** explain multi-year survival.

What the stack actually proves: Docks/Forum/Bazaar returned real ints; Ole's returned null. So this load's Ole's Renown global was missing/unreadable.

Likely exposure triggers (not mutually exclusive):
1. **This table** — Ole's never inited (setup at 2p / player-count skew vs `loadPlayersBasicInfos` in `buildCityLocations`, studio table weirdness, globals wiped) while 3+ players now make buildCityLocations try Ole's.
2. **Framework change** — stack is `tournoi-261203-1037-gs` (framework build dated today). If globals key/value handling changed (backslash keys, `0` persistence, etc.), that could newly miss Ole's while non-apostrophe locations still have later non-zero writes from schemes.

`?? 0` is what makes a miss non-fatal (matches Controller). Dropping addslashes + legacy fallback is still right hygiene and covers in-flight slashed keys — but "why now" is the *miss*, not the years-old typed assign.
