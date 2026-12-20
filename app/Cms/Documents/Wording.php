<?php

// The words of the website that belong to no page (docs/content-model.md, "wording"): the policy pages, the job board,
// search, the forms and their messages, and the emails. One record, changed in Settings (Phase 6). The names are those
// of the prepared content. Placeholders in curly brackets, such as {count}, are filled in by the site.

use App\Cms\DocumentType;
use App\Cms\Field;

$short = fn (string $label, int $max = 120) => Field::text($label)->max($max);
$long = fn (string $label, int $max = 600) => Field::paragraph($label)->max($max);

return DocumentType::define('wording', 'Words of the website', hasAddress: false)
    ->fields([
        'policy' => Field::group([
            'contents' => $short('Heading of the list of parts'),
            'otherPolicies' => $short('Heading of the other policies'),
            'effective' => $short('Words before the date it is in force from'),
            'nextReview' => $short('Words before the date of the next review'),
            'owner' => $short('Words before the owner'),
            'version' => $short('Words before the version'),
            'download' => $short('Button to download the PDF'),
            'relatedDocuments' => $short('Heading of the related documents'),
        ], 'Policy pages'),
        'jobs' => Field::group([
            'openRolesOne' => $short('One open role')->help('{count} becomes the number.'),
            'openRolesMany' => $short('Several open roles')->help('{count} becomes the number.'),
            'filterLabel' => $short('Name of the team buttons')->help('Read out by screen readers.'),
            'viewRole' => $short('Button that opens a role'),
            'hideDetails' => $short('Button that closes a role'),
            'apply' => $short('Button to apply'),
            'fullDescription' => $short('Link to the full description'),
            'departments' => Field::group([
                'engineering' => $short('Engineering'),
                'creativeMarketing' => $short('Creative and marketing'),
                'operations' => $short('Operations'),
            ], 'Names of the teams'),
        ], 'Job board'),
        'search' => Field::group([
            'linkLabel' => $short('Search link in the header')
                ->help('Read out for the magnifying glass and shown in the phone menu. Empty: no search in the header.'),
            'heading' => $short('Heading of the page'),
            'fieldLabel' => $short('Label of the search field'),
            'buttonLabel' => $short('Search button'),
            'resultsOne' => $short('One result')->help('{query} becomes the words searched for.'),
            'resultsMany' => $short('Several results')->help('{count} becomes the number, {query} the words.'),
            'noResults' => $short('No results')->help('{query} becomes the words searched for.'),
            'noResultsHint' => $long('Advice when there are no results'),
            'tooShort' => $short('Too few letters')->help('{min} becomes the number of letters needed.'),
        ], 'Search'),
        'forms' => Field::group([
            'required' => $short('After the label of a field that is needed', 40),
            'optional' => $short('After the label of a field that is not', 40),
            'selectPlaceholder' => $short('First line of a drop-down', 60),
            'otherOption' => $short('The choice “Other”', 60),
            'fileHint' => $short('Hint under a file field'),
            'honeypotLabel' => $short('Label of the hidden spam trap')
                ->help('Visitors never see it; it is only read out if somebody reaches it.'),
            'consentLinks' => Field::group([
                'consentIntro' => $long('Words before the policy links', 400),
                'privacyPolicy' => Field::reference('policy', 'Privacy policy'),
                'privacyLabel' => $short('Words of the privacy policy link', 80),
                'gdprPolicy' => Field::reference('policy', 'GDPR policy'),
                'gdprLabel' => $short('Words of the GDPR policy link', 80),
                'joiner' => $short('Word between the links', 20),
                'privacyNote' => $long('Words before the privacy policy link on the CV and certificate forms', 400),
            ], 'Tick box and policy links'),
            'contact' => Field::group([
                'firstName' => $short('First name', 80),
                'lastName' => $short('Last name', 80),
                'email' => $short('Email', 80),
                'phone' => $short('Phone', 80),
                'company' => $short('Company', 80),
                'country' => $short('Country', 80),
                'countryOptions' => Field::options('Countries to choose from', 'Country'),
                'serviceArea' => $short('Service', 80),
                'specificService' => $short('Specific service', 80),
                'message' => $short('Message', 80),
                'messageHint' => $short('Hint under the message'),
                'attachment' => $short('Attachment', 80),
            ], 'Contact and quote forms'),
            'certificateRequest' => Field::group([
                'fullName' => $short('Full name', 80),
                'workEmail' => $short('Work email', 80),
                'phone' => $short('Phone', 80),
                'organisation' => $short('Organisation', 80),
                'industry' => $short('Industry or sector', 80),
                'industryOptions' => Field::options('Industries to choose from', 'Industry'),
                'isoStatus' => $short('ISO 27001 status', 80),
                'isoStatusOptions' => Field::options('ISO 27001 statuses to choose from', 'Status'),
                'certificates' => $short('Certificates needed', 80),
                'delivery' => $short('Way to send it', 80),
                'deliveryOptions' => Field::options('Ways to choose from', 'Way'),
            ], 'Certificate request form'),
            'cv' => Field::group([
                'fullName' => $short('Full name', 80),
                'email' => $short('Email', 80),
                'role' => $short('Role', 80),
                'roleAny' => $short('First choice of the roles', 80),
                'expertise' => $short('Field of expertise', 80),
                'expertiseOptions' => Field::options('Fields of expertise to choose from', 'Field'),
                'cv' => $short('CV', 80),
            ], 'CV form'),
            'companyDetails' => Field::group([
                'registeredCompany' => $short('Registered company', 80),
                'registrationNumber' => $short('Company registration number', 80),
                'registeredOffice' => $short('Registered office', 80),
            ], 'Company details beside a form'),
            'messages' => Field::group([
                'summaryHeading' => $short('Heading of the list of problems'),
                'errorPrefix' => $short('Read out before each problem', 40),
                'required' => $short('A field is empty', 200)->help('{field} becomes the label of the field.'),
                'choose' => $short('Nothing chosen in a drop-down', 200)->help('{field} becomes the label of the field.'),
                'chooseSeveral' => $short('Nothing ticked', 200)->help('{field} becomes the label of the field.'),
                'email' => $short('Email address not right', 200),
                'phone' => $short('Phone number not right', 200),
                'phoneForWhatsapp' => $short('Phone number needed for WhatsApp', 200),
                'tooLong' => $short('Text too long', 200)->help('{field} becomes the label, {max} the number of characters.'),
                'consent' => $short('Tick box not ticked', 200),
                'fileRequired' => $short('File missing', 200)->help('{field} becomes the label of the field.'),
                'fileType' => $short('Wrong kind of file', 200),
                'fileSize' => $short('File too large', 200)->help('{max} becomes the limit in MB.'),
                'spam' => $short('Spam check failed', 300),
                'rateLimit' => $short('Too many forms sent', 300),
                'failed' => $short('Form could not be sent', 300),
                'sending' => $short('Button while sending', 40),
                'noScript' => $short('Without JavaScript', 300),
            ], 'Form messages'),
        ], 'Forms'),
        'emails' => Field::group([
            'notification' => Field::group([
                'contactSubject' => $short('Subject: contact enquiry', 200)->help('{name} becomes the name of the sender.'),
                'quoteSubject' => $short('Subject: quote request', 200)->help('{name} becomes the name of the sender.'),
                'certificateSubject' => $short('Subject: certificate request', 200)->help('{name} becomes the name of the sender.'),
                'cvSubject' => $short('Subject: CV', 200)->help('{name} becomes the name of the sender.'),
                'intro' => $long('First line of the email'),
                'sourcePage' => $short('Words before the page it was sent from'),
                'attachment' => $short('When a file was sent with it', 300),
                'openInAdmin' => $short('Link to the admin'),
            ], 'Email to your team'),
            'confirmation' => Field::group([
                'greeting' => $short('Greeting with a name')->help('{name} becomes the name of the sender.'),
                'greetingNoName' => $short('Greeting without a name'),
                'contactSubject' => $short('Subject: contact enquiry', 200),
                'contactBody' => $long('Message: contact enquiry', 1000),
                'quoteSubject' => $short('Subject: quote request', 200),
                'quoteBody' => $long('Message: quote request', 1000),
                'certificateSubject' => $short('Subject: certificate request', 200),
                'certificateBody' => $long('Message: certificate request', 1000),
                'cvSubject' => $short('Subject: CV', 200),
                'cvBody' => $long('Message: CV', 1000),
                'signOff' => $long('Sign-off', 300)->help('{company} becomes the company name.'),
            ], 'Email to the sender'),
        ], 'Emails'),
        'serviceCategories' => Field::group([
            'it' => $short('IT services', 80),
            'web' => $short('Web and app services', 80),
        ], 'Kinds of service in the contact and quote forms'),
    ]);
