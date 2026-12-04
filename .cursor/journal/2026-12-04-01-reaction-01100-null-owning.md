# Reaction_01100 Location-on-null — not fixed

User asked about Studio fatal from 04-Dec-2026 07:12 Chicago:
`Attempt to read property "Location" on null` at `Reaction_01100.php:128`.

## Verdict

**Not fixed.** Current tree still has:

```php
$owningCharacter = $this->getOwningCharacter($theah);
if ($owningCharacter->Location == $actor->Location)
```

No null guard. Git history: create, intervene, engage abilityId, audit — nothing for this NPE.

## WHY it fatals

`Theah::getNumberOfGambleCardsToReveal` walks **every** `$this->cards` entry. `getOwningCharacter` is `?Character` and returns null when the attachment isn't attached (or AttachedTo missing). April audit (`2026-04-30-02`) claimed destroy mid-duel removes the reaction from consultation — wrong: cards stay in `theah->cards`, and `IsActivated`/`AdversaryId` can still be set, so the override still runs.

Stack actor was `_01006`; reaction was activated against that adversary while host character was null.

## Fix applied

Null-guard before Location compare + regression case that detaches after activate.
Did **not** clear `IsActivated` on unequip: null host already yields 0, and DuelEnd still clears the flag. Extra unequip handler would be belt-and-suspenders without changing observable gamble math.
