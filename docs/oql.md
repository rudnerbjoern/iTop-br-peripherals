# OQL queries for iTop BR Peripherals 3.3.1

Run one query at a time in the iTop 3.3 OQL query editor with permission
to read the classes involved. Replace sample numbers with object IDs from
your CMDB. OQL returns objects of the selected class. A device's
`workstation_id` records its assignment. A contact link answers a separate
question about who appears on its Contacts tab.

## List the devices at one workstation

For workstation ID `42`, select all physical devices pointing to it.
This includes the primary and secondary PCs, docks, monitors, phones,
printers and other assigned equipment.

```oql
SELECT PhysicalDevice WHERE workstation_id = 42
```

To see the two named monitor positions, run the next query. Open the
workstation it returns and inspect `monitorA_id` and `monitorB_id`.

```oql
SELECT Workstation WHERE id = 42
```

## Find unassigned monitors

The empty external key is `0`. This query has no explicit status filter.
Results depend on your permissions and the console's obsolete data setting.

```oql
SELECT Monitor WHERE workstation_id = 0
```

For spares currently in stock, use the inherited status code `stock`.

```oql
SELECT Monitor WHERE workstation_id = 0 AND status = 'stock'
```

For the same organization hierarchy as a workstation in organization `7`,
use the selector's `BELOW` join with a literal root ID. This narrows the
list to the organization and its descendants.

```oql
SELECT Monitor AS obj
JOIN Organization AS child ON obj.org_id = child.id
JOIN Organization AS root ON child.parent_id BELOW root.id
WHERE root.id = 7 AND obj.workstation_id = 0
```

## Find the workstations and devices assigned to a person

Use the `Person` ID, for example `17`. The first query returns workstations
where the person is the designated user.

```oql
SELECT Workstation WHERE user_id = 17
```

This query returns the devices at those workstations, even if contact
synchronization is disabled.

```oql
SELECT PhysicalDevice AS d
JOIN Workstation AS w ON d.workstation_id = w.id
WHERE w.user_id = 17
```

## Check a contact link after replacing equipment

For person `17` and device `81`, a result means the contact link exists.
An old device can retain the link after replacement. Check its current
assignment separately using `workstation_id`.

```oql
SELECT lnkContactToFunctionalCI WHERE contact_id = 17 AND functionalci_id = 81
```

Open the device returned below. A `workstation_id` of `0` means it is
unassigned. A nonzero value identifies its current workstation.

```oql
SELECT PhysicalDevice WHERE id = 81
```

## Find workstations with a second PC and no designated user

Both keys are optional. This returns desks with a secondary PC that may
need an owner.

```oql
SELECT Workstation WHERE pcB_id != 0 AND user_id = 0
```

## Check devices against a cost center

Requires [br-costcenter](integrations.md#synchronize-cost-centers). This
returns the devices linked to workstation `42` that carry cost center `9`.

```oql
SELECT PhysicalDevice WHERE workstation_id = 42 AND costcenter_id = 9
```

## Find docks with an IP address

Requires the [TeemIP bridge](integrations.md#assign-a-teemip-address).
The result contains docking stations with an `IPAddress` reference.
Read `ipaddress_name` for its FQDN.

```oql
SELECT DockingStation WHERE ipaddress_id != 0
```

For the complete list of keys and target classes, see the
[workstation field reference](data-model.md#workstation-keys-and-external-fields).
