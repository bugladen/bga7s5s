# Mysta hand reaction rules Q

User asked: if Mysta is in hand and someone challenges my character, does the reaction trigger?

Answer: No. Reaction_02037 is gated on `ownerIsAttached()` — only when already equipped. Effect is re-equip to another friendly character at the challenger's location. Hand does nothing for this reaction. Confirmed by user correction journal 2026-08-31 and test `does not offer when Mysta is not attached`.
