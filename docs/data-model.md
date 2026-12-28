# Workstations and devices in the iTop 3.3 data model

The `br-peripherals` 3.3.1 [XML model](../br-peripherals/datamodel.br-peripherals.xml)
defines nine concrete classes and modifies seven existing classes. Attribute
codes below are case-sensitive. A device slot is a single external key on
`Workstation`. Multiple monitors use separate keys.

## New configuration items

| Class | Direct parent | Purpose and assignment on Workstation |
| --- | --- | --- |
| `Workstation` | `PhysicalDevice` | A desk, its user and up to 15 device references |
| `DockingStation` | `ConnectableCI` | Dock with network connectivity, `dockingstation_id` |
| `Monitor` | `Peripheral` | Display, `monitorA_id` or `monitorB_id` |
| `Keyboard` | `Peripheral` | Keyboard, `keyboard_id` |
| `Mouse` | `Peripheral` | Pointing device, `mouse_id` |
| `Headset` | `Peripheral` | Headset, `headset_id` |
| `Scanner` | `Peripheral` | Document scanner, `scanner_id` |
| `BarcodeScanner` | `Peripheral` | Barcode reader, `barcodescanner_id` |
| `ConferenceSystem` | `TelephonyCI` | Conference equipment, `telephonyA_id` or `telephonyB_id` |

All nine are searchable members of the `Configuration` rights group.
They use `name` for naming and `name`, `org_id` and `organization_name` for
reconciliation. `Workstation` also uses `location_id` and `location_name`
for reconciliation and shows organization and location as complementary names.

## Existing classes modified by br-peripherals

| Class | Direct parent in iTop 3.3 | Extension change |
| --- | --- | --- |
| `PhysicalDevice` | `FunctionalCI` | Defines `workstation_id` and `workstation_name` for descendants and adds an impact relation |
| `PC` | `ConnectableCI` | Displays the reverse assignment for the primary or secondary PC |
| `Printer` | `ConnectableCI` | Displays the assignment from either printer slot |
| `TelephonyCI` | `PhysicalDevice` | Exposes the reverse assignment for telephony equipment |
| `MobilePhone` | `TelephonyCI` | Adds the assignment to phone layouts, including default search |
| `IPPhone` | `TelephonyCI` | Adds the assignment to phone layouts, including default search |
| `Model` | `Typology` | Extends the existing `type` enumeration with the eight new equipment classes |

`Peripheral` and `ConnectableCI` both inherit from `PhysicalDevice`. A query
on `Peripheral` alone therefore misses PCs, printers, docks and telephony
equipment. Use [PhysicalDevice queries](oql.md) to cover the full inventory.

## Workstation keys and external fields

Supply `name`, `org_id` and `pc_id` when creating a workstation in the base
model. Each key below is an `AttributeExternalKey` depending on `org_id`,
with `DEL_MANUAL` target deletion and no explicit default. Its paired
`AttributeExternalField` reads the target's `name`. Set the key to change
the assignment. The name is derived.

| Key | Target class | Derived name | Required | Create target from field |
| --- | --- | --- | --- | --- |
| `user_id` | `Person` | `user_name` | No | No |
| `pc_id` | `PC` | `pc_name` | Yes | No |
| `pcB_id` | `PC` | `pcB_name` | No | No |
| `monitorA_id` | `Monitor` | `monitorA_name` | No | Yes |
| `monitorB_id` | `Monitor` | `monitorB_name` | No | Yes |
| `dockingstation_id` | `DockingStation` | `dockingstation_name` | No | Yes |
| `keyboard_id` | `Keyboard` | `keyboard_name` | No | Yes |
| `mouse_id` | `Mouse` | `mouse_name` | No | Yes |
| `headset_id` | `Headset` | `headset_name` | No | Yes |
| `mobilephone_id` | `MobilePhone` | `mobilephone_name` | No | Yes |
| `telephonyA_id` | `TelephonyCI` | `telephonyA_name` | No | Yes |
| `telephonyB_id` | `TelephonyCI` | `telephonyB_name` | No | Yes |
| `printerA_id` | `Printer` | `printerA_name` | No | Yes |
| `printerB_id` | `Printer` | `printerB_name` | No | Yes |
| `scanner_id` | `Scanner` | `scanner_name` | No | Yes |
| `barcodescanner_id` | `BarcodeScanner` | `barcodescanner_name` | No | Yes |

The 15 device selectors require `workstation_id = 0` and use the organization
hierarchy rooted at the workstation's organization. The separate `user_id`
key references an existing person and has no such device filter.
Use distinct devices in each slot. If two slots reference the same device,
clearing one can reset its reverse link even while the other still points
to it. The write handlers operate on each changed slot independently.

## Reverse links and impact analysis

`PhysicalDevice.workstation_id` is a nullable `AttributeExternalKey` to
`Workstation`, dependent on `org_id`, with `DEL_MANUAL` and no explicit
default. The empty key is `0`. `workstation_name` is an
`AttributeExternalField` reading `Workstation.name`. The reverse key alone
cannot tell you whether a monitor occupies A or B. Inspect the forward keys.
`Workstation` itself inherits the reverse key, but none of the 15 slots
accepts a workstation as a target.

The XML allows target creation on the reverse key but the device form
listeners hide it on creation and make it read-only on edit for `PC`,
`Printer`, `TelephonyCI`, `MobilePhone`, `IPPhone` and the eight new equipment
classes. Assign from the workstation. These flags describe UI behavior.
The extension adds two `impacts` neighbours, from device to workstation
through `workstation_id` and from workstation to person through `user_id`.
See [how writes maintain links](synchronization.md).

## Inherited fields and lifecycle

These are the relevant inherited iTop 3.3 fields. The table covers the
workstation and equipment forms. Optional fields start empty unless a default
is shown. The workstation form displays a subset of the physical inventory.

| Origin | Codes | Type and constraints |
| --- | --- | --- |
| `FunctionalCI` | `name`, `org_id` | Required `AttributeString` and required `AttributeExternalKey` to `Organization` |
| `FunctionalCI` | `organization_name` | `AttributeExternalField` from `org_id` to `name` |
| `FunctionalCI` | `business_criticity` | Optional `AttributeEnum` with `low` (default), `medium`, `high` |
| `FunctionalCI` | `description`, `move2production` | Optional `AttributeText` and `AttributeDate` |
| `PhysicalDevice` | `status` | Nullable `AttributeEnum` with `production` (default), `implementation`, `stock`, `obsolete` |
| `PhysicalDevice` | `location_id`, `brand_id`, `model_id` | Optional `AttributeExternalKey` to `Location`, `Brand` and `Model` respectively |
| `PhysicalDevice` | `location_name`, `brand_name`, `model_name`, `model_end_of_support` | `AttributeExternalField` values from the corresponding names and `Model.end_of_support` |
| `PhysicalDevice` | `serialnumber`, `asset_number` | Optional `AttributeString` values for serial number and asset tag |
| `PhysicalDevice` | `purchase_date`, `end_of_warranty` | Optional `AttributeDate` values |
| `TelephonyCI` | `phonenumber` | Optional `AttributeString` also shown on `ConferenceSystem` |

All nine new classes use `status` as the state attribute. The extension adds
no transitions or stimuli. `Workstation` explicitly treats `status = 'obsolete'`
as obsolete. Changing status alone does not release devices.

### Why is my model missing from the selector?

The inherited `model_id` filter matches the chosen `brand_id` and the device's
concrete class against `Model.type`. For a monitor, use a model with the same
brand and type `Monitor`. The required `Model.type` enum gains `DockingStation`,
`Monitor`, `Keyboard`, `Mouse`, `Headset`, `Scanner`, `BarcodeScanner` and
`ConferenceSystem`. The extension adds no default or `Workstation` type.

## Linked sets and optional fields

The workstation details show inherited `contacts_list` and `documents_list`
(indirect linked sets). Contact synchronization maintains
`lnkContactToFunctionalCI` via `functionalci_id` and `contact_id`. The slots
themselves are external keys. There is no new device linked set.

Equipment layouts also reference `providercontracts_list` and `services_list`
when supplied by `itop-bridge-cmdb-services`. A dock inherits the direct
`physicalinterface_list` and indirect `networkdevice_list` from `ConnectableCI`.
See [optional integrations](integrations.md) for `costcenter_id`,
`macaddress`, `ipaddress_id` and `ipaddress_name`.
