# Workstation synchronization in iTop 3.3

## Configure br-peripherals

In `conf/production/config-itop.php`, place these assignments inside the PHP
block after the existing `$MyModuleSettings` array definition. Preserve
settings for other modules.
Use PHP booleans. This example keeps contact updates enabled and preserves
individual device locations. The [cost center bridge](integrations.md#synchronize-cost-centers)
declares the last setting. At runtime the handler checks for `costcenter_id`
on both `Workstation` and `FunctionalCI`.

```php
$MyModuleSettings['br-peripherals']['update_contacts_from_workstation'] = true;
$MyModuleSettings['br-peripherals']['update_locations_from_workstation'] = false;
$MyModuleSettings['br-peripherals']['update_costcenters_from_workstation'] = true;
```

| Setting under `br-peripherals` | Default | Effect when enabled |
| --- | --- | --- |
| `update_contacts_from_workstation` | `true` | Ensure a contact link for the assigned person on the workstation and current devices after writes |
| `update_locations_from_workstation` | `true` | Copy `location_id` when connecting a device or changing the workstation location |
| `update_costcenters_from_workstation` | `true` | Copy a nonzero `costcenter_id` when connecting a device or changing the workstation cost center |

The base XML declares the first two booleans. The cost center bridge declares
the third in the same settings group. `PeripheralsUtils` reads each through
`GetModuleSetting` with a fallback of `'true'` and `FILTER_VALIDATE_BOOLEAN`.
The strings `'true'`, `'false'`, `'1'` and `'0'` also work.

To verify the example, assign a monitor that already has a different location
to a workstation with a user. Save and reopen the monitor. It should keep its
location, reference the workstation and list the person as a contact. Changing
a setting alone does not run a batch update.

## Create a workstation

The creation form calls the parent prefill method, then copies the logged-in
user's organization into `org_id` when a user object is available. Verify the
organization and supply a name and a primary PC. The optional `user_id`
points to a `Person`. It is separate from the login that opened the form.

On insert the after-write listener processes all 15 [device slots](data-model.md#workstation-keys-and-external-fields).
It sets `workstation_id` on every selected target even if all synchronization
settings are disabled. Empty slots are skipped. The enabled options then
apply to the connected devices. With location updates enabled, connecting
a new or replacement device to a workstation with no location clears the
device's existing location.

## Replace or remove a device

For example, change `monitorA_id` to a spare monitor and save. Before the
update, the handler sets the previous monitor's `workstation_id` to `0`.
After the update it connects the replacement and applies the enabled options.
Clearing an optional slot performs only the disconnection for that slot.
Replace the mandatory primary PC with another PC.

If the user stays the same, detaching a device leaves its contact link,
location and cost center in place. Review those values before reissuing
equipment. Later user changes or deletion of the old workstation will not
clean up links on a device already detached from it.
Use the [contact query](oql.md#check-a-contact-link-after-replacing-equipment)
to distinguish a remaining contact from an active assignment.

## Change or clear the user

When `user_id` changes, the before-write handler removes all matching
`lnkContactToFunctionalCI` rows for the previous person on the workstation
and its **original** devices. This happens even with
`update_contacts_from_workstation` disabled. It cannot distinguish links
added manually from links created by synchronization. Other people are
unaffected.

After each insert or update, enabled contact synchronization adds any missing
links for the current person on the workstation and its **current** devices.
It checks both `contact_id` and `functionalci_id` before insertion. Clearing
the user creates no replacement links.

## Move a workstation or change its cost center

With location updates enabled, changing `location_id` copies the new value to
all assigned devices and ensures their reverse links. An empty location can
clear the device location. With cost center updates enabled, only a nonzero
cost center propagates. Clearing it preserves existing device cost centers.

An unrelated edit can restore missing contact links. It does not generally
rewrite unchanged assignments, locations or cost centers. If a location did
not propagate, check the setting and whether the location or device slot
actually changed.

## Delete a workstation

The about-to-delete listener clears `workstation_id` on current devices.
The devices remain in inventory with their locations and cost centers.
When contact updates are enabled and a person is assigned, the listener
also removes that person's links to the workstation and current devices.

## Why is a device unavailable for selection?

Check the device class, organization hierarchy and reverse link. A monitor
must match the workstation's organization or a descendant and have
`workstation_id = 0`. Release it from its previous desk first. For a
conference system, use **Telephony A** or **Telephony B**. For a second PC,
use **secondary PC**. See [candidate queries](oql.md#find-unassigned-monitors).
