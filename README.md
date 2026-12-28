# iTop BR Peripherals

Copyright (c) 2024-2026 Björn Rudner

[![License](https://img.shields.io/github/license/rudnerbjoern/iTop-br-peripherals)](LICENSE)
[![Context7 docs](https://img.shields.io/badge/Context7-docs-0284c7)](https://context7.com/rudnerbjoern/itop-br-peripherals)

The `br-peripherals` module adds eight device types to iTop Configuration Management.
Keep an inventory of individual devices, find spare equipment and check
purchase and warranty dates. You can also group devices at a workstation
to see who uses them and where they are located.

[Device inventory](#device-inventory) · [Device details](#device-details) ·
[Workstations](#workstations) · [Installation](#install-the-extension-on-itop-33) ·
[Compatibility](#compatibility-and-upgrades) · [Documentation](#documentation)

## Device inventory

The **End user devices** dashboard shows inventory counts by device type.
Open a category to browse its records or select **Create** to add a device.

![End user devices dashboard with inventory counts and Create links](Screenshots/EndUserDevices.png)

| Equipment | New iTop classes | Example |
| --- | --- | --- |
| Displays and docks | [Monitor](#monitor), [DockingStation](#docking-station) | Find a spare display or identify a dock by its asset number. |
| Input devices | Keyboard, Mouse | Track individual keyboards and mice by model and location. |
| Audio and conferencing | Headset, ConferenceSystem | Track headsets and look up a conference system's phone number. |
| Scanning equipment | [Scanner](#scanner), [BarcodeScanner](#barcode-scanner) | Keep separate inventories of document scanners and barcode readers. |

### Add a spare monitor

1. Select **Create** under **Monitor**. Enter a name and choose the
   organization that owns the display.
2. Set **Status** to **Stock**. Record the location, brand, model, serial
   number and asset number as needed.
3. Save the monitor. It is now part of the inventory and available for
   assignment. Use the [spare monitor queries](docs/oql.md#find-unassigned-monitors)
   to find it later.

## Device details

Each device has its own record. You can check its location, contacts and
service dates even when it is unassigned. The examples below also show
fields supplied by the [optional cost center and TeemIP integrations](docs/integrations.md).

### Monitor

Use the serial number and asset number to distinguish identical displays.
The **Dates** section shows when the monitor was purchased, when it entered
service and when its warranty ends.

![Monitor record with serial number, asset number, purchase date and warranty field](Screenshots/Monitor.png)

### Docking station

A docking station has tabs for network interfaces and connected network
devices. With TeemIP, you can also record its MAC address and select an IP
address.

![USB-C dock with its model, MAC address and network interface tab](Screenshots/DockingStation.png)

### Scanner

A document scanner record brings together the model, location and purchase
details. In this example, the **Contacts** tab lists one contact for the scanner.

![ScanSnap 243 document scanner with its location, model and purchase date](Screenshots/Scanner.png)

### Barcode scanner

Barcode readers have their own category. The record for **BC Scan 8873**
identifies the reader as a Honeywell Voyager 1400g in Paris.

![Barcode scanner record with brand, model, serial number and asset number](Screenshots/BarcodeScanner.png)

## Workstations

Use the `Workstation` class to group a primary PC and up to 14 additional
devices at a desk. Existing PCs, printers, mobile phones and IP phones
also show their workstation assignment. You can configure how
[contacts, locations and cost centers](docs/synchronization.md) are
synchronized when assignments change.

### Workstation in use

The four devices shown above are part of **WS 314-1** in Paris. The
workstation record also shows the user, a second monitor, a headset,
phones and a printer.

![Workstation WS 314-1 with its user, location, desktop equipment, phones and scanners](Screenshots/Workstation.png)

### Workstation dependencies

The relationship diagram shows which devices the workstation depends on.
For example, you can trace the USB-C dock at the top of the diagram to
**WS 314-1**.

![Dependency diagram connecting the PC, dock, displays and other devices to WS 314-1](Screenshots/WorkstationDependsOn.png)

### Assign a PC and two monitors

1. In a test organization, create a PC and two monitors with distinct names.
   Use unassigned devices. The PC must exist before you select it.
2. Create a workstation named `Desk 42`. Check the organization, select the
   primary PC, then set **Monitor A** and **Monitor B**. For this test,
   select an existing **User** (a `Person`) and a location. Both are optional
   in the model. With default settings an empty location clears the location
   on newly assigned devices.
3. Save and reopen a monitor. Its **Workstation** should point to `Desk 42`.
   With default settings the monitor also receives the location and a contact
   link to the person. Check all assignments with the
   [workstation query](docs/oql.md#list-the-devices-at-one-workstation).
4. To move a monitor, clear its slot on the old workstation and save before
   selecting it on another. Review the old contact on the monitor after the
   move. See [replacement and removal](docs/synchronization.md#replace-or-remove-a-device).

## Install the extension on iTop 3.3

1. Download `br-peripherals-v3.3.1.zip` and its `.zip.sha256` file from the
   [3.3.1 release](https://github.com/rudnerbjoern/iTop-br-peripherals/releases/tag/v3.3.1).
   In the download directory, run the command below and check for `OK`.

   ```sh
   sha256sum --check br-peripherals-v3.3.1.zip.sha256
   ```

2. Extract the release ZIP into the iTop `extensions/` directory. Keep the
   outer `br-peripherals/` folder. Check these paths relative to the iTop root.

   ```text
   extensions/br-peripherals/extension.xml
   extensions/br-peripherals/br-peripherals/module.br-peripherals.php
   extensions/br-peripherals/br-costcenter-bridge-for-br-peripherals/
   extensions/br-peripherals/br-peripherals-bridge-for-teemip-ip-mgmt/
   ```

3. Run iTop Setup. Enable Configuration Management (`itop-config-mgmt`) and
   **End-User Devices** (`itop-endusers-devices`), both 3.3.0 or later.
   Select **Datamodel: Peripheral devices for PCs**. Setup selects the
   [optional bridges](docs/integrations.md) when their dependencies are selected.
4. Finish Setup. With a profile that can manage the Configuration classes,
   open **Configuration management → End user Space**. Check for **Workstation**
   and **Monitor**. The Configuration Management overview also includes badges
   for the new classes.

## Compatibility and upgrades

| iTop installation | Extension line |
| --- | --- |
| 3.3 (minimum 3.3.0) | 3.3.1, the reference for this guide |
| 3.2.x | 3.2.x releases or [itop/3.2](https://github.com/rudnerbjoern/iTop-br-peripherals/tree/itop/3.2) |
| 2.7 or 3.1 | [itop/2.7](https://github.com/rudnerbjoern/iTop-br-peripherals/tree/itop/2.7) |

For an upgrade on iTop 3.3, back up the database, configuration and installed
bundle first. Check the [companion module versions](docs/integrations.md).
Replace the complete bundle with the matching release, keeping only one copy
under `extensions/`. Run Setup in upgrade mode, confirm module selection and
check a known workstation and its devices. Verify your
[synchronization settings](docs/synchronization.md) before changing assignments.
Use the documentation on the corresponding branch for older installations.

## Documentation

| Task | Guide |
| --- | --- |
| Find class names, inherited fields, allowed values and relationships | [Data model](docs/data-model.md) |
| Control contact, location and cost center updates or diagnose stale links | [Workstation synchronization](docs/synchronization.md) |
| Enable cost centers or select a TeemIP address | [Optional integrations](docs/integrations.md) |
| Find spare devices, assignments and contact links | [OQL examples](docs/oql.md) |
| Trace event handlers or add a field to Monitor | [Extension development](docs/development.md) |

## Translations

Special thanks to [Konstantin Nikulin](https://github.com/apollo2k4) for providing the Russian translation.

## Attribution

Icon credits for the device classes are listed below.

![Workstation Icon](br-peripherals/images/workstation.png) [Workstation Icon](https://www.flaticon.com/free-icons/office) Office icons created by surang - Flaticon

![Docking Station Icon](br-peripherals/images/usb-hub.png) [Docking Station Icon](https://www.flaticon.com/free-icons/usb-hub) Usb-hub icons created by Nikita Golubev - Flaticon

![Monitor Icon](br-peripherals/images/monitor.png) [Monitor Icon](https://www.flaticon.com/free-icons/monitor) Monitor icons created by xnimrodx - Flaticon

![Headset Icon](br-peripherals/images/headset.png) [Headset Icon](https://www.flaticon.com/free-icons/headset) Headset icons created by Freepik - Flaticon

![Mouse Icon](br-peripherals/images/mouse.png) [Mouse Icon](https://www.flaticon.com/free-icons/computer) Computer icons created by surang - Flaticon

![Keyboard Icon](br-peripherals/images/keyboard.png) [Keyboard Icon](https://www.flaticon.com/free-icons/electric-keyboard) Electric keyboard icons created by Iconic Panda - Flaticon

![Scanner Icon](br-peripherals/images/scanner.png) [Scanner Icon](https://www.flaticon.com/free-icons/scanner) Scanner icons created by Vectors Tank - Flaticon

![Barcode Scanner Icon](br-peripherals/images/barcode-scanner.png) [Barcode Scanner Icon](https://www.flaticon.com/free-icons/barcode-scanner) Barcode scanner icons created by Freepik - Flaticon

![Conference System Icon](br-peripherals/images/conference-system.png) [Conference System Icon](https://www.flaticon.com/free-icons/conference) Conference icons created by Freepik - Flaticon
