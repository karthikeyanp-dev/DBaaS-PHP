<?php

namespace App\Cms;

/**
 * How strictly a value is checked. A draft may be unfinished, a published page may not (docs/decisions.md, "Editing"):
 * saving checks the shape and the limits, publishing also lists what is missing.
 */
enum Check
{
    /** The shape and the limits: types, lengths, choices, counts at most, nothing unknown. */
    case Save;

    /** All of Save, and nothing required is missing. */
    case Publish;
}
