<?php

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 *
 * @return array<string, array{    // Import name as key, description of the imported file as value
 *     path: string,               // Logical, relative or absolute path to the file
 *     type?: 'js'|'css'|'json',   // Type of the file, defaults to 'js'
 *     entrypoint?: bool,          // Whether the file is an entrypoint, for 'js' only
 * }|array{
 *     version: string,            // Version of the remote package
 *     package_specifier?: string, // Remote "package-name/path" specifier, defaults to the import name
 *     type?: 'js'|'css'|'json',
 *     entrypoint?: bool,
 * }>
 */
return [
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
    'identity' => ['path' => './assets/identity/identity.js', 'entrypoint' => true],
    'warehouse-fulfillment' => ['path' => './assets/warehouse/fulfillment.js', 'entrypoint' => true],
    'warehouse-prebuy' => ['path' => './assets/warehouse/prebuy.js', 'entrypoint' => true],
    'warehouse-proposal' => ['path' => './assets/warehouse/proposal.js', 'entrypoint' => true],
    'warehouse-proposal-list' => ['path' => './assets/warehouse/proposal-list.js', 'entrypoint' => true],
    'warehouse-shoppinglist' => ['path' => './assets/warehouse/shoppinglist.js', 'entrypoint' => true],
    'finance_distrivet_invoices' => ['path' => './assets/finance/distrivetInvoices.js', 'entrypoint' => true],
    'qz-tray' => ['version' => '2.2.6'],
    '@fortawesome/fontawesome-free' => ['version' => '7.3.1'],
    '@fortawesome/fontawesome-free/css/fontawesome.min.css' => ['version' => '7.3.1', 'type' => 'css'],
    '@fortawesome/fontawesome-free/js/all.min.js' => ['version' => '7.3.1'],
    '@tarekraafat/autocomplete.js' => ['version' => '10.2.11'],
    '@tarekraafat/autocomplete.js/dist/css/autoComplete.02.min.css' => ['version' => '10.2.11', 'type' => 'css'],
];
