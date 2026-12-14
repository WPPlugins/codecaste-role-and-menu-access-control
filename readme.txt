=== CodeCaste Role and Menu Access Control ===
Contributors: codecaste
Tags: roles, permissions, capabilities, access-control, role-manager
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Centralized role, content, admin menu, and plugin access management for WordPress.

== Description ==

**CodeCaste Role and Menu Access Control** is a comprehensive WordPress plugin that gives site administrators complete, centralized control over roles, content permissions, administration menu visibility, and installed plugin access.

Instead of wrestling with hundreds of raw WordPress capabilities, administrators can configure role permissions through a clean, intuitive, tabbed administration interface.

### Key Features

1. **Role Manager:**
   - View, create, edit, clone, and safely delete WordPress roles.
   - Built-in roles (Administrator, Editor, Author, Contributor, Subscriber) are protected from accidental deletion.
   - Clone existing roles with independent capabilities and configuration.
   - User assignment tools supporting multiple users per role and multiple roles per user.
   - Administrator lockout prevention: ensures at least one recovery administrator remains at all times.

2. **Content Access Management:**
   - Automatically discovers standard Posts, Pages, and custom post types (CPTs) as well as custom taxonomies.
   - Granular permissions: View, Create, Edit Own, Delete Own, Publish, Edit Others, Delete Others, and Read Private.
   - Server-side object-level authorization using `map_meta_cap`. Rules never edit stored role capabilities.
   - Taxonomy permissions: View Terms, Create Terms, Edit Terms, Delete Terms, and Assign Terms.

3. **Admin Menu & Submenu Access:**
   - Automatically discovers WordPress core menus, plugin admin menus, and custom post type menus.
   - Decoupled Visibility and Access: Hide menus from the sidebar without breaking access, or restrict direct URL access with server-side enforcement (HTTP 403).
   - These rules control dashboard screens. They do not control other plugins' background actions.
   - Smart parent-submenu hierarchy: parents automatically adapt when children are restricted or hidden. Denying a parent also blocks its registered child screens by direct URL, without blocking sibling sections.

4. **Plugin Access Management:**
   - Searchable overview of all installed plugins with active/inactive status.
   - Granular plugin permissions: View in list, Activate, Deactivate, Update, and Delete.
   - Configurable default policy for newly installed plugins (auto-restrict non-administrators or inherit).
   - Server-side protection against unauthorized plugin actions via direct URL or bulk requests.

5. **User Restrictions:**
   - Reduce-only restrictions for individual users: installing, activating, updating or deleting plugins, managing themes, and managing users.
   - Restrictions can only remove access; they never grant extra permissions.

6. **Centralized Permission Engine:**
   - Consistent multi-role resolution: explicit Deny rules override Allow across assigned roles.
   - Administrators always retain full access.
   - Settings: Deny overrides Allow, default policy for new plugins, grouping of CodeCaste menus (CodeCaste menu folder), and an option to delete all plugin data on uninstall.
   - Works with custom post types and admin screens registered by third-party plugins (such as WooCommerce).
   - Managing the plugin requires a real Administrator or multisite super admin. The `durmac_user_can_manage` filter can only narrow that access.

7. **CodeCaste Menu Folder:**
   - If two or more active plugins by CodeCaste are installed, their top-level admin menus are grouped under a single "CodeCaste" menu to keep the sidebar tidy.
   - Page routing and the highlighted menu item keep working for every grouped screen.
   - Not shown when only one CodeCaste plugin is active. Turn grouping off any time with the "Ungroup CodeCaste menus" setting.

== Installation ==

1. Upload the `codecaste-role-and-menu-access-control` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Role and Menu Access** in your WordPress dashboard to start configuring roles and permissions.

== Frequently Asked Questions ==

= Will deactivating the plugin remove my custom roles? =
No. The plugin follows a strict non-destructive policy. Custom roles and user assignments are preserved upon deactivation and standard uninstallation.

= What happens if a user has multiple roles? =
WordPress natively combines capabilities additively. For CodeCaste explicit restrictions, explicit Deny rules take precedence over Allow rules across the user's assigned roles (when enabled in Settings).

= Can I accidentally lock myself out of the admin dashboard? =
No. Built-in core roles cannot be deleted, and the plugin includes active safeguards that prevent the last recovery administrator account from losing admin permissions.

== Changelog ==

= 1.0.0 =
* New: merged release combining the best of both CodeCaste role plugins.
* New: per-user restrictions (reduce-only) for installing/activating/deleting/updating plugins, themes and managing users.
* New: last-administrator safeguard that also covers role changes made by other code (single-site).
* New: "Delete all plugin data on uninstall" setting (multisite aware).
* New: CodeCaste menu folder - when two or more active CodeCaste plugins are installed, their top-level admin menus are grouped under one "CodeCaste" menu (can be turned off in Settings).
* Fix: a Deny rule on a parent menu (for example Posts) no longer blocks sibling screens (for example Pages).
* Fix: per-plugin Update Deny rules are also enforced for update.php?action=update-selected&plugins=...
* Removed: unused adapter classes and dead cache hooks.
* Design: permissions are never granted by blanket capability filters; rules only deny, or grant the specific capabilities of an explicit Allow content rule.
