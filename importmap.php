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
 *     esm?: bool,                 // Whether jsDelivr's ESM build is used, defaults to true
 * }>
 */
return [
    '@geoapify/geocoder-autocomplete' => ['version' => '2.1.0'],
    '@glidejs/glide' => ['version' => '3.7.1'],
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
    '@popperjs/core' => ['version' => '2.11.8'],
    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
    '@transloadit/prettier-bytes' => ['version' => '0.3.5'],
    '@uppy/core' => ['version' => '4.4.4'],
    '@uppy/core/dist/style.min.css' => ['version' => '4.4.4', 'type' => 'css'],
    '@uppy/core/lib/BasePlugin.js' => ['version' => '4.2.2'],
    '@uppy/core/lib/EventManager.js' => ['version' => '4.2.2'],
    '@uppy/dashboard' => ['version' => '4.1.1'],
    '@uppy/dashboard/dist/style.min.css' => ['version' => '4.1.1', 'type' => 'css'],
    '@uppy/drag-drop' => ['version' => '4.1.2'],
    '@uppy/drag-drop/dist/style.min.css' => ['version' => '4.1.2', 'type' => 'css'],
    '@uppy/informer' => ['version' => '4.1.0'],
    '@uppy/informer/dist/style.min.css' => ['version' => '4.1.0', 'type' => 'css'],
    '@uppy/locales/lib/fr_FR' => ['version' => '4.2.0'],
    '@uppy/provider-views' => ['version' => '4.0.1'],
    '@uppy/provider-views/dist/style.min.css' => ['version' => '4.0.1', 'type' => 'css'],
    '@uppy/status-bar' => ['version' => '4.0.3'],
    '@uppy/status-bar/dist/style.min.css' => ['version' => '4.0.3', 'type' => 'css'],
    '@uppy/store-default' => ['version' => '4.2.0'],
    '@uppy/thumbnail-generator' => ['version' => '4.0.0'],
    '@uppy/utils/lib/FOCUSABLE_ELEMENTS' => ['version' => '6.0.3'],
    '@uppy/utils/lib/NetworkError' => ['version' => '6.0.3'],
    '@uppy/utils/lib/RateLimitedQueue' => ['version' => '6.0.3'],
    '@uppy/utils/lib/Translator' => ['version' => '6.1.3'],
    '@uppy/utils/lib/VirtualList' => ['version' => '6.0.3'],
    '@uppy/utils/lib/dataURItoBlob' => ['version' => '6.0.0'],
    '@uppy/utils/lib/emaFilter' => ['version' => '6.0.2'],
    '@uppy/utils/lib/fetcher' => ['version' => '6.0.3'],
    '@uppy/utils/lib/fileFilters' => ['version' => '6.0.3'],
    '@uppy/utils/lib/findAllDOMElements' => ['version' => '6.0.3'],
    '@uppy/utils/lib/findDOMElement' => ['version' => '6.1.3'],
    '@uppy/utils/lib/generateFileID' => ['version' => '6.1.3'],
    '@uppy/utils/lib/getAllowedMetaFields' => ['version' => '6.0.3'],
    '@uppy/utils/lib/getDroppedFiles' => ['version' => '6.1.3'],
    '@uppy/utils/lib/getFileNameAndExtension' => ['version' => '6.1.3'],
    '@uppy/utils/lib/getFileType' => ['version' => '6.1.3'],
    '@uppy/utils/lib/getTextDirection' => ['version' => '6.1.3'],
    '@uppy/utils/lib/getTimeStamp' => ['version' => '6.1.3'],
    '@uppy/utils/lib/isDragDropSupported' => ['version' => '6.1.3'],
    '@uppy/utils/lib/isNetworkError' => ['version' => '6.0.3'],
    '@uppy/utils/lib/isObjectURL' => ['version' => '6.0.0'],
    '@uppy/utils/lib/isPreviewSupported' => ['version' => '6.0.0'],
    '@uppy/utils/lib/prettyETA' => ['version' => '6.0.2'],
    '@uppy/utils/lib/remoteFileObjToLocal' => ['version' => '6.0.2'],
    '@uppy/utils/lib/toArray' => ['version' => '6.1.3'],
    '@uppy/utils/lib/truncateString' => ['version' => '6.0.3'],
    '@uppy/xhr-upload' => ['version' => '4.2.1'],
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
    'axios' => ['version' => '1.21.1'],
    'boolbase' => ['version' => '1.0.0'],
    'bootstrap' => ['version' => '5.3.3'],
    'cheerio' => ['version' => '1.0.0'],
    'cheerio-select' => ['version' => '2.1.0'],
    'classnames' => ['version' => '2.5.1'],
    'css-select' => ['version' => '5.1.0'],
    'css-what' => ['version' => '6.1.0'],
    'dom-serializer' => ['version' => '2.0.0'],
    'domelementtype' => ['version' => '2.3.0'],
    'domhandler' => ['version' => '5.0.3'],
    'domutils' => ['version' => '3.1.0'],
    'embed-video' => ['version' => '2.0.4'],
    'entities' => ['version' => '4.2.0'],
    'entities/lib/decode.js' => ['version' => '4.5.0'],
    'entities/lib/escape.js' => ['version' => '4.4.0'],
    'eventemitter3' => ['version' => '5.0.1'],
    'exifr/dist/mini.esm.mjs' => ['version' => '7.1.3'],
    'fetch-ponyfill' => ['version' => '4.1.0'],
    'htmlparser2' => ['version' => '9.1.0'],
    'lodash.escape' => ['version' => '4.0.1'],
    'lodash/debounce' => ['version' => '4.18.1'],
    'lodash/debounce.js' => ['version' => '4.18.1'],
    'lodash/throttle' => ['version' => '4.18.1'],
    'lodash/throttle.js' => ['version' => '4.18.1'],
    'macy' => ['version' => '2.5.1'],
    'memoize-one' => ['version' => '6.0.0'],
    'mime-match' => ['version' => '1.0.2'],
    'namespace-emitter' => ['version' => '2.0.1'],
    'nanoid/non-secure' => ['version' => '5.1.16'],
    'nth-check' => ['version' => '2.0.1'],
    'p-queue' => ['version' => '8.0.1'],
    'p-timeout' => ['version' => '6.1.2'],
    'parse5' => ['version' => '7.1.2'],
    'parse5-htmlparser2-tree-adapter' => ['version' => '7.0.0'],
    'photoswipe' => ['version' => '5.4.4'],
    'photoswipe/dist/photoswipe.min.css' => ['version' => '5.4.4', 'type' => 'css'],
    'preact' => ['version' => '10.29.8'],
    'preact/hooks' => ['version' => '10.29.8'],
    'promise-polyfill' => ['version' => '6.1.0'],
    'shallow-equal' => ['version' => '3.1.0'],
    'stimulus-use' => ['version' => '0.52.3'],
    'tom-select' => ['version' => '2.3.1'],
    'url-metadata' => ['version' => '5.2.1'],
    'wildcard' => ['version' => '1.1.2'],
    'zxcvbn' => ['version' => '4.4.2'],
];
