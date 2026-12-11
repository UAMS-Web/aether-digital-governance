<?php

declare(strict_types=1);

return [
    // Literal words or phrases to look for, matched without regard to case.
    'phrases' => [],

    // Editor-written fields in the dedicated aether_policy index.
    'search_fields' => [
        'title',
        'title_short',
        'page_builder',
        'intro',
        'content',
        'article',
        'excerpt',
        'description',
        'about',
        'description_sections',
        'bio_short',
        'bio_institutional',
        'bio_institutional_short',
        'bio_clinical',
        'bio_clinical_short',
        'bio_academic',
        'bio_academic_short',
        'bio_research',
        'bio_research_short',
        'bio_creator',
        'bio_creator_short',
    ],
];
