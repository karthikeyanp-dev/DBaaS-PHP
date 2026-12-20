<?php

// Who gets an email when a form is sent (docs/content-model.md, "site", `formRecipients`). A record of its own: only
// admins may see and change it, and it is never part of what a page or the editor is drawn with. The addresses are
// fixed here and never taken from a form. Empty: that kind of form is only saved under Enquiries.

use App\Cms\DocumentType;
use App\Cms\Field;

return DocumentType::define('recipients', 'Who gets the forms', hasAddress: false)
    ->fields([
        'contact' => Field::email('Contact form'),
        'quote' => Field::email('Quote form'),
        'cv' => Field::email('CV form'),
        'certificate' => Field::email('Certificate requests'),
    ]);
