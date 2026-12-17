## iTop compatibility

The 3.3.x series requires iTop 3.3.0 or later. For iTop 3.2, use a 3.2.x
release or the [iTop 3.2 maintenance branch](https://github.com/rudnerbjoern/iTop-br-peripherals/tree/itop/3.2).

## Changes in 3.3.1

The optional TeemIP bridge now includes a schema that resolves
`AttributeMacAddress` for `DockingStation.macaddress` and
`ConferenceSystem.macaddress`. Both fields retain TeemIP's MAC address
validation and normalization. Dependency requirements are unchanged.

XML editors can validate the bridge without a local TeemIP checkout. They
need access to the [iTop 3.3 base schema](https://rudnerbjoern.github.io/iTop-schema/dist/3.3/itop_design.xsd)
or a cached copy.

## 📦 Installation

1. Download the `br-peripherals-vX.Y.Z.zip` asset attached to this release.
2. Extract its contents into your iTop installation's `extensions/` directory,
   preserving the included folder structure. The package creates a single
   `extensions/br-peripherals/` folder containing the manifest and all three modules.
3. Run iTop setup and select **Datamodel: Peripheral devices for PCs** to activate the extension.

### Verify your download

Download the matching `.zip.sha256` file alongside the ZIP. From the folder
containing both files, verify the package before extracting it:

```sh
sha256sum --check br-peripherals-vX.Y.Z.zip.sha256
```

On Windows, use `Get-FileHash .\br-peripherals-vX.Y.Z.zip -Algorithm SHA256`
and compare the result with the hash in the `.sha256` file.

The cost center and TeemIP bridges are selected when their companion modules
are selected during setup.
