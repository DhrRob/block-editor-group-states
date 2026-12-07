# Group States

Group States adds interaction-state controls to individual WordPress Group blocks. It extends the block editor's state styling and renders saved styles on the front end, including supported descendant element colors and block spacing.

## Requirements

- WordPress 7.1 or later with the core block state APIs available.
- PHP 7.4 or later.
- A browser that supports the CSS selectors used by the selected states, including `:focus-visible` and `:has()`.

The plugin is designed for installation as a must-use plugin. It does not activate as a conventional plugin.

## Installation

1. Copy `group-states.php` into `wp-content/mu-plugins/`.
2. Copy the `group-states/` directory alongside it, preserving its contents.
3. Open the block editor and select a Group block to configure its interaction states.

On Bedrock, use `web/app/mu-plugins/` instead. Create the directory if needed. Must-use plugins load automatically and do not have an activation button.

If the iBrains MU bundle already loads this extension, the bundled copy takes precedence. Disable the bundled extension to use this copy on the same site.

## How it works

The plugin extends the editor's core state controls for Group blocks and generates front-end styles for saved hover, focus, focus-visible, and active states. Group focus uses `:focus-within`, and focus-visible also matches a focused descendant. It supports state-specific descendant button, heading and link styles, and Group block gaps. The available controls and styles depend on WordPress and theme support.

The editor integration modifies the core `wp-block-editor` JavaScript bundle at request time. It checks for expected bundle structures and serves the original script if they do not match. Consequently, a WordPress update or an alternative editor distribution may leave the controls unavailable. Test editor and front-end behavior after updates. If WordPress provides native Group state support, this plugin stands down.

## Removal

Remove the top-level `group-states.php` and the accompanying `group-states/` directory from `mu-plugins`. Saved block attributes remain in content; their Group state styles require this plugin or compatible native support to render.

## Development and reporting issues

The PHP entry point is `group-states.php`; the implementation and editor extension are in `group-states/`. To test changes, install the files on a WordPress test site, configure several Group states in the editor, and check both editor previews and front-end rendering, including nested elements and responsive styles. Test both normal and `SCRIPT_DEBUG` builds when changing the editor integration.

When reporting a problem, include the WordPress and PHP versions, theme, browser, steps to reproduce, and any relevant errors. Avoid including private site data.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE). You may redistribute and modify this project under the GNU General Public License, version 2 or any later version.
