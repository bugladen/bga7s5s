# Santa balloon line wrap + speech dwell

User asked whether long SANTA_LINES get a horizontal cutoff / new line.

Answer from CSS: `#city-christmas-sleigh-balloon` has `max-width: 280px`, `white-space: normal`, centered text. No JS wrapping — browser wraps at word boundaries inside that 280px box. No hard character cutoff; long unbroken strings would overflow unless something else clips (none seen on balloon).

Follow-up: Eddie asked +1s on speech delay for longer lines. `SPEECH_MS` 4000 → 5000. Prior bump was 3→4 for Angelo; this is for the even longer promo / multi-sentence quips that wrap inside the 280px bubble.
