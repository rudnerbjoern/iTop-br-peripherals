# Extend iTop BR Peripherals on iTop 3.3

## Module structure and event handling

The [bundle manifest](../extension.xml) lists three modules at 3.3.1.
[br-peripherals](../br-peripherals/module.br-peripherals.php) registers
`src/Util/PeripheralsUtils.php`. Its [data model](../br-peripherals/datamodel.br-peripherals.xml)
defines the classes, layouts, dashboard badges, rights group membership,
events and two base settings. The two [optional modules](integrations.md)
supply XML deltas. Their PHP registrations declare dependencies and automatic
selection. The base dictionaries provide English, German and Russian labels.
The TeemIP bridge adds English and German labels.

`Workstation` has XML parent `PhysicalDevice` and PHP parent
[BR\Extension\Peripherals\Model\_Workstation](../br-peripherals/src/Model/_Workstation.php).
Use `Workstation` as the CMDB class in queries and integrations.
[PeripheralsUtils](../br-peripherals/src/Util/PeripheralsUtils.php) reads
settings and lists synchronized keys in `GetPeripherals()`.

| Event | Callback or action | Rank |
| --- | --- | --- |
| `EVENT_DB_BEFORE_WRITE` | `OnWorkstationBeforeWrite` records changed keys on updates and disconnects old links | 10 |
| `EVENT_DB_AFTER_WRITE` | `OnWorkstationAfterWrite` applies [assignment and synchronization rules](synchronization.md) | 10 |
| `EVENT_DB_ABOUT_TO_DELETE` | `OnWorkstationAboutToDelete` frees devices and conditionally removes contact links | 10 |
| `EVENT_DB_SET_INITIAL_ATTRIBUTES_FLAGS` | Device listeners apply `OPT_ATT_HIDDEN` to `workstation_id` | 15 |
| `EVENT_DB_SET_ATTRIBUTES_FLAGS` | Device listeners apply `OPT_ATT_READONLY` to `workstation_id` | 15 |

## Add an inventory field to Monitor

For iTop 3.3 with `br-peripherals` 3.3.1, create a separate example module
under `extensions/example-monitor-inventory/`. This example adds an optional
string to the existing monitor form. The example code `inventory_reference`
belongs only to this customization.

Save the registration as `module.example-monitor-inventory.php`.

```php
<?php

SetupWebPage::AddModule(
    __FILE__,
    'example-monitor-inventory/1.0.0',
    [
        'label' => 'Monitor inventory reference',
        'category' => 'business',
        'dependencies' => ['br-peripherals/3.3.1'],
        'mandatory' => false,
        'visible' => true,
        'datamodel' => [],
        'webservice' => [],
        'data.struct' => [],
        'data.sample' => [],
        'doc.manual_setup' => '',
        'doc.more_information' => '',
        'settings' => [],
    ]
);
```

Save the delta as `datamodel.example-monitor-inventory.xml`. The class and
field group must already exist. Only the field and its layout item are new.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<itop_design version="3.3" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <classes>
        <class id="Monitor" _delta="must_exist">
            <fields>
                <field id="inventory_reference" xsi:type="AttributeString" _delta="define">
                    <sql>inventory_reference</sql>
                    <default_value/>
                    <is_null_allowed>true</is_null_allowed>
                </field>
            </fields>
            <presentation>
                <details>
                    <items>
                        <item id="col:col1" _delta="must_exist">
                            <items>
                                <item id="fieldset:Server:moreinfo" _delta="must_exist">
                                    <items>
                                        <item id="inventory_reference" _delta="define">
                                            <rank>100</rank>
                                        </item>
                                    </items>
                                </item>
                            </items>
                        </item>
                    </items>
                </details>
            </presentation>
        </class>
    </classes>
</itop_design>
```

Save the English label as
`dictionaries/en.dict.example-monitor-inventory.php`.

```php
<?php

Dict::Add('EN US', 'English', 'English', [
    'Class:Monitor/Attribute:inventory_reference' => 'Inventory reference',
]);
```

Run Setup in a test instance and select **Monitor inventory reference**.
Edit a monitor, enter `INV-42`, save and reopen it. The value should appear
alongside the asset information. Verify that assigning the monitor through
`Workstation.monitorA_id` still populates `Monitor.workstation_id`.

## Does a new device field synchronize automatically?

Adding an inventory field leaves assignment unchanged. A new synchronized
slot would require a workstation external key, an eligible target carrying
`workstation_id`, selector, layout and dictionary changes, and an entry in
`PeripheralsUtils::GetPeripherals()`. The helper is final and returns a fixed
list. There is no module setting for registering additional slots.

The [repository tests](../tests/README.md) compare that list with the XML
and exercise the PHP handlers in memory. Use the installed probe for compiled
layouts and persistence. Check insertion, replacement, location changes,
contact cleanup and deletion with the relevant optional modules selected.
