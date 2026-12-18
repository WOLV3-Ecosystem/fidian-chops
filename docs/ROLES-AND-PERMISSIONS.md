# Roles and permissions

Enforced on the server (policies, gates, and checks inside every action). Hiding a button is never the protection.
A Super Admin holds every permission, but each permission is a separate, named thing (`app/Enums/Permission.php`);
roles are bundles of them (`app/Enums/Role.php`). Every role except Super Admin belongs to exactly one branch.

| Ability | Super Admin | Branch Manager | Cashier | Kitchen |
|---|:--:|:--:|:--:|:--:|
| Branches covered | all | own | own | own |
| Receives new-order alerts (board + email) | no | no | **yes** | **yes** |
| Accept an order, hand over, out for delivery, delivered | yes | no | **yes** | no |
| Start preparing, mark ready | yes | no | no | **yes** |
| Cancel a paid order | yes | yes (own branch) | no | no |
| Refund (full, cancelled orders) | **yes** | no | no | no |
| Mark a dish sold out | yes | yes | yes | yes |
| Change this branch's prices | yes | yes, within the % limit | no | no |
| List or remove dishes on this branch's menu | yes | yes | no | no |
| Create dishes, sizes, global prices | yes | no | no | no |
| Pause online orders, open/closed | yes | yes | no | no |
| Delivery fee, hours, alert inbox | yes | yes | no | no |
| Create / deactivate staff | anyone | Cashier + Kitchen of own branch | no | no |
| Reports | all | own branch | no | no |
| Audit log | yes | no | no | no |
| Two-step sign-in | **required** | optional | optional | optional |

Rules built in and tested:
- Nobody manages their own account; a manager cannot touch another manager or any Super Admin.
- A manager's branch for a new account comes from the manager's own record, never from the form.
- A deactivated account is refused at sign-in and thrown out on its next click.
- No public registration route exists.
- A Super Admin cannot switch their own two-step sign-in off, and cannot use the admin until it is on.
- Nobody (including the Super Admin) can move an unpaid order to "paid" or skip steps; only a verified payment does.
