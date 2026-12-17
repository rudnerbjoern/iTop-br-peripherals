<?php

declare(strict_types=1);

$schemaDirectory = getenv('ITOP_SCHEMA_DIR') ?: __DIR__ . '/../.tmp/schemas';
$documents = [
    'extension manifest matches its XSD' => ['extension.xml', 'extension.xsd'],
    'Peripherals data model matches the iTop 3.3 XSD' => [
        'br-peripherals/datamodel.br-peripherals.xml', '3.3/itop_design.xsd',
    ],
    'br-costcenter-bridge-for-br-peripherals data model matches the iTop 3.3 XSD' => [
        'br-costcenter-bridge-for-br-peripherals/datamodel.br-costcenter-bridge-for-br-peripherals.xml', '3.3/itop_design.xsd',
    ],
];

$schemaErrors = static function (): string {
    return implode('; ', array_map(
        static fn (LibXMLError $error): string => 'Line ' . $error->line . ': ' . trim($error->message),
        libxml_get_errors()
    ));
};

$tests = [
    'manifest requires iTop 3.3 and declares the three modules as an array' => static function (): void {
        $manifest = simplexml_load_file(__DIR__ . '/../extension.xml', SimpleXMLElement::class, LIBXML_NONET);
        if ($manifest === false || trim((string) $manifest->itop_version_min) !== '3.3.0'
            || (string) $manifest->modules['type'] !== 'array' || count($manifest->modules->module) !== 3) {
            throw new RuntimeException('Expected iTop 3.3.0 as the minimum and a three-module array.');
        }
    },
    'workstation and bridge fields extend the existing iTop 3.3 device fieldsets' => static function (): void {
        $layouts = [
            'br-peripherals' => [
                ['PC', 1, 'ConfigMgmt:baseinfo', ['workstation_id']],
                ['Printer', 1, 'ConfigMgmt:baseinfo', ['workstation_id']],
                ['MobilePhone', 1, 'ConfigMgmt:baseinfo', ['workstation_id']],
                ['IPPhone', 1, 'ConfigMgmt:baseinfo', ['workstation_id']],
            ],
            'br-costcenter-bridge-for-br-peripherals' => [
                ['MobilePhone', 2, 'ConfigMgmt:otherinfo', ['costcenter_id']],
                ['IPPhone', 2, 'ConfigMgmt:otherinfo', ['costcenter_id']],
            ],
            'br-peripherals-bridge-for-teemip-ip-mgmt' => [
                ['MobilePhone', 1, 'Phone:moreinfo', ['macaddress', 'ipaddress_id']],
                ['IPPhone', 1, 'Phone:moreinfo', ['macaddress', 'ipaddress_id']],
            ],
        ];
        foreach ($layouts as $module => $classes) {
            $model = simplexml_load_file(__DIR__ . "/../$module/datamodel.$module.xml", SimpleXMLElement::class, LIBXML_NONET);
            if ($model === false || (string) $model['version'] !== '3.3') {
                throw new RuntimeException("Expected an iTop 3.3 data model for $module.");
            }
            foreach ($classes as [$class, $column, $fieldset, $fields]) {
                $items = "/itop_design/classes/class[@id='$class']/presentation/details/items";
                $group = "$items/item[@id='col:col$column' and @_delta='must_exist']/items"
                    . "/item[@id='fieldset:$fieldset' and @_delta='must_exist']/items";
                foreach ($fields as $field) {
                    if (count($model->xpath("$group/item[@id='$field' and @_delta='define']")) !== 1) {
                        throw new RuntimeException("Missing $module placement of $class.$field.");
                    }
                }
                if ($module === 'br-peripherals' && count($model->xpath("$items/item[@_delta='delete']")) !== 0) {
                    throw new RuntimeException("$class must keep the upstream details layout.");
                }
            }
        }
    },
    'TeemIP bridge schema accepts both MAC fields and rejects unknown types' => static function () use ($schemaDirectory, $schemaErrors): void {
        $module = 'br-peripherals-bridge-for-teemip-ip-mgmt';
        $directory = __DIR__ . '/../' . $module;
        $xsi = 'http://www.w3.org/2001/XMLSchema-instance';
        $document = new DOMDocument();
        if (!$document->load("$directory/datamodel.$module.xml", LIBXML_NONET)) {
            throw new RuntimeException('Cannot load the TeemIP bridge model.');
        }
        $location = $document->documentElement->getAttributeNS($xsi, 'noNamespaceSchemaLocation');
        if ($location !== 'design.xsd' || !is_file("$directory/$location")) {
            throw new RuntimeException('The TeemIP bridge must reference its bundled design.xsd.');
        }
        $schema = file_get_contents("$directory/$location");
        $base = realpath("$schemaDirectory/dist/3.3/itop_design.xsd") ?: realpath("$schemaDirectory/3.3/itop_design.xsd");
        if (!$base) {
            throw new RuntimeException('Missing iTop 3.3 schema. See tests/README.md for setup.');
        }

        // Resolve only the published standalone schema from the offline cache.
        $loader = function_exists('libxml_get_external_entity_loader') ? libxml_get_external_entity_loader() : null;
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            libxml_set_external_entity_loader(static fn ($public, $system) =>
                $system === 'https://rudnerbjoern.github.io/iTop-schema/dist/3.3/itop_design.xsd' ? $base : null
            );
            if (!$document->schemaValidateSource($schema) || libxml_get_errors()) {
                throw new RuntimeException($schemaErrors());
            }

            $xpath = new DOMXPath($document);
            $expectedLines = [];
            foreach (['DockingStation', 'ConferenceSystem'] as $class) {
                $fields = $xpath->query("/itop_design/classes/class[@id='$class']/fields/field[@id='macaddress']");
                $field = $fields->item(0);
                if ($fields->length !== 1 || $field->getAttributeNS($xsi, 'type') !== 'AttributeMacAddress') {
                    throw new RuntimeException("Expected $class.macaddress to use AttributeMacAddress.");
                }
                $expectedLines[] = $field->getLineNo();
                $field->setAttributeNS($xsi, 'xsi:type', 'AttributeMacAddressUnknown');
            }
            if ($document->schemaValidateSource($schema)) {
                throw new RuntimeException('The bridge schema accepted an unknown MAC type.');
            }
            $errors = libxml_get_errors();
            $actualLines = [];
            foreach ($errors as $error) {
                if (str_contains($error->message, 'AttributeMacAddressUnknown')) {
                    $actualLines[] = $error->line;
                }
            }
            sort($expectedLines);
            sort($actualLines);
            if (count($errors) !== 2 || $actualLines !== $expectedLines) {
                throw new RuntimeException('Expected one unknown type error per MAC field. ' . $schemaErrors());
            }
        } finally {
            libxml_set_external_entity_loader($loader);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    },
];
foreach ($documents as $name => [$documentPath, $schemaPath]) {
    $tests[$name] = static function () use ($schemaDirectory, $documentPath, $schemaPath, $schemaErrors): void {
        $schema = $schemaDirectory . '/' . $schemaPath;
        if (!is_file($schema)) {
            throw new RuntimeException("Missing schema: $schema. See tests/README.md for setup.");
        }
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $document = new DOMDocument();
            $loaded = $document->load(__DIR__ . '/../' . $documentPath, LIBXML_NONET);
            if (!$loaded || !$document->schemaValidate($schema)) {
                throw new RuntimeException($schemaErrors());
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    };
}

return $tests;
