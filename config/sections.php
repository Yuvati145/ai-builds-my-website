<?php

/*
 * Single source of truth for website sections.
 * Used by: the AI prompt (shape of JSON), the sanitizer, the editor UI and the Blade renderer.
 * Field types: text, textarea, url, list. A list's "of" is 'string' or an array of sub-fields.
 */
return [
    'hero' => ['label' => 'Hero', 'fields' => [
        'headline'    => ['type' => 'text', 'label' => 'Headline', 'hint' => 'max 10 words, benefit-led'],
        'subheadline' => ['type' => 'textarea', 'label' => 'Sub-headline', 'hint' => '1-2 sentences'],
        'cta_label'   => ['type' => 'text', 'label' => 'Button label', 'hint' => '2-4 words'],
    ]],

    'about' => ['label' => 'About', 'fields' => [
        'title'      => ['type' => 'text', 'label' => 'Title', 'hint' => 'short section title'],
        'body'       => ['type' => 'textarea', 'label' => 'Story', 'hint' => '2 short paragraphs separated by a blank line'],
        'highlights' => ['type' => 'list', 'of' => 'string', 'max' => 5, 'label' => 'Highlights', 'hint' => 'short factual selling points'],
    ]],

    'services' => ['label' => 'Services / Products', 'fields' => [
        'title' => ['type' => 'text', 'label' => 'Title', 'hint' => 'e.g. Our menu, What we offer'],
        'intro' => ['type' => 'textarea', 'label' => 'Intro', 'hint' => '1 sentence'],
        'items' => ['type' => 'list', 'max' => 12, 'label' => 'Items', 'hint' => 'only real offerings from the dossier; keep real prices', 'of' => [
            'name'        => ['type' => 'text', 'label' => 'Name'],
            'description' => ['type' => 'textarea', 'label' => 'Description'],
            'price'       => ['type' => 'text', 'label' => 'Price'],
        ]],
    ]],

    'gallery' => ['label' => 'Gallery', 'fields' => [
        'title' => ['type' => 'text', 'label' => 'Title', 'hint' => 'short gallery title'],
    ]],

    'testimonials' => ['label' => 'Testimonials', 'fields' => [
        'title' => ['type' => 'text', 'label' => 'Title', 'hint' => 'short title'],
        'items' => ['type' => 'list', 'max' => 6, 'label' => 'Quotes', 'hint' => 'ONLY real quotes found in the dossier, otherwise an empty list', 'of' => [
            'quote'  => ['type' => 'textarea', 'label' => 'Quote'],
            'author' => ['type' => 'text', 'label' => 'Author'],
        ]],
    ]],

    'faq' => ['label' => 'FAQ', 'fields' => [
        'title' => ['type' => 'text', 'label' => 'Title', 'hint' => 'short title'],
        'items' => ['type' => 'list', 'max' => 6, 'label' => 'Questions', 'hint' => 'answers must be supported by the dossier', 'of' => [
            'question' => ['type' => 'text', 'label' => 'Question'],
            'answer'   => ['type' => 'textarea', 'label' => 'Answer'],
        ]],
    ]],

    'contact' => ['label' => 'Contact', 'fields' => [
        'title'   => ['type' => 'text', 'label' => 'Title', 'hint' => 'short title'],
        'address' => ['type' => 'text', 'label' => 'Address', 'hint' => 'exact address from the dossier or empty'],
        'phone'   => ['type' => 'text', 'label' => 'Phone', 'hint' => 'from the dossier or empty'],
        'email'   => ['type' => 'text', 'label' => 'Email', 'hint' => 'from the dossier or empty'],
        'hours'   => ['type' => 'textarea', 'label' => 'Opening hours', 'hint' => 'one line per day/range, or empty'],
        'socials' => ['type' => 'list', 'max' => 6, 'label' => 'Social links', 'hint' => 'only real profile URLs', 'of' => [
            'label' => ['type' => 'text', 'label' => 'Label'],
            'url'   => ['type' => 'url', 'label' => 'URL'],
        ]],
    ]],
];
