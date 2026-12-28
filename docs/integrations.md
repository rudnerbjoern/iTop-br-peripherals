# Optional integrations for iTop BR Peripherals 3.3.1

The base module runs on iTop 3.3 with Configuration Management and End-User
Devices. Cost centers and TeemIP are independent. Install the companion
packages for the features you need and run Setup. Both bridges ship in the
[Peripherals bundle](../README.md#install-the-extension-on-itop-33).

## Check bridge dependencies

| Bridge in the 3.3.1 bundle | Modules required for automatic selection |
| --- | --- |
| [br-costcenter-bridge-for-br-peripherals](../br-costcenter-bridge-for-br-peripherals/module.br-costcenter-bridge-for-br-peripherals.php) | `br-peripherals/3.3.1` and `br-costcenter/3.3.0` |
| [br-peripherals-bridge-for-teemip-ip-mgmt](../br-peripherals-bridge-for-teemip-ip-mgmt/module.br-peripherals-bridge-for-teemip-ip-mgmt.php) | `br-peripherals/3.3.1`, `itop-endusers-devices/3.3.0`, `teemip-ip-mgmt/3.3.1`, `teemip-config-mgmt-adaptor/3.3.0` and `teemip-endusers-devices-adaptor/3.2.3` |

The numbers after the slash are module minimums. Use the same release for
all three Peripherals modules. A companion may be absent, but if present
it must satisfy its minimum. Check each adapter's module version separately
from the TeemIP package version. If a bridge is missing, verify that all
modules in its row were selected together and rerun Setup.

## Synchronize cost centers

1. Install [br-costcenter](https://github.com/rudnerbjoern/iTop-br-costcenter)
   3.3.0 or later. Select it with `br-peripherals` during Setup. Check that
   `br-costcenter-bridge-for-br-peripherals` is selected.
2. In `conf/production/config-itop.php`, set the following entry in the
   existing module settings. It defaults to `true`.

   ```php
   $MyModuleSettings['br-peripherals']['update_costcenters_from_workstation'] = true;
   ```

3. Choose a cost center for the workstation's organization, assign a PC and
   monitor, then save. Check that the [cost center query](oql.md#check-devices-against-a-cost-center)
   returns both devices after substituting the actual IDs. Replacing
   the monitor copies the workstation cost center to the replacement.
   Changing to another cost center updates all assigned devices.

`br-costcenter` supplies the nullable `FunctionalCI.costcenter_id` external
key to `CostCenter` and the derived `costcenter_name`. The
[bridge XML](../br-costcenter-bridge-for-br-peripherals/datamodel.br-costcenter-bridge-for-br-peripherals.xml)
places the key in details and search for `Workstation`, all eight new
equipment classes, `MobilePhone` and `IPPhone`. It also adds a `CostCenter`
badge to `EndUserSpace`.

### Why does a device retain its cost center?

The handler checks for `costcenter_id` on `Workstation` and `FunctionalCI`
and skips zero values. Clearing the workstation cost center, detaching a
device or disabling the setting preserves the stored device value.
Set a new nonzero cost center to propagate a change, or edit the device
directly if it should have no cost center.

## Assign a TeemIP address

Install [TeemIP Core](https://github.com/TeemIP/teemip-core-ip-mgmt)
with the [required IP management and adapter versions](#check-bridge-dependencies).
Select them and End-User Devices during
Setup. Verify that `br-peripherals-bridge-for-teemip-ip-mgmt` is selected.

1. In a test organization, prepare an unassigned IPv4 address such as
   `192.0.2.73` in TeemIP.
2. Edit a `DockingStation` in that organization. Enter `02-00-00-00-00-01`
   as the MAC address and select the address record in **IP Address**.
3. Save and reopen the dock. Expect `02:00:00:00:00:01` and a reference
   to the selected address. Use the same procedure for a `ConferenceSystem`.

The [TeemIP bridge XML](../br-peripherals-bridge-for-teemip-ip-mgmt/datamodel.br-peripherals-bridge-for-teemip-ip-mgmt.xml)
defines the following fields on both classes.

| Code | Type | Meaning and constraints |
| --- | --- | --- |
| `macaddress` | `AttributeMacAddress` | Optional, empty by default, validated and normalized by TeemIP |
| `ipaddress_id` | `AttributeExternalKey` | Optional reference to `IPAddress`, dependent on `org_id`, `DEL_MANUAL`, no explicit default |
| `ipaddress_name` | `AttributeExternalField` | Reads `fqdn` through `ipaddress_id`, so it can be empty even when an address is selected |

For these two classes the address picker requires the **same organization**
and excludes statuses `allocated` and `reserved`. Check both conditions
when an address is missing. The selector uses a stricter organization match
than the workstation's device selectors.

The bridge also places existing adapter fields on `Scanner` (details and
search) and repositions them on `MobilePhone` and `IPPhone` (details).
`Scanner` inherits the adapter fields from `Peripheral`. These layouts do
not define a second set of MAC or IP fields. Address management is separate
from [workstation synchronization](synchronization.md).
